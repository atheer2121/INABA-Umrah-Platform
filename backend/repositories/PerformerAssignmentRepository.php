<?php
/**
 * INABA (إنابة) — Performer Assignment Repository
 * Phase P2: My Assignments & Ritual Execution Repository Layer
 * Strictly scoped queries and atomic state machines for authenticated performers.
 */

class PerformerAssignmentRepository
{
    protected PDO $pdo;

    public function __construct(?PDO $pdo = null)
    {
        $this->pdo = $pdo ?? Database::getConnection();
    }

    /**
     * Get underlying PDO connection.
     *
     * @return PDO
     */
    public function getConnection(): PDO
    {
        return $this->pdo;
    }

    /**
     * Check if request_assignments table has approved_execution_date column.
     *
     * @return bool
     */
    public static function supportsApprovedExecutionDate(): bool
    {
        static $supported = null;
        if ($supported !== null) {
            return $supported;
        }
        try {
            $pdo = Database::getConnection();
            $stmt = $pdo->query("SHOW COLUMNS FROM `request_assignments` LIKE 'approved_execution_date'");
            $supported = ($stmt->fetch() !== false);
        } catch (Throwable $e) {
            $supported = false;
        }
        return $supported;
    }

    /**
     * Retrieve paginated and filtered assignments for authenticated performer.
     *
     * @param int $performerId
     * @param array $filters
     * @param int $page
     * @param int $perPage
     * @return array
     */
    public function getPaginatedAssignments(int $performerId, array $filters, int $page = 1, int $perPage = 10): array
    {
        $page = max(1, $page);
        $perPage = max(1, min(100, $perPage));
        $offset = ($page - 1) * $perPage;

        $where = ['ra.`performer_id` = :performer_id'];
        $params = [':performer_id' => $performerId];

        // 1. Search Query: Request number or Beneficiary name
        if (!empty($filters['q'])) {
            $searchTerm = '%' . trim($filters['q']) . '%';
            $where[] = '(ur.`request_number` LIKE :q OR b.`full_name` LIKE :q_b)';
            $params[':q'] = $searchTerm;
            $params[':q_b'] = $searchTerm;
        }

        // 2. Assignment Status Filter
        if (!empty($filters['assignment_status'])) {
            $where[] = 'ra.`assignment_status` = :assignment_status';
            $params[':assignment_status'] = $filters['assignment_status'];
        }

        // 3. Request Current Status Filter
        if (!empty($filters['request_status'])) {
            $where[] = 'ur.`current_status` = :request_status';
            $params[':request_status'] = $filters['request_status'];
        }

        // 4. Date Filter on assigned_at
        if (!empty($filters['date']) && $filters['date'] !== 'all') {
            if ($filters['date'] === 'today') {
                $where[] = 'ra.`assigned_at` >= CURDATE()';
            } elseif ($filters['date'] === 'last_7_days') {
                $where[] = 'ra.`assigned_at` >= DATE_SUB(NOW(), INTERVAL 7 DAY)';
            } elseif ($filters['date'] === 'last_30_days') {
                $where[] = 'ra.`assigned_at` >= DATE_SUB(NOW(), INTERVAL 30 DAY)';
            }
        }

        $whereClause = implode(' AND ', $where);

        // Sorting Order
        $sortOrder = ($filters['sort'] ?? 'newest') === 'oldest' ? 'ra.`id` ASC' : 'ra.`id` DESC';

        // Total count
        $countSql = "
            SELECT COUNT(*)
            FROM `request_assignments` ra
            JOIN `umrah_requests` ur ON ra.`request_id` = ur.`id`
            JOIN `beneficiaries` b ON ur.`beneficiary_id` = b.`id`
            WHERE {$whereClause}
        ";
        $countStmt = $this->pdo->prepare($countSql);
        foreach ($params as $k => $v) {
            $countStmt->bindValue($k, $v);
        }
        $countStmt->execute();
        $total = (int)$countStmt->fetchColumn();

        // Paginated items
        $appDateCol = self::supportsApprovedExecutionDate() ? "ra.`approved_execution_date`," : "NULL AS `approved_execution_date`,";
        $prefDateCol = RequestRepository::supportsPreferredDate() ? "ur.`preferred_date`," : "NULL AS `preferred_date`,";
        $sql = "
            SELECT 
                ra.`id` AS assignment_id,
                ra.`request_id`,
                ra.`performer_id`,
                ra.`assignment_status`,
                ra.`reassignment_reason`,
                ra.`assigned_at`,
                ra.`responded_at`,
                ra.`completed_at`,
                {$appDateCol}
                ur.`request_number`,
                ur.`current_status` AS request_status,
                ur.`preferred_period`,
                {$prefDateCol}
                b.`full_name` AS beneficiary_name,
                b.`condition_type` AS beneficiary_condition,
                b.`country` AS beneficiary_country,
                b.`city` AS beneficiary_city
            FROM `request_assignments` ra
            JOIN `umrah_requests` ur ON ra.`request_id` = ur.`id`
            JOIN `beneficiaries` b ON ur.`beneficiary_id` = b.`id`
            WHERE {$whereClause}
            ORDER BY {$sortOrder}
            LIMIT :limit OFFSET :offset
        ";

        $stmt = $this->pdo->prepare($sql);
        foreach ($params as $k => $v) {
            $stmt->bindValue($k, $v);
        }
        $stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();

        $items = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
        $totalPages = $total > 0 ? (int)ceil($total / $perPage) : 1;

        return [
            'items'       => $items,
            'total'       => $total,
            'page'        => $page,
            'per_page'    => $perPage,
            'total_pages' => $totalPages,
        ];
    }

    /**
     * Retrieve single assignment complete details scoped to performer.
     *
     * @param int $assignmentId
     * @param int $performerId
     * @return array|null
     */
    public function getAssignmentDetails(int $assignmentId, int $performerId): ?array
    {
        $dateCol = RequestRepository::supportsPreferredDate() ? "ur.`preferred_date`," : "NULL AS `preferred_date`,";
        $appDateCol = self::supportsApprovedExecutionDate() ? "ra.`approved_execution_date`," : "NULL AS `approved_execution_date`,";
        $stmt = $this->pdo->prepare('
            SELECT 
                ra.`id` AS assignment_id,
                ra.`request_id`,
                ra.`performer_id`,
                ra.`assignment_status`,
                ra.`reassignment_reason`,
                ra.`assigned_at`,
                ra.`responded_at`,
                ra.`completed_at`,
                ' . $appDateCol . '
                ur.`request_number`,
                ur.`current_status` AS request_status,
                ur.`created_at` AS request_created_at,
                ur.`preferred_period`,
                ' . $dateCol . '
                ur.`proxy_reason`,
                ur.`special_supplications`,
                ur.`relationship_to_beneficiary`,
                b.`id` AS beneficiary_id,
                b.`full_name` AS beneficiary_name,
                b.`condition_type` AS beneficiary_condition,
                b.`country` AS beneficiary_country,
                b.`city` AS beneficiary_city,
                u_req.`id` AS requester_id,
                u_req.`full_name` AS requester_name,
                u_req.`phone_number` AS requester_phone
            FROM `request_assignments` ra
            JOIN `umrah_requests` ur ON ra.`request_id` = ur.`id`
            JOIN `beneficiaries` b ON ur.`beneficiary_id` = b.`id`
            JOIN `users` u_req ON ur.`requester_id` = u_req.`id`
            WHERE ra.`id` = :aid AND ra.`performer_id` = :pid
            LIMIT 1
        ');
        $stmt->execute([':aid' => $assignmentId, ':pid' => $performerId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return $row ?: null;
    }

    /**
     * Resolve the authorized assignment ID for a given request and performer.
     * Prioritizes in-progress and active assignments over historic ones.
     *
     * @param int $requestId
     * @param int $performerId
     * @return int|null
     */
    public function findAssignmentIdByRequestId(int $requestId, int $performerId): ?int
    {
        if ($requestId <= 0 || $performerId <= 0) {
            return null;
        }

        $stmt = $this->pdo->prepare('
            SELECT `id` 
            FROM `request_assignments` 
            WHERE `request_id` = :req_id 
              AND `performer_id` = :pid 
            ORDER BY 
                CASE 
                    WHEN `assignment_status` = "in_progress" THEN 1
                    WHEN `assignment_status` = "accepted" THEN 2
                    WHEN `assignment_status` = "assigned" THEN 3
                    WHEN `assignment_status` = "completed" THEN 4
                    WHEN `assignment_status` = "reassigned" THEN 5
                    ELSE 6 
                END ASC,
                `id` DESC 
            LIMIT 1
        ');
        $stmt->execute([':req_id' => $requestId, ':pid' => $performerId]);
        $val = $stmt->fetchColumn();

        return $val ? (int)$val : null;
    }

    /**
     * Retrieve ritual execution steps progress for an assignment.
     *
     * @param int $requestId
     * @param int $assignmentId
     * @return array
     */
    public function getStepProgress(int $requestId, int $assignmentId): array
    {
        $stmt = $this->pdo->prepare('
            SELECT 
                rsp.`id`,
                rsp.`request_id`,
                rsp.`assignment_id`,
                COALESCE(rsp.`step_id`, us.`id`) AS step_id,
                us.`id` AS umrah_step_id,
                rsp.`step_status`,
                rsp.`started_at`,
                rsp.`completed_at`,
                rsp.`performer_notes`,
                rsp.`supervisor_verified_at`,
                us.`step_order`,
                us.`step_name_ar`,
                us.`step_name_en`,
                us.`description` AS step_description
            FROM `umrah_steps` us
            LEFT JOIN `request_step_progress` rsp ON rsp.`step_id` = us.`id` 
                AND rsp.`request_id` = :req_id
            ORDER BY us.`step_order` ASC
        ');
        $stmt->execute([':req_id' => $requestId]);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

        foreach ($rows as &$r) {
            $progId = (int)($r['id'] ?? 0);
            $r['evidences'] = $progId > 0 ? $this->getStepEvidences($progId) : [];
        }
        unset($r);

        return $rows;
    }

    /**
     * Retrieve evidences for a specific step progress row.
     *
     * @param int $stepProgressId
     * @return array
     */
    public function getStepEvidences(int $stepProgressId): array
    {
        $stmt = $this->pdo->prepare('
            SELECT 
                `id`,
                `step_progress_id`,
                `file_type`,
                `file_path`,
                `caption`,
                `captured_at`,
                `uploaded_at`,
                `verification_status`,
                `rejection_notes`,
                `verified_at`
            FROM `step_evidences`
            WHERE `step_progress_id` = :pid
            ORDER BY `id` ASC
        ');
        $stmt->execute([':pid' => $stepProgressId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

    /**
     * Accept newly assigned task for authenticated performer.
     *
     * @param int $assignmentId
     * @param int $performerId
     * @return array ['success' => bool, 'error' => ?string]
     */
    public function acceptAssignment(int $assignmentId, int $performerId): array
    {
        try {
            $this->pdo->beginTransaction();

            // Lock assignment row
            $stmt = $this->pdo->prepare('
                SELECT `id`, `request_id`, `performer_id`, `assignment_status` 
                FROM `request_assignments` 
                WHERE `id` = :aid 
                FOR UPDATE
            ');
            $stmt->execute([':aid' => $assignmentId]);
            $asg = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$asg || (int)$asg['performer_id'] !== $performerId) {
                $this->pdo->rollBack();
                return ['success' => false, 'error' => 'perf_err_not_owned'];
            }

            if ($asg['assignment_status'] !== 'assigned') {
                $this->pdo->rollBack();
                return ['success' => false, 'error' => 'perf_err_already_responded'];
            }

            // Verify performer role
            $roleCheck = $this->pdo->prepare('
                SELECT 1 FROM `user_roles` ur 
                JOIN `roles` r ON ur.`role_id` = r.`id` 
                WHERE ur.`user_id` = :uid AND r.`role_name` = "performer"
                LIMIT 1
            ');
            $roleCheck->execute([':uid' => $performerId]);
            if (!$roleCheck->fetchColumn()) {
                $this->pdo->rollBack();
                return ['success' => false, 'error' => 'perf_err_invalid_role'];
            }

            // Update assignment status
            $upd = $this->pdo->prepare('
                UPDATE `request_assignments`
                SET `assignment_status` = "accepted",
                    `responded_at` = NOW()
                WHERE `id` = :aid
            ');
            $upd->execute([':aid' => $assignmentId]);

            // Insert audit log
            $this->insertAudit(
                $performerId,
                'performer_accept_assignment',
                'assignment',
                $assignmentId,
                ['assignment_id' => $assignmentId, 'request_id' => (int)$asg['request_id']]
            );

            // Dispatch notification to admins
            try {
                $stmtReqInfo = $this->pdo->prepare('
                    SELECT ur.`request_number`, u.`full_name` AS `performer_name`
                    FROM `umrah_requests` ur
                    CROSS JOIN `users` u
                    WHERE ur.`id` = :rid AND u.`id` = :uid
                    LIMIT 1
                ');
                $stmtReqInfo->execute([':rid' => (int)$asg['request_id'], ':uid' => $performerId]);
                $reqInfo = $stmtReqInfo->fetch(PDO::FETCH_ASSOC);
                $reqNum = (string)($reqInfo['request_number'] ?? '');
                $performerName = (string)($reqInfo['performer_name'] ?? '');

                $userNotifService = new UserNotificationService();
                $userNotifService->notifyAdminsAssignmentResponse(
                    $assignmentId,
                    (int)$asg['request_id'],
                    $reqNum,
                    $performerName,
                    'accepted',
                    $this->pdo
                );
            } catch (\Throwable $notifEx) {
                error_log('[INABA Performer Accept Notif Warning] ' . $notifEx->getMessage());
            }

            $this->pdo->commit();
            return ['success' => true, 'error' => null];

        } catch (\Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            error_log('[INABA Performer Accept Error] ' . $e->getMessage());
            return ['success' => false, 'error' => 'perf_err_action_failed'];
        }
    }

    /**
     * Decline newly assigned task for authenticated performer.
     *
     * @param int $assignmentId
     * @param int $performerId
     * @return array ['success' => bool, 'error' => ?string]
     */
    public function declineAssignment(int $assignmentId, int $performerId): array
    {
        try {
            $this->pdo->beginTransaction();

            // Lock assignment row
            $stmt = $this->pdo->prepare('
                SELECT `id`, `request_id`, `performer_id`, `assignment_status` 
                FROM `request_assignments` 
                WHERE `id` = :aid 
                FOR UPDATE
            ');
            $stmt->execute([':aid' => $assignmentId]);
            $asg = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$asg || (int)$asg['performer_id'] !== $performerId) {
                $this->pdo->rollBack();
                return ['success' => false, 'error' => 'perf_err_not_owned'];
            }

            if ($asg['assignment_status'] !== 'assigned') {
                $this->pdo->rollBack();
                return ['success' => false, 'error' => 'perf_err_already_responded'];
            }

            $requestId = (int)$asg['request_id'];

            // Update assignment status to declined
            $upd = $this->pdo->prepare('
                UPDATE `request_assignments`
                SET `assignment_status` = "declined",
                    `responded_at` = NOW()
                WHERE `id` = :aid
            ');
            $upd->execute([':aid' => $assignmentId]);

            // Lock request and revert to approved
            $reqStmt = $this->pdo->prepare('
                SELECT `id`, `request_number`, `current_status` 
                FROM `umrah_requests` 
                WHERE `id` = :rid 
                FOR UPDATE
            ');
            $reqStmt->execute([':rid' => $requestId]);
            $req = $reqStmt->fetch(PDO::FETCH_ASSOC);

            $oldStatus = $req['current_status'] ?? 'performer_assigned';

            $updReq = $this->pdo->prepare('
                UPDATE `umrah_requests`
                SET `current_status` = "approved",
                    `updated_at` = NOW()
                WHERE `id` = :rid
            ');
            $updReq->execute([':rid' => $requestId]);

            // Append status history
            $this->insertStatusHistory($requestId, $oldStatus, 'approved', $performerId, 'اعتذار المؤدي عن قبول الإسناد');

            // Insert audit log
            $this->insertAudit(
                $performerId,
                'performer_decline_assignment',
                'assignment',
                $assignmentId,
                ['assignment_id' => $assignmentId, 'request_id' => $requestId]
            );

            // Dispatch notification to admins
            try {
                $stmtPerf = $this->pdo->prepare('SELECT `full_name` FROM `users` WHERE `id` = :uid LIMIT 1');
                $stmtPerf->execute([':uid' => $performerId]);
                $performerName = (string)$stmtPerf->fetchColumn();

                $userNotifService = new UserNotificationService();
                $userNotifService->notifyAdminsAssignmentResponse(
                    $assignmentId,
                    $requestId,
                    (string)($req['request_number'] ?? ''),
                    $performerName,
                    'declined',
                    $this->pdo
                );
            } catch (\Throwable $notifEx) {
                error_log('[INABA Performer Decline Notif Warning] ' . $notifEx->getMessage());
            }

            $this->pdo->commit();
            return ['success' => true, 'error' => null];

        } catch (\Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            error_log('[INABA Performer Decline Error] ' . $e->getMessage());
            return ['success' => false, 'error' => 'perf_err_action_failed'];
        }
    }

    /**
     * Start execution of accepted Umrah task.
     * Transitions assignment and request to in_progress and seeds ritual steps.
     *
     * @param int $assignmentId
     * @param int $performerId
     * @return array ['success' => bool, 'error' => ?string]
     */
    public function startExecution(int $assignmentId, int $performerId): array
    {
        try {
            $this->pdo->beginTransaction();

            // Lock assignment
            $appDateSelect = self::supportsApprovedExecutionDate() ? ", `approved_execution_date`" : ", NULL AS `approved_execution_date`";
            $stmt = $this->pdo->prepare("
                SELECT `id`, `request_id`, `performer_id`, `assignment_status` {$appDateSelect}
                FROM `request_assignments` 
                WHERE `id` = :aid 
                FOR UPDATE
            ");
            $stmt->execute([':aid' => $assignmentId]);
            $asg = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$asg || (int)$asg['performer_id'] !== $performerId) {
                $this->pdo->rollBack();
                return ['success' => false, 'error' => 'perf_err_not_owned'];
            }

            if ($asg['assignment_status'] !== 'accepted') {
                $this->pdo->rollBack();
                return ['success' => false, 'error' => 'perf_err_invalid_action'];
            }

            $requestId = (int)$asg['request_id'];

            // Lock request
            $prefDateSelect = RequestRepository::supportsPreferredDate() ? ", `preferred_date`" : ", NULL AS `preferred_date`";
            $reqStmt = $this->pdo->prepare("
                SELECT `id`, `request_number`, `current_status`, `requester_id` {$prefDateSelect}
                FROM `umrah_requests` 
                WHERE `id` = :rid 
                FOR UPDATE
            ");
            $reqStmt->execute([':rid' => $requestId]);
            $req = $reqStmt->fetch(PDO::FETCH_ASSOC);

            if (!$req) {
                $this->pdo->rollBack();
                return ['success' => false, 'error' => 'perf_err_request_not_found'];
            }

            // Timezone strict enforcement: Asia/Riyadh (Makkah time)
            try {
                $riyadhTz = new DateTimeZone('Asia/Riyadh');
                $todayRiyadh = (new DateTime('today', $riyadhTz))->format('Y-m-d');
            } catch (\Throwable $e) {
                $todayRiyadh = gmdate('Y-m-d');
            }

            $approvedDate = !empty($asg['approved_execution_date']) ? trim((string)$asg['approved_execution_date']) : null;
            $preferredDate = !empty($req['preferred_date']) ? trim((string)$req['preferred_date']) : null;

            if ($approvedDate !== null) {
                if ($todayRiyadh < $approvedDate) {
                    $this->pdo->rollBack();
                    return [
                        'success'       => false,
                        'error'         => 'perf_err_execution_date_not_reached',
                        'approved_date' => $approvedDate,
                        'today'         => $todayRiyadh,
                    ];
                }
            } else {
                if (self::supportsApprovedExecutionDate()) {
                    $this->pdo->rollBack();
                    return [
                        'success'        => false,
                        'error'          => 'perf_err_awaiting_admin_date_confirmation',
                        'preferred_date' => $preferredDate,
                    ];
                } else {
                    if ($preferredDate !== null && $todayRiyadh < $preferredDate) {
                        $this->pdo->rollBack();
                        return [
                            'success'       => false,
                            'error'         => 'perf_err_execution_date_not_reached',
                            'approved_date' => $preferredDate,
                            'today'         => $todayRiyadh,
                        ];
                    } elseif ($preferredDate === null) {
                        $this->pdo->rollBack();
                        return [
                            'success' => false,
                            'error'   => 'perf_err_awaiting_admin_date_confirmation',
                        ];
                    }
                }
            }

            // Update assignment to in_progress
            $updAsg = $this->pdo->prepare('
                UPDATE `request_assignments`
                SET `assignment_status` = "in_progress"
                WHERE `id` = :aid
            ');
            $updAsg->execute([':aid' => $assignmentId]);

            // Update request to in_progress
            $oldStatus = $req['current_status'];
            $updReq = $this->pdo->prepare('
                UPDATE `umrah_requests`
                SET `current_status` = "in_progress",
                    `updated_at` = NOW()
                WHERE `id` = :rid
            ');
            $updReq->execute([':rid' => $requestId]);

            // Record status history
            $this->insertStatusHistory($requestId, $oldStatus, 'in_progress', $performerId, 'بدء تنفيذ مناسك العمرة ميدانياً');

            // Idempotently seed step progress
            $this->initializeStepProgressInternal($requestId, $assignmentId, $performerId);

            // Insert audit log
            $this->insertAudit(
                $performerId,
                'performer_start_execution',
                'assignment',
                $assignmentId,
                ['assignment_id' => $assignmentId, 'request_id' => $requestId]
            );

            // Notify requester
            try {
                $notifService = new UserNotificationService();
                $notifService->notifyExecutionStarted((int)$req['requester_id'], $requestId, (string)$req['request_number'], $this->pdo);
            } catch (\Throwable $notifEx) {
                error_log('[INABA Execution Started Notification Warning] ' . $notifEx->getMessage());
            }

            $this->pdo->commit();
            return ['success' => true, 'error' => null];

        } catch (\Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            error_log('[INABA Performer Start Execution Error] ' . $e->getMessage());
            return ['success' => false, 'error' => 'perf_err_action_failed'];
        }
    }

    /**
     * Idempotently seeds 4 canonical ritual step progress rows.
     * Step 1 initialized to 'active', Steps 2-4 initialized to 'pending'.
     *
     * @param int $requestId
     * @param int $assignmentId
     * @param int $performerId
     * @return void
     */
    public function initializeStepProgressInternal(int $requestId, int $assignmentId, int $performerId): void
    {
        $steps = $this->pdo->query('SELECT `id`, `step_order` FROM `umrah_steps` ORDER BY `step_order` ASC')->fetchAll(PDO::FETCH_ASSOC);

        $checkStmt = $this->pdo->prepare('
            SELECT `id`, `assignment_id` FROM `request_step_progress` 
            WHERE `request_id` = :rid AND `step_id` = :sid
            LIMIT 1
        ');

        $updStmt = $this->pdo->prepare('
            UPDATE `request_step_progress`
            SET `assignment_id` = :aid
            WHERE `id` = :id
        ');

        $insStmt = $this->pdo->prepare('
            INSERT INTO `request_step_progress` (
                `request_id`,
                `assignment_id`,
                `step_id`,
                `step_status`,
                `started_at`,
                `created_at`
            ) VALUES (
                :rid,
                :aid,
                :sid,
                :step_status,
                :started_at,
                NOW()
            )
        ');

        foreach ($steps as $st) {
            $sid = (int)$st['id'];
            $order = (int)$st['step_order'];

            $checkStmt->execute([':rid' => $requestId, ':sid' => $sid]);
            $existing = $checkStmt->fetch(PDO::FETCH_ASSOC);
            if ($existing) {
                if ((int)$existing['assignment_id'] !== $assignmentId) {
                    $updStmt->execute([':aid' => $assignmentId, ':id' => (int)$existing['id']]);
                }
                continue;
            }

            $initStatus = ($order === 1) ? 'active' : 'pending';
            $startedAt  = ($order === 1) ? date('Y-m-d H:i:s') : null;

            $insStmt->execute([
                ':rid'         => $requestId,
                ':aid'         => $assignmentId,
                ':sid'         => $sid,
                ':step_status' => $initStatus,
                ':started_at'  => $startedAt,
            ]);
        }

        // Defensive: If step 1 exists but is pending, activate it so performer can begin execution immediately
        $this->pdo->prepare("
            UPDATE `request_step_progress` rsp
            JOIN `umrah_steps` us ON rsp.`step_id` = us.`id`
            SET rsp.`step_status` = 'active', rsp.`started_at` = COALESCE(rsp.`started_at`, NOW())
            WHERE (rsp.`assignment_id` = :aid OR rsp.`request_id` = :rid)
              AND us.`step_order` = 1
              AND rsp.`step_status` = 'pending'
        ")->execute([':aid' => $assignmentId, ':rid' => $requestId]);
    }

    /**
     * Start a pending ritual step. Enforces ritual sequence order.
     *
     * @param int $assignmentId
     * @param int $performerId
     * @param int $stepId
     * @return array ['success' => bool, 'error' => ?string]
     */
    public function startStep(int $assignmentId, int $performerId, int $stepId): array
    {
        try {
            $this->pdo->beginTransaction();

            // Lock assignment
            $asgStmt = $this->pdo->prepare('
                SELECT `id`, `request_id`, `performer_id`, `assignment_status` 
                FROM `request_assignments` 
                WHERE `id` = :aid 
                FOR UPDATE
            ');
            $asgStmt->execute([':aid' => $assignmentId]);
            $asg = $asgStmt->fetch(PDO::FETCH_ASSOC);

            if (!$asg || (int)$asg['performer_id'] !== $performerId) {
                $this->pdo->rollBack();
                return ['success' => false, 'error' => 'perf_err_not_owned'];
            }

            if ($asg['assignment_status'] !== 'in_progress') {
                $this->pdo->rollBack();
                return ['success' => false, 'error' => 'perf_err_invalid_action'];
            }

            // Retrieve target step order
            $stepStmt = $this->pdo->prepare('SELECT `id`, `step_order` FROM `umrah_steps` WHERE `id` = :sid');
            $stepStmt->execute([':sid' => $stepId]);
            $stepMeta = $stepStmt->fetch(PDO::FETCH_ASSOC);

            if (!$stepMeta) {
                $this->pdo->rollBack();
                return ['success' => false, 'error' => 'perf_err_step_not_found'];
            }

            $currentOrder = (int)$stepMeta['step_order'];

            // Enforce predecessor completed for step_order > 1
            if ($currentOrder > 1) {
                $predStmt = $this->pdo->prepare('
                    SELECT rsp.`step_status`
                    FROM `request_step_progress` rsp
                    JOIN `umrah_steps` us ON rsp.`step_id` = us.`id`
                    WHERE (rsp.`assignment_id` = :aid OR rsp.`request_id` = :rid) AND us.`step_order` = :pred_order
                    LIMIT 1
                ');
                $predStmt->execute([':aid' => $assignmentId, ':rid' => (int)$asg['request_id'], ':pred_order' => $currentOrder - 1]);
                $predStatus = $predStmt->fetchColumn();

                if ($predStatus !== 'completed') {
                    $this->pdo->rollBack();
                    return ['success' => false, 'error' => 'perf_err_sequence_violation'];
                }
            }

            // Lock step progress row
            $spStmt = $this->pdo->prepare('
                SELECT `id`, `step_status`
                FROM `request_step_progress`
                WHERE (`assignment_id` = :aid OR `request_id` = :rid) AND `step_id` = :sid
                FOR UPDATE
            ');
            $spStmt->execute([':aid' => $assignmentId, ':rid' => (int)$asg['request_id'], ':sid' => $stepId]);
            $sp = $spStmt->fetch(PDO::FETCH_ASSOC);

            if (!$sp) {
                $this->pdo->rollBack();
                return ['success' => false, 'error' => 'perf_err_step_not_found'];
            }

            if ($sp['step_status'] === 'active') {
                // Idempotent success
                $this->pdo->commit();
                return ['success' => true, 'error' => null];
            }

            if ($sp['step_status'] !== 'pending') {
                $this->pdo->rollBack();
                return ['success' => false, 'error' => 'perf_err_invalid_action'];
            }

            // Update to active
            $updSp = $this->pdo->prepare('
                UPDATE `request_step_progress`
                SET `step_status` = "active",
                    `started_at` = NOW()
                WHERE `id` = :pid
            ');
            $updSp->execute([':pid' => (int)$sp['id']]);

            // Audit log
            $this->insertAudit(
                $performerId,
                'performer_start_step',
                'step_progress',
                (int)$sp['id'],
                ['assignment_id' => $assignmentId, 'step_id' => $stepId, 'step_order' => $currentOrder]
            );

            $this->pdo->commit();
            return ['success' => true, 'error' => null];

        } catch (\Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            error_log('[INABA Performer Start Step Error] ' . $e->getMessage());
            return ['success' => false, 'error' => 'perf_err_action_failed'];
        }
    }

    /**
     * Complete an active ritual step with notes and auto-advance.
     *
     * @param int $assignmentId
     * @param int $performerId
     * @param int $stepId
     * @param string|null $notes
     * @return array ['success' => bool, 'error' => ?string]
     */
    public function completeStep(int $assignmentId, int $performerId, int $stepId, ?string $notes = null): array
    {
        try {
            $this->pdo->beginTransaction();

            // Lock assignment
            $asgStmt = $this->pdo->prepare('
                SELECT `id`, `request_id`, `performer_id`, `assignment_status` 
                FROM `request_assignments` 
                WHERE `id` = :aid 
                FOR UPDATE
            ');
            $asgStmt->execute([':aid' => $assignmentId]);
            $asg = $asgStmt->fetch(PDO::FETCH_ASSOC);

            if (!$asg || (int)$asg['performer_id'] !== $performerId) {
                $this->pdo->rollBack();
                return ['success' => false, 'error' => 'perf_err_not_owned'];
            }

            if ($asg['assignment_status'] !== 'in_progress') {
                $this->pdo->rollBack();
                return ['success' => false, 'error' => 'perf_err_invalid_action'];
            }

            // Lock current step progress row
            $spStmt = $this->pdo->prepare('
                SELECT rsp.`id`, rsp.`step_status`, us.`step_order`
                FROM `request_step_progress` rsp
                JOIN `umrah_steps` us ON rsp.`step_id` = us.`id`
                WHERE (rsp.`assignment_id` = :aid OR rsp.`request_id` = :rid) AND rsp.`step_id` = :sid
                FOR UPDATE
            ');
            $spStmt->execute([':aid' => $assignmentId, ':rid' => (int)$asg['request_id'], ':sid' => $stepId]);
            $sp = $spStmt->fetch(PDO::FETCH_ASSOC);

            if (!$sp) {
                $this->pdo->rollBack();
                return ['success' => false, 'error' => 'perf_err_step_not_found'];
            }

            if ($sp['step_status'] !== 'active') {
                $this->pdo->rollBack();
                return ['success' => false, 'error' => 'perf_err_step_not_active'];
            }

            $currentOrder = (int)$sp['step_order'];
            $stepProgressId = (int)$sp['id'];

            // Complete current step
            $updSp = $this->pdo->prepare('
                UPDATE `request_step_progress`
                SET `step_status` = "completed",
                    `completed_at` = NOW(),
                    `performer_notes` = :notes
                WHERE `id` = :pid
            ');
            $updSp->execute([
                ':notes' => $notes,
                ':pid'   => $stepProgressId,
            ]);

            // Auto-advance next step to active if next step is pending
            $nextStepStmt = $this->pdo->prepare('
                SELECT rsp.`id`
                FROM `request_step_progress` rsp
                JOIN `umrah_steps` us ON rsp.`step_id` = us.`id`
                WHERE (rsp.`assignment_id` = :aid OR rsp.`request_id` = :rid)
                  AND us.`step_order` = :next_order 
                  AND rsp.`step_status` = "pending"
                LIMIT 1
            ');
            $nextStepStmt->execute([
                ':aid'        => $assignmentId,
                ':rid'        => (int)$asg['request_id'],
                ':next_order' => $currentOrder + 1,
            ]);
            $nextProgressId = $nextStepStmt->fetchColumn();

            if ($nextProgressId) {
                $advStmt = $this->pdo->prepare('
                    UPDATE `request_step_progress`
                    SET `step_status` = "active",
                        `started_at` = NOW()
                    WHERE `id` = :nid
                ');
                $advStmt->execute([':nid' => (int)$nextProgressId]);
            }

            // Audit log
            $this->insertAudit(
                $performerId,
                'performer_complete_step',
                'step_progress',
                $stepProgressId,
                ['assignment_id' => $assignmentId, 'step_id' => $stepId, 'notes' => $notes]
            );

            $this->pdo->commit();
            return ['success' => true, 'error' => null];

        } catch (\Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            error_log('[INABA Performer Complete Step Error] ' . $e->getMessage());
            return ['success' => false, 'error' => 'perf_err_action_failed'];
        }
    }

    /**
     * Validate that assignment belongs to performer and step is in active state for evidence upload.
     *
     * @param int $assignmentId
     * @param int $performerId
     * @param int $stepId
     * @return array ['success' => bool, 'error' => ?string, 'step_progress_id' => ?int]
     */
    public function validateActiveStepForEvidence(int $assignmentId, int $performerId, int $stepId): array
    {
        $asgStmt = $this->pdo->prepare('
            SELECT `id`, `request_id`, `assignment_status` 
            FROM `request_assignments` 
            WHERE `id` = :aid AND `performer_id` = :pid
            LIMIT 1
        ');
        $asgStmt->execute([':aid' => $assignmentId, ':pid' => $performerId]);
        $asg = $asgStmt->fetch(PDO::FETCH_ASSOC);

        if (!$asg) {
            return ['success' => false, 'error' => 'perf_err_not_owned', 'step_progress_id' => null];
        }

        if ($asg['assignment_status'] !== 'in_progress') {
            return ['success' => false, 'error' => 'perf_err_invalid_action', 'step_progress_id' => null];
        }

        $spStmt = $this->pdo->prepare('
            SELECT `id`, `step_status`
            FROM `request_step_progress`
            WHERE (`assignment_id` = :aid OR `request_id` = :rid) AND `step_id` = :sid
            LIMIT 1
        ');
        $spStmt->execute([':aid' => $assignmentId, ':rid' => (int)$asg['request_id'], ':sid' => $stepId]);
        $sp = $spStmt->fetch(PDO::FETCH_ASSOC);

        if (!$sp) {
            return ['success' => false, 'error' => 'perf_err_step_not_found', 'step_progress_id' => null];
        }

        if ($sp['step_status'] !== 'active') {
            return ['success' => false, 'error' => 'perf_err_step_not_active', 'step_progress_id' => null];
        }

        return ['success' => true, 'error' => null, 'step_progress_id' => (int)$sp['id']];
    }

    /**
     * Upload and record evidence proof in step_evidences.
     *
     * @param int $assignmentId
     * @param int $performerId
     * @param int $stepId
     * @param string $relativePath
     * @param string $fileType
     * @param string|null $caption
     * @param string|null $capturedAt
     * @return array ['success' => bool, 'error' => ?string, 'evidence_id' => ?int]
     */
    public function uploadEvidence(
        int $assignmentId,
        int $performerId,
        int $stepId,
        string $relativePath,
        string $fileType,
        ?string $caption = null,
        ?string $capturedAt = null
    ): array {
        $validation = $this->validateActiveStepForEvidence($assignmentId, $performerId, $stepId);
        if (!$validation['success']) {
            return ['success' => false, 'error' => $validation['error'], 'evidence_id' => null];
        }

        $stepProgressId = (int)$validation['step_progress_id'];
        $effectiveCapturedAt = !empty($capturedAt) ? $capturedAt : date('Y-m-d H:i:s');

        try {
            $stmt = $this->pdo->prepare('
                INSERT INTO `step_evidences` (
                    `step_progress_id`,
                    `file_path`,
                    `file_type`,
                    `caption`,
                    `captured_at`,
                    `uploaded_at`,
                    `verification_status`
                ) VALUES (
                    :pid,
                    :file_path,
                    :file_type,
                    :caption,
                    :captured_at,
                    NOW(),
                    "pending"
                )
            ');

            $stmt->execute([
                ':pid'         => $stepProgressId,
                ':file_path'   => $relativePath,
                ':file_type'   => $fileType,
                ':caption'     => $caption,
                ':captured_at' => $effectiveCapturedAt,
            ]);

            $evidenceId = (int)$this->pdo->lastInsertId();

            // Insert audit log
            $this->insertAudit(
                $performerId,
                'performer_upload_step_evidence',
                'step_evidence',
                $evidenceId,
                [
                    'assignment_id'    => $assignmentId,
                    'step_id'          => $stepId,
                    'step_progress_id' => $stepProgressId,
                    'file_path'        => $relativePath,
                    'file_type'        => $fileType,
                ]
            );

            return ['success' => true, 'error' => null, 'evidence_id' => $evidenceId];

        } catch (\Throwable $e) {
            error_log('[INABA Upload Evidence DB Error] ' . $e->getMessage());
            return ['success' => false, 'error' => 'perf_err_action_failed', 'evidence_id' => null];
        }
    }

    /**
     * Atomically replace a rejected evidence file during documentation review under row lock.
     *
     * @param int $assignmentId
     * @param int $performerId
     * @param int $evidenceId
     * @param string $newRelativePath
     * @param string $fileType
     * @param string|null $caption
     * @param string|null $capturedAt
     * @return array ['success' => bool, 'error' => ?string, 'old_relative_path' => ?string]
     */
    public function replaceRejectedEvidence(
        int $assignmentId,
        int $performerId,
        int $evidenceId,
        string $newRelativePath,
        string $fileType,
        ?string $caption = null,
        ?string $capturedAt = null
    ): array {
        try {
            $this->pdo->beginTransaction();

            // Lock evidence row and verify performer ownership through assignment join
            $stmt = $this->pdo->prepare('
                SELECT 
                    se.`id`,
                    se.`file_path`,
                    se.`verification_status`,
                    rsp.`id` AS step_progress_id,
                    rsp.`assignment_id`,
                    ra.`id` AS active_assignment_id,
                    ra.`performer_id`
                FROM `step_evidences` se
                JOIN `request_step_progress` rsp ON se.`step_progress_id` = rsp.`id`
                JOIN `request_assignments` ra ON (rsp.`assignment_id` = ra.`id` OR rsp.`request_id` = ra.`request_id`)
                WHERE se.`id` = :eid AND ra.`id` = :aid AND ra.`performer_id` = :pid
                FOR UPDATE
            ');
            $stmt->execute([':eid' => $evidenceId, ':aid' => $assignmentId, ':pid' => $performerId]);
            $ev = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$ev) {
                $this->pdo->rollBack();
                return ['success' => false, 'error' => 'perf_err_not_owned', 'old_relative_path' => null];
            }

            if ($ev['verification_status'] !== 'rejected') {
                $this->pdo->rollBack();
                return ['success' => false, 'error' => 'perf_err_replacement_not_allowed', 'old_relative_path' => null];
            }

            $oldRelativePath = (string)$ev['file_path'];

            // Update evidence row resetting verification status to pending and clearing rejection notes
            $upd = $this->pdo->prepare('
                UPDATE `step_evidences`
                SET `file_path` = :new_path,
                    `file_type` = :file_type,
                    `caption` = COALESCE(:caption, `caption`),
                    `captured_at` = COALESCE(:captured_at, `captured_at`),
                    `uploaded_at` = NOW(),
                    `verification_status` = "pending",
                    `rejection_notes` = NULL,
                    `verified_at` = NULL,
                    `verified_by_user_id` = NULL
                WHERE `id` = :eid
            ');

            $upd->execute([
                ':new_path'     => $newRelativePath,
                ':file_type'    => $fileType,
                ':caption'      => $caption,
                ':captured_at'  => $capturedAt,
                ':eid'          => $evidenceId,
            ]);

            // Insert audit log
            $this->insertAudit(
                $performerId,
                'performer_replace_rejected_evidence',
                'step_evidence',
                $evidenceId,
                [
                    'assignment_id' => $assignmentId,
                    'evidence_id'   => $evidenceId,
                    'old_file_path' => $oldRelativePath,
                    'new_file_path' => $newRelativePath,
                ]
            );

            $this->pdo->commit();
            return ['success' => true, 'error' => null, 'old_relative_path' => $oldRelativePath];

        } catch (\Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            error_log('[INABA Replace Rejected Evidence DB Error] ' . $e->getMessage());
            return ['success' => false, 'error' => 'perf_err_action_failed', 'old_relative_path' => null];
        }
    }

    /**
     * Submit completed Umrah execution for supervisory documentation review.
     * Enforces that all mandatory ritual steps are completed and no unresolved rejected evidences exist.
     *
     * @param int $assignmentId
     * @param int $performerId
     * @return array ['success' => bool, 'error' => ?string]
     */
    public function submitExecutionForReview(int $assignmentId, int $performerId): array
    {
        try {
            $this->pdo->beginTransaction();

            // Lock assignment
            $asgStmt = $this->pdo->prepare('
                SELECT `id`, `request_id`, `performer_id`, `assignment_status` 
                FROM `request_assignments` 
                WHERE `id` = :aid 
                FOR UPDATE
            ');
            $asgStmt->execute([':aid' => $assignmentId]);
            $asg = $asgStmt->fetch(PDO::FETCH_ASSOC);

            if (!$asg || (int)$asg['performer_id'] !== $performerId) {
                $this->pdo->rollBack();
                return ['success' => false, 'error' => 'perf_err_not_owned'];
            }

            if ($asg['assignment_status'] !== 'in_progress') {
                $this->pdo->rollBack();
                return ['success' => false, 'error' => 'perf_err_invalid_action'];
            }

            $requestId = (int)$asg['request_id'];

            // Verify all ritual steps are completed
            $totalSteps = (int)$this->pdo->query('SELECT COUNT(*) FROM `umrah_steps`')->fetchColumn();
            $completedStepsStmt = $this->pdo->prepare('
                SELECT COUNT(*) 
                FROM `request_step_progress` 
                WHERE `assignment_id` = :aid AND `step_status` = "completed"
            ');
            $completedStepsStmt->execute([':aid' => $assignmentId]);
            $completedSteps = (int)$completedStepsStmt->fetchColumn();

            if ($totalSteps <= 0 || $completedSteps < $totalSteps) {
                $this->pdo->rollBack();
                return ['success' => false, 'error' => 'perf_err_steps_incomplete'];
            }

            // Verify no pending rejected evidences remain unresolved
            $rejectedEvStmt = $this->pdo->prepare('
                SELECT COUNT(*) 
                FROM `step_evidences` se
                JOIN `request_step_progress` rsp ON se.`step_progress_id` = rsp.`id`
                WHERE rsp.`assignment_id` = :aid AND se.`verification_status` = "rejected"
            ');
            $rejectedEvStmt->execute([':aid' => $assignmentId]);
            $rejectedCount = (int)$rejectedEvStmt->fetchColumn();

            if ($rejectedCount > 0) {
                $this->pdo->rollBack();
                return ['success' => false, 'error' => 'perf_err_rejected_evidence_exists'];
            }

            // Lock request
            $reqStmt = $this->pdo->prepare('
                SELECT `id`, `request_number`, `current_status`, `requester_id` 
                FROM `umrah_requests` 
                WHERE `id` = :rid 
                FOR UPDATE
            ');
            $reqStmt->execute([':rid' => $requestId]);
            $req = $reqStmt->fetch(PDO::FETCH_ASSOC);

            if (!$req) {
                $this->pdo->rollBack();
                return ['success' => false, 'error' => 'perf_err_request_not_found'];
            }

            $oldStatus = $req['current_status'];

            // Update request status to documentation_review
            $updReq = $this->pdo->prepare('
                UPDATE `umrah_requests`
                SET `current_status` = "documentation_review",
                    `updated_at` = NOW()
                WHERE `id` = :rid
            ');
            $updReq->execute([':rid' => $requestId]);

            // Append status history
            $this->insertStatusHistory($requestId, $oldStatus, 'documentation_review', $performerId, 'إرسال توثيق المناسك للمراجعة الإدارية');

            // Insert audit log
            $this->insertAudit(
                $performerId,
                'performer_submit_documentation_review',
                'request',
                $requestId,
                ['assignment_id' => $assignmentId, 'request_id' => $requestId]
            );

            // Dispatches notifications to requester, supervisors, and administrators
            try {
                $notifService = new UserNotificationService();
                $notifService->notifyDocumentationReview((int)$req['requester_id'], $requestId, (string)$req['request_number'], $this->pdo);
                $notifService->notifySupervisorsDocumentationReview($requestId, (string)$req['request_number'], $this->pdo);

                $stmtPerf = $this->pdo->prepare('SELECT `full_name` FROM `users` WHERE `id` = :uid LIMIT 1');
                $stmtPerf->execute([':uid' => $performerId]);
                $performerName = (string)$stmtPerf->fetchColumn();

                $notifService->notifyAdminsRitualDocumentationSubmitted($requestId, (string)$req['request_number'], $performerName, $this->pdo);
            } catch (\Throwable $notifEx) {
                error_log('[INABA Submit Review Notification Warning] ' . $notifEx->getMessage());
            }

            $this->pdo->commit();
            return ['success' => true, 'error' => null];

        } catch (\Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            error_log('[INABA Performer Submit Documentation Review Error] ' . $e->getMessage());
            return ['success' => false, 'error' => 'perf_err_action_failed'];
        }
    }

    /**
     * Retrieve single evidence row for secure streaming strictly scoped to performer.
     *
     * @param int $evidenceId
     * @param int $performerId
     * @return array|null
     */
    public function getEvidenceForViewing(int $evidenceId, int $performerId): ?array
    {
        $stmt = $this->pdo->prepare('
            SELECT 
                se.`id`,
                se.`file_path`,
                se.`file_type`,
                se.`caption`,
                se.`verification_status`
            FROM `step_evidences` se
            JOIN `request_step_progress` rsp ON se.`step_progress_id` = rsp.`id`
            JOIN `request_assignments` ra ON rsp.`assignment_id` = ra.`id`
            WHERE se.`id` = :eid AND ra.`performer_id` = :pid
            LIMIT 1
        ');
        $stmt->execute([':eid' => $evidenceId, ':pid' => $performerId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return $row ?: null;
    }

    /**
     * Retrieve aggregate counts of evidences for authenticated performer.
     *
     * @param int $performerId
     * @return array
     */
    public function getEvidenceCenterStats(int $performerId): array
    {
        $stmt = $this->pdo->prepare('
            SELECT 
                COUNT(se.`id`) AS total,
                SUM(CASE WHEN se.`verification_status` = "pending" THEN 1 ELSE 0 END) AS pending,
                SUM(CASE WHEN se.`verification_status` = "verified" THEN 1 ELSE 0 END) AS verified,
                SUM(CASE WHEN se.`verification_status` = "rejected" THEN 1 ELSE 0 END) AS rejected
            FROM `step_evidences` se
            JOIN `request_step_progress` rsp ON se.`step_progress_id` = rsp.`id`
            JOIN `request_assignments` ra ON rsp.`assignment_id` = ra.`id`
            WHERE ra.`performer_id` = :pid
        ');
        $stmt->execute([':pid' => $performerId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC) ?: [];

        return [
            'total'    => (int)($row['total'] ?? 0),
            'pending'  => (int)($row['pending'] ?? 0),
            'verified' => (int)($row['verified'] ?? 0),
            'rejected' => (int)($row['rejected'] ?? 0),
        ];
    }

    /**
     * Retrieve performer assignments list for Evidence Center dropdown filter.
     *
     * @param int $performerId
     * @return array
     */
    public function getPerformerEvidenceAssignments(int $performerId): array
    {
        $stmt = $this->pdo->prepare('
            SELECT DISTINCT 
                ra.`id` AS assignment_id,
                ur.`request_number`,
                b.`full_name` AS beneficiary_name,
                ra.`assignment_status`,
                ur.`current_status` AS request_status,
                ra.`approved_execution_date`,
                ur.`preferred_date`
            FROM `request_assignments` ra
            JOIN `umrah_requests` ur ON ra.`request_id` = ur.`id`
            JOIN `beneficiaries` b ON ur.`beneficiary_id` = b.`id`
            WHERE ra.`performer_id` = :pid
            ORDER BY ra.`id` DESC
        ');
        $stmt->execute([':pid' => $performerId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

    /**
     * Retrieve filtered and paginated evidence rows for Evidence Center view.
     *
     * @param int $performerId
     * @param array $filters
     * @param int $page
     * @param int $perPage
     * @return array
     */
    public function getEvidenceCenterList(int $performerId, array $filters, int $page = 1, int $perPage = 10): array
    {
        $page = max(1, $page);
        $perPage = max(1, min(100, $perPage));
        $offset = ($page - 1) * $perPage;

        $where = ['ra.`performer_id` = :pid'];
        $params = [':pid' => $performerId];

        // 1. Search Query: Request Number, Beneficiary Name, or Caption
        if (!empty($filters['q'])) {
            $searchTerm = '%' . trim($filters['q']) . '%';
            $where[] = '(ur.`request_number` LIKE :q1 OR b.`full_name` LIKE :q2 OR se.`caption` LIKE :q3)';
            $params[':q1'] = $searchTerm;
            $params[':q2'] = $searchTerm;
            $params[':q3'] = $searchTerm;
        }

        // 2. Specific Assignment
        if (!empty($filters['assignment_id']) && (int)$filters['assignment_id'] > 0) {
            $where[] = 'ra.`id` = :assignment_id';
            $params[':assignment_id'] = (int)$filters['assignment_id'];
        }

        // 3. Step Order (1 to 4)
        if (!empty($filters['step_order']) && (int)$filters['step_order'] >= 1 && (int)$filters['step_order'] <= 4) {
            $where[] = 'us.`step_order` = :step_order';
            $params[':step_order'] = (int)$filters['step_order'];
        }

        // 4. Verification Status
        if (!empty($filters['status']) && in_array($filters['status'], ['pending', 'verified', 'rejected'], true)) {
            $where[] = 'se.`verification_status` = :status';
            $params[':status'] = $filters['status'];
        }

        $whereClause = implode(' AND ', $where);

        // Count total
        $countSql = "
            SELECT COUNT(se.`id`)
            FROM `step_evidences` se
            JOIN `request_step_progress` rsp ON se.`step_progress_id` = rsp.`id`
            JOIN `request_assignments` ra ON rsp.`assignment_id` = ra.`id`
            JOIN `umrah_requests` ur ON ra.`request_id` = ur.`id`
            JOIN `beneficiaries` b ON ur.`beneficiary_id` = b.`id`
            JOIN `umrah_steps` us ON rsp.`step_id` = us.`id`
            WHERE {$whereClause}
        ";
        $countStmt = $this->pdo->prepare($countSql);
        foreach ($params as $k => $v) {
            $countStmt->bindValue($k, $v);
        }
        $countStmt->execute();
        $total = (int)$countStmt->fetchColumn();

        // Paginated items
        $sql = "
            SELECT 
                se.`id` AS evidence_id,
                se.`step_progress_id`,
                se.`file_type`,
                se.`file_path`,
                se.`caption`,
                se.`captured_at`,
                se.`uploaded_at`,
                se.`verification_status`,
                se.`rejection_notes`,
                ra.`id` AS assignment_id,
                ur.`request_number`,
                b.`full_name` AS beneficiary_name,
                us.`step_order`,
                us.`step_name_ar`,
                us.`step_name_en`
            FROM `step_evidences` se
            JOIN `request_step_progress` rsp ON se.`step_progress_id` = rsp.`id`
            JOIN `request_assignments` ra ON rsp.`assignment_id` = ra.`id`
            JOIN `umrah_requests` ur ON ra.`request_id` = ur.`id`
            JOIN `beneficiaries` b ON ur.`beneficiary_id` = b.`id`
            JOIN `umrah_steps` us ON rsp.`step_id` = us.`id`
            WHERE {$whereClause}
            ORDER BY se.`id` DESC
            LIMIT :limit OFFSET :offset
        ";

        $stmt = $this->pdo->prepare($sql);
        foreach ($params as $k => $v) {
            $stmt->bindValue($k, $v);
        }
        $stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();

        $items = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
        $totalPages = $total > 0 ? (int)ceil($total / $perPage) : 1;

        return [
            'items'       => $items,
            'total'       => $total,
            'page'        => $page,
            'per_page'    => $perPage,
            'total_pages' => $totalPages,
        ];
    }

    /**
     * Insert chronological record into request_status_history.
     *
     * @param int $requestId
     * @param string|null $oldStatus
     * @param string $newStatus
     * @param int $userId
     * @param string|null $notes
     * @return bool
     */
    public function insertStatusHistory(int $requestId, ?string $oldStatus, string $newStatus, int $userId, ?string $notes = null): bool
    {
        $stmt = $this->pdo->prepare('
            INSERT INTO `request_status_history` (
                `request_id`,
                `old_status`,
                `new_status`,
                `changed_by_user_id`,
                `change_reason_or_notes`,
                `created_at`
            ) VALUES (
                :req_id,
                :old_status,
                :new_status,
                :changed_by,
                :notes,
                NOW()
            )
        ');

        return $stmt->execute([
            ':req_id'     => $requestId,
            ':old_status' => $oldStatus,
            ':new_status' => $newStatus,
            ':changed_by' => $userId,
            ':notes'      => $notes,
        ]);
    }

    /**
     * Insert immutable audit log entry.
     *
     * @param int $userId
     * @param string $actionType
     * @param string $targetEntity
     * @param int $targetId
     * @param array|null $details
     * @return bool
     */
    public function insertAudit(int $userId, string $actionType, string $targetEntity, int $targetId, ?array $details = null): bool
    {
        $ip = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
        $json = $details !== null ? json_encode($details, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) : null;
        $roleSnapshot = 'performer';

        $stmt = $this->pdo->prepare('
            INSERT INTO `audit_logs` (
                `user_id`,
                `actor_role_snapshot`,
                `action_type`,
                `target_entity`,
                `target_id`,
                `ip_address`,
                `details_json`
            ) VALUES (
                :uid,
                :role_snapshot,
                :action,
                :entity,
                :target_id,
                :ip,
                :details
            )
        ');

        return $stmt->execute([
            ':uid'           => $userId,
            ':role_snapshot' => $roleSnapshot,
            ':action'        => $actionType,
            ':entity'        => $targetEntity,
            ':target_id'     => $targetId,
            ':ip'            => $ip,
            ':details'       => $json,
        ]);
    }
}
