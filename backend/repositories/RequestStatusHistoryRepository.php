<?php
/**
 * INABA (إنابة) — Request Status History Repository
 * Provides immutable audit logging and retrieval for request lifecycle state transitions.
 */

class RequestStatusHistoryRepository
{
    /**
     * Insert a status history entry.
     *
     * @param array $data
     * @return int
     */
    public function create(array $data): int
    {
        $pdo = Database::getConnection();

        $stmt = $pdo->prepare('
            INSERT INTO `request_status_history` (
                `request_id`,
                `old_status`,
                `new_status`,
                `changed_by_user_id`,
                `change_reason_or_notes`
            ) VALUES (
                :request_id,
                :old_status,
                :new_status,
                :changed_by_user_id,
                :change_reason_or_notes
            )
        ');

        $stmt->execute([
            ':request_id'             => (int)$data['request_id'],
            ':old_status'             => !empty($data['old_status']) ? trim($data['old_status']) : null,
            ':new_status'             => trim($data['new_status']),
            ':changed_by_user_id'     => !empty($data['changed_by_user_id']) ? (int)$data['changed_by_user_id'] : null,
            ':change_reason_or_notes' => !empty($data['change_reason_or_notes']) ? trim($data['change_reason_or_notes']) : null,
        ]);

        return (int)$pdo->lastInsertId();
    }

    /**
     * Get all status history records for a specific request ordered chronologically.
     *
     * @param int|string $requestId
     * @return array
     */
    public function getByRequestId(int|string $requestId): array
    {
        $pdo = Database::getConnection();

        $stmt = $pdo->prepare('
            SELECT 
                h.*,
                u.full_name AS changer_name
            FROM `request_status_history` h
            LEFT JOIN `users` u ON h.changed_by_user_id = u.id
            WHERE h.request_id = :request_id
            ORDER BY h.created_at ASC, h.id ASC
        ');

        $stmt->execute([':request_id' => (int)$requestId]);
        return $stmt->fetchAll() ?: [];
    }
}
