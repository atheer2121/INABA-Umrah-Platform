<?php
/**
 * INABA (إنابة) — Request Document Repository
 * Handles database persistence and ownership-scoped retrieval for request supporting documents.
 * Authoritative schema: request_documents (id, request_id, document_type, file_path, file_name, file_size_kb, mime_type, verification_status, reviewed_by_user_id, reviewed_at, review_notes, uploaded_at).
 */

class RequestDocumentRepository
{
    /**
     * Insert a new request document row.
     *
     * @param array $data
     * @return int Inserted ID
     */
    public function create(array $data): int
    {
        $pdo = Database::getConnection();

        $stmt = $pdo->prepare('
            INSERT INTO `request_documents` (
                `request_id`,
                `document_type`,
                `file_path`,
                `file_name`,
                `file_size_kb`,
                `mime_type`,
                `verification_status`,
                `reviewed_by_user_id`,
                `reviewed_at`,
                `review_notes`
            ) VALUES (
                :request_id,
                :document_type,
                :file_path,
                :file_name,
                :file_size_kb,
                :mime_type,
                :verification_status,
                NULL,
                NULL,
                NULL
            )
        ');

        $stmt->execute([
            ':request_id'          => (int)$data['request_id'],
            ':document_type'       => trim($data['document_type']),
            ':file_path'           => trim($data['file_path']),
            ':file_name'           => trim($data['file_name']),
            ':file_size_kb'        => (int)$data['file_size_kb'],
            ':mime_type'           => trim($data['mime_type']),
            ':verification_status' => !empty($data['verification_status']) ? trim($data['verification_status']) : 'pending',
        ]);

        return (int)$pdo->lastInsertId();
    }

    /**
     * Retrieve all documents for a request ordered chronologically.
     *
     * @param int $requestId
     * @return array
     */
    public function findByRequestId(int $requestId): array
    {
        $pdo = Database::getConnection();

        $stmt = $pdo->prepare('
            SELECT *
            FROM `request_documents`
            WHERE `request_id` = :request_id
            ORDER BY `uploaded_at` ASC, `id` ASC
        ');

        $stmt->execute([':request_id' => $requestId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

    /**
     * Retrieve documents for a request strictly ensuring ownership by the requester.
     * IDOR protection: Joins umrah_requests to ensure request belongs to requesterId.
     *
     * @param int $requestId
     * @param int $requesterId
     * @return array
     */
    public function findByRequestIdAndRequester(int $requestId, int $requesterId): array
    {
        $pdo = Database::getConnection();

        $stmt = $pdo->prepare('
            SELECT rd.*
            FROM `request_documents` rd
            INNER JOIN `umrah_requests` ur ON rd.`request_id` = ur.`id`
            WHERE rd.`request_id` = :request_id
              AND ur.`requester_id` = :requester_id
            ORDER BY rd.`uploaded_at` ASC, rd.`id` ASC
        ');

        $stmt->execute([
            ':request_id'   => $requestId,
            ':requester_id' => $requesterId,
        ]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

    /**
     * Retrieve a single document record strictly verifying requester ownership.
     *
     * @param int $docId
     * @param int $requesterId
     * @return array|null
     */
    public function findByIdAndRequester(int $docId, int $requesterId): ?array
    {
        $pdo = Database::getConnection();

        $stmt = $pdo->prepare('
            SELECT rd.*
            FROM `request_documents` rd
            INNER JOIN `umrah_requests` ur ON rd.`request_id` = ur.`id`
            WHERE rd.`id` = :doc_id
              AND ur.`requester_id` = :requester_id
            LIMIT 1
        ');

        $stmt->execute([
            ':doc_id'       => $docId,
            ':requester_id' => $requesterId,
        ]);

        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    /**
     * Count total documents associated with a request.
     *
     * @param int $requestId
     * @return int
     */
    public function countByRequestId(int $requestId): int
    {
        $pdo = Database::getConnection();

        $stmt = $pdo->prepare('
            SELECT COUNT(*)
            FROM `request_documents`
            WHERE `request_id` = :request_id
        ');

        $stmt->execute([':request_id' => $requestId]);
        return (int)$stmt->fetchColumn();
    }
}
