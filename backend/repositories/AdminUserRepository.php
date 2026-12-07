<?php
/**
 * INABA (إنابة) — Admin User Repository
 * Encapsulates database queries for administrative user management,
 * multi-role statistics, server-side filtering, dependency checking, and audit trail.
 */

class AdminUserRepository
{
    protected PDO $pdo;

    public function __construct(?PDO $pdo = null)
    {
        $this->pdo = $pdo ?? Database::getConnection();
    }

    /**
     * Get distinct user count statistics per role and overall total.
     * Correctly handles multi-role accounts by counting DISTINCT user_id.
     *
     * @return array
     */
    public function getRoleSummaryCounts(): array
    {
        // 1. Overall Total Users
        $stmtTotal = $this->pdo->query('SELECT COUNT(*) FROM `users`');
        $totalUsers = (int)$stmtTotal->fetchColumn();

        // 2. Distinct counts per approved system role
        $stmtRoles = $this->pdo->query('
            SELECT r.`role_name`, COUNT(DISTINCT ur.`user_id`) AS user_count
            FROM `roles` r
            LEFT JOIN `user_roles` ur ON r.`id` = ur.`role_id`
            GROUP BY r.`id`, r.`role_name`
        ');
        $roleRows = $stmtRoles->fetchAll(PDO::FETCH_ASSOC);

        $counts = [
            'total'      => $totalUsers,
            'requester'  => 0,
            'performer'  => 0,
            'supervisor' => 0,
            'admin'      => 0,
        ];

        foreach ($roleRows as $row) {
            $roleCode = $row['role_name'];
            if (array_key_exists($roleCode, $counts)) {
                $counts[$roleCode] = (int)$row['user_count'];
            }
        }

        return $counts;
    }

    /**
     * Retrieve paginated and filtered users list without row duplication for multi-role users.
     *
     * @param array $filters ['q' => string, 'role' => string, 'status' => string, 'sort' => string]
     * @param int $page
     * @param int $perPage
     * @return array ['users' => array, 'total' => int, 'page' => int, 'per_page' => int, 'total_pages' => int]
     */
    public function getPaginatedUsers(array $filters, int $page = 1, int $perPage = 20): array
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

        // 2. Role Filter (EXISTS subquery avoids duplicating multi-role rows)
        $role = trim((string)($filters['role'] ?? ''));
        $allowedRoles = ['requester', 'performer', 'supervisor', 'admin'];
        if ($role !== '' && in_array($role, $allowedRoles, true)) {
            $whereClauses[] = 'EXISTS (
                SELECT 1 FROM `user_roles` ur 
                JOIN `roles` r ON ur.`role_id` = r.`id` 
                WHERE ur.`user_id` = u.`id` AND r.`role_name` = :role
            )';
            $params[':role'] = $role;
        }

        // 3. Account Status Filter
        $status = trim((string)($filters['status'] ?? ''));
        $allowedStatuses = ['active', 'suspended', 'pending'];
        if ($status !== '' && in_array($status, $allowedStatuses, true)) {
            $whereClauses[] = 'u.`account_status` = :status';
            $params[':status'] = $status;
        }

        $whereSql = implode(' AND ', $whereClauses);

        // 4. Count Total Filtered Records
        $countSql = "SELECT COUNT(*) FROM `users` u WHERE {$whereSql}";
        $stmtCount = $this->pdo->prepare($countSql);
        $stmtCount->execute($params);
        $total = (int)$stmtCount->fetchColumn();

        $totalPages = $total > 0 ? (int)ceil($total / $perPage) : 1;
        if ($page > $totalPages) {
            $page = $totalPages;
        }
        $offset = ($page - 1) * $perPage;

        // 5. Whitelisted Sorting
        $sort = trim((string)($filters['sort'] ?? 'newest'));
        $orderSql = match ($sort) {
            'oldest'    => 'u.`created_at` ASC, u.`id` ASC',
            'name_asc'  => 'u.`full_name` ASC, u.`id` ASC',
            'name_desc' => 'u.`full_name` DESC, u.`id` ASC',
            default     => 'u.`created_at` DESC, u.`id` DESC',
        };

        // 6. Fetch Users Data
        $selectSql = "
            SELECT 
                u.`id`,
                u.`full_name`,
                u.`email`,
                u.`phone_number`,
                u.`identity_type`,
                u.`account_status`,
                u.`profile_image_path`,
                u.`created_at`,
                u.`updated_at`
            FROM `users` u
            WHERE {$whereSql}
            ORDER BY {$orderSql}
            LIMIT :offset, :limit
        ";

        $stmtUsers = $this->pdo->prepare($selectSql);
        foreach ($params as $paramKey => $paramVal) {
            $stmtUsers->bindValue($paramKey, $paramVal);
        }
        $stmtUsers->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmtUsers->bindValue(':limit', $perPage, PDO::PARAM_INT);
        $stmtUsers->execute();
        $users = $stmtUsers->fetchAll(PDO::FETCH_ASSOC) ?: [];

        // 7. Batch Fetch All Assigned Roles for Retrieved Users
        if (!empty($users)) {
            $userIds = array_column($users, 'id');
            $placeholders = implode(',', array_fill(0, count($userIds), '?'));

            $stmtUserRoles = $this->pdo->prepare("
                SELECT ur.`user_id`, r.`role_name`, r.`display_name_ar`
                FROM `user_roles` ur
                JOIN `roles` r ON ur.`role_id` = r.`id`
                WHERE ur.`user_id` IN ({$placeholders})
                ORDER BY r.`id` ASC
            ");
            $stmtUserRoles->execute($userIds);
            $roleRows = $stmtUserRoles->fetchAll(PDO::FETCH_ASSOC);

            $rolesByUserId = [];
            foreach ($roleRows as $rRow) {
                $uid = (int)$rRow['user_id'];
                $rolesByUserId[$uid][] = [
                    'role_name'       => $rRow['role_name'],
                    'display_name_ar' => $rRow['display_name_ar'],
                ];
            }

            foreach ($users as &$user) {
                $uid = (int)$user['id'];
                $user['roles'] = $rolesByUserId[$uid] ?? [];
            }
            unset($user);
        }

        return [
            'users'       => $users,
            'total'       => $total,
            'page'        => $page,
            'per_page'    => $perPage,
            'total_pages' => $totalPages,
        ];
    }

    /**
     * Get comprehensive user details and related platform activity counts.
     *
     * @param int $userId
     * @return array|null
     */
    public function getUserDetails(int $userId): ?array
    {
        $stmt = $this->pdo->prepare('
            SELECT 
                u.`id`,
                u.`identity_type`,
                u.`identity_issuing_country_code`,
                u.`identity_number`,
                u.`full_name`,
                u.`email`,
                u.`phone_number`,
                u.`account_status`,
                u.`profile_image_path`,
                u.`created_at`,
                u.`updated_at`
            FROM `users` u
            WHERE u.`id` = :id
            LIMIT 1
        ');
        $stmt->execute([':id' => $userId]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$user) {
            return null;
        }

        // Roles
        $stmtRoles = $this->pdo->prepare('
            SELECT r.`id` AS role_id, r.`role_name`, r.`display_name_ar`, r.`description`, ur.`assigned_at`
            FROM `user_roles` ur
            JOIN `roles` r ON ur.`role_id` = r.`id`
            WHERE ur.`user_id` = :uid
            ORDER BY r.`id` ASC
        ');
        $stmtRoles->execute([':uid' => $userId]);
        $user['roles'] = $stmtRoles->fetchAll(PDO::FETCH_ASSOC) ?: [];

        // Requester Activity Counts
        $stmtReq = $this->pdo->prepare('
            SELECT 
                (SELECT COUNT(*) FROM `beneficiaries` WHERE `requester_id` = :uid1) AS beneficiaries_count,
                (SELECT COUNT(*) FROM `umrah_requests` WHERE `requester_id` = :uid2) AS requests_count
        ');
        $stmtReq->execute([':uid1' => $userId, ':uid2' => $userId]);
        $reqStats = $stmtReq->fetch(PDO::FETCH_ASSOC) ?: [];
        $user['activity_requester'] = [
            'beneficiaries_count' => (int)($reqStats['beneficiaries_count'] ?? 0),
            'requests_count'      => (int)($reqStats['requests_count'] ?? 0),
        ];

        // Performer Activity
        $stmtPerf = $this->pdo->prepare('
            SELECT pp.`id`, pp.`application_status`, pp.`experience_years`, pp.`created_at`
            FROM `performer_profiles` pp
            WHERE pp.`user_id` = :uid
            LIMIT 1
        ');
        $stmtPerf->execute([':uid' => $userId]);
        $perfProfile = $stmtPerf->fetch(PDO::FETCH_ASSOC);

        $stmtPerfAssign = $this->pdo->prepare('
            SELECT COUNT(*) FROM `request_assignments` WHERE `performer_id` = :uid
        ');
        $stmtPerfAssign->execute([':uid' => $userId]);
        $assignmentsCount = (int)$stmtPerfAssign->fetchColumn();

        $user['activity_performer'] = [
            'has_profile'        => !empty($perfProfile),
            'application_status' => $perfProfile['application_status'] ?? null,
            'experience_years'   => $perfProfile['experience_years'] ?? null,
            'assignments_count'  => $assignmentsCount,
        ];

        // Supervisor Activity
        $stmtSup = $this->pdo->prepare('
            SELECT COUNT(*) FROM `request_assignments` WHERE `assigned_by_user_id` = :uid
        ');
        $stmtSup->execute([':uid' => $userId]);
        $user['activity_supervisor'] = [
            'assigned_count' => (int)$stmtSup->fetchColumn(),
        ];

        return $user;
    }

    /**
     * Count remaining active administrators excluding a specific user ID.
     * Critical for last-admin safety protection.
     *
     * @param int $excludeUserId
     * @return int
     */
    public function countActiveAdminsExcluding(int $excludeUserId): int
    {
        $stmt = $this->pdo->prepare('
            SELECT COUNT(DISTINCT ur.`user_id`)
            FROM `user_roles` ur
            JOIN `roles` r ON ur.`role_id` = r.`id`
            JOIN `users` u ON ur.`user_id` = u.`id`
            WHERE r.`role_name` = "admin"
              AND u.`account_status` = "active"
              AND u.`id` != :exclude_id
        ');
        $stmt->execute([':exclude_id' => $excludeUserId]);
        return (int)$stmt->fetchColumn();
    }

    /**
     * Check if user currently holds a specific role code.
     *
     * @param int $userId
     * @param string $roleCode
     * @return bool
     */
    public function userHasRole(int $userId, string $roleCode): bool
    {
        $stmt = $this->pdo->prepare('
            SELECT COUNT(*)
            FROM `user_roles` ur
            JOIN `roles` r ON ur.`role_id` = r.`id`
            WHERE ur.`user_id` = :uid AND r.`role_name` = :role
        ');
        $stmt->execute([':uid' => $userId, ':role' => $roleCode]);
        return (int)$stmt->fetchColumn() > 0;
    }

    /**
     * Update account status for a user.
     *
     * @param int $userId
     * @param string $status
     * @return bool
     */
    public function updateStatus(int $userId, string $status): bool
    {
        $stmt = $this->pdo->prepare('
            UPDATE `users`
            SET `account_status` = :status
            WHERE `id` = :id
        ');
        return $stmt->execute([
            ':status' => $status,
            ':id'     => $userId,
        ]);
    }

    /**
     * Assign a role to user by role code.
     *
     * @param int $userId
     * @param string $roleCode
     * @param int|null $assignedBy
     * @return bool
     */
    public function addRole(int $userId, string $roleCode, ?int $assignedBy = null): bool
    {
        $stmtRole = $this->pdo->prepare('SELECT `id` FROM `roles` WHERE `role_name` = :role LIMIT 1');
        $stmtRole->execute([':role' => $roleCode]);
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
            ':by'  => $assignedBy,
        ]);
    }

    /**
     * Remove a role from user by role code.
     *
     * @param int $userId
     * @param string $roleCode
     * @return bool
     */
    public function removeRole(int $userId, string $roleCode): bool
    {
        $stmtRole = $this->pdo->prepare('SELECT `id` FROM `roles` WHERE `role_name` = :role LIMIT 1');
        $stmtRole->execute([':role' => $roleCode]);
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
     * Get underlying PDO instance for transaction orchestration.
     *
     * @return PDO
     */
    public function getConnection(): PDO
    {
        return $this->pdo;
    }

    /**
     * Insert an audit log entry within the active database transaction.
     * Throws or returns false on failure so the calling transaction can be safely rolled back.
     * Never records passwords, hashes, tokens, or raw session internals.
     *
     * @param int $adminId Acting admin ID
     * @param string $actionType Action code (e.g. 'update_user_status', 'add_user_role', 'remove_user_role')
     * @param string $targetEntity Target entity name ('users')
     * @param int $targetId Target record PK
     * @param array $details Contextual non-sensitive payload
     * @return bool
     */
    public function insertAudit(int $adminId, string $actionType, string $targetEntity, int $targetId, array $details = []): bool
    {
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
                "admin",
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
            ':user_id'       => $adminId,
            ':action_type'   => $actionType,
            ':target_entity' => $targetEntity,
            ':target_id'     => $targetId,
            ':ip_address'    => $ip,
            ':user_agent'    => $ua,
            ':details_json'  => $json,
        ]);
    }

    /**
     * Backward-compatible audit log write wrapper.
     *
     * @param int $adminId
     * @param string $actionType
     * @param string $targetEntity
     * @param int $targetId
     * @param array $details
     * @return void
     */
    public function logAudit(int $adminId, string $actionType, string $targetEntity, int $targetId, array $details = []): void
    {
        try {
            $this->insertAudit($adminId, $actionType, $targetEntity, $targetId, $details);
        } catch (\Throwable $e) {
            error_log('INABA Audit Log write error: ' . $e->getMessage());
        }
    }

    /**
     * Compute comprehensive referential dependency eligibility for permanent account deletion.
     * Evaluates all tables referencing users.id in the inaba_db schema.
     *
     * @param int $userId
     * @return array
     */
    public function getPermanentDeletionEligibility(int $userId): array
    {
        // 1. Protected Business Domain Dependencies (Any > 0 MUST BLOCK deletion)
        $queries = [
            'requests_owned'          => 'SELECT COUNT(*) FROM `umrah_requests` WHERE `requester_id` = :uid',
            'assignments_performed'   => 'SELECT COUNT(*) FROM `request_assignments` WHERE `performer_id` = :uid',
            'assignments_supervised'  => 'SELECT COUNT(*) FROM `request_assignments` WHERE `assigned_by_user_id` = :uid',
            'step_verifications'      => 'SELECT COUNT(*) FROM `request_step_progress` WHERE `verified_by_user_id` = :uid',
            'evidence_verifications'  => 'SELECT COUNT(*) FROM `step_evidences` WHERE `verified_by_user_id` = :uid',
            'document_reviews'        => 'SELECT COUNT(*) FROM `request_documents` WHERE `reviewed_by_user_id` = :uid',
            'status_history_changes'  => 'SELECT COUNT(*) FROM `request_status_history` WHERE `changed_by_user_id` = :uid',
            'certificates_issued'     => 'SELECT COUNT(*) FROM `completion_certificates` WHERE `issued_by_user_id` = :uid',
            'performer_reviews'       => 'SELECT COUNT(*) FROM `performer_profiles` WHERE `reviewed_by` = :uid',
            'performer_doc_reviews'   => 'SELECT COUNT(*) FROM `performer_documents` WHERE `reviewed_by_user_id` = :uid',
            'audit_logs_actor'        => 'SELECT COUNT(*) FROM `audit_logs` WHERE `user_id` = :uid',
            'roles_assigned'          => 'SELECT COUNT(*) FROM `user_roles` WHERE `assigned_by` = :uid',
            'payments_linked'         => 'SELECT COUNT(*) FROM `payments` p JOIN `umrah_requests` ur ON p.`request_id` = ur.`id` WHERE ur.`requester_id` = :uid',
        ];

        $blockingCounts = [];
        $hasBlockingDependencies = false;

        foreach ($queries as $key => $sql) {
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute([':uid' => $userId]);
            $count = (int)$stmt->fetchColumn();
            $blockingCounts[$key] = $count;
            if ($count > 0) {
                $hasBlockingDependencies = true;
            }
        }

        // 2. Safe Account-Local Dependencies (Cleaned up during atomic deletion if eligible)
        $safeQueries = [
            'roles'               => 'SELECT COUNT(*) FROM `user_roles` WHERE `user_id` = :uid',
            'notifications'       => 'SELECT COUNT(*) FROM `notifications` WHERE `user_id` = :uid',
            'performer_profiles'  => 'SELECT COUNT(*) FROM `performer_profiles` WHERE `user_id` = :uid',
            'performer_documents' => 'SELECT COUNT(*) FROM `performer_documents` pd JOIN `performer_profiles` pp ON pd.`performer_profile_id` = pp.`id` WHERE pp.`user_id` = :uid',
            'beneficiaries'       => 'SELECT COUNT(*) FROM `beneficiaries` WHERE `requester_id` = :uid',
        ];

        $safeCounts = [];
        foreach ($safeQueries as $key => $sql) {
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute([':uid' => $userId]);
            $safeCounts[$key] = (int)$stmt->fetchColumn();
        }

        return [
            'eligible'        => !$hasBlockingDependencies,
            'blocking_counts' => $blockingCounts,
            'safe_counts'     => $safeCounts,
        ];
    }

    /**
     * Atomically purge safe account-local dependencies and permanently delete the user record.
     * Writes an audit log record for the acting administrator within the transaction.
     * Assumes an active transaction is managed by the caller.
     *
     * @param int $targetUserId
     * @param int $actingAdminId
     * @param array $safeDetails Contextual non-sensitive payload for audit log
     * @return bool
     */
    public function executePermanentDelete(int $targetUserId, int $actingAdminId, array $safeDetails = []): bool
    {
        // 1. Delete safe account-local notifications
        $stmtNotif = $this->pdo->prepare('DELETE FROM `notifications` WHERE `user_id` = :uid');
        $stmtNotif->execute([':uid' => $targetUserId]);

        // 2. Delete safe performer onboarding documents
        $stmtPerfDocs = $this->pdo->prepare('
            DELETE pd FROM `performer_documents` pd 
            JOIN `performer_profiles` pp ON pd.`performer_profile_id` = pp.`id` 
            WHERE pp.`user_id` = :uid
        ');
        $stmtPerfDocs->execute([':uid' => $targetUserId]);

        // 3. Delete safe performer onboarding profile
        $stmtPerfProf = $this->pdo->prepare('DELETE FROM `performer_profiles` WHERE `user_id` = :uid');
        $stmtPerfProf->execute([':uid' => $targetUserId]);

        // 4. Delete orphan draft beneficiaries (only safe if 0 requests exist)
        $stmtBenef = $this->pdo->prepare('DELETE FROM `beneficiaries` WHERE `requester_id` = :uid');
        $stmtBenef->execute([':uid' => $targetUserId]);

        // 5. Delete RBAC user roles mappings
        $stmtRoles = $this->pdo->prepare('DELETE FROM `user_roles` WHERE `user_id` = :uid');
        $stmtRoles->execute([':uid' => $targetUserId]);

        // 6. Hard delete target record from users table
        $stmtUser = $this->pdo->prepare('DELETE FROM `users` WHERE `id` = :uid');
        $stmtUser->execute([':uid' => $targetUserId]);

        if ($stmtUser->rowCount() !== 1) {
            return false;
        }

        // 7. Write audit log for acting admin
        return $this->insertAudit(
            $actingAdminId,
            'admin_permanently_delete_user',
            'users',
            $targetUserId,
            $safeDetails
        );
    }
}

