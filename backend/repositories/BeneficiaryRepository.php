<?php
/**
 * INABA (إنابة) — Beneficiary Repository
 * Data access layer for the beneficiaries table with strict requester-ownership scoping.
 */

class BeneficiaryRepository
{
    /**
     * Create a new beneficiary record scoped to the authenticated requester.
     *
     * @param array $data
     * @return int Inserted beneficiary ID
     * @throws InvalidArgumentException|PDOException
     */
    public function create(array $data): int
    {
        $pdo = Database::getConnection();

        $stmt = $pdo->prepare('
            INSERT INTO `beneficiaries` (
                `requester_id`,
                `full_name`,
                `condition_type`,
                `country`,
                `city`
            ) VALUES (
                :requester_id,
                :full_name,
                :condition_type,
                :country,
                :city
            )
        ');

        $stmt->execute([
            ':requester_id'    => (int)$data['requester_id'],
            ':full_name'       => trim($data['full_name']),
            ':condition_type'  => trim($data['condition_type']),
            ':country'         => trim($data['country']),
            ':city'            => !empty($data['city']) ? trim($data['city']) : null,
        ]);

        return (int)$pdo->lastInsertId();
    }

    /**
     * Find a beneficiary by ID, strictly scoped to the owner requester.
     *
     * @param int|string $id
     * @param int|string $requesterId
     * @return array|null
     */
    public function findByIdAndRequester(int|string $id, int|string $requesterId): ?array
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare('
            SELECT * FROM `beneficiaries`
            WHERE `id` = :id AND `requester_id` = :requester_id
            LIMIT 1
        ');
        $stmt->execute([
            ':id'           => (int)$id,
            ':requester_id' => (int)$requesterId,
        ]);

        $row = $stmt->fetch();
        return $row ?: null;
    }

    /**
     * Get all beneficiaries belonging to an authenticated requester.
     *
     * @param int|string $requesterId
     * @return array
     */
    public function findByRequester(int|string $requesterId): array
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare('
            SELECT * FROM `beneficiaries`
            WHERE `requester_id` = :requester_id
            ORDER BY `created_at` DESC
        ');
        $stmt->execute([':requester_id' => (int)$requesterId]);
        return $stmt->fetchAll() ?: [];
    }

    /**
     * Get all beneficiaries belonging to an authenticated requester,
     * along with the aggregate count of linked umrah requests in a single query (zero N+1).
     *
     * @param int|string $requesterId
     * @return array
     */
    public function findByRequesterWithStats(int|string $requesterId): array
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare('
            SELECT b.*, COUNT(r.id) AS request_count
            FROM `beneficiaries` b
            LEFT JOIN `umrah_requests` r 
                   ON r.beneficiary_id = b.id 
                  AND r.requester_id = b.requester_id
            WHERE b.requester_id = :requester_id
            GROUP BY b.id
            ORDER BY b.created_at DESC
        ');
        $stmt->execute([':requester_id' => (int)$requesterId]);
        return $stmt->fetchAll() ?: [];
    }

    /**
     * Get the count of umrah requests linked to a specific beneficiary.
     * Scoped strictly to the authenticated requester.
     *
     * @param int|string $id
     * @param int|string $requesterId
     * @return int
     */
    public function getRequestCount(int|string $id, int|string $requesterId): int
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare('
            SELECT COUNT(*) AS total
            FROM `umrah_requests`
            WHERE `beneficiary_id` = :id AND `requester_id` = :requester_id
        ');
        $stmt->execute([
            ':id'           => (int)$id,
            ':requester_id' => (int)$requesterId,
        ]);
        $row = $stmt->fetch();
        return (int)($row['total'] ?? 0);
    }

    /**
     * Update an existing beneficiary scoped strictly to the authenticated requester.
     * Enforces ownership constraint: WHERE id = :id AND requester_id = :requester_id.
     *
     * @param int|string $id
     * @param int|string $requesterId
     * @param array $data
     * @return bool
     */
    public function update(int|string $id, int|string $requesterId, array $data): bool
    {
        $pdo = Database::getConnection();

        $fields = [];
        $params = [
            ':id'           => (int)$id,
            ':requester_id' => (int)$requesterId,
        ];

        if (array_key_exists('full_name', $data)) {
            $fields[] = '`full_name` = :full_name';
            $params[':full_name'] = trim((string)$data['full_name']);
        }

        if (array_key_exists('condition_type', $data)) {
            $fields[] = '`condition_type` = :condition_type';
            $params[':condition_type'] = trim((string)$data['condition_type']);
        }

        if (array_key_exists('country', $data)) {
            $fields[] = '`country` = :country';
            $params[':country'] = trim((string)$data['country']);
        }

        if (array_key_exists('city', $data)) {
            $fields[] = '`city` = :city';
            $params[':city'] = !empty($data['city']) ? trim((string)$data['city']) : null;
        }

        if (empty($fields)) {
            return false;
        }

        $sql = 'UPDATE `beneficiaries` SET ' . implode(', ', $fields) . '
                WHERE `id` = :id AND `requester_id` = :requester_id';

        $stmt = $pdo->prepare($sql);
        return $stmt->execute($params);
    }
}
