<?php
/**
 * INABA (إنابة) — Admin Performer Repository
 * Database queries for performer applications, metrics, filters,
 * document management, and atomic state transitions.
 */

class AdminPerformerRepository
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
     * Retrieve aggregate summary metrics from performer_profiles.
     *
     * @return array
     */
    public function getSummaryMetrics(): array
    {
        $stmt = $this->pdo->query('
            SELECT 
                COUNT(*) AS total,
                SUM(CASE WHEN `application_status` = "approved" THEN 1 ELSE 0 END) AS approved,
                SUM(CASE WHEN `application_status` = "pending_review" THEN 1 ELSE 0 END) AS pending_review,
                SUM(CASE WHEN `application_status` = "rejected" THEN 1 ELSE 0 END) AS rejected,
                SUM(CASE WHEN `application_status` = "suspended" THEN 1 ELSE 0 END) AS suspended
            FROM `performer_profiles`
        ');
        $row = $stmt->fetch(PDO::FETCH_ASSOC) ?: [];

        return [
            'total'          => (int)($row['total'] ?? 0),
            'approved'       => (int)($row['approved'] ?? 0),
            'pending_review' => (int)($row['pending_review'] ?? 0),
            'rejected'       => (int)($row['rejected'] ?? 0),
            'suspended'      => (int)($row['suspended'] ?? 0),
        ];
    }

    /**
     * Retrieve paginated and filtered performer applications.
     *
     * @param array $filters ['q' => string, 'status' => string, 'date' => string, 'sort' => string]
     * @param int $page
     * @param int $perPage
     * @return array ['items' => array, 'total' => int, 'page' => int, 'per_page' => int, 'total_pages' => int]
     */
    public function getPaginatedApplications(array $filters, int $page = 1, int $perPage = 20): array
    {
        $page = max(1, $page);
        $perPage = max(5, min(100, $perPage));

        $whereClauses = ['1=1'];
        $params = [];

        // 1. Search Query (full_name, email, phone_number)
        $q = trim((string)($filters['q'] ?? ''));
        if ($q !== '') {
            $whereClauses[] = '(u.`full_name` LIKE :q OR u.`email` LIKE :q OR u.`phone_number` LIKE :q)';
            $params[':q'] = '%' . $q . '%';
        }

        // 2. Status Filter
        $status = trim((string)($filters['status'] ?? ''));
        $allowedStatuses = ['pending_review', 'approved', 'rejected', 'suspended'];
        if ($status !== '' && in_array($status, $allowedStatuses, true)) {
            $whereClauses[] = 'pp.`application_status` = :status';
            $params[':status'] = $status;
        }

        // 3. Date Filter
        $dateFilter = trim((string)($filters['date'] ?? ''));
        if ($dateFilter === 'today') {
            $whereClauses[] = 'DATE(pp.`created_at`) = CURRENT_DATE';
        } elseif ($dateFilter === 'last_7_days') {
            $whereClauses[] = 'pp.`created_at` >= DATE_SUB(NOW(), INTERVAL 7 DAY)';
        } elseif ($dateFilter === 'last_30_days') {
            $whereClauses[] = 'pp.`created_at` >= DATE_SUB(NOW(), INTERVAL 30 DAY)';
        }

        // 4. Sorting
        $sort = trim((string)($filters['sort'] ?? 'newest'));
        $orderSql = match ($sort) {
            'oldest'    => 'pp.`created_at` ASC, pp.`id` ASC',
            'name_asc'  => 'u.`full_name` ASC, pp.`id` DESC',
            'name_desc' => 'u.`full_name` DESC, pp.`id` DESC',
            default     => 'pp.`created_at` DESC, pp.`id` DESC',
        };

        $whereSql = implode(' AND ', $whereClauses);

        // Count Query
        $countStmt = $this->pdo->prepare("
            SELECT COUNT(*) 
            FROM `performer_profiles` pp
            JOIN `users` u ON pp.`user_id` = u.`id`
            WHERE {$whereSql}
        ");
        $countStmt->execute($params);
        $total = (int)$countStmt->fetchColumn();

        $totalPages = max(1, (int)ceil($total / $perPage));
        $offset = ($page - 1) * $perPage;

        // Data Query
        $dataStmt = $this->pdo->prepare("
            SELECT 
                pp.`id` AS profile_id,
                pp.`user_id`,
                pp.`application_status`,
                pp.`experience_years`,
                pp.`emergency_phone`,
                pp.`review_notes`,
                pp.`reviewed_by`,
                pp.`reviewed_at`,
                pp.`created_at`,
                pp.`updated_at`,
                u.`full_name`,
                u.`email`,
                u.`phone_number`,
                u.`identity_type`,
                u.`identity_issuing_country_code`,
                u.`identity_number`,
                u.`account_status`,
                u.`profile_image_path`
            FROM `performer_profiles` pp
            JOIN `users` u ON pp.`user_id` = u.`id`
            WHERE {$whereSql}
            ORDER BY {$orderSql}
            LIMIT :limit OFFSET :offset
        ");

        foreach ($params as $key => $val) {
            $dataStmt->bindValue($key, $val);
        }
        $dataStmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
        $dataStmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $dataStmt->execute();

        $items = $dataStmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

        return [
            'items'       => $items,
            'total'       => $total,
            'page'        => $page,
            'per_page'    => $perPage,
            'total_pages' => $totalPages,
        ];
    }

    /**
     * Retrieve complete application review details.
     *
     * @param int $profileId
     * @return array|null
     */
    public function getApplicationDetails(int $profileId): ?array
    {
        $stmt = $this->pdo->prepare('
            SELECT 
                pp.`id` AS profile_id,
                pp.`user_id`,
                pp.`application_status`,
                pp.`experience_years`,
                pp.`emergency_phone`,
                pp.`review_notes`,
                pp.`reviewed_by`,
                pp.`reviewed_at`,
                pp.`created_at`,
                pp.`updated_at`,
                u.`full_name`,
                u.`email`,
                u.`phone_number`,
                u.`identity_type`,
                u.`identity_issuing_country_code`,
                u.`identity_number`,
                u.`account_status`,
                u.`profile_image_path`,
                u.`created_at` AS user_registered_at,
                rev.`full_name` AS reviewer_name,
                rev.`email` AS reviewer_email
            FROM `performer_profiles` pp
            JOIN `users` u ON pp.`user_id` = u.`id`
            LEFT JOIN `users` rev ON pp.`reviewed_by` = rev.`id`
            WHERE pp.`id` = :id
            LIMIT 1
        ');
        $stmt->execute([':id' => $profileId]);
        $details = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$details) {
            return null;
        }

        $userId = (int)$details['user_id'];

        // 1. Fetch user roles
        $stmtRoles = $this->pdo->prepare('
            SELECT r.`role_name`, r.`display_name_ar`
            FROM `user_roles` ur
            JOIN `roles` r ON ur.`role_id` = r.`id`
            WHERE ur.`user_id` = :uid
            ORDER BY r.`id` ASC
        ');
        $stmtRoles->execute([':uid' => $userId]);
        $details['roles'] = $stmtRoles->fetchAll(PDO::FETCH_ASSOC) ?: [];

        // 2. Fetch performer verification documents
        $stmtDocs = $this->pdo->prepare('
            SELECT 
                pd.`id`,
                pd.`performer_profile_id`,
                pd.`document_type`,
                pd.`file_path`,
                pd.`file_name`,
                pd.`file_size_kb`,
                pd.`mime_type`,
                pd.`verification_status`,
                pd.`reviewed_by_user_id`,
                pd.`reviewed_at`,
                pd.`review_notes`,
                pd.`uploaded_at`
            FROM `performer_documents` pd
            WHERE pd.`performer_profile_id` = :pid
            ORDER BY pd.`uploaded_at` ASC, pd.`id` ASC
        ');
        $stmtDocs->execute([':pid' => $profileId]);
        $details['documents'] = $stmtDocs->fetchAll(PDO::FETCH_ASSOC) ?: [];

        // 3. Assignment Summary for this performer
        $stmtAssign = $this->pdo->prepare('
            SELECT 
                COUNT(*) AS total_assignments,
                SUM(CASE WHEN `assignment_status` IN ("assigned", "accepted", "in_progress") THEN 1 ELSE 0 END) AS active_assignments,
                SUM(CASE WHEN `assignment_status` = "completed" THEN 1 ELSE 0 END) AS completed_assignments
            FROM `request_assignments`
            WHERE `performer_id` = :uid
        ');
        $stmtAssign->execute([':uid' => $userId]);
        $assignStats = $stmtAssign->fetch(PDO::FETCH_ASSOC) ?: [];

        $details['assignments_summary'] = [
            'total'     => (int)($assignStats['total_assignments'] ?? 0),
            'active'    => (int)($assignStats['active_assignments'] ?? 0),
            'completed' => (int)($assignStats['completed_assignments'] ?? 0),
        ];

        return $details;
    }

    /**
     * Fetch document record by ID.
     *
     * @param int $docId
     * @return array|null
     */
    public function getDocumentById(int $docId): ?array
    {
        $stmt = $this->pdo->prepare('
            SELECT 
                pd.`id`,
                pd.`performer_profile_id`,
                pd.`document_type`,
                pd.`file_path`,
                pd.`file_name`,
                pd.`file_size_kb`,
                pd.`mime_type`,
                pd.`verification_status`,
                pd.`uploaded_at`
            FROM `performer_documents` pd
            WHERE pd.`id` = :id
            LIMIT 1
        ');
        $stmt->execute([':id' => $docId]);
        return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    /**
     * Count active field assignments for a performer.
     * Active statuses: 'assigned', 'accepted', 'in_progress'.
     *
     * @param int $performerUserId
     * @return int
     */
    public function countActiveAssignments(int $performerUserId): int
    {
        $stmt = $this->pdo->prepare('
            SELECT COUNT(*) 
            FROM `request_assignments` 
            WHERE `performer_id` = :uid 
              AND `assignment_status` IN ("assigned", "accepted", "in_progress")
        ');
        $stmt->execute([':uid' => $performerUserId]);
        return (int)$stmt->fetchColumn();
    }

    /**
     * Atomically update application status with expected-old-status concurrency check.
     *
     * @param int $profileId
     * @param string $newStatus
     * @param string $expectedOldStatus
     * @param int $adminId
     * @param string|null $notes
     * @return bool Returns true if updated, false if state mismatch or error
     */
    public function updateApplicationStatus(int $profileId, string $newStatus, string $expectedOldStatus, int $adminId, ?string $notes = null): bool
    {
        $stmt = $this->pdo->prepare('
            UPDATE `performer_profiles`
            SET 
                `application_status` = :new_status,
                `reviewed_by`        = :admin_id,
                `reviewed_at`        = NOW(),
                `review_notes`       = COALESCE(:notes, `review_notes`)
            WHERE `id` = :id 
              AND `application_status` = :expected_old_status
        ');
        $stmt->execute([
            ':new_status'           => $newStatus,
            ':admin_id'              => $adminId,
            ':notes'                 => $notes,
            ':id'                    => $profileId,
            ':expected_old_status'   => $expectedOldStatus,
        ]);

        return $stmt->rowCount() > 0;
    }

    /**
     * Ensure the user has the 'performer' role in user_roles.
     * Resolves role ID dynamically by roles.role_name.
     *
     * @param int $userId
     * @param int $adminId
     * @return bool
     */
    public function ensurePerformerRole(int $userId, int $adminId): bool
    {
        $stmtRole = $this->pdo->prepare('SELECT `id` FROM `roles` WHERE `role_name` = :role_name LIMIT 1');
        $stmtRole->execute([':role_name' => 'performer']);
        $roleId = $stmtRole->fetchColumn();

        if (!$roleId) {
            return false;
        }

        $stmt = $this->pdo->prepare('
            INSERT INTO `user_roles` (`user_id`, `role_id`, `assigned_by`)
            VALUES (:uid, :rid, :by)
            ON DUPLICATE KEY UPDATE `assigned_at` = CURRENT_TIMESTAMP
        ');
        return $stmt->execute([
            ':uid' => $userId,
            ':rid' => (int)$roleId,
            ':by'  => $adminId,
        ]);
    }

    /**
     * Remove the 'performer' role from user_roles.
     * Resolves role ID dynamically by roles.role_name.
     *
     * @param int $userId
     * @return bool
     */
    public function removePerformerRole(int $userId): bool
    {
        $stmtRole = $this->pdo->prepare('SELECT `id` FROM `roles` WHERE `role_name` = :role_name LIMIT 1');
        $stmtRole->execute([':role_name' => 'performer']);
        $roleId = $stmtRole->fetchColumn();

        if (!$roleId) {
            return false;
        }

        $stmt = $this->pdo->prepare('
            DELETE FROM `user_roles`
            WHERE `user_id` = :uid AND `role_id` = :rid
        ');
        return $stmt->execute([
            ':uid' => $userId,
            ':rid' => (int)$roleId,
        ]);
    }

    /**
     * Insert audit log entry within the active database transaction.
     *
     * @param int $adminId
     * @param string $actionType
     * @param string $targetEntity
     * @param int $targetId
     * @param array $details
     * @return bool
     */
    public function insertAudit(int $adminId, string $actionType, string $targetEntity, int $targetId, array $details = []): bool
    {
        $roleSnapshot = (function_exists('auth_has_role') && auth_has_role('supervisor') && !auth_has_role('admin')) ? 'supervisor' : 'admin';

        $stmt = $this->pdo->prepare('
            INSERT INTO `audit_logs` (
                `user_id`,
                `actor_role_snapshot`,
                `action_type`,
                `target_entity`,
                `target_id`,
                `ip_address`,
                `user_agent`,
                `details_json`
            ) VALUES (
                :user_id,
                :role_snapshot,
                :action_type,
                :target_entity,
                :target_id,
                :ip_address,
                :user_agent,
                :details_json
            )
        ');

        $ip = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
        $ua = mb_substr($_SERVER['HTTP_USER_AGENT'] ?? 'Unknown', 0, 255);
        $json = json_encode($details, JSON_UNESCAPED_UNICODE);

        return $stmt->execute([
            ':user_id'        => $adminId,
            ':role_snapshot'  => $roleSnapshot,
            ':action_type'    => $actionType,
            ':target_entity'  => $targetEntity,
            ':target_id'      => $targetId,
            ':ip_address'     => $ip,
            ':user_agent'     => $ua,
            ':details_json'   => $json,
        ]);
    }
}
