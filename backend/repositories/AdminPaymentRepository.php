<?php
/**
 * INABA (إنابة) — Admin Payment Repository
 * Production-grade data access layer for Payments Management.
 * Strictly adheres to 3NF database schema (database/schema.sql).
 * ZERO references to nonexistent fields. Multi-currency safe queries.
 */

class AdminPaymentRepository
{
    private PDO $pdo;

    /**
     * @param PDO|null $pdo
     */
    public function __construct(?PDO $pdo = null)
    {
        $this->pdo = $pdo ?? Database::getConnection();
    }

    /**
     * Retrieve summary metrics grouped by status and currency.
     * Guarantees that amounts in different currencies are NEVER summed together.
     *
     * @return array
     */
    public function getSummaryMetrics(): array
    {
        // 1. Grouped counts and sums by payment_status and currency
        $stmt = $this->pdo->query('
            SELECT 
                p.`payment_status`,
                p.`currency`,
                COUNT(*) AS `status_count`,
                COALESCE(SUM(p.`amount`), 0.00) AS `total_amount`
            FROM `payments` p
            GROUP BY p.`payment_status`, p.`currency`
        ');
        $statusRows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // 2. Global totals grouped by currency
        $stmtAll = $this->pdo->query('
            SELECT 
                p.`currency`,
                COUNT(*) AS `currency_count`,
                COALESCE(SUM(p.`amount`), 0.00) AS `total_amount`
            FROM `payments` p
            GROUP BY p.`currency`
        ');
        $allCurrencies = $stmtAll->fetchAll(PDO::FETCH_ASSOC);

        // 3. Absolute total payment records count
        $stmtTotal = $this->pdo->query('SELECT COUNT(*) FROM `payments`');
        $totalCount = (int)$stmtTotal->fetchColumn();

        return [
            'total_count'    => $totalCount,
            'status_groups'  => $statusRows,
            'all_currencies' => $allCurrencies,
        ];
    }

    /**
     * Retrieve list of distinct currencies stored in payments table.
     *
     * @return array
     */
    public function getDistinctCurrencies(): array
    {
        $stmt = $this->pdo->query('
            SELECT DISTINCT p.`currency`
            FROM `payments` p
            WHERE p.`currency` IS NOT NULL AND TRIM(p.`currency`) != ""
            ORDER BY p.`currency` ASC
        ');
        return $stmt->fetchAll(PDO::FETCH_COLUMN) ?: [];
    }

    /**
     * Retrieve server-side paginated payments matching filters.
     *
     * @param array $filters
     * @param int $page
     * @param int $perPage
     * @return array ['data' => array, 'total' => int, 'page' => int, 'per_page' => int, 'total_pages' => int]
     */
    public function getPaginatedPayments(array $filters, int $page = 1, int $perPage = 20): array
    {
        $page = max(1, $page);
        $perPage = max(1, min(100, $perPage));
        $offset = ($page - 1) * $perPage;

        $conditions = [];
        $params = [];

        // 1. Search filter: request_number, transaction_reference, requester full_name, email
        if (!empty($filters['search'])) {
            $search = '%' . trim($filters['search']) . '%';
            $conditions[] = '(
                ur.`request_number` LIKE :search_req 
                OR p.`transaction_reference` LIKE :search_ref 
                OR req.`full_name` LIKE :search_name 
                OR req.`email` LIKE :search_email
            )';
            $params[':search_req'] = $search;
            $params[':search_ref'] = $search;
            $params[':search_name'] = $search;
            $params[':search_email'] = $search;
        }

        // 2. Payment status filter (whitelisted enum values)
        $validStatuses = ['pending', 'paid_held_in_escrow', 'released_to_performer', 'refunded'];
        if (!empty($filters['status']) && in_array($filters['status'], $validStatuses, true)) {
            $conditions[] = 'p.`payment_status` = :status';
            $params[':status'] = $filters['status'];
        }

        // 3. Currency filter
        if (!empty($filters['currency'])) {
            $conditions[] = 'p.`currency` = :currency';
            $params[':currency'] = trim($filters['currency']);
        }

        // 4. Date range filter on p.created_at
        if (!empty($filters['date'])) {
            switch ($filters['date']) {
                case 'today':
                    $conditions[] = 'DATE(p.`created_at`) = CURDATE()';
                    break;
                case 'last_7_days':
                    $conditions[] = 'p.`created_at` >= DATE_SUB(NOW(), INTERVAL 7 DAY)';
                    break;
                case 'last_30_days':
                    $conditions[] = 'p.`created_at` >= DATE_SUB(NOW(), INTERVAL 30 DAY)';
                    break;
            }
        }

        $whereClause = !empty($conditions) ? 'WHERE ' . implode(' AND ', $conditions) : '';

        // Sorting whitelist
        $sortOrder = 'p.`created_at` DESC';
        if (!empty($filters['sort'])) {
            switch ($filters['sort']) {
                case 'oldest':
                    $sortOrder = 'p.`created_at` ASC';
                    break;
                case 'amount_high':
                    $sortOrder = 'p.`amount` DESC, p.`created_at` DESC';
                    break;
                case 'amount_low':
                    $sortOrder = 'p.`amount` ASC, p.`created_at` DESC';
                    break;
                case 'newest':
                default:
                    $sortOrder = 'p.`created_at` DESC';
                    break;
            }
        }

        // Base FROM and JOINs
        $fromSql = '
            FROM `payments` p
            JOIN `umrah_requests` ur ON p.`request_id` = ur.`id`
            JOIN `users` req ON ur.`requester_id` = req.`id`
            LEFT JOIN `beneficiaries` b ON ur.`beneficiary_id` = b.`id`
        ';

        // Count query
        $countSql = "SELECT COUNT(*) {$fromSql} {$whereClause}";
        $stmtCount = $this->pdo->prepare($countSql);
        foreach ($params as $key => $val) {
            $stmtCount->bindValue($key, $val);
        }
        $stmtCount->execute();
        $total = (int)$stmtCount->fetchColumn();

        // Data query
        $selectSql = "
            SELECT 
                p.`id`,
                p.`request_id`,
                p.`amount`,
                p.`currency`,
                p.`payment_method`,
                p.`transaction_reference`,
                p.`payment_status`,
                p.`paid_at`,
                p.`released_at`,
                p.`created_at`,
                ur.`request_number`,
                ur.`current_status` AS `request_status`,
                req.`full_name` AS `requester_name`,
                req.`email` AS `requester_email`,
                b.`full_name` AS `beneficiary_name`
            {$fromSql}
            {$whereClause}
            ORDER BY {$sortOrder}
            LIMIT :offset, :per_page
        ";

        $stmtData = $this->pdo->prepare($selectSql);
        foreach ($params as $key => $val) {
            $stmtData->bindValue($key, $val);
        }
        $stmtData->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmtData->bindValue(':per_page', $perPage, PDO::PARAM_INT);
        $stmtData->execute();
        $rows = $stmtData->fetchAll(PDO::FETCH_ASSOC);

        $totalPages = $total > 0 ? (int)ceil($total / $perPage) : 1;

        return [
            'data'        => $rows,
            'total'       => $total,
            'page'        => $page,
            'per_page'    => $perPage,
            'total_pages' => $totalPages,
            'from'        => $total > 0 ? $offset + 1 : 0,
            'to'          => min($offset + $perPage, $total),
        ];
    }

    /**
     * Retrieve complete details for a single payment record by ID.
     * Joins related Umrah request, requester user, beneficiary, and latest assignment.
     *
     * @param int $paymentId
     * @return array|null
     */
    public function getPaymentDetails(int $paymentId): ?array
    {
        $dateCol = RequestRepository::supportsPreferredDate() ? "ur.`preferred_date`," : "NULL AS `preferred_date`,";
        $stmt = $this->pdo->prepare('
            SELECT 
                p.`id`,
                p.`request_id`,
                p.`amount`,
                p.`currency`,
                p.`payment_method`,
                p.`transaction_reference`,
                p.`payment_status`,
                p.`paid_at`,
                p.`released_at`,
                p.`created_at`,
                p.`updated_at`,
                ur.`request_number`,
                ur.`current_status` AS `request_status`,
                ur.`preferred_period`,
                ' . $dateCol . '
                ur.`proxy_reason`,
                ur.`special_supplications`,
                ur.`relationship_to_beneficiary`,
                ur.`created_at` AS `request_created_at`,
                req.`id` AS `requester_id`,
                req.`full_name` AS `requester_name`,
                req.`email` AS `requester_email`,
                req.`phone_number` AS `requester_phone`,
                b.`id` AS `beneficiary_id`,
                b.`full_name` AS `beneficiary_name`,
                b.`condition_type` AS `beneficiary_condition`,
                b.`country` AS `beneficiary_country`,
                b.`city` AS `beneficiary_city`
            FROM `payments` p
            JOIN `umrah_requests` ur ON p.`request_id` = ur.`id`
            JOIN `users` req ON ur.`requester_id` = req.`id`
            LEFT JOIN `beneficiaries` b ON ur.`beneficiary_id` = b.`id`
            WHERE p.`id` = :id
            LIMIT 1
        ');
        $stmt->execute([':id' => $paymentId]);
        $payment = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$payment) {
            return null;
        }

        // Fetch latest assignment for linked request if available
        $stmtAssign = $this->pdo->prepare('
            SELECT 
                ra.`id` AS `assignment_id`,
                ra.`assignment_status`,
                ra.`assigned_at`,
                ra.`completed_at`,
                perf.`id` AS `performer_id`,
                perf.`full_name` AS `performer_name`,
                perf.`email` AS `performer_email`
            FROM `request_assignments` ra
            JOIN `users` perf ON ra.`performer_id` = perf.`id`
            WHERE ra.`request_id` = :request_id
            ORDER BY ra.`id` DESC
            LIMIT 1
        ');
        $stmtAssign->execute([':request_id' => $payment['request_id']]);
        $assignment = $stmtAssign->fetch(PDO::FETCH_ASSOC);

        $payment['assignment'] = $assignment ?: null;

        return $payment;
    }

    /**
     * Find parent request record with row lock (FOR UPDATE).
     * Enforces canonical lock order (parent request locked before child payment).
     *
     * @param int $requestId
     * @return array|null
     */
    public function findRequestForUpdate(int $requestId): ?array
    {
        $stmt = $this->pdo->prepare('
            SELECT * FROM `umrah_requests`
            WHERE `id` = :id
            LIMIT 1
            FOR UPDATE
        ');
        $stmt->execute([':id' => $requestId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    /**
     * Find payment record by ID with row lock (FOR UPDATE).
     *
     * @param int $paymentId
     * @return array|null
     */
    public function findPaymentByIdForUpdate(int $paymentId): ?array
    {
        $stmt = $this->pdo->prepare('
            SELECT p.*, ur.`request_number`, ur.`current_status` AS `request_status`
            FROM `payments` p
            JOIN `umrah_requests` ur ON p.`request_id` = ur.`id`
            WHERE p.`id` = :id
            LIMIT 1
            FOR UPDATE
        ');
        $stmt->execute([':id' => $paymentId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    /**
     * Atomically confirm a pending bank transfer.
     * Transitions strictly: pending -> paid_held_in_escrow.
     * Sets paid_at timestamp.
     *
     * @param int $paymentId
     * @param string $paidAt
     * @return bool
     */
    public function confirmPendingBankTransfer(int $paymentId, string $paidAt): bool
    {
        $stmt = $this->pdo->prepare('
            UPDATE `payments`
            SET `payment_status` = "paid_held_in_escrow",
                `paid_at` = :paid_at,
                `updated_at` = NOW()
            WHERE `id` = :id
              AND `payment_status` = "pending"
              AND `payment_method` = "bank_transfer"
        ');
        $stmt->execute([
            ':paid_at' => $paidAt,
            ':id'      => $paymentId,
        ]);
        return ($stmt->rowCount() === 1);
    }

    /**
     * Insert audit log entry for admin financial operations.
     *
     * @param int $adminId
     * @param string $actionType
     * @param string $targetEntity
     * @param int $targetId
     * @param array $details
     * @return bool
     */
    public function insertAudit(int $adminId, string $actionType, string $targetEntity, int $targetId, array $details): bool
    {
        $ip = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
        $json = json_encode($details, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        $roleSnapshot = 'admin';

        $stmt = $this->pdo->prepare('
            INSERT INTO `audit_logs` (
                `user_id`,
                `actor_role_snapshot`,
                `action_type`,
                `target_entity`,
                `target_id`,
                `ip_address`,
                `details_json`
            ) VALUES (
                :uid,
                :role_snapshot,
                :action,
                :entity,
                :target_id,
                :ip,
                :details
            )
        ');

        return $stmt->execute([
            ':uid'           => $adminId,
            ':role_snapshot' => $roleSnapshot,
            ':action'        => $actionType,
            ':entity'        => $targetEntity,
            ':target_id'     => $targetId,
            ':ip'            => $ip,
            ':details'       => $json,
        ]);
    }
}

