<?php
/**
 * INABA (إنابة) — User Notification Repository
 * Encapsulates authenticated-user notifications database queries.
 * Strictly scoped to the authenticated user's ID (Auth::id()).
 *
 * CRITICAL DOMAIN SEPARATION:
 * - This repository is strictly for personal user notification previews and centers.
 * - Every query enforces user_id = :user_id via prepared statements.
 * - Does NOT perform cross-user observability (owned by AdminNotificationRepository).
 * - Read/fetch operations NEVER mutate is_read.
 */

class UserNotificationRepository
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
     * Count unread notifications for a specific user.
     *
     * @param int $userId
     * @return int
     */
    public function getUnreadCount(int $userId): int
    {
        if ($userId <= 0) {
            return 0;
        }

        $stmt = $this->pdo->prepare('
            SELECT COUNT(*) 
            FROM `notifications` 
            WHERE `user_id` = :user_id AND `is_read` = 0
        ');
        $stmt->bindValue(':user_id', $userId, PDO::PARAM_INT);
        $stmt->execute();

        return (int)$stmt->fetchColumn();
    }

    /**
     * Retrieve the latest notification records for a specific user.
     *
     * @param int $userId
     * @param int $limit Default is 5
     * @return array
     */
    public function getLatestNotifications(int $userId, int $limit = 5): array
    {
        if ($userId <= 0) {
            return [];
        }

        $limit = max(1, min(20, $limit));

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
                r.`request_number`
            FROM `notifications` n
            LEFT JOIN `umrah_requests` r ON n.`related_request_id` = r.`id`
            WHERE n.`user_id` = :user_id
            ORDER BY n.`created_at` DESC, n.`id` DESC
            LIMIT :limit
        ';

        $stmt = $this->pdo->prepare($sql);
        $stmt->bindValue(':user_id', $userId, PDO::PARAM_INT);
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

    /**
     * Retrieve paginated notifications belonging strictly to the specified user.
     * Supports optional status filtering ('all', 'unread', 'read').
     *
     * @param int $userId
     * @param int $page
     * @param int $perPage
     * @param string|null $filter
     * @return array [total, items, page, perPage, totalPages]
     */
    public function getUserNotificationsPaginated(int $userId, int $page = 1, int $perPage = 10, ?string $filter = null): array
    {
        if ($userId <= 0) {
            return [
                'total'      => 0,
                'items'      => [],
                'page'       => 1,
                'perPage'    => $perPage,
                'totalPages' => 1,
            ];
        }

        $page = max(1, $page);
        $perPage = max(1, min(50, $perPage));

        $filterSql = '';
        if ($filter === 'unread') {
            $filterSql = ' AND n.`is_read` = 0';
        } elseif ($filter === 'read') {
            $filterSql = ' AND n.`is_read` = 1';
        }

        // Count total matching items
        $countSql = "
            SELECT COUNT(*) 
            FROM `notifications` n 
            WHERE n.`user_id` = :user_id {$filterSql}
        ";
        $stmtCount = $this->pdo->prepare($countSql);
        $stmtCount->bindValue(':user_id', $userId, PDO::PARAM_INT);
        $stmtCount->execute();
        $total = (int)$stmtCount->fetchColumn();

        $totalPages = (int)ceil($total / $perPage);
        if ($totalPages < 1) {
            $totalPages = 1;
        }
        if ($page > $totalPages) {
            $page = $totalPages;
        }
        $offset = ($page - 1) * $perPage;

        // Fetch paginated records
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
                r.`request_number`
            FROM `notifications` n
            LEFT JOIN `umrah_requests` r ON n.`related_request_id` = r.`id`
            WHERE n.`user_id` = :user_id {$filterSql}
            ORDER BY n.`created_at` DESC, n.`id` DESC
            LIMIT :limit OFFSET :offset
        ";

        $stmt = $this->pdo->prepare($sql);
        $stmt->bindValue(':user_id', $userId, PDO::PARAM_INT);
        $stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();

        $items = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

        return [
            'total'      => $total,
            'items'      => $items,
            'page'       => $page,
            'perPage'    => $perPage,
            'totalPages' => $totalPages,
        ];
    }

    /**
     * Mark an individual notification as read.
     * Enforces strict ownership check (id = :id AND user_id = :user_id).
     *
     * @param int $notificationId
     * @param int $userId
     * @return bool
     */
    public function markAsRead(int $notificationId, int $userId): bool
    {
        if ($notificationId <= 0 || $userId <= 0) {
            return false;
        }

        $stmt = $this->pdo->prepare('
            UPDATE `notifications`
            SET `is_read` = 1
            WHERE `id` = :id AND `user_id` = :user_id
        ');
        $stmt->bindValue(':id', $notificationId, PDO::PARAM_INT);
        $stmt->bindValue(':user_id', $userId, PDO::PARAM_INT);

        return $stmt->execute();
    }

    /**
     * Mark all unread notifications as read for a specific user.
     * Strictly scoped to user_id = :user_id.
     *
     * @param int $userId
     * @param PDO|null $externalPdo Optional transactional PDO connection
     * @return bool
     */
    public function markAllAsRead(int $userId, ?PDO $externalPdo = null): bool
    {
        if ($userId <= 0) {
            return false;
        }

        $pdo = $externalPdo ?? $this->pdo;
        $stmt = $pdo->prepare('
            UPDATE `notifications`
            SET `is_read` = 1
            WHERE `user_id` = :user_id AND `is_read` = 0
        ');
        $stmt->bindValue(':user_id', $userId, PDO::PARAM_INT);

        return $stmt->execute();
    }

    /**
     * Create a new in-app notification row strictly adhering to literal schema columns.
     * Does NOT generate HTML inside DB values.
     *
     * @param int $userId Recipient user ID (server-derived)
     * @param string $title Notification summary title (max 120 chars)
     * @param string $message Detailed notification message text
     * @param string $notificationType ENUM: 'status_update', 'assignment', 'document_review', 'system'
     * @param int|null $relatedRequestId Optional foreign key link to umrah_requests.id
     * @param PDO|null $externalPdo Optional transactional PDO connection
     * @return int Inserted notification ID, or 0 on failure
     */
    public function create(
        int $userId,
        string $title,
        string $message,
        string $notificationType = 'system',
        ?int $relatedRequestId = null,
        ?PDO $externalPdo = null
    ): int {
        if ($userId <= 0 || empty(trim($title)) || empty(trim($message))) {
            return 0;
        }

        $validTypes = ['status_update', 'assignment', 'document_review', 'system'];
        if (!in_array($notificationType, $validTypes, true)) {
            $notificationType = 'system';
        }

        $cleanTitle = mb_substr(trim($title), 0, 120);
        $cleanMessage = trim($message);
        $reqId = ($relatedRequestId !== null && $relatedRequestId > 0) ? $relatedRequestId : null;

        $pdo = $externalPdo ?? $this->pdo;
        $stmt = $pdo->prepare('
            INSERT INTO `notifications` (
                `user_id`,
                `title`,
                `message`,
                `notification_type`,
                `is_read`,
                `related_request_id`,
                `created_at`
            ) VALUES (
                :user_id,
                :title,
                :message,
                :notification_type,
                0,
                :related_request_id,
                CURRENT_TIMESTAMP
            )
        ');

        $stmt->bindValue(':user_id', $userId, PDO::PARAM_INT);
        $stmt->bindValue(':title', $cleanTitle, PDO::PARAM_STR);
        $stmt->bindValue(':message', $cleanMessage, PDO::PARAM_STR);
        $stmt->bindValue(':notification_type', $notificationType, PDO::PARAM_STR);
        if ($reqId !== null) {
            $stmt->bindValue(':related_request_id', $reqId, PDO::PARAM_INT);
        } else {
            $stmt->bindValue(':related_request_id', null, PDO::PARAM_NULL);
        }

        $ok = $stmt->execute();
        if (!$ok) {
            return 0;
        }

        return (int)$pdo->lastInsertId();
    }

    /**
     * Check if a specific notification already exists for a user and request.
     * Used for duplicate / replay prevention.
     *
     * @param int $userId
     * @param string $title
     * @param int|null $relatedRequestId
     * @param PDO|null $externalPdo
     * @return bool
     */
    public function hasNotification(int $userId, string $title, ?int $relatedRequestId = null, ?PDO $externalPdo = null, ?string $messageMatch = null): bool
    {
        if ($userId <= 0) {
            return false;
        }

        $pdo = $externalPdo ?? $this->pdo;
        $sql = '
            SELECT 1 
            FROM `notifications` 
            WHERE `user_id` = :user_id 
              AND `title` = :title
        ';
        $params = [
            ':user_id' => $userId,
            ':title'   => mb_substr(trim($title), 0, 120),
        ];

        if ($relatedRequestId !== null && $relatedRequestId > 0) {
            $sql .= ' AND `related_request_id` = :req_id';
            $params[':req_id'] = $relatedRequestId;
        }

        if ($messageMatch !== null && $messageMatch !== '') {
            $sql .= ' AND `message` = :msg_match';
            $params[':msg_match'] = $messageMatch;
        }

        $sql .= ' LIMIT 1';

        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);

        return (bool)$stmt->fetchColumn();
    }

    /**
     * Find single notification owned by user.
     *
     * @param int $notificationId
     * @param int $userId
     * @return array|null
     */
    public function findOwnedById(int $notificationId, int $userId): ?array
    {
        if ($notificationId <= 0 || $userId <= 0) {
            return null;
        }

        $stmt = $this->pdo->prepare('
            SELECT 
                n.`id`,
                n.`user_id`,
                n.`title`,
                n.`message`,
                n.`notification_type`,
                n.`is_read`,
                n.`related_request_id`,
                n.`created_at`,
                r.`request_number`
            FROM `notifications` n
            LEFT JOIN `umrah_requests` r ON n.`related_request_id` = r.`id`
            WHERE n.`id` = :id AND n.`user_id` = :user_id
            LIMIT 1
        ');
        $stmt->bindValue(':id', $notificationId, PDO::PARAM_INT);
        $stmt->bindValue(':user_id', $userId, PDO::PARAM_INT);
        $stmt->execute();

        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    /**
     * Resolve active or latest assignment ID for a specific performer and request.
     * Used for building direct deep links for performers.
     *
     * @param int $requestId
     * @param int $performerId
     * @return int|null
     */
    public function resolvePerformerAssignmentId(int $requestId, int $performerId): ?int
    {
        if ($requestId <= 0 || $performerId <= 0) {
            return null;
        }

        $stmt = $this->pdo->prepare('
            SELECT `id` 
            FROM `request_assignments` 
            WHERE `request_id` = :req_id 
              AND `performer_id` = :pid 
              AND `assignment_status` IN ("assigned", "accepted", "in_progress", "completed")
            ORDER BY `id` DESC 
            LIMIT 1
        ');
        $stmt->execute([':req_id' => $requestId, ':pid' => $performerId]);
        $val = $stmt->fetchColumn();

        return $val ? (int)$val : null;
    }

    /**
     * Resolve all active user IDs possessing the technical 'admin' role.
     * Enforces strict database verification against users -> user_roles -> roles.
     *
     * @param PDO|null $externalPdo Optional transactional PDO connection
     * @return int[]
     */
    public function getActiveAdminUserIds(?PDO $externalPdo = null): array
    {
        $pdo = $externalPdo ?? $this->pdo;
        $stmt = $pdo->prepare('
            SELECT DISTINCT u.`id`
            FROM `users` u
            JOIN `user_roles` ur ON u.`id` = ur.`user_id`
            JOIN `roles` r ON ur.`role_id` = r.`id`
            WHERE LOWER(TRIM(r.`role_name`)) = :role_name
              AND u.`account_status` = :status
            ORDER BY u.`id` ASC
        ');
        $stmt->execute([
            ':role_name' => 'admin',
            ':status'    => 'active',
        ]);

        return array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN) ?: []);
    }

    /**
     * Resolve all active user IDs possessing the technical 'supervisor' role.
     * Enforces strict database verification against users -> user_roles -> roles.
     *
     * @param PDO|null $externalPdo Optional transactional PDO connection
     * @return int[]
     */
    public function getActiveSupervisorUserIds(?PDO $externalPdo = null): array
    {
        $pdo = $externalPdo ?? $this->pdo;
        $stmt = $pdo->prepare('
            SELECT DISTINCT u.`id`
            FROM `users` u
            JOIN `user_roles` ur ON u.`id` = ur.`user_id`
            JOIN `roles` r ON ur.`role_id` = r.`id`
            WHERE LOWER(TRIM(r.`role_name`)) = :role_name
              AND u.`account_status` = :status
            ORDER BY u.`id` ASC
        ');
        $stmt->execute([
            ':role_name' => 'supervisor',
            ':status'    => 'active',
        ]);

        return array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN) ?: []);
    }
/**
     * Get assigned role names for a user.
     *
     * @param int $userId
     * @return array
     */
    public function getUserRoleNames(int $userId): array
    {
        if ($userId <= 0) {
            return [];
        }
        try {
            $stmt = $this->pdo->prepare('
                SELECT LOWER(TRIM(r.`role_name`))
                FROM `roles` r
                JOIN `user_roles` ur ON r.`id` = ur.`role_id`
                WHERE ur.`user_id` = :uid
            ');
            $stmt->execute([':uid' => $userId]);
            return $stmt->fetchAll(PDO::FETCH_COLUMN) ?: [];
        } catch (\Throwable $e) {
            return [];
        }
    }
}
