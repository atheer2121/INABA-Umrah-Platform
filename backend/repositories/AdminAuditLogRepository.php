<?php
/**
 * INABA (إنابة) — Admin Audit Log Repository
 * Encapsulates read-only database queries for immutable audit trail,
 * summary metrics, server-side filtering, and relational actor inspection.
 *
 * CRITICAL SEMANTICS & IMMUTABILITY:
 * - audit_logs is an immutable audit trail. NO mutation or delete operations exist.
 * - audit_logs.user_id is nullable (ON DELETE SET NULL). user_id = NULL indicates
 *   an unlinked actor (e.g. deleted user account or system/unauthenticated event).
 * - actor_role_snapshot is historical truth and must NOT be overwritten by current roles.
 */

class AdminAuditLogRepository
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
     * Retrieve aggregate summary metrics from audit_logs table.
     *
     * @return array
     */
    public function getSummaryMetrics(): array
    {
        // 1. Total audit records recorded
        $stmtTotal = $this->pdo->query('SELECT COUNT(*) FROM `audit_logs`');
        $total = (int)$stmtTotal->fetchColumn();

        // 2. Events recorded today
        $stmtToday = $this->pdo->query('SELECT COUNT(*) FROM `audit_logs` WHERE DATE(`created_at`) = CURRENT_DATE()');
        $today = (int)$stmtToday->fetchColumn();

        // 3. Events with a linked actor (user_id IS NOT NULL)
        $stmtLinked = $this->pdo->query('SELECT COUNT(*) FROM `audit_logs` WHERE `user_id` IS NOT NULL');
        $linked = (int)$stmtLinked->fetchColumn();

        // 4. Events with no linked actor (user_id IS NULL)
        $stmtUnlinked = $this->pdo->query('SELECT COUNT(*) FROM `audit_logs` WHERE `user_id` IS NULL');
        $unlinked = (int)$stmtUnlinked->fetchColumn();

        return [
            'total'          => $total,
            'today'          => $today,
            'linked_actor'   => $linked,
            'unlinked_actor' => $unlinked,
        ];
    }

    /**
     * Retrieve list of distinct action types currently present in audit_logs.
     *
     * @return array
     */
    public function getDistinctActionTypes(): array
    {
        $stmt = $this->pdo->query('SELECT DISTINCT `action_type` FROM `audit_logs` WHERE `action_type` IS NOT NULL ORDER BY `action_type` ASC');
        return $stmt->fetchAll(PDO::FETCH_COLUMN) ?: [];
    }

    /**
     * Retrieve list of distinct target entities currently present in audit_logs.
     *
     * @return array
     */
    public function getDistinctTargetEntities(): array
    {
        $stmt = $this->pdo->query('SELECT DISTINCT `target_entity` FROM `audit_logs` WHERE `target_entity` IS NOT NULL ORDER BY `target_entity` ASC');
        return $stmt->fetchAll(PDO::FETCH_COLUMN) ?: [];
    }

    /**
     * Retrieve list of distinct actor role snapshots currently present in audit_logs.
     *
     * @return array
     */
    public function getDistinctRoleSnapshots(): array
    {
        $stmt = $this->pdo->query('SELECT DISTINCT `actor_role_snapshot` FROM `audit_logs` WHERE `actor_role_snapshot` IS NOT NULL ORDER BY `actor_role_snapshot` ASC');
        return $stmt->fetchAll(PDO::FETCH_COLUMN) ?: [];
    }

    /**
     * Retrieve list of distinct actor users who appear in audit history.
     * Includes all linked historical actors regardless of current account status
     * (active, suspended, pending) so historical filters remain comprehensive.
     *
     * @return array
     */
    public function getDistinctActors(): array
    {
        $stmt = $this->pdo->query('
            SELECT DISTINCT u.`id`, u.`full_name`, u.`email`, u.`account_status`
            FROM `audit_logs` a
            INNER JOIN `users` u ON a.`user_id` = u.`id`
            ORDER BY u.`full_name` ASC
        ');
        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

    /**
     * Build parameterized WHERE clause and binding parameters based on filter options.
     *
     * @param array $filters
     * @return array [string $whereClause, array $params]
     */
    protected function buildWhereClause(array $filters): array
    {
        $conditions = [];
        $params = [];

        // 1. Full-text search across action_type, target_entity, ip_address, actor name, actor email, or target_id
        if (!empty($filters['q'])) {
            $isNumeric = ctype_digit($filters['q']);
            if ($isNumeric) {
                $conditions[] = '(
                    a.`action_type` LIKE :search 
                    OR a.`target_entity` LIKE :search 
                    OR a.`ip_address` LIKE :search 
                    OR u.`full_name` LIKE :search 
                    OR u.`email` LIKE :search 
                    OR a.`target_id` = :target_id_exact
                )';
                $params['search'] = '%' . $filters['q'] . '%';
                $params['target_id_exact'] = (int)$filters['q'];
            } else {
                $conditions[] = '(
                    a.`action_type` LIKE :search 
                    OR a.`target_entity` LIKE :search 
                    OR a.`ip_address` LIKE :search 
                    OR u.`full_name` LIKE :search 
                    OR u.`email` LIKE :search
                )';
                $params['search'] = '%' . $filters['q'] . '%';
            }
        }

        // 2. Actor filter: specific user_id or 'unlinked'
        if (!empty($filters['actor'])) {
            if ($filters['actor'] === 'unlinked') {
                $conditions[] = 'a.`user_id` IS NULL';
            } elseif (ctype_digit($filters['actor'])) {
                $conditions[] = 'a.`user_id` = :actor_user_id';
                $params['actor_user_id'] = (int)$filters['actor'];
            }
        }

        // 3. Historical role snapshot filter
        if (!empty($filters['role'])) {
            $conditions[] = 'a.`actor_role_snapshot` = :role_snapshot';
            $params['role_snapshot'] = $filters['role'];
        }

        // 4. Action type filter
        if (!empty($filters['action'])) {
            $conditions[] = 'a.`action_type` = :action_type';
            $params['action_type'] = $filters['action'];
        }

        // 5. Target entity filter
        if (!empty($filters['entity'])) {
            $conditions[] = 'a.`target_entity` = :target_entity';
            $params['target_entity'] = $filters['entity'];
        }

        // 6. Creation date filter
        if (!empty($filters['date'])) {
            if ($filters['date'] === 'today') {
                $conditions[] = 'DATE(a.`created_at`) = CURRENT_DATE()';
            } elseif ($filters['date'] === 'last_7_days') {
                $conditions[] = 'a.`created_at` >= DATE_SUB(CURRENT_DATE(), INTERVAL 7 DAY)';
            } elseif ($filters['date'] === 'last_30_days') {
                $conditions[] = 'a.`created_at` >= DATE_SUB(CURRENT_DATE(), INTERVAL 30 DAY)';
            } elseif ($filters['date'] === 'this_month') {
                $conditions[] = 'MONTH(a.`created_at`) = MONTH(CURRENT_DATE()) AND YEAR(a.`created_at`) = YEAR(CURRENT_DATE())';
            }
        }

        $whereSql = !empty($conditions) ? 'WHERE ' . implode(' AND ', $conditions) : '';
        return [$whereSql, $params];
    }

    /**
     * Retrieve paginated audit log records with actor context.
     *
     * @param array $filters
     * @param int $page
     * @param int $perPage
     * @return array
     */
    public function getAuditLogsPaginated(array $filters = [], int $page = 1, int $perPage = 20): array
    {
        [$whereSql, $params] = $this->buildWhereClause($filters);

        // Count total matching records
        $countSql = "
            SELECT COUNT(*) 
            FROM `audit_logs` a
            LEFT JOIN `users` u ON a.`user_id` = u.`id`
            {$whereSql}
        ";
        $stmtCount = $this->pdo->prepare($countSql);
        foreach ($params as $key => $val) {
            $paramType = is_int($val) ? PDO::PARAM_INT : PDO::PARAM_STR;
            $stmtCount->bindValue(':' . $key, $val, $paramType);
        }
        $stmtCount->execute();
        $total = (int)$stmtCount->fetchColumn();

        $page = max(1, $page);
        $perPage = max(1, min(100, $perPage));
        $totalPages = (int)ceil($total / $perPage);
        if ($totalPages < 1) {
            $totalPages = 1;
        }
        if ($page > $totalPages) {
            $page = $totalPages;
        }
        $offset = ($page - 1) * $perPage;

        // Canonical chronological sort order based on created_at with id tie-breaking
        $sortOrder = 'a.`created_at` DESC, a.`id` DESC';
        if (!empty($filters['sort'])) {
            if ($filters['sort'] === 'oldest') {
                $sortOrder = 'a.`created_at` ASC, a.`id` ASC';
            } elseif ($filters['sort'] === 'action') {
                $sortOrder = 'a.`action_type` ASC, a.`created_at` DESC, a.`id` DESC';
            } elseif ($filters['sort'] === 'actor') {
                $sortOrder = 'u.`full_name` ASC, a.`created_at` DESC, a.`id` DESC';
            }
        }

        // Query paginated items
        $sql = "
            SELECT 
                a.`id`,
                a.`user_id`,
                a.`actor_role_snapshot`,
                a.`action_type`,
                a.`target_entity`,
                a.`target_id`,
                a.`ip_address`,
                a.`user_agent`,
                a.`details_json`,
                a.`created_at`,
                u.`full_name` AS actor_name,
                u.`email` AS actor_email
            FROM `audit_logs` a
            LEFT JOIN `users` u ON a.`user_id` = u.`id`
            {$whereSql}
            ORDER BY {$sortOrder}
            LIMIT :limit OFFSET :offset
        ";

        $stmt = $this->pdo->prepare($sql);
        foreach ($params as $key => $val) {
            $paramType = is_int($val) ? PDO::PARAM_INT : PDO::PARAM_STR;
            $stmt->bindValue(':' . $key, $val, $paramType);
        }
        $stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();

        $items = $stmt->fetchAll(PDO::FETCH_ASSOC);

        return [
            'items'       => $items,
            'total'       => $total,
            'page'        => $page,
            'per_page'    => $perPage,
            'total_pages' => $totalPages,
        ];
    }

    /**
     * Retrieve full details of a single audit log event.
     *
     * @param int $id
     * @return array|null
     */
    public function getAuditLogDetails(int $id): ?array
    {
        $sql = '
            SELECT 
                a.`id`,
                a.`user_id`,
                a.`actor_role_snapshot`,
                a.`action_type`,
                a.`target_entity`,
                a.`target_id`,
                a.`ip_address`,
                a.`user_agent`,
                a.`details_json`,
                a.`created_at`,
                u.`full_name` AS actor_name,
                u.`email` AS actor_email,
                u.`account_status` AS actor_account_status
            FROM `audit_logs` a
            LEFT JOIN `users` u ON a.`user_id` = u.`id`
            WHERE a.`id` = :id
            LIMIT 1
        ';

        $stmt = $this->pdo->prepare($sql);
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        $stmt->execute();

        $record = $stmt->fetch(PDO::FETCH_ASSOC);
        return $record ?: null;
    }

    /**
     * Check whether a target entity record still exists in the active database.
     *
     * @param string $entity
     * @param int $targetId
     * @return bool
     */
    public function checkTargetExists(string $entity, int $targetId): bool
    {
        if ($targetId <= 0) {
            return false;
        }

        $tableMap = [
            'users'                   => 'users',
            'umrah_requests'          => 'umrah_requests',
            'request_assignments'     => 'request_assignments',
            'performer_profiles'      => 'performer_profiles',
            'payments'                => 'payments',
            'completion_certificates' => 'completion_certificates',
        ];

        if (!isset($tableMap[$entity])) {
            return false;
        }

        $table = $tableMap[$entity];
        $stmt = $this->pdo->prepare("SELECT 1 FROM `{$table}` WHERE `id` = :id LIMIT 1");
        $stmt->bindValue(':id', $targetId, PDO::PARAM_INT);
        $stmt->execute();

        return (bool)$stmt->fetchColumn();
    }
}
