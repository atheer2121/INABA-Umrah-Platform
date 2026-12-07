<?php
/**
 * INABA (إنابة) — Admin Certificate Repository
 * Encapsulates read-only database queries for completion certificates,
 * summary metrics, server-side search, filtering, and relational detail aggregations.
 */

class AdminCertificateRepository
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
     * Retrieve aggregate summary metrics from completion_certificates and umrah_requests.
     *
     * @return array
     */
    public function getSummaryMetrics(): array
    {
        // 1. Total certificates issued
        $stmtTotal = $this->pdo->query('SELECT COUNT(*) FROM `completion_certificates`');
        $total = (int)$stmtTotal->fetchColumn();

        // 2. Certificates issued this calendar month
        $stmtMonth = $this->pdo->query('
            SELECT COUNT(*) 
            FROM `completion_certificates` 
            WHERE MONTH(`issued_at`) = MONTH(CURRENT_DATE()) 
              AND YEAR(`issued_at`) = YEAR(CURRENT_DATE())
        ');
        $issuedThisMonth = (int)$stmtMonth->fetchColumn();

        // 3. Completed Umrah requests with an issued certificate
        $stmtWithCert = $this->pdo->query('
            SELECT COUNT(*) 
            FROM `umrah_requests` ur 
            INNER JOIN `completion_certificates` cc ON ur.`id` = cc.`request_id` 
            WHERE ur.`current_status` = "completed"
        ');
        $completedWithCert = (int)$stmtWithCert->fetchColumn();

        // 4. Completed Umrah requests awaiting certificate issuance
        $stmtWithoutCert = $this->pdo->query('
            SELECT COUNT(*) 
            FROM `umrah_requests` ur 
            LEFT JOIN `completion_certificates` cc ON ur.`id` = cc.`request_id` 
            WHERE ur.`current_status` = "completed" 
              AND cc.`id` IS NULL
        ');
        $completedWithoutCert = (int)$stmtWithoutCert->fetchColumn();

        return [
            'total'                  => $total,
            'issued_this_month'      => $issuedThisMonth,
            'completed_with_cert'    => $completedWithCert,
            'completed_without_cert' => $completedWithoutCert,
        ];
    }

    /**
     * Retrieve distinct list of authorized users who have issued completion certificates.
     *
     * @return array
     */
    public function getIssuersFilterList(): array
    {
        $stmt = $this->pdo->query('
            SELECT DISTINCT u.`id`, u.`full_name`
            FROM `users` u
            INNER JOIN `completion_certificates` cc ON u.`id` = cc.`issued_by_user_id`
            ORDER BY u.`full_name` ASC
        ');
        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

    /**
     * Retrieve paginated and filtered completion certificates with joined request, beneficiary,
     * requester, and issuer details.
     *
     * @param array $filters ['q' => string, 'date' => string, 'issuer' => string, 'request_status' => string, 'sort' => string]
     * @param int $page
     * @param int $perPage
     * @return array ['items' => array, 'total' => int, 'page' => int, 'per_page' => int, 'total_pages' => int]
     */
    public function getPaginatedCertificates(array $filters, int $page = 1, int $perPage = 20): array
    {
        $page = max(1, $page);
        $perPage = max(1, min(100, $perPage));
        $offset = ($page - 1) * $perPage;

        $where = ['1=1'];
        $params = [];

        // 1. Search Query: Certificate Number, Verification QR/Hash, Request Number, Beneficiary Name, Requester Name, Issuer Name
        if (!empty($filters['q'])) {
            $searchTerm = '%' . trim($filters['q']) . '%';
            $where[] = '(
                cc.`certificate_number` LIKE :q1
                OR cc.`verification_hash_qr` LIKE :q2
                OR ur.`request_number` LIKE :q3
                OR b.`full_name` LIKE :q4
                OR req_user.`full_name` LIKE :q5
                OR issuer_user.`full_name` LIKE :q6
            )';
            $params[':q1'] = $searchTerm;
            $params[':q2'] = $searchTerm;
            $params[':q3'] = $searchTerm;
            $params[':q4'] = $searchTerm;
            $params[':q5'] = $searchTerm;
            $params[':q6'] = $searchTerm;
        }

        // 2. Date Filter based on cc.issued_at
        if (!empty($filters['date'])) {
            switch ($filters['date']) {
                case 'today':
                    $where[] = 'DATE(cc.`issued_at`) = CURRENT_DATE()';
                    break;
                case 'last_7_days':
                    $where[] = 'cc.`issued_at` >= DATE_SUB(CURRENT_DATE(), INTERVAL 7 DAY)';
                    break;
                case 'last_30_days':
                    $where[] = 'cc.`issued_at` >= DATE_SUB(CURRENT_DATE(), INTERVAL 30 DAY)';
                    break;
                case 'this_month':
                    $where[] = 'MONTH(cc.`issued_at`) = MONTH(CURRENT_DATE()) AND YEAR(cc.`issued_at`) = YEAR(CURRENT_DATE())';
                    break;
            }
        }

        // 3. Issuer Filter
        if (!empty($filters['issuer']) && is_numeric($filters['issuer'])) {
            $where[] = 'cc.`issued_by_user_id` = :issuer_id';
            $params[':issuer_id'] = (int)$filters['issuer'];
        }

        // 4. Request Status Filter
        if (!empty($filters['request_status'])) {
            $where[] = 'ur.`current_status` = :req_status';
            $params[':req_status'] = $filters['request_status'];
        }

        $whereClause = implode(' AND ', $where);

        // Sorting Whitelist
        $sortColumn = 'cc.`issued_at` DESC, cc.`id` DESC';
        if (!empty($filters['sort'])) {
            switch ($filters['sort']) {
                case 'oldest':
                    $sortColumn = 'cc.`issued_at` ASC, cc.`id` ASC';
                    break;
                case 'cert_num_asc':
                    $sortColumn = 'cc.`certificate_number` ASC';
                    break;
                case 'cert_num_desc':
                    $sortColumn = 'cc.`certificate_number` DESC';
                    break;
                case 'newest':
                default:
                    $sortColumn = 'cc.`issued_at` DESC, cc.`id` DESC';
                    break;
            }
        }

        // Count Total Matching Records
        $countSql = "
            SELECT COUNT(*) 
            FROM `completion_certificates` cc
            INNER JOIN `umrah_requests` ur ON cc.`request_id` = ur.`id`
            INNER JOIN `beneficiaries` b ON ur.`beneficiary_id` = b.`id`
            INNER JOIN `users` req_user ON ur.`requester_id` = req_user.`id`
            INNER JOIN `users` issuer_user ON cc.`issued_by_user_id` = issuer_user.`id`
            WHERE {$whereClause}
        ";
        $stmtCount = $this->pdo->prepare($countSql);
        $stmtCount->execute($params);
        $total = (int)$stmtCount->fetchColumn();

        $totalPages = $total > 0 ? (int)ceil($total / $perPage) : 1;

        // Fetch Paginated Records
        $dataSql = "
            SELECT 
                cc.`id`,
                cc.`request_id`,
                cc.`certificate_number`,
                cc.`issued_at`,
                cc.`certificate_pdf_path`,
                cc.`verification_hash_qr`,
                cc.`issued_by_user_id`,
                cc.`created_at`,
                ur.`request_number`,
                ur.`current_status` AS `request_status`,
                b.`full_name` AS `beneficiary_name`,
                b.`condition_type` AS `beneficiary_condition`,
                req_user.`full_name` AS `requester_name`,
                req_user.`email` AS `requester_email`,
                issuer_user.`full_name` AS `issuer_name`
            FROM `completion_certificates` cc
            INNER JOIN `umrah_requests` ur ON cc.`request_id` = ur.`id`
            INNER JOIN `beneficiaries` b ON ur.`beneficiary_id` = b.`id`
            INNER JOIN `users` req_user ON ur.`requester_id` = req_user.`id`
            INNER JOIN `users` issuer_user ON cc.`issued_by_user_id` = issuer_user.`id`
            WHERE {$whereClause}
            ORDER BY {$sortColumn}
            LIMIT :offset, :limit
        ";

        $stmtData = $this->pdo->prepare($dataSql);
        foreach ($params as $k => $v) {
            $stmtData->bindValue($k, $v);
        }
        $stmtData->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmtData->bindValue(':limit', $perPage, PDO::PARAM_INT);
        $stmtData->execute();

        $items = $stmtData->fetchAll(PDO::FETCH_ASSOC) ?: [];

        return [
            'items'       => $items,
            'total'       => $total,
            'page'        => $page,
            'per_page'    => $perPage,
            'total_pages' => $totalPages,
        ];
    }

    /**
     * Retrieve full certificate details with associated request, beneficiary, requester,
     * issuer, and performer completion context.
     *
     * @param int $id
     * @return array|null
     */
    public function getCertificateDetails(int $id): ?array
    {
        if ($id <= 0) {
            return null;
        }

        $dateCol = RequestRepository::supportsPreferredDate() ? "ur.`preferred_date`," : "NULL AS `preferred_date`,";

        $sql = "
            SELECT 
                cc.`id`,
                cc.`request_id`,
                cc.`certificate_number`,
                cc.`issued_at`,
                cc.`certificate_pdf_path`,
                cc.`verification_hash_qr`,
                cc.`issued_by_user_id`,
                cc.`created_at`,
                ur.`request_number`,
                ur.`current_status` AS `request_status`,
                ur.`preferred_period`,
                {$dateCol}
                ur.`relationship_to_beneficiary`,
                ur.`proxy_reason`,
                ur.`special_supplications`,
                ur.`created_at` AS `request_created_at`,
                b.`id` AS `beneficiary_id`,
                b.`full_name` AS `beneficiary_name`,
                b.`condition_type` AS `beneficiary_condition`,
                b.`country` AS `beneficiary_country`,
                b.`city` AS `beneficiary_city`,
                req_user.`id` AS `requester_id`,
                req_user.`full_name` AS `requester_name`,
                req_user.`email` AS `requester_email`,
                req_user.`phone_number` AS `requester_phone`,
                issuer_user.`id` AS `issuer_id`,
                issuer_user.`full_name` AS `issuer_name`,
                issuer_user.`email` AS `issuer_email`,
                perf_user.`full_name` AS `performer_name`,
                ra.`assignment_status`,
                ra.`completed_at` AS `assignment_completed_at`
            FROM `completion_certificates` cc
            INNER JOIN `umrah_requests` ur ON cc.`request_id` = ur.`id`
            INNER JOIN `beneficiaries` b ON ur.`beneficiary_id` = b.`id`
            INNER JOIN `users` req_user ON ur.`requester_id` = req_user.`id`
            INNER JOIN `users` issuer_user ON cc.`issued_by_user_id` = issuer_user.`id`
            LEFT JOIN `request_assignments` ra ON ra.`request_id` = ur.`id` AND ra.`assignment_status` = 'completed'
            LEFT JOIN `users` perf_user ON ra.`performer_id` = perf_user.`id`
            WHERE cc.`id` = :id
            LIMIT 1
        ";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return $row ?: null;
    }

    /**
     * Retrieve certificate record by linked Umrah request ID.
     *
     * @param int $requestId
     * @return array|null
     */
    public function getCertificateByRequestId(int $requestId): ?array
    {
        if ($requestId <= 0) {
            return null;
        }

        $stmt = $this->pdo->prepare('
            SELECT 
                cc.*,
                u.`full_name` AS `issuer_name`
            FROM `completion_certificates` cc
            LEFT JOIN `users` u ON cc.`issued_by_user_id` = u.`id`
            WHERE cc.`request_id` = :request_id
            LIMIT 1
        ');
        $stmt->execute([':request_id' => $requestId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return $row ?: null;
    }

    /**
     * Insert a new completion certificate record.
     *
     * @param array $data ['request_id', 'certificate_number', 'issued_at', 'certificate_pdf_path', 'verification_hash_qr', 'issued_by_user_id']
     * @return int Inserted certificate ID
     */
    public function createCertificate(array $data): int
    {
        $stmt = $this->pdo->prepare('
            INSERT INTO `completion_certificates` (
                `request_id`,
                `certificate_number`,
                `issued_at`,
                `certificate_pdf_path`,
                `verification_hash_qr`,
                `issued_by_user_id`
            ) VALUES (
                :request_id,
                :certificate_number,
                :issued_at,
                :certificate_pdf_path,
                :verification_hash_qr,
                :issued_by_user_id
            )
        ');

        $stmt->execute([
            ':request_id'           => $data['request_id'],
            ':certificate_number'   => $data['certificate_number'],
            ':issued_at'            => $data['issued_at'] ?? date('Y-m-d H:i:s'),
            ':certificate_pdf_path' => $data['certificate_pdf_path'],
            ':verification_hash_qr' => $data['verification_hash_qr'],
            ':issued_by_user_id'    => $data['issued_by_user_id'],
        ]);

        return (int)$this->pdo->lastInsertId();
    }

    /**
     * Retrieve certificate by public verification token (hash) or certificate number.
     * Returns minimal, privacy-safe fields suitable for public verification.
     *
     * @param string $token
     * @return array|null
     */
    public function getCertificateByToken(string $token): ?array
    {
        $token = trim($token);
        if ($token === '') {
            return null;
        }

        $stmt = $this->pdo->prepare('
            SELECT 
                cc.`id`,
                cc.`certificate_number`,
                cc.`issued_at`,
                cc.`verification_hash_qr`,
                ur.`id` AS `request_id`,
                ur.`request_number`,
                ur.`current_status` AS `request_status`,
                b.`full_name` AS `beneficiary_name`,
                b.`condition_type` AS `beneficiary_condition`,
                ra.`completed_at` AS `execution_completed_at`
            FROM `completion_certificates` cc
            INNER JOIN `umrah_requests` ur ON cc.`request_id` = ur.`id`
            INNER JOIN `beneficiaries` b ON ur.`beneficiary_id` = b.`id`
            LEFT JOIN `request_assignments` ra ON ra.`request_id` = ur.`id` AND ra.`assignment_status` = "completed"
            WHERE cc.`verification_hash_qr` = :token_exact
              AND ur.`current_status` = "completed"
            LIMIT 1
        ');

        $stmt->execute([
            ':token_exact' => $token,
        ]);

        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    /**
     * Retrieve certificate record ensuring it belongs to the authenticated requester.
     *
     * @param int $certificateId
     * @param int $requesterId
     * @return array|null
     */
    public function getCertificateForRequester(int $certificateId, int $requesterId): ?array
    {
        if ($certificateId <= 0 || $requesterId <= 0) {
            return null;
        }

        $stmt = $this->pdo->prepare('
            SELECT 
                cc.*,
                ur.`request_number`,
                ur.`current_status` AS `request_status`,
                b.`full_name` AS `beneficiary_name`,
                b.`condition_type` AS `beneficiary_condition`,
                req.`full_name` AS `requester_name`,
                perf.`full_name` AS `performer_name`,
                ra.`completed_at` AS `execution_completed_at`,
                issuer.`full_name` AS `issuer_name`
            FROM `completion_certificates` cc
            INNER JOIN `umrah_requests` ur ON cc.`request_id` = ur.`id`
            INNER JOIN `beneficiaries` b ON ur.`beneficiary_id` = b.`id`
            INNER JOIN `users` req ON ur.`requester_id` = req.`id`
            LEFT JOIN `users` issuer ON cc.`issued_by_user_id` = issuer.`id`
            LEFT JOIN `request_assignments` ra ON ra.`request_id` = ur.`id` AND ra.`assignment_status` = "completed"
            LEFT JOIN `users` perf ON ra.`performer_id` = perf.`id`
            WHERE cc.`id` = :cert_id
              AND ur.`requester_id` = :requester_id
            LIMIT 1
        ');

        $stmt->execute([
            ':cert_id'      => $certificateId,
            ':requester_id' => $requesterId,
        ]);

        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    /**
     * Retrieve certificate record by request ID ensuring it belongs to the authenticated requester.
     *
     * @param int $requestId
     * @param int $requesterId
     * @return array|null
     */
    public function getCertificateByRequestIdForRequester(int $requestId, int $requesterId): ?array
    {
        if ($requestId <= 0 || $requesterId <= 0) {
            return null;
        }

        $stmt = $this->pdo->prepare('
            SELECT 
                cc.*,
                ur.`request_number`,
                ur.`current_status` AS `request_status`,
                b.`full_name` AS `beneficiary_name`,
                b.`condition_type` AS `beneficiary_condition`,
                req.`full_name` AS `requester_name`,
                perf.`full_name` AS `performer_name`,
                ra.`completed_at` AS `execution_completed_at`,
                issuer.`full_name` AS `issuer_name`
            FROM `completion_certificates` cc
            INNER JOIN `umrah_requests` ur ON cc.`request_id` = ur.`id`
            INNER JOIN `beneficiaries` b ON ur.`beneficiary_id` = b.`id`
            INNER JOIN `users` req ON ur.`requester_id` = req.`id`
            LEFT JOIN `users` issuer ON cc.`issued_by_user_id` = issuer.`id`
            LEFT JOIN `request_assignments` ra ON ra.`request_id` = ur.`id` AND ra.`assignment_status` = "completed"
            LEFT JOIN `users` perf ON ra.`performer_id` = perf.`id`
            WHERE cc.`request_id` = :request_id
              AND ur.`requester_id` = :requester_id
            LIMIT 1
        ');

        $stmt->execute([
            ':request_id'   => $requestId,
            ':requester_id' => $requesterId,
        ]);

        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }
}

