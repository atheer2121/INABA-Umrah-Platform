<?php
/**
 * INABA (إنابة) — Admin Request Service
 * Orchestrates business logic, strict State Machine enforcement,
 * atomic transactions, and audit persistence for Umrah Requests management.
 */

class AdminRequestService
{
    private AdminRequestRepository $repository;

    /**
     * Explicit Allowlist of Admin-Owned Status Transitions in Phase A4.
     * Transitions belonging to Performer execution, assignment, or completion
     * are strictly protected and cannot be manually overridden by Admin.
     */
    public const ALLOWED_ADMIN_TRANSITIONS = [
        'new'          => ['under_review'],
        'under_review' => ['approved', 'needs_update', 'rejected'],
        'needs_update' => ['under_review'],
    ];

    public function __construct(?AdminRequestRepository $repository = null)
    {
        $this->repository = $repository ?? new AdminRequestRepository();
    }

    /**
     * Retrieve complete overview for list view: metrics, performers list, and paginated requests.
     *
     * @param array $filters
     * @param int $page
     * @param int $perPage
     * @return array
     */
    public function getRequestsOverview(array $filters, int $page = 1, int $perPage = 20): array
    {
        $sanitizedFilters = [
            'q'         => trim((string)($filters['q'] ?? '')),
            'status'    => trim((string)($filters['status'] ?? '')),
            'performer' => trim((string)($filters['performer'] ?? '')),
            'date'      => trim((string)($filters['date'] ?? '')),
            'sort'      => trim((string)($filters['sort'] ?? 'newest')),
        ];

        $metrics = $this->repository->getSummaryMetrics();
        $performers = $this->repository->getPerformersFilterList();
        $pagination = $this->repository->getPaginatedRequests($sanitizedFilters, $page, $perPage);

        return [
            'metrics'    => $metrics,
            'performers' => $performers,
            'pagination' => $pagination,
        ];
    }

    /**
     * Retrieve full request details with all aggregated sub-resources.
     *
     * @param int $requestId
     * @return array|null
     */
    public function getRequestDetails(int $requestId): ?array
    {
        if ($requestId <= 0) {
            return null;
        }

        $request = $this->repository->getRequestDetails($requestId);
        if (!$request) {
            return null;
        }

        $documents = $this->repository->getRequestDocuments($requestId);
        $history = $this->repository->getRequestStatusHistory($requestId);
        $assignments = $this->repository->getRequestAssignments($requestId);
        $stepProgress = $this->repository->getRequestStepProgress($requestId);
        $payment = $this->repository->getRequestPayment($requestId);
        $certificate = $this->repository->getRequestCertificate($requestId);

        return [
            'request'       => $request,
            'documents'     => $documents,
            'history'       => $history,
            'assignments'   => $assignments,
            'step_progress' => $stepProgress,
            'payment'       => $payment,
            'certificate'   => $certificate,
        ];
    }

    /**
     * Execute atomic status transition with concurrency check, status history, and audit log.
     *
     * @param int $requestId
     * @param string $targetStatus
     * @param int $adminId
     * @param string|null $notes
     * @return array ['success' => bool, 'error' => ?string]
     */
    public function transitionStatus(int $requestId, string $targetStatus, int $adminId, ?string $notes = null): array
    {
        $details = $this->repository->getRequestDetails($requestId);
        if (!$details) {
            return [
                'success' => false,
                'error'   => 'admin_err_req_not_found',
            ];
        }

        $currentStatus = $details['current_status'];

        // 1. Enforce State Machine allowlist
        $allowedTargets = self::ALLOWED_ADMIN_TRANSITIONS[$currentStatus] ?? [];
        if (!in_array($targetStatus, $allowedTargets, true)) {
            return [
                'success' => false,
                'error'   => 'admin_err_invalid_transition',
            ];
        }

        // 2. Validate mandatory reasons where required
        if (in_array($targetStatus, ['needs_update', 'rejected'], true)) {
            if (empty($notes) || mb_strlen(trim($notes)) < 3) {
                return [
                    'success' => false,
                    'error'   => 'admin_err_reason_required',
                ];
            }
        }

        $pdo = $this->repository->getConnection();
        $pdo->beginTransaction();

        try {
            // A. Update current_status with optimistic concurrency guard
            $updated = $this->repository->updateRequestStatus($requestId, $targetStatus, $currentStatus);
            if (!$updated) {
                $pdo->rollBack();
                return [
                    'success' => false,
                    'error'   => 'admin_err_concurrent_status_change',
                ];
            }

            // B. Insert immutable status history record
            $histOk = $this->repository->insertStatusHistory($requestId, $currentStatus, $targetStatus, $adminId, $notes);
            if (!$histOk) {
                $pdo->rollBack();
                return [
                    'success' => false,
                    'error'   => 'admin_err_status_history_failed',
                ];
            }

            // C. Insert audit log record
            $actionType = match ($targetStatus) {
                'under_review' => 'admin_start_request_review',
                'approved'     => 'admin_approve_umrah_request',
                'needs_update' => 'admin_request_update',
                'rejected'     => 'admin_reject_umrah_request',
                default        => 'admin_update_request_status',
            };

            $auditOk = $this->repository->insertAudit($adminId, $actionType, 'umrah_requests', $requestId, [
                'request_number' => $details['request_number'],
                'old_status'     => $currentStatus,
                'new_status'     => $targetStatus,
                'notes'          => $notes ? mb_substr(trim($notes), 0, 500) : null,
            ]);

            if (!$auditOk) {
                $pdo->rollBack();
                return [
                    'success' => false,
                    'error'   => 'admin_err_audit_failed',
                ];
            }

            // D. Dispatch authoritative in-app notification to requester inside transaction
            $userNotifService = new UserNotificationService();
            $requesterId = (int)($details['requester_id'] ?? 0);
            $reqNum = (string)($details['request_number'] ?? '');
            if ($requesterId > 0 && !empty($reqNum)) {
                if ($targetStatus === 'approved') {
                    $userNotifService->notifyRequestApproved($requesterId, $requestId, $reqNum, $pdo);
                } elseif ($targetStatus === 'needs_update') {
                    $userNotifService->notifyRequestNeedsUpdate($requesterId, $requestId, $reqNum, $pdo);
                } elseif ($targetStatus === 'rejected') {
                    $userNotifService->notifyRequestRejected($requesterId, $requestId, $reqNum, $pdo);
                } elseif ($targetStatus === 'under_review') {
                    $userNotifService->notifyRequestUnderReview($requesterId, $requestId, $reqNum, $pdo);
                }
            }

            // E. Dispatch operational notification to all active admins
            if (!empty($reqNum)) {
                $userNotifService->notifyAdminsRequestStatusChanged($requestId, $reqNum, $targetStatus, $notes, $pdo);
            }

            $pdo->commit();
            return ['success' => true, 'error' => null];
        } catch (\Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            return [
                'success' => false,
                'error'   => 'admin_err_status_update_failed',
            ];
        }
    }

    /**
     * Start administrative review for a new request.
     *
     * @param int $requestId
     * @param int $adminId
     * @param string|null $notes
     * @return array
     */
    public function startReview(int $requestId, int $adminId, ?string $notes = null): array
    {
        return $this->transitionStatus($requestId, 'under_review', $adminId, $notes);
    }

    /**
     * Approve a request under review.
     *
     * @param int $requestId
     * @param int $adminId
     * @param string|null $notes
     * @return array
     */
    public function approveRequest(int $requestId, int $adminId, ?string $notes = null): array
    {
        return $this->transitionStatus($requestId, 'approved', $adminId, $notes);
    }

    /**
     * Send request for data/document update.
     *
     * @param int $requestId
     * @param int $adminId
     * @param string $reason
     * @return array
     */
    public function requestUpdate(int $requestId, int $adminId, string $reason): array
    {
        return $this->transitionStatus($requestId, 'needs_update', $adminId, $reason);
    }

    /**
     * Reject a request under review.
     *
     * @param int $requestId
     * @param int $adminId
     * @param string $reason
     * @return array
     */
    public function rejectRequest(int $requestId, int $adminId, string $reason): array
    {
        return $this->transitionStatus($requestId, 'rejected', $adminId, $reason);
    }

    /**
     * Retrieve document record for secure streaming.
     *
     * @param int $docId
     * @return array|null
     */
    public function getDocumentForViewing(int $docId): ?array
    {
        return $this->repository->getDocumentById($docId);
    }

    /**
     * Verify an Umrah ritual step progress record.
     *
     * @param int $requestId
     * @param int $stepId
     * @param int $adminId
     * @return array ['success' => bool, 'error' => ?string]
     */
    public function verifyStep(int $requestId, int $stepId, int $adminId): array
    {
        if ($requestId <= 0 || $stepId <= 0 || $adminId <= 0) {
            return ['success' => false, 'error' => 'admin_err_invalid_params'];
        }

        $details = $this->repository->getRequestDetails($requestId);
        if (!$details) {
            return ['success' => false, 'error' => 'admin_err_req_not_found'];
        }

        // Verification is strictly allowed ONLY when parent request is in 'documentation_review'
        if ($details['current_status'] !== 'documentation_review') {
            return ['success' => false, 'error' => 'admin_err_invalid_step_verify_status'];
        }

        // Evidence Consistency Guard:
        // If evidence exists for this step, every row must be verified before supervisory step approval
        $evCounts = $this->repository->getStepEvidenceCounts($requestId, $stepId);
        $totalEv    = (int)($evCounts['total_count'] ?? 0);
        $pendingEv  = (int)($evCounts['pending_count'] ?? 0);
        $rejectedEv = (int)($evCounts['rejected_count'] ?? 0);

        if ($totalEv > 0 && ($pendingEv > 0 || $rejectedEv > 0)) {
            return ['success' => false, 'error' => 'admin_err_step_evidence_unverified'];
        }

        $ok = $this->repository->verifyStep($requestId, $stepId, $adminId);
        if (!$ok) {
            return ['success' => false, 'error' => 'admin_err_step_verify_failed'];
        }

        $this->repository->insertAudit($adminId, 'admin_verify_umrah_step', 'request_step_progress', $stepId, [
            'request_id'     => $requestId,
            'request_number' => $details['request_number'],
            'step_id'        => $stepId,
        ]);

        return ['success' => true, 'error' => null];
    }

    /**
     * Verify or reject an individual evidence proof.
     *
     * @param int $evidenceId
     * @param string $status 'verified'|'rejected'
     * @param string|null $rejectionNotes
     * @param int $adminId
     * @return array ['success' => bool, 'error' => ?string]
     */
    public function verifyEvidence(int $evidenceId, string $status, ?string $rejectionNotes, int $adminId): array
    {
        if ($evidenceId <= 0 || $adminId <= 0 || !in_array($status, ['verified', 'rejected'], true)) {
            return ['success' => false, 'error' => 'admin_err_invalid_params'];
        }

        if ($status === 'rejected' && empty(trim((string)$rejectionNotes))) {
            return ['success' => false, 'error' => 'admin_err_evidence_rejection_notes_required'];
        }

        $evidence = $this->repository->getEvidenceById($evidenceId);
        if (!$evidence) {
            return ['success' => false, 'error' => 'admin_err_evidence_not_found'];
        }

        // Evidence verification strictly allowed ONLY when parent request is in 'documentation_review'
        if (($evidence['request_status'] ?? '') !== 'documentation_review') {
            return ['success' => false, 'error' => 'admin_err_invalid_evidence_verify_status'];
        }

        $previousStatus = (string)($evidence['verification_status'] ?? 'pending');
        if ($previousStatus === $status) {
            // Idempotent replay: evidence is already in target status, return success without duplicate notification
            return ['success' => true, 'error' => null];
        }

        $pdo = $this->repository->getConnection();
        $pdo->beginTransaction();

        try {
            $ok = $this->repository->verifyEvidence($evidenceId, $status, $rejectionNotes, $adminId);
            if (!$ok) {
                $pdo->rollBack();
                return ['success' => false, 'error' => 'admin_err_evidence_verify_failed'];
            }

            $this->repository->insertAudit($adminId, 'admin_verify_step_evidence', 'step_evidences', $evidenceId, [
                'evidence_id' => $evidenceId,
                'request_id'  => $evidence['request_id'],
                'action'      => $status,
                'reason'      => $status === 'rejected' && $rejectionNotes ? mb_substr(trim($rejectionNotes), 0, 500) : null,
            ]);

            // Dispatch in-app notification to owning performer inside transaction if evidence was rejected
            if ($status === 'rejected' && !empty($evidence['performer_id'])) {
                $userNotifService = new UserNotificationService();
                $userNotifService->notifyEvidenceRejected(
                    (int)$evidence['performer_id'],
                    (int)$evidence['request_id'],
                    (string)($evidence['request_number'] ?? ''),
                    $pdo
                );
            }

            $pdo->commit();
            return ['success' => true, 'error' => null];
        } catch (\Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            return ['success' => false, 'error' => 'admin_err_evidence_verify_failed'];
        }
    }

    /**
     * Retrieve final review readiness evaluation for a request.
     *
     * @param int $requestId
     * @return array
     */
    public function getFinalReviewReadiness(int $requestId): array
    {
        return $this->repository->getFinalReviewReadiness($requestId);
    }

    /**
     * Approve completion of the request, concluding assignment, issuing certificate,
     * and preserving escrow payment status.
     * Blocked while no genuine PDF generator is available.
     *
     * @param int $requestId
     * @param int $adminId
     * @param string|null $notes
     * @return array ['success' => bool, 'error' => ?string, 'blocker' => ?string]
     */
    public function approveCompletion(int $requestId, int $adminId, ?string $notes = null): array
    {
        return $this->repository->approveCompletionAndIssueCertificate($requestId, $adminId, $notes);
    }
}


