<?php
/**
 * INABA (إنابة) — Admin Notification Repository
 * Encapsulates read-only database queries for platform notifications,
 * summary metrics, server-side search, filtering, and relational detail aggregations.
 *
 * CRITICAL RELATIONAL INTEGRITY & SEMANTICS:
 * - notifications.is_read represents whether the recipient user has read the message.
 * - Admin inspection NEVER modifies is_read.
 * - This repository is strictly observational and read-only.
 */

class AdminNotificationRepository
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
     * Retrieve aggregate summary metrics from notifications table.
     *
     * @return array
     */
    public function getSummaryMetrics(): array
    {
        // 1. Total notifications recorded
        $stmtTotal = $this->pdo->query('SELECT COUNT(*) FROM `notifications`');
        $total = (int)$stmtTotal->fetchColumn();

        // 2. Unread by recipient users (is_read = 0)
        $stmtUnread = $this->pdo->query('SELECT COUNT(*) FROM `notifications` WHERE `is_read` = 0');
        $unread = (int)$stmtUnread->fetchColumn();

        // 3. Read by recipient users (is_read = 1)
        $stmtRead = $this->pdo->query('SELECT COUNT(*) FROM `notifications` WHERE `is_read` = 1');
        $read = (int)$stmtRead->fetchColumn();

        // 4. Notifications created today (DATE(created_at) = CURRENT_DATE())
        $stmtToday = $this->pdo->query('SELECT COUNT(*) FROM `notifications` WHERE DATE(`created_at`) = CURRENT_DATE()');
        $today = (int)$stmtToday->fetchColumn();

        return [
            'total'   => $total,
            'unread'  => $unread,
            'read'    => $read,
            'today'   => $today,
        ];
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

        // 1. Full-text search across title, message, recipient name, recipient email, and request number
        if (!empty($filters['q'])) {
            $conditions[] = '(
                n.`title` LIKE :search 
                OR n.`message` LIKE :search 
                OR u.`full_name` LIKE :search 
                OR u.`email` LIKE :search 
                OR ur.`request_number` LIKE :search
            )';
            $params['search'] = '%' . $filters['q'] . '%';
        }

        // 2. Notification Type Filter (whitelisted against schema enum)
        $validTypes = ['status_update', 'assignment', 'document_review', 'system'];
        if (!empty($filters['type']) && in_array($filters['type'], $validTypes, true)) {
            $conditions[] = 'n.`notification_type` = :notif_type';
            $params['notif_type'] = $filters['type'];
        }

        // 3. Read State Filter (is_read = 0 or 1)
        if (isset($filters['read_state']) && $filters['read_state'] !== '' && $filters['read_state'] !== 'all') {
            if ($filters['read_state'] === 'unread' || $filters['read_state'] === '0') {
                $conditions[] = 'n.`is_read` = 0';
            } elseif ($filters['read_state'] === 'read' || $filters['read_state'] === '1') {
                $conditions[] = 'n.`is_read` = 1';
            }
        }

        // 4. Creation Date Filter
        if (!empty($filters['date'])) {
            if ($filters['date'] === 'today') {
                $conditions[] = 'DATE(n.`created_at`) = CURRENT_DATE()';
            } elseif ($filters['date'] === 'last_7_days') {
                $conditions[] = 'n.`created_at` >= DATE_SUB(CURRENT_DATE(), INTERVAL 7 DAY)';
            } elseif ($filters['date'] === 'last_30_days') {
                $conditions[] = 'n.`created_at` >= DATE_SUB(CURRENT_DATE(), INTERVAL 30 DAY)';
            }
        }

        $whereSql = !empty($conditions) ? 'WHERE ' . implode(' AND ', $conditions) : '';
        return [$whereSql, $params];
    }

    /**
     * Retrieve paginated notification records with recipient and request context.
     *
     * @param array $filters
     * @param int $page
     * @param int $perPage
     * @return array
     */
    public function getNotificationsPaginated(array $filters = [], int $page = 1, int $perPage = 20): array
    {
        [$whereSql, $params] = $this->buildWhereClause($filters);

        // Count total matching records
        $countSql = "
            SELECT COUNT(*) 
            FROM `notifications` n
            INNER JOIN `users` u ON n.`user_id` = u.`id`
            LEFT JOIN `umrah_requests` ur ON n.`related_request_id` = ur.`id`
            {$whereSql}
        ";
        $stmtCount = $this->pdo->prepare($countSql);
        foreach ($params as $key => $val) {
            $stmtCount->bindValue(':' . $key, $val, PDO::PARAM_STR);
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

        // Determine sort order safely
        $sortOrder = 'n.`id` DESC';
        if (!empty($filters['sort'])) {
            if ($filters['sort'] === 'oldest') {
                $sortOrder = 'n.`id` ASC';
            } elseif ($filters['sort'] === 'recipient') {
                $sortOrder = 'u.`full_name` ASC, n.`id` DESC';
            }
        }

        // Query paginated items
        $sql = "
            SELECT 
                n.`id`,
                n.`user_id`,
                n.`title`,
                n.`message`,
                n.`notification_type`,
                n.`is_read`,
                n.`related_request_id`,
                n.`created_at`,
                u.`full_name` AS recipient_name,
                u.`email` AS recipient_email,
                u.`phone_number` AS recipient_phone,
                u.`account_status` AS recipient_account_status,
                ur.`request_number`,
                ur.`current_status` AS request_status
            FROM `notifications` n
            INNER JOIN `users` u ON n.`user_id` = u.`id`
            LEFT JOIN `umrah_requests` ur ON n.`related_request_id` = ur.`id`
            {$whereSql}
            ORDER BY {$sortOrder}
            LIMIT :limit OFFSET :offset
        ";

        $stmt = $this->pdo->prepare($sql);
        foreach ($params as $key => $val) {
            $stmt->bindValue(':' . $key, $val, PDO::PARAM_STR);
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
     * Retrieve full details of a single notification record.
     * Note: Does NOT modify recipient is_read status.
     *
     * @param int $id
     * @return array|null
     */
    public function getNotificationDetails(int $id): ?array
    {
        $sql = '
            SELECT 
                n.`id`,
                n.`user_id`,
                n.`title`,
                n.`message`,
                n.`notification_type`,
                n.`is_read`,
                n.`related_request_id`,
                n.`created_at`,
                u.`full_name` AS recipient_name,
                u.`email` AS recipient_email,
                u.`phone_number` AS recipient_phone,
                u.`account_status` AS recipient_account_status,
                ur.`request_number`,
                ur.`current_status` AS request_status,
                b.`full_name` AS beneficiary_name
            FROM `notifications` n
            INNER JOIN `users` u ON n.`user_id` = u.`id`
            LEFT JOIN `umrah_requests` ur ON n.`related_request_id` = ur.`id`
            LEFT JOIN `beneficiaries` b ON ur.`beneficiary_id` = b.`id`
            WHERE n.`id` = :id
            LIMIT 1
        ';

        $stmt = $this->pdo->prepare($sql);
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        $stmt->execute();

        $record = $stmt->fetch(PDO::FETCH_ASSOC);
        return $record ?: null;
    }
}
