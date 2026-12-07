<?php
/**
 * INABA (إنابة) — Admin Contact Message Repository
 * Data access layer for contact_messages table.
 *
 * Implements:
 * - Direct table creation fallback for seamless out-of-the-box execution.
 * - Storing customer inquiries with safe auto-incrementing message_number (MSG-YYYY-XXXX).
 * - Aggregating KPI metrics (total, new/unread, pending, processed).
 * - Multi-criteria search, filtering, and pagination.
 * - Single message details lookup.
 * - Atomic status updates with administrative notes and audit trail.
 */

class AdminContactMessageRepository
{
    private PDO $pdo;

    public function __construct(?PDO $pdo = null)
    {
        $this->pdo = $pdo ?? Database::getConnection();
        $this->ensureTableExists();
    }

    /**
     * Ensure the contact_messages table exists in inaba_db.
     */
    public function ensureTableExists(): void
    {
        $sql = "
            CREATE TABLE IF NOT EXISTS `contact_messages` (
              `id` BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
              `message_number` VARCHAR(30) NOT NULL UNIQUE COMMENT 'Formatted tracking ID: e.g. MSG-2026-0001',
              `user_id` BIGINT UNSIGNED NULL COMMENT 'Authenticated user ID if logged in (NULL for guests)',
              `full_name` VARCHAR(120) NOT NULL COMMENT 'Sender full name',
              `email` VARCHAR(120) NOT NULL COMMENT 'Sender contact email',
              `subject_category` VARCHAR(60) NOT NULL DEFAULT 'general' COMMENT 'general, how_to_use, lifecycle, privacy, support',
              `message` TEXT NOT NULL COMMENT 'Complete message content',
              `status` ENUM('new', 'read', 'pending', 'processed') NOT NULL DEFAULT 'new' COMMENT 'Message lifecycle status',
              `admin_notes` TEXT NULL COMMENT 'Internal administrative handling notes',
              `handled_by_user_id` BIGINT UNSIGNED NULL COMMENT 'Administrator who processed/handled the message',
              `handled_at` DATETIME NULL COMMENT 'Timestamp when status was updated',
              `ip_address` VARCHAR(45) NULL,
              `user_agent` VARCHAR(255) NULL,
              `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
              `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
              KEY `idx_contact_messages_status` (`status`),
              KEY `idx_contact_messages_created` (`created_at`),
              KEY `idx_contact_messages_email` (`email`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Contact Us customer inquiries repository';
        ";

        try {
            $this->pdo->exec($sql);
        } catch (Throwable $e) {
            // Ignore if already created or permission denied
        }
    }

    /**
     * Create a new contact message record.
     *
     * @param array $data ['full_name', 'email', 'subject', 'message', 'user_id', 'ip', 'user_agent']
     * @return array ['success' => bool, 'id' => int, 'message_number' => string, 'error' => ?string]
     */
    public function createMessage(array $data): array
    {
        try {
            $this->pdo->beginTransaction();

            $currentYear = date('Y');
            $countStmt = $this->pdo->prepare('
                SELECT COUNT(*) FROM `contact_messages` 
                WHERE `message_number` LIKE :prefix
                FOR UPDATE
            ');
            $countStmt->execute([':prefix' => "MSG-{$currentYear}-%"]);
            $currentCount = (int)$countStmt->fetchColumn();
            $seqNumber = $currentCount + 1;
            $messageNumber = sprintf('MSG-%s-%04d', $currentYear, $seqNumber);

            $stmt = $this->pdo->prepare('
                INSERT INTO `contact_messages` (
                    `message_number`,
                    `user_id`,
                    `full_name`,
                    `email`,
                    `subject_category`,
                    `message`,
                    `status`,
                    `ip_address`,
                    `user_agent`,
                    `created_at`
                ) VALUES (
                    :msg_num,
                    :uid,
                    :fname,
                    :email,
                    :subj,
                    :msg,
                    "new",
                    :ip,
                    :ua,
                    NOW()
                )
            ');

            $stmt->execute([
                ':msg_num' => $messageNumber,
                ':uid'     => !empty($data['user_id']) ? (int)$data['user_id'] : null,
                ':fname'   => trim($data['full_name'] ?? ''),
                ':email'   => trim(strtolower($data['email'] ?? '')),
                ':subj'    => trim($data['subject'] ?? 'general'),
                ':msg'     => trim($data['message'] ?? ''),
                ':ip'      => mb_substr($data['ip'] ?? '', 0, 45),
                ':ua'      => mb_substr($data['user_agent'] ?? '', 0, 255),
            ]);

            $id = (int)$this->pdo->lastInsertId();
            $this->pdo->commit();

            return [
                'success'        => true,
                'id'             => $id,
                'message_number' => $messageNumber,
                'error'          => null,
            ];
        } catch (Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            return [
                'success'        => false,
                'id'             => 0,
                'message_number' => '',
                'error'          => $e->getMessage(),
            ];
        }
    }

    /**
     * Check if a duplicate message was submitted recently (spam/double-click prevention).
     */
    public function isDuplicateSubmission(string $email, string $message, int $windowSeconds = 60): bool
    {
        try {
            $stmt = $this->pdo->prepare('
                SELECT COUNT(*) FROM `contact_messages`
                WHERE `email` = :email
                  AND `message` = :msg
                  AND `created_at` >= (NOW() - INTERVAL :secs SECOND)
            ');
            $stmt->bindValue(':email', trim(strtolower($email)));
            $stmt->bindValue(':msg', trim($message));
            $stmt->bindValue(':secs', $windowSeconds, PDO::PARAM_INT);
            $stmt->execute();

            return ((int)$stmt->fetchColumn()) > 0;
        } catch (Throwable $e) {
            return false;
        }
    }

    /**
     * Count unread/new messages (for sidebar badge and overview).
     */
    public function getUnreadCount(): int
    {
        try {
            $stmt = $this->pdo->query("SELECT COUNT(*) FROM `contact_messages` WHERE `status` = 'new'");
            return (int)$stmt->fetchColumn();
        } catch (Throwable $e) {
            return 0;
        }
    }

    /**
     * Aggregate KPI metrics for the inbox dashboard.
     */
    public function getMetrics(): array
    {
        try {
            $stmt = $this->pdo->query("
                SELECT 
                    COUNT(*) AS total,
                    SUM(CASE WHEN `status` = 'new' THEN 1 ELSE 0 END) AS unread,
                    SUM(CASE WHEN `status` = 'read' THEN 1 ELSE 0 END) AS is_read,
                    SUM(CASE WHEN `status` = 'pending' THEN 1 ELSE 0 END) AS pending,
                    SUM(CASE WHEN `status` = 'processed' THEN 1 ELSE 0 END) AS processed
                FROM `contact_messages`
            ");
            $row = $stmt->fetch(PDO::FETCH_ASSOC);

            return [
                'total'     => (int)($row['total'] ?? 0),
                'new'       => (int)($row['unread'] ?? 0),
                'unread'    => (int)($row['unread'] ?? 0),
                'read'      => (int)($row['is_read'] ?? 0),
                'pending'   => (int)($row['pending'] ?? 0),
                'processed' => (int)($row['processed'] ?? 0),
            ];
        } catch (Throwable $e) {
            return [
                'total'     => 0,
                'new'       => 0,
                'unread'    => 0,
                'read'      => 0,
                'pending'   => 0,
                'processed' => 0,
            ];
        }
    }

    /**
     * Get paginated messages with filtering and search.
     */
    public function getPaginatedMessages(array $filters, int $page = 1, int $perPage = 15): array
    {
        $whereClauses = [];
        $params = [];

        // 1. Text search
        if (!empty($filters['q'])) {
            $term = '%' . trim($filters['q']) . '%';
            $whereClauses[] = '(`message_number` LIKE :q1 OR `full_name` LIKE :q2 OR `email` LIKE :q3 OR `message` LIKE :q4)';
            $params[':q1'] = $term;
            $params[':q2'] = $term;
            $params[':q3'] = $term;
            $params[':q4'] = $term;
        }

        // 2. Status filter
        if (!empty($filters['status']) && in_array($filters['status'], ['new', 'read', 'pending', 'processed'], true)) {
            $whereClauses[] = '`status` = :st';
            $params[':st'] = $filters['status'];
        }

        // 3. Subject Category filter
        if (!empty($filters['subject'])) {
            $whereClauses[] = '`subject_category` = :subj';
            $params[':subj'] = $filters['subject'];
        }

        $whereSql = !empty($whereClauses) ? ('WHERE ' . implode(' AND ', $whereClauses)) : '';

        // Count total matching
        $countSql = "SELECT COUNT(*) FROM `contact_messages` {$whereSql}";
        $countStmt = $this->pdo->prepare($countSql);
        foreach ($params as $k => $v) {
            $countStmt->bindValue($k, $v);
        }
        $countStmt->execute();
        $total = (int)$countStmt->fetchColumn();

        $page = max(1, $page);
        $offset = ($page - 1) * $perPage;
        $totalPages = $total > 0 ? (int)ceil($total / $perPage) : 1;

        // Data query
        $dataSql = "
            SELECT 
                cm.*,
                u.`full_name` AS registered_user_name,
                handler.`full_name` AS handler_name
            FROM `contact_messages` cm
            LEFT JOIN `users` u ON cm.`user_id` = u.`id`
            LEFT JOIN `users` handler ON cm.`handled_by_user_id` = handler.`id`
            {$whereSql}
            ORDER BY cm.`created_at` DESC, cm.`id` DESC
            LIMIT :limit OFFSET :offset
        ";

        $stmt = $this->pdo->prepare($dataSql);
        foreach ($params as $k => $v) {
            $stmt->bindValue($k, $v);
        }
        $stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();

        $items = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

        return [
            'items'       => $items,
            'total'       => $total,
            'page'        => $page,
            'per_page'    => $perPage,
            'total_pages' => $totalPages,
        ];
    }

    /**
     * Find single message by ID.
     */
    public function getMessageById(int $id): ?array
    {
        if ($id <= 0) {
            return null;
        }

        $stmt = $this->pdo->prepare('
            SELECT 
                cm.*,
                u.`full_name` AS registered_user_name,
                u.`email` AS registered_user_email,
                handler.`full_name` AS handler_name
            FROM `contact_messages` cm
            LEFT JOIN `users` u ON cm.`user_id` = u.`id`
            LEFT JOIN `users` handler ON cm.`handled_by_user_id` = handler.`id`
            WHERE cm.`id` = :id
            LIMIT 1
        ');
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return $row ?: null;
    }

    /**
     * Update message status, handler, and optional notes.
     */
    public function updateStatus(int $id, string $newStatus, int $adminId, ?string $notes = null): bool
    {
        if (!in_array($newStatus, ['new', 'read', 'pending', 'processed'], true)) {
            return false;
        }

        $stmt = $this->pdo->prepare('
            UPDATE `contact_messages`
            SET 
                `status` = :st,
                `handled_by_user_id` = :handler_id,
                `handled_at` = NOW(),
                `admin_notes` = COALESCE(:notes, `admin_notes`)
            WHERE `id` = :id
            LIMIT 1
        ');

        return $stmt->execute([
            ':st'         => $newStatus,
            ':handler_id' => $adminId > 0 ? $adminId : null,
            ':notes'      => $notes !== null ? trim($notes) : null,
            ':id'         => $id,
        ]);
    }

    /**
     * Mark message as read if it is currently 'new'.
     */
    public function markAsReadIfNew(int $id, int $adminId): bool
    {
        $stmt = $this->pdo->prepare("
            UPDATE `contact_messages`
            SET 
                `status` = 'read',
                `handled_by_user_id` = COALESCE(`handled_by_user_id`, :admin_id),
                `handled_at` = COALESCE(`handled_at`, NOW())
            WHERE `id` = :id AND `status` = 'new'
            LIMIT 1
        ");

        return $stmt->execute([
            ':admin_id' => $adminId > 0 ? $adminId : null,
            ':id'       => $id,
        ]);
    }

    /**
     * Insert audit log entry for message management.
     */
    public function insertAudit(int $adminId, string $actionType, int $messageId, array $details = []): bool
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
                "contact_messages",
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
            ':user_id'       => $adminId > 0 ? $adminId : null,
            ':role_snapshot' => $roleSnapshot,
            ':action_type'   => $actionType,
            ':target_id'     => $messageId,
            ':ip_address'    => $ip,
            ':user_agent'    => $ua,
            ':details_json'  => $json,
        ]);
    }
}
