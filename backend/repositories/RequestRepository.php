<?php
/**
 * INABA (إنابة) — Request Repository
 * Primary data access layer for umrah_requests and related aggregates with strict requester ownership.
 */

class RequestRepository
{
    private static ?bool $hasPreferredDateColumn = null;

    /**
     * Check whether umrah_requests table has preferred_date column.
     * Caches the result in static memory for performance.
     *
     * @return bool
     */
    public static function supportsPreferredDate(): bool
    {
        if (self::$hasPreferredDateColumn === null) {
            try {
                $pdo = Database::getConnection();
                $stmt = $pdo->query("SHOW COLUMNS FROM `umrah_requests` LIKE 'preferred_date'");
                self::$hasPreferredDateColumn = (bool)$stmt->fetch();
            } catch (\Throwable $e) {
                self::$hasPreferredDateColumn = false;
            }
        }
        return self::$hasPreferredDateColumn;
    }
    /**
     * Generate a unique, standard-compliant tracking number.
     * Pattern: INB-YYYY-XXXX (e.g. INB-2026-0001)
     *
     * @return string
     */
    public function generateRequestNumber(): string
    {
        $pdo = Database::getConnection();
        $year = date('Y');
        $prefix = "INB-{$year}-";

        // Query the latest sequence for the current year
        $stmt = $pdo->prepare('
            SELECT `request_number` FROM `umrah_requests`
            WHERE `request_number` LIKE :prefix
            ORDER BY `id` DESC
            LIMIT 1
        ');
        $stmt->execute([':prefix' => $prefix . '%']);
        $last = $stmt->fetchColumn();

        if ($last && preg_match('/INB-\d{4}-(\d+)/', $last, $matches)) {
            $nextSeq = (int)$matches[1] + 1;
        } else {
            $nextSeq = 1;
        }

        $candidate = $prefix . sprintf('%04d', $nextSeq);

        // Collision safety check
        $checkStmt = $pdo->prepare('SELECT COUNT(*) FROM `umrah_requests` WHERE `request_number` = :num');
        $checkStmt->execute([':num' => $candidate]);
        if ((int)$checkStmt->fetchColumn() > 0) {
            // Fallback with random suffix if collision
            $candidate = $prefix . sprintf('%04d', $nextSeq) . '-' . strtoupper(substr(bin2hex(random_bytes(2)), 0, 4));
        }

        return $candidate;
    }

    /**
     * Insert a new Umrah request record.
     *
     * @param array $data
     * @return int Inserted ID
     */
    public function create(array $data): int
    {
        $pdo = Database::getConnection();

        $hasDateCol = self::supportsPreferredDate();
        $dateColSql = $hasDateCol ? ", `preferred_date`" : "";
        $dateValSql = $hasDateCol ? ", :preferred_date" : "";

        $stmt = $pdo->prepare("
            INSERT INTO `umrah_requests` (
                `request_number`,
                `requester_id`,
                `beneficiary_id`,
                `relationship_to_beneficiary`,
                `proxy_reason`,
                `preferred_period`{$dateColSql},
                `special_supplications`,
                `pledge_single_beneficiary`,
                `current_status`
            ) VALUES (
                :request_number,
                :requester_id,
                :beneficiary_id,
                :relationship_to_beneficiary,
                :proxy_reason,
                :preferred_period{$dateValSql},
                :special_supplications,
                :pledge_single_beneficiary,
                :current_status
            )
        ");

        $params = [
            ':request_number'               => $data['request_number'],
            ':requester_id'                 => (int)$data['requester_id'],
            ':beneficiary_id'               => (int)$data['beneficiary_id'],
            ':relationship_to_beneficiary' => $data['relationship_to_beneficiary'],
            ':proxy_reason'                 => trim($data['proxy_reason']),
            ':preferred_period'             => !empty($data['preferred_period']) ? $data['preferred_period'] : 'asap',
            ':special_supplications'        => !empty($data['special_supplications']) ? trim($data['special_supplications']) : null,
            ':pledge_single_beneficiary'    => 1, // Mandatory check constraint = 1
            ':current_status'               => !empty($data['current_status']) ? $data['current_status'] : 'new',
        ];

        if ($hasDateCol) {
            $params[':preferred_date'] = !empty($data['preferred_date']) ? $data['preferred_date'] : null;
        }

        $stmt->execute($params);

        return (int)$pdo->lastInsertId();
    }

    /**
     * Find a single request by ID with full beneficiary data, strictly scoped to requester.
     *
     * @param int|string $requestId
     * @param int|string $requesterId
     * @return array|null
     */
    public function findRequesterRequest(int|string $requestId, int|string $requesterId): ?array
    {
        $pdo = Database::getConnection();

        $stmt = $pdo->prepare('
            SELECT 
                r.*,
                b.full_name AS beneficiary_name,
                b.condition_type AS beneficiary_condition,
                b.country AS beneficiary_country,
                b.city AS beneficiary_city,
                b.created_at AS beneficiary_created_at,
                u.full_name AS requester_name,
                u.email AS requester_email,
                u.phone_number AS requester_phone
            FROM `umrah_requests` r
            INNER JOIN `beneficiaries` b 
                ON r.beneficiary_id = b.id AND r.requester_id = b.requester_id
            INNER JOIN `users` u 
                ON r.requester_id = u.id
            WHERE r.id = :request_id AND r.requester_id = :requester_id
            LIMIT 1
        ');

        $stmt->execute([
            ':request_id'   => (int)$requestId,
            ':requester_id' => (int)$requesterId,
        ]);

        $row = $stmt->fetch();
        return $row ?: null;
    }

    /**
     * Get paginated requests for an authenticated requester.
     *
     * @param int|string $requesterId
     * @param string|null $statusFilter
     * @param int $limit
     * @param int $offset
     * @return array
     */
    public function findByRequester(
        int|string $requesterId,
        ?string $statusFilter = null,
        int $limit = 50,
        int $offset = 0
    ): array {
        $pdo = Database::getConnection();

        $sql = '
            SELECT 
                r.id,
                r.request_number,
                r.requester_id,
                r.beneficiary_id,
                r.relationship_to_beneficiary,
                r.preferred_period,
                r.current_status,
                r.created_at,
                r.updated_at,
                b.full_name AS beneficiary_name,
                b.condition_type AS beneficiary_condition,
                b.country AS beneficiary_country
            FROM `umrah_requests` r
            INNER JOIN `beneficiaries` b 
                ON r.beneficiary_id = b.id AND r.requester_id = b.requester_id
            WHERE r.requester_id = :requester_id
        ';

        $params = [':requester_id' => (int)$requesterId];

        if (!empty($statusFilter)) {
            $sql .= ' AND r.current_status = :status';
            $params[':status'] = trim($statusFilter);
        }

        $sql .= ' ORDER BY r.created_at DESC LIMIT :limit OFFSET :offset';

        $stmt = $pdo->prepare($sql);
        foreach ($params as $key => $val) {
            $stmt->bindValue($key, $val);
        }
        $stmt->bindValue(':limit', (int)$limit, PDO::PARAM_INT);
        $stmt->bindValue(':offset', (int)$offset, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll() ?: [];
    }

    /**
     * Get paginated requests for an authenticated requester with search, status filters, and sorting.
     *
     * @param int|string $requesterId
     * @param array $filters ['status' => string, 'q' => string, 'sort' => string]
     * @param int $page
     * @param int $perPage
     * @return array ['items' => array, 'pagination' => array]
     */
    public function getPaginatedByRequester(
        int|string $requesterId,
        array $filters = [],
        int $page = 1,
        int $perPage = 20
    ): array {
        $pdo = Database::getConnection();
        $page = max(1, (int)$page);
        $perPage = max(1, min(100, (int)$perPage));
        $offset = ($page - 1) * $perPage;

        $where = ['r.requester_id = :requester_id'];
        $params = [':requester_id' => (int)$requesterId];

        // Status filter (single status or group)
        if (!empty($filters['status'])) {
            $status = trim((string)$filters['status']);
            if ($status === 'active') {
                $where[] = 'r.current_status IN ("new", "under_review", "approved", "performer_assigned", "in_progress", "documentation_review")';
            } elseif ($status === 'needs_attention') {
                $where[] = 'r.current_status = "needs_update"';
            } elseif ($status === 'closed') {
                $where[] = 'r.current_status IN ("completed", "rejected", "cancelled")';
            } else {
                $where[] = 'r.current_status = :status';
                $params[':status'] = $status;
            }
        }

        // Search filter (request number or beneficiary name)
        if (!empty($filters['q'])) {
            $q = '%' . trim((string)$filters['q']) . '%';
            $where[] = '(r.request_number LIKE :q_num OR b.full_name LIKE :q_name)';
            $params[':q_num'] = $q;
            $params[':q_name'] = $q;
        }

        $whereSql = implode(' AND ', $where);

        // Count total matching records
        $countSql = "
            SELECT COUNT(*) 
            FROM `umrah_requests` r
            INNER JOIN `beneficiaries` b 
                ON r.beneficiary_id = b.id AND r.requester_id = b.requester_id
            WHERE {$whereSql}
        ";
        $countStmt = $pdo->prepare($countSql);
        foreach ($params as $k => $v) {
            $countStmt->bindValue($k, $v);
        }
        $countStmt->execute();
        $totalRecords = (int)$countStmt->fetchColumn();

        // Sort order
        $sortOrder = (isset($filters['sort']) && $filters['sort'] === 'oldest') ? 'ASC' : 'DESC';

        // Fetch records
        $dataSql = "
            SELECT 
                r.id,
                r.request_number,
                r.requester_id,
                r.beneficiary_id,
                r.relationship_to_beneficiary,
                r.preferred_period,
                r.current_status,
                r.created_at,
                r.updated_at,
                b.full_name AS beneficiary_name,
                b.condition_type AS beneficiary_condition,
                b.country AS beneficiary_country,
                b.city AS beneficiary_city
            FROM `umrah_requests` r
            INNER JOIN `beneficiaries` b 
                ON r.beneficiary_id = b.id AND r.requester_id = b.requester_id
            WHERE {$whereSql}
            ORDER BY r.created_at {$sortOrder}, r.id {$sortOrder}
            LIMIT :limit OFFSET :offset
        ";

        $dataStmt = $pdo->prepare($dataSql);
        foreach ($params as $k => $v) {
            $dataStmt->bindValue($k, $v);
        }
        $dataStmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
        $dataStmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $dataStmt->execute();

        $items = $dataStmt->fetchAll() ?: [];

        return [
            'items' => $items,
            'pagination' => [
                'page'          => $page,
                'per_page'      => $perPage,
                'total_records' => $totalRecords,
                'total_pages'   => max(1, (int)ceil($totalRecords / $perPage)),
                'from'          => $totalRecords > 0 ? $offset + 1 : 0,
                'to'            => min($offset + $perPage, $totalRecords),
            ],
        ];
    }

    /**
     * Get latest requests for requester dashboard summary view.
     *
     * @param int|string $requesterId
     * @param int $limit
     * @return array
     */
    public function getRecentByRequester(int|string $requesterId, int $limit = 5): array
    {
        return $this->findByRequester($requesterId, null, $limit, 0);
    }

    /**
     * Calculate summary metric counts for requester dashboard.
     * Uses real database aggregation.
     *
     * @param int|string $requesterId
     * @return array
     */
    public function getCountsByRequester(int|string $requesterId): array
    {
        $pdo = Database::getConnection();

        $stmt = $pdo->prepare('
            SELECT 
                COUNT(*) AS total_count,
                SUM(CASE WHEN `current_status` IN (\'new\', \'under_review\', \'approved\', \'performer_assigned\', \'in_progress\', \'documentation_review\') THEN 1 ELSE 0 END) AS active_count,
                SUM(CASE WHEN `current_status` = \'completed\' THEN 1 ELSE 0 END) AS completed_count,
                SUM(CASE WHEN `current_status` = \'needs_update\' THEN 1 ELSE 0 END) AS needs_update_count,
                SUM(CASE WHEN `current_status` = \'new\' THEN 1 ELSE 0 END) AS new_count,
                SUM(CASE WHEN `current_status` = \'rejected\' THEN 1 ELSE 0 END) AS rejected_count,
                SUM(CASE WHEN `current_status` = \'cancelled\' THEN 1 ELSE 0 END) AS cancelled_count
            FROM `umrah_requests`
            WHERE `requester_id` = :requester_id
        ');

        $stmt->execute([':requester_id' => (int)$requesterId]);
        $row = $stmt->fetch();

        return [
            'total'        => (int)($row['total_count'] ?? 0),
            'active'       => (int)($row['active_count'] ?? 0),
            'completed'    => (int)($row['completed_count'] ?? 0),
            'needs_update' => (int)($row['needs_update_count'] ?? 0),
            'new'          => (int)($row['new_count'] ?? 0),
            'rejected'     => (int)($row['rejected_count'] ?? 0),
            'cancelled'    => (int)($row['cancelled_count'] ?? 0),
        ];
    }

    /**
     * Get documents associated with a request.
     *
     * @param int|string $requestId
     * @return array
     */
    public function getDocuments(int|string $requestId): array
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare('
            SELECT * FROM `request_documents`
            WHERE `request_id` = :request_id
            ORDER BY `uploaded_at` ASC
        ');
        $stmt->execute([':request_id' => (int)$requestId]);
        return $stmt->fetchAll() ?: [];
    }

    /**
     * Get ritual step progress for a request.
     * If request_step_progress records exist, returns them.
     * If no progress records exist yet, returns all 4 canonical steps from umrah_steps with pending status.
     *
     * @param int|string $requestId
     * @return array
     */
    public function getStepProgress(int|string $requestId): array
    {
        $pdo = Database::getConnection();

        // Check if real progress records exist for this request
        $stmt = $pdo->prepare('
            SELECT 
                p.*,
                s.step_order,
                s.step_name_ar,
                s.step_name_en,
                s.description AS step_description
            FROM `request_step_progress` p
            INNER JOIN `umrah_steps` s ON p.step_id = s.id
            WHERE p.request_id = :request_id
            ORDER BY s.step_order ASC
        ');
        $stmt->execute([':request_id' => (int)$requestId]);
        $rows = $stmt->fetchAll();

        if (!empty($rows)) {
            return $rows;
        }

        // Return canonical catalog stages as pending preview
        $catalogStmt = $pdo->query('
            SELECT 
                NULL AS id,
                NULL AS request_id,
                id AS step_id,
                NULL AS assignment_id,
                \'pending\' AS step_status,
                NULL AS started_at,
                NULL AS completed_at,
                NULL AS performer_notes,
                NULL AS supervisor_verified_at,
                step_order,
                step_name_ar,
                step_name_en,
                description AS step_description
            FROM `umrah_steps`
            ORDER BY step_order ASC
        ');

        return $catalogStmt ? ($catalogStmt->fetchAll() ?: []) : [];
    }

    /**
     * Get payment simulation record for a request.
     *
     * @param int|string $requestId
     * @return array|null
     */
    public function getPayment(int|string $requestId): ?array
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare('
            SELECT * FROM `payments`
            WHERE `request_id` = :request_id
            LIMIT 1
        ');
        $stmt->execute([':request_id' => (int)$requestId]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    /**
     * Get completion certificate record for a request.
     *
     * @param int|string $requestId
     * @return array|null
     */
    public function getCertificate(int|string $requestId): ?array
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare('
            SELECT * FROM `completion_certificates`
            WHERE `request_id` = :request_id
            LIMIT 1
        ');
        $stmt->execute([':request_id' => (int)$requestId]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    /**
     * Get safe assignment metadata for a request.
     * Never exposes performer private identity, contact info, GPS, or supervisor internal notes.
     * Prioritizes active/blocking assignments over historical or terminal rows so cancellation and details
     * never miss an active assignment due to multiple historical rows (e.g. reassignment or prior declines).
     *
     * @param int|string $requestId
     * @return array|null
     */
    public function getAssignment(int|string $requestId): ?array
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare('
            SELECT 
                a.id,
                a.request_id,
                a.assignment_status,
                a.assigned_at,
                a.responded_at,
                a.completed_at
            FROM `request_assignments` a
            WHERE a.request_id = :request_id
            ORDER BY 
                CASE 
                    WHEN a.assignment_status IN ("assigned", "accepted", "in_progress") THEN 1
                    WHEN a.assignment_status = "completed" THEN 2
                    WHEN a.assignment_status = "reassigned" THEN 3
                    ELSE 4
                END ASC,
                a.id DESC
            LIMIT 1
        ');
        $stmt->execute([':request_id' => (int)$requestId]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    /**
     * Check whether a request currently has any active or operationally blocking assignment row.
     * Canonical assignment statuses from schema.sql:
     * 'assigned', 'accepted', 'declined', 'in_progress', 'completed', 'reassigned', 'cancelled'.
     * Any status other than 'cancelled' and 'declined' is blocking for Requester self-cancellation.
     *
     * @param int|string $requestId
     * @return bool
     */
    public function hasBlockingAssignment(int|string $requestId): bool
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare('
            SELECT 1 
            FROM `request_assignments` 
            WHERE `request_id` = :request_id 
              AND `assignment_status` NOT IN ("cancelled", "declined")
            LIMIT 1
        ');
        $stmt->execute([':request_id' => (int)$requestId]);
        return (bool)$stmt->fetchColumn();
    }

    /**
     * Get safe evidence metadata for request steps.
     * Never exposes file paths, internal review notes, reviewer IDs, or performer locations.
     *
     * @param int|string $requestId
     * @return array
     */
    public function getStepEvidences(int|string $requestId): array
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare('
            SELECT 
                se.id,
                se.step_progress_id,
                se.file_type,
                se.captured_at,
                se.verification_status,
                se.uploaded_at,
                rsp.step_id
            FROM `step_evidences` se
            INNER JOIN `request_step_progress` rsp ON se.step_progress_id = rsp.id
            WHERE rsp.request_id = :request_id
            ORDER BY se.captured_at ASC
        ');
        $stmt->execute([':request_id' => (int)$requestId]);
        return $stmt->fetchAll() ?: [];
    }

    /**
     * Find a requester-owned request with row locking (SELECT ... FOR UPDATE) inside an active transaction.
     *
     * @param int|string $requestId
     * @param int|string $requesterId
     * @return array|null
     */
    public function findRequesterRequestForUpdate(int|string $requestId, int|string $requesterId): ?array
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare('
            SELECT * FROM `umrah_requests`
            WHERE `id` = :request_id AND `requester_id` = :requester_id
            LIMIT 1
            FOR UPDATE
        ');
        $stmt->execute([
            ':request_id'   => (int)$requestId,
            ':requester_id' => (int)$requesterId,
        ]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    /**
     * Atomically update allowed requester-owned fields and transition status from needs_update to under_review.
     * Enforces requester ownership and current_status condition (concurrency protection).
     *
     * @param int|string $requestId
     * @param int|string $requesterId
     * @param array $allowedData [relationship_to_beneficiary, preferred_period, proxy_reason, special_supplications]
     * @param string $expectedStatus Default 'needs_update'
     * @param string $targetStatus Default 'under_review'
     * @return bool True if row was updated, false if status mismatch or concurrent change
     */
    public function updateRequesterCorrection(
        int|string $requestId,
        int|string $requesterId,
        array $allowedData,
        string $expectedStatus = 'needs_update',
        string $targetStatus = 'under_review'
    ): bool {
        $pdo = Database::getConnection();

        $hasDateCol = self::supportsPreferredDate();
        $dateSql = ($hasDateCol && array_key_exists('preferred_date', $allowedData)) ? ", `preferred_date` = :preferred_date" : "";

        $stmt = $pdo->prepare("
            UPDATE `umrah_requests`
            SET
                `relationship_to_beneficiary` = :relationship,
                `preferred_period` = :preferred_period{$dateSql},
                `proxy_reason` = :proxy_reason,
                `special_supplications` = :special_supplications,
                `current_status` = :target_status,
                `updated_at` = CURRENT_TIMESTAMP
            WHERE `id` = :request_id
              AND `requester_id` = :requester_id
              AND `current_status` = :expected_status
        ");

        $params = [
            ':relationship'          => $allowedData['relationship_to_beneficiary'],
            ':preferred_period'      => $allowedData['preferred_period'],
            ':proxy_reason'          => $allowedData['proxy_reason'],
            ':special_supplications' => $allowedData['special_supplications'] ?? null,
            ':target_status'         => $targetStatus,
            ':request_id'            => (int)$requestId,
            ':requester_id'          => (int)$requesterId,
            ':expected_status'       => $expectedStatus,
        ];
        if ($hasDateCol && array_key_exists('preferred_date', $allowedData)) {
            $params[':preferred_date'] = !empty($allowedData['preferred_date']) ? $allowedData['preferred_date'] : null;
        }

        $stmt->execute($params);

        return $stmt->rowCount() > 0;
    }

    /**
     * Atomically transition a requester-owned request status to 'cancelled'.
     * Enforces requester ownership and expected current status condition (concurrency protection).
     *
     * @param int|string $requestId
     * @param int|string $requesterId
     * @param string $expectedStatus
     * @return bool True if row was updated, false if status mismatch or concurrent change
     */
    public function cancelRequesterRequest(
        int|string $requestId,
        int|string $requesterId,
        string $expectedStatus
    ): bool {
        $pdo = Database::getConnection();

        $stmt = $pdo->prepare('
            UPDATE `umrah_requests`
            SET
                `current_status` = :target_status,
                `updated_at` = CURRENT_TIMESTAMP
            WHERE `id` = :request_id
              AND `requester_id` = :requester_id
              AND `current_status` = :expected_status
        ');

        $stmt->execute([
            ':target_status'   => 'cancelled',
            ':request_id'      => (int)$requestId,
            ':requester_id'    => (int)$requesterId,
            ':expected_status' => $expectedStatus,
        ]);

        return $stmt->rowCount() > 0;
    }
}

