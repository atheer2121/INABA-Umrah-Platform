<?php
/**
 * INABA (إنابة) — Admin Performer Service
 * Orchestrates performer application reviews, eligibility verification,
 * atomic transactions, role synchronization, active-assignment protection,
 * and comprehensive audit trails.
 */

class AdminPerformerService
{
    protected AdminPerformerRepository $repository;

    public function __construct(?AdminPerformerRepository $repository = null)
    {
        $this->repository = $repository ?? new AdminPerformerRepository();
    }

    /**
     * Retrieve applications list, summary metrics, and active filter state.
     *
     * @param array $filters
     * @param int $page
     * @param int $perPage
     * @return array
     */
    public function getApplicationsOverview(array $filters = [], int $page = 1, int $perPage = 20): array
    {
        $metrics = $this->repository->getSummaryMetrics();
        $paginated = $this->repository->getPaginatedApplications($filters, $page, $perPage);

        return [
            'metrics'    => $metrics,
            'pagination' => $paginated,
            'filters'    => [
                'q'      => trim((string)($filters['q'] ?? '')),
                'status' => trim((string)($filters['status'] ?? '')),
                'date'   => trim((string)($filters['date'] ?? '')),
                'sort'   => trim((string)($filters['sort'] ?? 'newest')),
            ],
        ];
    }

    /**
     * Get detailed application review record.
     *
     * @param int $profileId
     * @return array|null
     */
    public function getApplicationDetails(int $profileId): ?array
    {
        return $this->repository->getApplicationDetails($profileId);
    }

    /**
     * Approve a performer application atomically.
     * Updates application_status to 'approved', ensures 'performer' role in user_roles,
     * and logs the administrative mutation within ONE transaction.
     *
     * @param int $profileId
     * @param int $adminId
     * @param string|null $notes
     * @return array ['success' => bool, 'error' => ?string]
     */
    public function approveApplication(int $profileId, int $adminId, ?string $notes = null): array
    {
        $details = $this->repository->getApplicationDetails($profileId);
        if (!$details) {
            return [
                'success' => false,
                'error'   => 'admin_err_perf_not_found',
            ];
        }

        $currentStatus = $details['application_status'];
        if ($currentStatus !== 'pending_review' && $currentStatus !== 'suspended') {
            return [
                'success' => false,
                'error'   => 'admin_err_invalid_perf_transition',
            ];
        }

        $userId = (int)$details['user_id'];
        $pdo = $this->repository->getConnection();
        $pdo->beginTransaction();

        try {
            // 1. Atomically update application status with concurrency verification
            $ok = $this->repository->updateApplicationStatus($profileId, 'approved', $currentStatus, $adminId, $notes);
            if (!$ok) {
                $pdo->rollBack();
                return [
                    'success' => false,
                    'error'   => 'admin_err_concurrent_status_change',
                ];
            }

            // 2. Ensure performer role is assigned
            $roleOk = $this->repository->ensurePerformerRole($userId, $adminId);
            if (!$roleOk) {
                $pdo->rollBack();
                return [
                    'success' => false,
                    'error'   => 'admin_err_role_add_failed',
                ];
            }

            // 3. Write Audit Log within the active transaction
            $actionType = ($currentStatus === 'suspended') ? 'reactivate_performer' : 'approve_performer_application';
            $auditOk = $this->repository->insertAudit($adminId, $actionType, 'performer_profiles', $profileId, [
                'old_status'  => $currentStatus,
                'new_status'  => 'approved',
                'target_user' => $userId,
                'notes'       => $notes ? mb_substr($notes, 0, 255) : null,
            ]);

            if (!$auditOk) {
                $pdo->rollBack();
                return [
                    'success' => false,
                    'error'   => 'admin_err_audit_failed',
                ];
            }

            $pdo->commit();

            try {
                $userNotifService = new UserNotificationService();
                $userNotifService->notifyAdminsPerformerStatusChanged(
                    (int)($details['user_id'] ?? 0),
                    (string)($details['full_name'] ?? ''),
                    'approved'
                );
            } catch (\Throwable $ne) {}

            return [
                'success' => true,
                'error'   => null,
            ];
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            error_log('INABA Performer Approval Error: ' . $e->getMessage());
            return [
                'success' => false,
                'error'   => 'admin_err_status_update_failed',
            ];
        }
    }

    /**
     * Reject a performer application atomically.
     * Transitions pending_review -> rejected, ensures performer role is not held,
     * and writes an audit log within ONE transaction.
     *
     * @param int $profileId
     * @param int $adminId
     * @param string|null $reason
     * @return array ['success' => bool, 'error' => ?string]
     */
    public function rejectApplication(int $profileId, int $adminId, ?string $reason = null): array
    {
        $details = $this->repository->getApplicationDetails($profileId);
        if (!$details) {
            return [
                'success' => false,
                'error'   => 'admin_err_perf_not_found',
            ];
        }

        $currentStatus = $details['application_status'];
        if ($currentStatus !== 'pending_review') {
            return [
                'success' => false,
                'error'   => 'admin_err_invalid_perf_transition',
            ];
        }

        $userId = (int)$details['user_id'];
        $pdo = $this->repository->getConnection();
        $pdo->beginTransaction();

        try {
            // 1. Update application status to rejected with concurrency verification
            $ok = $this->repository->updateApplicationStatus($profileId, 'rejected', 'pending_review', $adminId, $reason);
            if (!$ok) {
                $pdo->rollBack();
                return [
                    'success' => false,
                    'error'   => 'admin_err_concurrent_status_change',
                ];
            }

            // 2. Ensure performer role is removed if present
            $this->repository->removePerformerRole($userId);

            // 3. Write Audit Log within the active transaction
            $auditOk = $this->repository->insertAudit($adminId, 'reject_performer_application', 'performer_profiles', $profileId, [
                'old_status'  => 'pending_review',
                'new_status'  => 'rejected',
                'target_user' => $userId,
                'reason'      => $reason ? mb_substr($reason, 0, 255) : null,
            ]);

            if (!$auditOk) {
                $pdo->rollBack();
                return [
                    'success' => false,
                    'error'   => 'admin_err_audit_failed',
                ];
            }

            $pdo->commit();

            try {
                $userNotifService = new UserNotificationService();
                $userNotifService->notifyAdminsPerformerStatusChanged(
                    (int)($details['user_id'] ?? 0),
                    (string)($details['full_name'] ?? ''),
                    'rejected'
                );
            } catch (\Throwable $ne) {}

            return [
                'success' => true,
                'error'   => null,
            ];
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            error_log('INABA Performer Rejection Error: ' . $e->getMessage());
            return [
                'success' => false,
                'error'   => 'admin_err_status_update_failed',
            ];
        }
    }

    /**
     * Suspend an approved performer account.
     * Safeguard: Blocks suspension if active field assignments exist.
     * Transitions approved -> suspended, revokes performer role, and logs audit within ONE transaction.
     *
     * @param int $profileId
     * @param int $adminId
     * @param string|null $reason
     * @return array ['success' => bool, 'error' => ?string]
     */
    public function suspendPerformer(int $profileId, int $adminId, ?string $reason = null): array
    {
        $details = $this->repository->getApplicationDetails($profileId);
        if (!$details) {
            return [
                'success' => false,
                'error'   => 'admin_err_perf_not_found',
            ];
        }

        $currentStatus = $details['application_status'];
        if ($currentStatus !== 'approved') {
            return [
                'success' => false,
                'error'   => 'admin_err_invalid_perf_transition',
            ];
        }

        $userId = (int)$details['user_id'];

        // Domain Safeguard: Cannot suspend performer who holds active field assignments
        $activeAssignments = $this->repository->countActiveAssignments($userId);
        if ($activeAssignments > 0) {
            return [
                'success' => false,
                'error'   => 'admin_err_performer_has_active_assignments',
            ];
        }

        $pdo = $this->repository->getConnection();
        $pdo->beginTransaction();

        try {
            // 1. Update application status to suspended with concurrency verification
            $ok = $this->repository->updateApplicationStatus($profileId, 'suspended', 'approved', $adminId, $reason);
            if (!$ok) {
                $pdo->rollBack();
                return [
                    'success' => false,
                    'error'   => 'admin_err_concurrent_status_change',
                ];
            }

            // 2. Revoke performer role so suspended performer cannot execute tasks
            $this->repository->removePerformerRole($userId);

            // 3. Write Audit Log within the active transaction
            $auditOk = $this->repository->insertAudit($adminId, 'suspend_performer', 'performer_profiles', $profileId, [
                'old_status'  => 'approved',
                'new_status'  => 'suspended',
                'target_user' => $userId,
                'reason'      => $reason ? mb_substr($reason, 0, 255) : null,
            ]);

            if (!$auditOk) {
                $pdo->rollBack();
                return [
                    'success' => false,
                    'error'   => 'admin_err_audit_failed',
                ];
            }

            $pdo->commit();

            try {
                $userNotifService = new UserNotificationService();
                $userNotifService->notifyAdminsPerformerStatusChanged(
                    (int)($details['user_id'] ?? 0),
                    (string)($details['full_name'] ?? ''),
                    'suspended'
                );
            } catch (\Throwable $ne) {}

            return [
                'success' => true,
                'error'   => null,
            ];
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            error_log('INABA Performer Suspension Error: ' . $e->getMessage());
            return [
                'success' => false,
                'error'   => 'admin_err_status_update_failed',
            ];
        }
    }

    /**
     * Reactivate an approved performer from suspended state.
     * Transitions suspended -> approved, restores performer role, and logs audit within ONE transaction.
     *
     * @param int $profileId
     * @param int $adminId
     * @param string|null $notes
     * @return array ['success' => bool, 'error' => ?string]
     */
    public function reactivatePerformer(int $profileId, int $adminId, ?string $notes = null): array
    {
        return $this->approveApplication($profileId, $adminId, $notes);
    }

    /**
     * Securely retrieve document for authorized Admin streaming.
     *
     * @param int $docId
     * @return array|null
     */
    public function getDocumentForViewing(int $docId): ?array
    {
        return $this->repository->getDocumentById($docId);
    }
}
