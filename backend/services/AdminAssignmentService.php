<?php
/**
 * INABA (إنابة) — Admin Assignment Service
 * Orchestrates business logic, strict State Machine enforcement, performer eligibility,
 * duplicate active-assignment guards, atomic transactions, and audit persistence.
 */

class AdminAssignmentService
{
    private AdminAssignmentRepository $repository;

    public function __construct(?AdminAssignmentRepository $repository = null)
    {
        $this->repository = $repository ?? new AdminAssignmentRepository();
    }

    /**
     * Retrieve complete overview for assignments list page:
     * real summary metrics, filter lists, and paginated assignments.
     *
     * @param array $filters
     * @param int $page
     * @param int $perPage
     * @return array
     */
    public function getAssignmentsOverview(array $filters, int $page = 1, int $perPage = 20): array
    {
        $sanitizedFilters = [
            'q'          => trim((string)($filters['q'] ?? '')),
            'request_id' => trim((string)($filters['request_id'] ?? '')),
            'performer'  => trim((string)($filters['performer'] ?? '')),
            'status'     => trim((string)($filters['status'] ?? '')),
            'date'       => trim((string)($filters['date'] ?? '')),
            'sort'       => trim((string)($filters['sort'] ?? 'newest')),
        ];

        $metrics = $this->repository->getSummaryMetrics();
        $performers = $this->repository->getPerformersFilterList();
        $requests = $this->repository->getRequestsFilterList();
        $pagination = $this->repository->getPaginatedAssignments($sanitizedFilters, $page, $perPage);

        return [
            'metrics'    => $metrics,
            'performers' => $performers,
            'requests'   => $requests,
            'pagination' => $pagination,
        ];
    }

    /**
     * Retrieve full assignment details with request summary, beneficiary, performer,
     * ritual step execution summary, and request assignment history.
     *
     * @param int $assignmentId
     * @return array|null
     */
    public function getAssignmentDetails(int $assignmentId): ?array
    {
        if ($assignmentId <= 0) {
            return null;
        }

        $assignment = $this->repository->getAssignmentDetails($assignmentId);
        if (!$assignment) {
            return null;
        }

        $requestId = (int)$assignment['request_id'];
        $history = $this->repository->getRequestAssignmentsHistory($requestId);
        $stepProgress = $this->repository->getStepProgress($requestId, $assignmentId);

        return [
            'assignment'    => $assignment,
            'history'       => $history,
            'step_progress' => $stepProgress,
        ];
    }

    /**
     * Retrieve data for assignment creation form: eligible requests and eligible performers.
     *
     * @param int|null $presetRequestId
     * @return array
     */
    public function getCreationFormData(?int $presetRequestId = null): array
    {
        $requests = $this->repository->getEligibleRequestsForAssignment($presetRequestId);
        $performers = $this->repository->getEligiblePerformers();

        return [
            'eligible_requests'   => $requests,
            'eligible_performers' => $performers,
        ];
    }

    /**
     * Execute atomic assignment creation with concurrency lock, eligibility checks,
     * request status synchronization (approved -> performer_assigned), status history, and audit log.
     *
     * @param int $requestId
     * @param int $performerId
     * @param int $adminId
     * @param string|null $notes
     * @param string|null $approvedExecutionDate YYYY-MM-DD
     * @return array ['success' => bool, 'error' => ?string, 'assignment_id' => ?int]
     */
    public function createAssignment(int $requestId, int $performerId, int $adminId, ?string $notes = null, ?string $approvedExecutionDate = null): array
    {
        if ($requestId <= 0 || $performerId <= 0 || $adminId <= 0) {
            return [
                'success' => false,
                'error'   => 'admin_assign_err_invalid_input',
            ];
        }

        $cleanDate = !empty($approvedExecutionDate) ? trim($approvedExecutionDate) : null;
        if ($cleanDate !== null) {
            if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $cleanDate)) {
                return ['success' => false, 'error' => 'admin_assign_err_invalid_date'];
            }
            [$y, $m, $d] = explode('-', $cleanDate);
            if (!checkdate((int)$m, (int)$d, (int)$y)) {
                return ['success' => false, 'error' => 'admin_assign_err_invalid_date'];
            }
        }

        $pdo = $this->repository->getConnection();
        $pdo->beginTransaction();

        try {
            // 1. Concurrency Lock: Lock Request Row
            $stmtReq = $pdo->prepare('
                SELECT `id`, `request_number`, `requester_id`, `current_status` 
                FROM `umrah_requests` 
                WHERE `id` = :id 
                FOR UPDATE
            ');
            $stmtReq->execute([':id' => $requestId]);
            $request = $stmtReq->fetch(PDO::FETCH_ASSOC);

            if (!$request) {
                $pdo->rollBack();
                return [
                    'success' => false,
                    'error'   => 'admin_err_req_not_found',
                ];
            }

            // 2. Request Eligibility Check: Must be 'approved'
            if ($request['current_status'] !== 'approved') {
                $pdo->rollBack();
                return [
                    'success' => false,
                    'error'   => 'admin_assign_err_req_not_eligible',
                ];
            }

            // 2b. Formal Escrow Payment Gate: Must have confirmed payment held in escrow
            $stmtPay = $pdo->prepare('
                SELECT `id`, `payment_status` 
                FROM `payments` 
                WHERE `request_id` = :req_id 
                FOR UPDATE
            ');
            $stmtPay->execute([':req_id' => $requestId]);
            $paymentRow = $stmtPay->fetch(PDO::FETCH_ASSOC);

            if (!$paymentRow || $paymentRow['payment_status'] !== 'paid_held_in_escrow') {
                $pdo->rollBack();
                return [
                    'success' => false,
                    'error'   => 'admin_assign_err_payment_escrow_required',
                ];
            }

            // 3. No Duplicate Active Assignment Guard
            $stmtActive = $pdo->prepare('
                SELECT `id` 
                FROM `request_assignments` 
                WHERE `request_id` = :req_id 
                  AND `assignment_status` IN ("assigned", "accepted", "in_progress") 
                FOR UPDATE
            ');
            $stmtActive->execute([':req_id' => $requestId]);
            if ($stmtActive->fetch()) {
                $pdo->rollBack();
                return [
                    'success' => false,
                    'error'   => 'admin_assign_err_already_has_active',
                ];
            }

            // 4. Performer Eligibility Check:
            // Must have active user account, approved application status, and performer role
            $stmtPerf = $pdo->prepare('
                SELECT u.`id`, u.`full_name`, u.`account_status`, pp.`application_status`
                FROM `users` u
                JOIN `performer_profiles` pp ON pp.`user_id` = u.`id`
                WHERE u.`id` = :perf_id
                  AND u.`account_status` = "active"
                  AND pp.`application_status` = "approved"
                  AND EXISTS (
                      SELECT 1 
                      FROM `user_roles` ur 
                      JOIN `roles` r ON ur.`role_id` = r.`id` 
                      WHERE ur.`user_id` = u.`id` 
                        AND r.`role_name` = "performer"
                  )
            ');
            $stmtPerf->execute([':perf_id' => $performerId]);
            $performer = $stmtPerf->fetch(PDO::FETCH_ASSOC);

            if (!$performer) {
                $pdo->rollBack();
                return [
                    'success' => false,
                    'error'   => 'admin_assign_err_performer_not_eligible',
                ];
            }

            // 5. Insert New Assignment Row
            $assignmentId = $this->repository->insertAssignment($requestId, $performerId, $adminId, 'assigned', $cleanDate);
            if ($assignmentId <= 0) {
                $pdo->rollBack();
                return [
                    'success' => false,
                    'error'   => 'admin_assign_err_creation_failed',
                ];
            }

            // 6. Synchronize Request Status: approved -> performer_assigned
            $updatedReq = $this->repository->updateRequestStatus($requestId, 'performer_assigned');
            if (!$updatedReq) {
                $pdo->rollBack();
                return [
                    'success' => false,
                    'error'   => 'admin_assign_err_request_update_failed',
                ];
            }

            // 7. Insert Request Status History
            $reasonNote = !empty($notes) ? trim($notes) : 'تم إسناد الطلب إلى المؤدي المعتمد عبر لوحة الإدارة';
            $histOk = $this->repository->insertStatusHistory(
                $requestId,
                'approved',
                'performer_assigned',
                $adminId,
                $reasonNote
            );
            if (!$histOk) {
                $pdo->rollBack();
                return [
                    'success' => false,
                    'error'   => 'admin_err_status_history_failed',
                ];
            }

            // 8. Insert Audit Log Record
            $auditOk = $this->repository->insertAudit(
                $adminId,
                'admin_create_assignment',
                'request_assignments',
                $assignmentId,
                [
                    'request_id'     => $requestId,
                    'request_number' => $request['request_number'],
                    'performer_id'   => $performerId,
                    'performer_name' => $performer['full_name'],
                    'notes'          => $notes ? mb_substr(trim($notes), 0, 500) : null,
                ]
            );
            if (!$auditOk) {
                $pdo->rollBack();
                return [
                    'success' => false,
                    'error'   => 'admin_err_audit_failed',
                ];
            }

            // 9. Dispatch authoritative in-app notifications inside transaction
            $userNotifService = new UserNotificationService();
            // A. Notify newly assigned Performer
            $userNotifService->notifyNewAssignmentToPerformer($performerId, $requestId, $request['request_number'], $pdo);
            // B. Notify owning Requester
            if (!empty($request['requester_id'])) {
                $userNotifService->notifyPerformerAssignedToRequester((int)$request['requester_id'], $requestId, $request['request_number'], $pdo);
            }
            // C. Notify all active administrators of assignment creation
            $userNotifService->notifyAdminsNewAssignment(
                $assignmentId,
                $requestId,
                $request['request_number'],
                $performer['full_name'] ?? '',
                $pdo
            );

            $pdo->commit();

            return [
                'success'       => true,
                'assignment_id' => $assignmentId,
            ];
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            error_log('[INABA Admin Assignment Error] ' . $e->getMessage());
            return [
                'success' => false,
                'error'   => 'admin_assign_err_transaction_failed',
            ];
        }
    }

    /**
     * Execute atomic safe reassignment:
     * - Preserves historical assignment row (sets status = 'reassigned' with reassignment_reason).
     * - Inserts new assignment row with status 'assigned'.
     * - Strictly blocks reassignment if assignment is 'in_progress' (Safe Conservative Rule).
     * - Verifies request state is not terminal.
     * - Verifies new performer eligibility.
     * - Writes status history and audit log.
     *
     * @param int $assignmentId
     * @param int $newPerformerId
     * @param int $adminId
     * @param string $reason
     * @return array ['success' => bool, 'error' => ?string, 'assignment_id' => ?int]
     */
    public function reassignAssignment(int $assignmentId, int $newPerformerId, int $adminId, string $reason): array
    {
        $cleanReason = trim($reason);
        if (mb_strlen($cleanReason) < 5) {
            return [
                'success' => false,
                'error'   => 'admin_assign_err_reason_required',
            ];
        }

        if ($assignmentId <= 0 || $newPerformerId <= 0 || $adminId <= 0) {
            return [
                'success' => false,
                'error'   => 'admin_assign_err_invalid_input',
            ];
        }

        $pdo = $this->repository->getConnection();
        $pdo->beginTransaction();

        try {
            // 1. Concurrency Lock: Lock Old Assignment Row
            $stmtOld = $pdo->prepare('
                SELECT `id`, `request_id`, `performer_id`, `assignment_status` 
                FROM `request_assignments` 
                WHERE `id` = :id 
                FOR UPDATE
            ');
            $stmtOld->execute([':id' => $assignmentId]);
            $oldAssignment = $stmtOld->fetch(PDO::FETCH_ASSOC);

            if (!$oldAssignment) {
                $pdo->rollBack();
                return [
                    'success' => false,
                    'error'   => 'admin_assign_err_not_found',
                ];
            }

            $currentAssignStatus = $oldAssignment['assignment_status'];
            $requestId = (int)$oldAssignment['request_id'];
            $oldPerformerId = (int)$oldAssignment['performer_id'];

            // 2. Safe Conservative Rule: strictly BLOCK reassignment if assignment is 'in_progress'
            if ($currentAssignStatus === 'in_progress') {
                $pdo->rollBack();
                return [
                    'success' => false,
                    'error'   => 'admin_assign_err_in_progress_blocked',
                ];
            }

            // 3. Allowed Reassignment Statuses: 'assigned', 'accepted', 'declined'
            $allowedReassignStatuses = ['assigned', 'accepted', 'declined'];
            if (!in_array($currentAssignStatus, $allowedReassignStatuses, true)) {
                $pdo->rollBack();
                return [
                    'success' => false,
                    'error'   => 'admin_assign_err_invalid_reassign_status',
                ];
            }

            // 4. Concurrency Lock: Lock Request Row
            $stmtReq = $pdo->prepare('
                SELECT `id`, `request_number`, `requester_id`, `current_status` 
                FROM `umrah_requests` 
                WHERE `id` = :id 
                FOR UPDATE
            ');
            $stmtReq->execute([':id' => $requestId]);
            $request = $stmtReq->fetch(PDO::FETCH_ASSOC);

            if (!$request) {
                $pdo->rollBack();
                return [
                    'success' => false,
                    'error'   => 'admin_err_req_not_found',
                ];
            }

            // 5. Ensure Request is not terminal
            $terminalStatuses = ['cancelled', 'rejected', 'completed'];
            if (in_array($request['current_status'], $terminalStatuses, true)) {
                $pdo->rollBack();
                return [
                    'success' => false,
                    'error'   => 'admin_assign_err_req_terminal',
                ];
            }

            // 5b. Strict Financial Gate: Confirm Paid Held in Escrow Payment Exists (Zero Bypass)
            $stmtPay = $pdo->prepare('
                SELECT `id`, `payment_status` 
                FROM `payments` 
                WHERE `request_id` = :req_id 
                FOR UPDATE
            ');
            $stmtPay->execute([':req_id' => $requestId]);
            $paymentRow = $stmtPay->fetch(PDO::FETCH_ASSOC);

            if (!$paymentRow || $paymentRow['payment_status'] !== 'paid_held_in_escrow') {
                $pdo->rollBack();
                return [
                    'success' => false,
                    'error'   => 'admin_assign_err_payment_escrow_required',
                ];
            }

            // 6. Ensure New Performer is not identical to Old Performer
            if ($newPerformerId === $oldPerformerId) {
                $pdo->rollBack();
                return [
                    'success' => false,
                    'error'   => 'admin_assign_err_same_performer',
                ];
            }

            // 7. Verify New Performer Eligibility
            $stmtPerf = $pdo->prepare('
                SELECT u.`id`, u.`full_name`, u.`account_status`, pp.`application_status`
                FROM `users` u
                JOIN `performer_profiles` pp ON pp.`user_id` = u.`id`
                WHERE u.`id` = :perf_id
                  AND u.`account_status` = "active"
                  AND pp.`application_status` = "approved"
                  AND EXISTS (
                      SELECT 1 
                      FROM `user_roles` ur 
                      JOIN `roles` r ON ur.`role_id` = r.`id` 
                      WHERE ur.`user_id` = u.`id` 
                        AND r.`role_name` = "performer"
                  )
            ');
            $stmtPerf->execute([':perf_id' => $newPerformerId]);
            $newPerformer = $stmtPerf->fetch(PDO::FETCH_ASSOC);

            if (!$newPerformer) {
                $pdo->rollBack();
                return [
                    'success' => false,
                    'error'   => 'admin_assign_err_performer_not_eligible',
                ];
            }

            // 8. Update Old Assignment: Preserve Immutable History
            // If old status is 'declined', preserve old row as 'declined' (do NOT mutate to 'reassigned').
            // If old status is 'assigned' or 'accepted', mark old row as 'reassigned' and record reassignment_reason.
            if ($currentAssignStatus !== 'declined') {
                $oldUpdated = $this->repository->updateAssignmentStatus($assignmentId, 'reassigned', $cleanReason);
                if (!$oldUpdated) {
                    $pdo->rollBack();
                    return [
                        'success' => false,
                        'error'   => 'admin_assign_err_reassign_update_failed',
                    ];
                }
            }

            // 9. Insert New Assignment Row
            $newAssignmentId = $this->repository->insertAssignment($requestId, $newPerformerId, $adminId, 'assigned');
            if ($newAssignmentId <= 0) {
                $pdo->rollBack();
                return [
                    'success' => false,
                    'error'   => 'admin_assign_err_creation_failed',
                ];
            }

            // 10. Synchronize Request Status ONLY if actual status transition is required
            // If request is already 'performer_assigned', do NOT write a no-op status history row
            if ($request['current_status'] !== 'performer_assigned') {
                $this->repository->updateRequestStatus($requestId, 'performer_assigned');
                $this->repository->insertStatusHistory(
                    $requestId,
                    $request['current_status'],
                    'performer_assigned',
                    $adminId,
                    'إعادة إسناد الطلب لمؤدٍ جديد: ' . $cleanReason
                );
            }

            // 11. Insert Audit Log Record
            $auditOk = $this->repository->insertAudit(
                $adminId,
                'admin_reassign_request',
                'request_assignments',
                $newAssignmentId,
                [
                    'request_id'            => $requestId,
                    'request_number'        => $request['request_number'],
                    'old_assignment_id'     => $assignmentId,
                    'old_assignment_status' => $currentAssignStatus,
                    'old_performer_id'      => $oldPerformerId,
                    'new_performer_id'      => $newPerformerId,
                    'new_performer_name'    => $newPerformer['full_name'],
                    'reassignment_reason'   => mb_substr($cleanReason, 0, 500),
                ]
            );
            if (!$auditOk) {
                $pdo->rollBack();
                return [
                    'success' => false,
                    'error'   => 'admin_err_audit_failed',
                ];
            }

            // 12. Dispatch authoritative in-app notifications inside transaction
            $userNotifService = new UserNotificationService();
            // A. Notify newly assigned Performer
            $userNotifService->notifyNewAssignmentToPerformer($newPerformerId, $requestId, $request['request_number'], $pdo);
            // B. Notify previous Performer that assignment was reassigned away
            if ($oldPerformerId > 0 && $oldPerformerId !== $newPerformerId) {
                $userNotifService->notifyAssignmentReassigned($oldPerformerId, $requestId, $request['request_number'], $pdo);
            }
            // C. Notify all active administrators of reassignment
            $userNotifService->notifyAdminsNewAssignment(
                $newAssignmentId,
                $requestId,
                $request['request_number'],
                $newPerformer['full_name'] ?? '',
                $pdo
            );

            $pdo->commit();

            return [
                'success'       => true,
                'assignment_id' => $newAssignmentId,
            ];
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            error_log('[INABA Admin Reassignment Error] ' . $e->getMessage());
            return [
                'success' => false,
                'error'   => 'admin_assign_err_transaction_failed',
            ];
        }
    }

    /**
     * Admin action: Confirm or update the approved Umrah execution date for an assignment.
     *
     * @param int $assignmentId
     * @param string $date YYYY-MM-DD
     * @param int $adminId
     * @return array ['success' => bool, 'error' => ?string]
     */
    public function confirmExecutionDate(int $assignmentId, string $date, int $adminId): array
    {
        $cleanDate = trim($date);
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $cleanDate)) {
            return ['success' => false, 'error' => 'admin_assign_err_invalid_date'];
        }

        [$y, $m, $d] = explode('-', $cleanDate);
        if (!checkdate((int)$m, (int)$d, (int)$y)) {
            return ['success' => false, 'error' => 'admin_assign_err_invalid_date'];
        }

        if ($assignmentId <= 0 || $adminId <= 0) {
            return ['success' => false, 'error' => 'admin_assign_err_invalid_input'];
        }

        $pdo = $this->repository->getConnection();
        $pdo->beginTransaction();

        try {
            $stmt = $pdo->prepare('
                SELECT ra.`id`, ra.`request_id`, ra.`performer_id`, ra.`assignment_status`, ur.`request_number`
                FROM `request_assignments` ra
                JOIN `umrah_requests` ur ON ra.`request_id` = ur.`id`
                WHERE ra.`id` = :id
                FOR UPDATE
            ');
            $stmt->execute([':id' => $assignmentId]);
            $asg = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$asg) {
                $pdo->rollBack();
                return ['success' => false, 'error' => 'admin_assign_err_not_found'];
            }

            if (in_array($asg['assignment_status'], ['cancelled', 'reassigned', 'completed'], true)) {
                $pdo->rollBack();
                return ['success' => false, 'error' => 'admin_assign_err_terminal_status'];
            }

            if (!AdminAssignmentRepository::supportsApprovedExecutionDate()) {
                $pdo->rollBack();
                return ['success' => false, 'error' => 'admin_assign_err_schema_not_migrated'];
            }

            $upd = $this->repository->updateApprovedExecutionDate($assignmentId, $cleanDate);
            if (!$upd) {
                $pdo->rollBack();
                return ['success' => false, 'error' => 'admin_assign_err_update_failed'];
            }

            $this->repository->insertAudit(
                $adminId,
                'admin_confirm_execution_date',
                'request_assignments',
                $assignmentId,
                [
                    'request_id'     => (int)$asg['request_id'],
                    'request_number' => $asg['request_number'],
                    'performer_id'   => (int)$asg['performer_id'],
                    'approved_date'  => $cleanDate,
                ]
            );

            $pdo->commit();
            return ['success' => true, 'error' => null];
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            error_log('[INABA Admin Confirm Execution Date Error] ' . $e->getMessage());
            return ['success' => false, 'error' => 'admin_assign_err_transaction_failed'];
        }
    }
}
