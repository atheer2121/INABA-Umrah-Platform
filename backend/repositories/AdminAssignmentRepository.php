<?php
/**
 * INABA (إنابة) — Admin Assignment Repository
 * Encapsulates database queries for Umrah request assignments, summary metrics,
 * server-side filters, paginated table, details aggregations, and atomic write operations.
 */

class AdminAssignmentRepository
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
     * Retrieve aggregate summary metrics from request_assignments.
     *
     * @return array
     */
    public function getSummaryMetrics(): array
    {
        $stmt = $this->pdo->query('
            SELECT 
                COUNT(*) AS total,
                SUM(CASE WHEN `assignment_status` = "accepted" THEN 1 ELSE 0 END) AS accepted,
                SUM(CASE WHEN `assignment_status` = "in_progress" THEN 1 ELSE 0 END) AS in_progress,
                SUM(CASE WHEN `assignment_status` = "declined" THEN 1 ELSE 0 END) AS declined,
                SUM(CASE WHEN `assignment_status` = "cancelled" THEN 1 ELSE 0 END) AS cancelled,
                SUM(CASE WHEN `assignment_status` = "assigned" THEN 1 ELSE 0 END) AS assigned,
                SUM(CASE WHEN `assignment_status` = "completed" THEN 1 ELSE 0 END) AS completed,
                SUM(CASE WHEN `assignment_status` = "reassigned" THEN 1 ELSE 0 END) AS reassigned,
                SUM(CASE WHEN `assignment_status` IN ("assigned", "accepted", "in_progress") THEN 1 ELSE 0 END) AS active_total
            FROM `request_assignments`
        ');
        $row = $stmt->fetch(PDO::FETCH_ASSOC) ?: [];

        return [
            'total'        => (int)($row['total'] ?? 0),
            'accepted'     => (int)($row['accepted'] ?? 0),
            'in_progress'  => (int)($row['in_progress'] ?? 0),
            'declined'     => (int)($row['declined'] ?? 0),
            'cancelled'    => (int)($row['cancelled'] ?? 0),
            'assigned'     => (int)($row['assigned'] ?? 0),
            'completed'    => (int)($row['completed'] ?? 0),
            'reassigned'   => (int)($row['reassigned'] ?? 0),
            'active_total' => (int)($row['active_total'] ?? 0),
        ];
    }

    /**
     * Retrieve paginated and filtered assignments with joined request, beneficiary, and performer details.
     *
     * @param array $filters ['q' => string, 'request_id' => string, 'performer' => string, 'status' => string, 'date' => string, 'sort' => string]
     * @param int $page
     * @param int $perPage
     * @return array ['items' => array, 'total' => int, 'page' => int, 'per_page' => int, 'total_pages' => int]
     */
    public function getPaginatedAssignments(array $filters, int $page = 1, int $perPage = 20): array
    {
        $page = max(1, $page);
        $perPage = max(1, min(100, $perPage));
        $offset = ($page - 1) * $perPage;

        $where = ['1=1'];
        $params = [];

        // 1. Search Query: Request Number, Beneficiary Name, Performer Name, Requester Name/Email
        if (!empty($filters['q'])) {
            $searchTerm = '%' . trim($filters['q']) . '%';
            $where[] = '(
                ur.`request_number` LIKE :q1
                OR b.`full_name` LIKE :q2
                OR perf.`full_name` LIKE :q3
                OR req.`full_name` LIKE :q4
                OR req.`email` LIKE :q5
            )';
            $params[':q1'] = $searchTerm;
            $params[':q2'] = $searchTerm;
            $params[':q3'] = $searchTerm;
            $params[':q4'] = $searchTerm;
            $params[':q5'] = $searchTerm;
        }

        // 2. Specific Request Filter
        if (!empty($filters['request_id']) && is_numeric($filters['request_id'])) {
            $where[] = 'ra.`request_id` = :request_id';
            $params[':request_id'] = (int)$filters['request_id'];
        }

        // 3. Specific Performer Filter
        if (!empty($filters['performer']) && is_numeric($filters['performer'])) {
            $where[] = 'ra.`performer_id` = :performer_id';
            $params[':performer_id'] = (int)$filters['performer'];
        }

        // 4. Assignment Status Filter
        $validStatuses = ['assigned', 'accepted', 'declined', 'in_progress', 'completed', 'reassigned', 'cancelled'];
        if (!empty($filters['status']) && in_array($filters['status'], $validStatuses, true)) {
            $where[] = 'ra.`assignment_status` = :status';
            $params[':status'] = $filters['status'];
        }

        // 5. Date Filter on assigned_at
        if (!empty($filters['date'])) {
            if ($filters['date'] === 'today') {
                $where[] = 'ra.`assigned_at` >= CURDATE()';
            } elseif ($filters['date'] === 'last_7_days') {
                $where[] = 'ra.`assigned_at` >= DATE_SUB(NOW(), INTERVAL 7 DAY)';
            } elseif ($filters['date'] === 'last_30_days') {
                $where[] = 'ra.`assigned_at` >= DATE_SUB(NOW(), INTERVAL 30 DAY)';
            }
        }

        $whereClause = implode(' AND ', $where);

        // Sorting Order Whitelist
        $sortColumn = match ($filters['sort'] ?? 'newest') {
            'oldest'              => 'ra.`id` ASC',
            'request_number_asc'  => 'ur.`request_number` ASC',
            'request_number_desc' => 'ur.`request_number` DESC',
            'performer_name_asc'  => 'perf.`full_name` ASC',
            default               => 'ra.`id` DESC',
        };

        // Total Count Query
        $countSql = "
            SELECT COUNT(*)
            FROM `request_assignments` ra
            JOIN `umrah_requests` ur ON ra.`request_id` = ur.`id`
            JOIN `beneficiaries` b ON ur.`beneficiary_id` = b.`id`
            JOIN `users` req ON ur.`requester_id` = req.`id`
            JOIN `users` perf ON ra.`performer_id` = perf.`id`
            WHERE {$whereClause}
        ";
        $countStmt = $this->pdo->prepare($countSql);
        foreach ($params as $k => $v) {
            $countStmt->bindValue($k, $v);
        }
        $countStmt->execute();
        $total = (int)$countStmt->fetchColumn();

        // Paginated Query
        $appDateCol = self::supportsApprovedExecutionDate() ? "ra.`approved_execution_date`," : "NULL AS `approved_execution_date`,";
        $prefDateCol = RequestRepository::supportsPreferredDate() ? "ur.`preferred_date`," : "NULL AS `preferred_date`,";
        $sql = "
            SELECT 
                ra.`id`,
                ra.`request_id`,
                ra.`performer_id`,
                ra.`assigned_by_user_id`,
                ra.`assignment_status`,
                ra.`reassignment_reason`,
                ra.`assigned_at`,
                ra.`responded_at`,
                ra.`completed_at`,
                {$appDateCol}
                ur.`request_number`,
                ur.`current_status` AS request_current_status,
                ur.`preferred_period`,
                {$prefDateCol}
                b.`full_name` AS beneficiary_name,
                b.`condition_type` AS beneficiary_condition,
                ur.`relationship_to_beneficiary`,
                req.`full_name` AS requester_name,
                req.`email` AS requester_email,
                perf.`full_name` AS performer_name,
                perf.`email` AS performer_email,
                perf.`phone_number` AS performer_phone,
                pp.`application_status` AS performer_application_status
            FROM `request_assignments` ra
            JOIN `umrah_requests` ur ON ra.`request_id` = ur.`id`
            JOIN `beneficiaries` b ON ur.`beneficiary_id` = b.`id`
            JOIN `users` req ON ur.`requester_id` = req.`id`
            JOIN `users` perf ON ra.`performer_id` = perf.`id`
            LEFT JOIN `performer_profiles` pp ON pp.`user_id` = perf.`id`
            WHERE {$whereClause}
            ORDER BY {$sortColumn}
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
     * Get performers list for filter dropdown (performers with assignments).
     *
     * @return array
     */
    public function getPerformersFilterList(): array
    {
        $stmt = $this->pdo->query('
            SELECT DISTINCT p.`id`, p.`full_name`
            FROM `users` p
            JOIN `request_assignments` ra ON ra.`performer_id` = p.`id`
            ORDER BY p.`full_name` ASC
        ');
        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

    /**
     * Get requests list for filter dropdown (requests with assignments).
     *
     * @return array
     */
    public function getRequestsFilterList(): array
    {
        $stmt = $this->pdo->query('
            SELECT DISTINCT ur.`id`, ur.`request_number`, b.`full_name` AS beneficiary_name
            FROM `umrah_requests` ur
            JOIN `request_assignments` ra ON ra.`request_id` = ur.`id`
            JOIN `beneficiaries` b ON ur.`beneficiary_id` = b.`id`
            ORDER BY ur.`id` DESC
            LIMIT 50
        ');
        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

    /**
     * Retrieve single assignment complete details.
     *
     * @param int $assignmentId
     * @return array|null
     */
    public function getAssignmentDetails(int $assignmentId): ?array
    {
        $dateCol = RequestRepository::supportsPreferredDate() ? "ur.`preferred_date`," : "NULL AS `preferred_date`,";
        $appDateCol = self::supportsApprovedExecutionDate() ? "ra.`approved_execution_date`," : "NULL AS `approved_execution_date`,";
        $stmt = $this->pdo->prepare('
            SELECT 
                ra.`id`,
                ra.`request_id`,
                ra.`performer_id`,
                ra.`assigned_by_user_id`,
                ra.`assignment_status`,
                ra.`reassignment_reason`,
                ra.`assigned_at`,
                ra.`responded_at`,
                ra.`completed_at`,
                ' . $appDateCol . '
                ur.`request_number`,
                ur.`current_status` AS request_current_status,
                ur.`created_at` AS request_created_at,
                ur.`preferred_period`,
                ' . $dateCol . '
                ur.`proxy_reason`,
                ur.`special_supplications`,
                b.`id` AS beneficiary_id,
                b.`full_name` AS beneficiary_name,
                b.`condition_type` AS beneficiary_condition,
                ur.`relationship_to_beneficiary`,
                req.`id` AS requester_id,
                req.`full_name` AS requester_name,
                req.`email` AS requester_email,
                req.`phone_number` AS requester_phone,
                perf.`id` AS performer_user_id,
                perf.`full_name` AS performer_name,
                perf.`email` AS performer_email,
                perf.`phone_number` AS performer_phone,
                perf.`profile_image_path` AS performer_image,
                pp.`id` AS performer_profile_id,
                pp.`application_status` AS performer_application_status,
                pp.`experience_years` AS performer_experience_years,
                pp.`emergency_phone` AS performer_emergency_phone,
                assigner.`full_name` AS assigner_name,
                assigner.`email` AS assigner_email
            FROM `request_assignments` ra
            JOIN `umrah_requests` ur ON ra.`request_id` = ur.`id`
            JOIN `beneficiaries` b ON ur.`beneficiary_id` = b.`id`
            JOIN `users` req ON ur.`requester_id` = req.`id`
            JOIN `users` perf ON ra.`performer_id` = perf.`id`
            LEFT JOIN `performer_profiles` pp ON pp.`user_id` = perf.`id`
            JOIN `users` assigner ON ra.`assigned_by_user_id` = assigner.`id`
            WHERE ra.`id` = :id
            LIMIT 1
        ');
        $stmt->execute([':id' => $assignmentId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return $row ?: null;
    }

    /**
     * Retrieve all assignments for a given request to present full historical progression.
     *
     * @param int $requestId
     * @return array
     */
    public function getRequestAssignmentsHistory(int $requestId): array
    {
        $stmt = $this->pdo->prepare('
            SELECT 
                ra.`id`,
                ra.`performer_id`,
                ra.`assignment_status`,
                ra.`reassignment_reason`,
                ra.`assigned_at`,
                ra.`responded_at`,
                ra.`completed_at`,
                perf.`full_name` AS performer_name,
                perf.`email` AS performer_email,
                perf.`phone_number` AS performer_phone,
                assigner.`full_name` AS assigner_name
            FROM `request_assignments` ra
            JOIN `users` perf ON ra.`performer_id` = perf.`id`
            JOIN `users` assigner ON ra.`assigned_by_user_id` = assigner.`id`
            WHERE ra.`request_id` = :req_id
            ORDER BY ra.`id` DESC
        ');
        $stmt->execute([':req_id' => $requestId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

    /**
     * Retrieve read-only ritual execution steps progress for an assignment / request.
     *
     * @param int $requestId
     * @param int|null $assignmentId
     * @return array
     */
    public function getStepProgress(int $requestId, ?int $assignmentId = null): array
    {
        $sql = '
            SELECT 
                rsp.`id`,
                rsp.`step_id`,
                rsp.`step_status`,
                rsp.`started_at`,
                rsp.`completed_at`,
                rsp.`performer_notes`,
                rsp.`supervisor_verified_at`,
                us.`step_order`,
                us.`step_name_ar`,
                us.`step_name_en`,
                us.`description` AS step_description
            FROM `request_step_progress` rsp
            JOIN `umrah_steps` us ON rsp.`step_id` = us.`id`
            WHERE rsp.`request_id` = :req_id
        ';
        $params = [':req_id' => $requestId];

        if ($assignmentId !== null && $assignmentId > 0) {
            $sql .= ' AND rsp.`assignment_id` = :assignment_id';
            $params[':assignment_id'] = $assignmentId;
        }

        $sql .= ' ORDER BY us.`step_order` ASC';

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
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
            SELECT `id`, `step_progress_id`, `file_type`, `file_path`, `caption`, `captured_at`, `uploaded_at`, `verification_status`
            FROM `step_evidences`
            WHERE `step_progress_id` = :pid
            ORDER BY `id` ASC
        ');
        $stmt->execute([':pid' => $stepProgressId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

    /**
     * Retrieve requests eligible for a NEW assignment:
     * - current_status = 'approved'
     * - NO active assignment exists (assigned, accepted, in_progress)
     *
     * @param int|null $specificRequestId
     * @return array
     */
    public function getEligibleRequestsForAssignment(?int $specificRequestId = null): array
    {
        $dateCol = RequestRepository::supportsPreferredDate() ? "ur.`preferred_date`," : "NULL AS `preferred_date`,";
        $sql = '
            SELECT 
                ur.`id`,
                ur.`request_number`,
                ur.`current_status`,
                ur.`created_at`,
                ur.`preferred_period`,
                ' . $dateCol . '
                b.`full_name` AS beneficiary_name,
                b.`condition_type` AS beneficiary_condition,
                req.`full_name` AS requester_name
            FROM `umrah_requests` ur
            JOIN `beneficiaries` b ON ur.`beneficiary_id` = b.`id`
            JOIN `users` req ON ur.`requester_id` = req.`id`
            JOIN `payments` p ON p.`request_id` = ur.`id` AND p.`payment_status` = "paid_held_in_escrow"
            WHERE ur.`current_status` = "approved"
              AND NOT EXISTS (
                  SELECT 1 
                  FROM `request_assignments` ra 
                  WHERE ra.`request_id` = ur.`id` 
                    AND ra.`assignment_status` IN ("assigned", "accepted", "in_progress")
              )
            ORDER BY ur.`id` DESC
        ';

        $stmt = $this->pdo->query($sql);
        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

    /**
     * Retrieve performers eligible to receive assignments:
     * - account_status = 'active'
     * - performer_profiles.application_status = 'approved'
     * - user_roles contains 'performer'
     * Includes real count of current active assignments.
     *
     * @return array
     */
    public function getEligiblePerformers(): array
    {
        $stmt = $this->pdo->query('
            SELECT 
                u.`id`,
                u.`full_name`,
                u.`email`,
                u.`phone_number`,
                pp.`experience_years`,
                (
                    SELECT COUNT(*) 
                    FROM `request_assignments` ra 
                    WHERE ra.`performer_id` = u.`id` 
                      AND ra.`assignment_status` IN ("assigned", "accepted", "in_progress")
                ) AS active_assignments_count
            FROM `users` u
            JOIN `performer_profiles` pp ON pp.`user_id` = u.`id`
            WHERE u.`account_status` = "active"
              AND pp.`application_status` = "approved"
              AND EXISTS (
                  SELECT 1 
                  FROM `user_roles` ur 
                  JOIN `roles` r ON ur.`role_id` = r.`id` 
                  WHERE ur.`user_id` = u.`id` 
                    AND r.`role_name` = "performer"
              )
            ORDER BY active_assignments_count ASC, u.`full_name` ASC
        ');
        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

    /**
     * Check if a request has any active assignment.
     *
     * @param int $requestId
     * @return array|null Active assignment row if exists
     */
    public function getActiveAssignmentForRequest(int $requestId): ?array
    {
        $stmt = $this->pdo->prepare('
            SELECT * 
            FROM `request_assignments` 
            WHERE `request_id` = :req_id 
              AND `assignment_status` IN ("assigned", "accepted", "in_progress")
            LIMIT 1
        ');
        $stmt->execute([':req_id' => $requestId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    /**
     * Atomic Insert primitive for new request assignment.
     *
     * @param int $requestId
     * @param int $performerId
     * @param int $adminId
     * @param string $status
     * @param string|null $approvedExecutionDate YYYY-MM-DD
     * @return int Inserted assignment ID
     */
    public function insertAssignment(int $requestId, int $performerId, int $adminId, string $status = 'assigned', ?string $approvedExecutionDate = null): int
    {
        if (self::supportsApprovedExecutionDate() && !empty($approvedExecutionDate)) {
            $stmt = $this->pdo->prepare('
                INSERT INTO `request_assignments` (
                    `request_id`,
                    `performer_id`,
                    `assigned_by_user_id`,
                    `assignment_status`,
                    `approved_execution_date`,
                    `assigned_at`
                ) VALUES (
                    :req_id,
                    :perf_id,
                    :admin_id,
                    :status,
                    :exec_date,
                    NOW()
                )
            ');
            $stmt->execute([
                ':req_id'     => $requestId,
                ':perf_id'    => $performerId,
                ':admin_id'   => $adminId,
                ':status'     => $status,
                ':exec_date'  => $approvedExecutionDate,
            ]);
        } else {
            $stmt = $this->pdo->prepare('
                INSERT INTO `request_assignments` (
                    `request_id`,
                    `performer_id`,
                    `assigned_by_user_id`,
                    `assignment_status`,
                    `assigned_at`
                ) VALUES (
                    :req_id,
                    :perf_id,
                    :admin_id,
                    :status,
                    NOW()
                )
            ');
            $stmt->execute([
                ':req_id'   => $requestId,
                ':perf_id'  => $performerId,
                ':admin_id' => $adminId,
                ':status'   => $status,
            ]);
        }

        return (int)$this->pdo->lastInsertId();
    }

    /**
     * Update approved execution date for an assignment.
     *
     * @param int $assignmentId
     * @param string|null $approvedDate YYYY-MM-DD or null
     * @return bool
     */
    public function updateApprovedExecutionDate(int $assignmentId, ?string $approvedDate): bool
    {
        if (!self::supportsApprovedExecutionDate()) {
            return false;
        }

        $stmt = $this->pdo->prepare('
            UPDATE `request_assignments`
            SET `approved_execution_date` = :exec_date
            WHERE `id` = :id
        ');
        return $stmt->execute([
            ':exec_date' => !empty($approvedDate) ? $approvedDate : null,
            ':id'        => $assignmentId,
        ]);
    }

    /**
     * Update an assignment status and optionally record reassignment reason.
     *
     * @param int $assignmentId
     * @param string $newStatus
     * @param string|null $reassignmentReason
     * @return bool
     */
    public function updateAssignmentStatus(int $assignmentId, string $newStatus, ?string $reassignmentReason = null): bool
    {
        $stmt = $this->pdo->prepare('
            UPDATE `request_assignments` 
            SET `assignment_status` = :new_status,
                `reassignment_reason` = :reason
            WHERE `id` = :id
        ');
        return $stmt->execute([
            ':new_status' => $newStatus,
            ':reason'     => $reassignmentReason,
            ':id'         => $assignmentId,
        ]);
    }

    /**
     * Update current_status on umrah_requests.
     *
     * @param int $requestId
     * @param string $newStatus
     * @return bool
     */
    public function updateRequestStatus(int $requestId, string $newStatus): bool
    {
        $stmt = $this->pdo->prepare('
            UPDATE `umrah_requests` 
            SET `current_status` = :status,
                `updated_at` = NOW()
            WHERE `id` = :id
        ');
        return $stmt->execute([
            ':status' => $newStatus,
            ':id'     => $requestId,
        ]);
    }

    /**
     * Insert chronological record into request_status_history.
     *
     * @param int $requestId
     * @param string|null $oldStatus
     * @param string $newStatus
     * @param int $adminId
     * @param string|null $reason
     * @return bool
     */
    public function insertStatusHistory(int $requestId, ?string $oldStatus, string $newStatus, int $adminId, ?string $reason = null): bool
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
            ':changed_by' => $adminId,
            ':notes'      => $reason,
        ]);
    }

    /**
     * Insert immutable audit log entry.
     *
     * @param int $adminId
     * @param string $actionType
     * @param string $targetEntity
     * @param int $targetId
     * @param array $details
     * @return bool
     */
    public function insertAudit(int $adminId, string $actionType, string $targetEntity, int $targetId, array $details): bool
    {
        $ip = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
        $json = json_encode($details, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        $roleSnapshot = (function_exists('auth_has_role') && auth_has_role('supervisor') && !auth_has_role('admin')) ? 'supervisor' : 'admin';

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
            ':uid'           => $adminId,
            ':role_snapshot' => $roleSnapshot,
            ':action'        => $actionType,
            ':entity'        => $targetEntity,
            ':target_id'     => $targetId,
            ':ip'            => $ip,
            ':details'       => $json,
        ]);
    }
}
