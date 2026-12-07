<?php
/**
 * INABA (إنابة) — Admin Dashboard Repository
 * Encapsulates database aggregation queries for the administrative dashboard.
 * Uses strict PDO prepared statements, efficient COUNT/GROUP BY queries, and LIMIT clauses.
 */

class AdminDashboardRepository
{
    protected PDO $pdo;

    public function __construct(?PDO $pdo = null)
    {
        $this->pdo = $pdo ?? Database::getConnection();
    }

    /**
     * Get total registered users count.
     *
     * @return int
     */
    public function getTotalUsersCount(): int
    {
        $stmt = $this->pdo->query('SELECT COUNT(*) FROM `users`');
        return (int)$stmt->fetchColumn();
    }

    /**
     * Get performer applications summary: total count and pending review count.
     *
     * @return array ['total' => int, 'pending_review' => int, 'approved' => int, 'rejected' => int]
     */
    public function getPerformerApplicationsSummary(): array
    {
        $stmt = $this->pdo->query('
            SELECT 
                COUNT(*) AS total,
                SUM(CASE WHEN `application_status` = "pending_review" THEN 1 ELSE 0 END) AS pending_review,
                SUM(CASE WHEN `application_status` = "approved" THEN 1 ELSE 0 END) AS approved,
                SUM(CASE WHEN `application_status` = "rejected" THEN 1 ELSE 0 END) AS rejected
            FROM `performer_profiles`
        ');
        $row = $stmt->fetch();
        return [
            'total'          => (int)($row['total'] ?? 0),
            'pending_review' => (int)($row['pending_review'] ?? 0),
            'approved'       => (int)($row['approved'] ?? 0),
            'rejected'       => (int)($row['rejected'] ?? 0),
        ];
    }

    /**
     * Get Umrah requests summary: total, active, and completed counts.
     * Active requests are defined as those progressing through the operational pipeline.
     *
     * @return array ['total' => int, 'active' => int, 'completed' => int, 'cancelled' => int]
     */
    public function getUmrahRequestsSummary(): array
    {
        $stmt = $this->pdo->query('
            SELECT 
                COUNT(*) AS total,
                SUM(CASE WHEN `current_status` IN ("new", "under_review", "approved", "performer_assigned", "in_progress", "documentation_review") THEN 1 ELSE 0 END) AS active,
                SUM(CASE WHEN `current_status` = "completed" THEN 1 ELSE 0 END) AS completed,
                SUM(CASE WHEN `current_status` = "cancelled" THEN 1 ELSE 0 END) AS cancelled
            FROM `umrah_requests`
        ');
        $row = $stmt->fetch();
        return [
            'total'     => (int)($row['total'] ?? 0),
            'active'    => (int)($row['active'] ?? 0),
            'completed' => (int)($row['completed'] ?? 0),
            'cancelled' => (int)($row['cancelled'] ?? 0),
        ];
    }

    /**
     * Get assignments summary: total and active assignments.
     *
     * @return array ['total' => int, 'active' => int, 'completed' => int]
     */
    public function getAssignmentsSummary(): array
    {
        $stmt = $this->pdo->query('
            SELECT 
                COUNT(*) AS total,
                SUM(CASE WHEN `assignment_status` IN ("assigned", "accepted", "in_progress") THEN 1 ELSE 0 END) AS active,
                SUM(CASE WHEN `assignment_status` = "completed" THEN 1 ELSE 0 END) AS completed
            FROM `request_assignments`
        ');
        $row = $stmt->fetch();
        return [
            'total'     => (int)($row['total'] ?? 0),
            'active'    => (int)($row['active'] ?? 0),
            'completed' => (int)($row['completed'] ?? 0),
        ];
    }

    /**
     * Get completed payments summary grouped by currency.
     * Filters for successfully held in escrow or released to performer.
     *
     * @return array ['total_count' => int, 'currencies' => array]
     */
    public function getCompletedPaymentsSummary(): array
    {
        $stmt = $this->pdo->query('
            SELECT 
                COUNT(*) AS completed_count,
                COALESCE(SUM(`amount`), 0.00) AS total_amount,
                `currency`
            FROM `payments`
            WHERE `payment_status` IN ("paid_held_in_escrow", "released_to_performer")
            GROUP BY `currency`
            ORDER BY completed_count DESC
        ');
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $totalCount = 0;
        $currencies = [];

        if (!empty($rows)) {
            foreach ($rows as $row) {
                $count = (int)$row['completed_count'];
                $totalCount += $count;
                $currencies[] = [
                    'count'        => $count,
                    'total_amount' => (float)$row['total_amount'],
                    'currency'     => strtoupper(trim((string)$row['currency'])),
                ];
            }
        }

        return [
            'total_count' => $totalCount,
            'currencies'  => $currencies,
        ];
    }


    /**
     * Get completion certificates issued count.
     *
     * @return int
     */
    public function getCompletionCertificatesCount(): int
    {
        $stmt = $this->pdo->query('SELECT COUNT(*) FROM `completion_certificates`');
        return (int)$stmt->fetchColumn();
    }

    /**
     * Get breakdown of Umrah requests grouped by current_status.
     *
     * @return array Array of ['status' => string, 'count' => int]
     */
    public function getRequestStatusDistribution(): array
    {
        $stmt = $this->pdo->query('
            SELECT `current_status`, COUNT(*) AS count
            FROM `umrah_requests`
            GROUP BY `current_status`
            ORDER BY count DESC
        ');
        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

    /**
     * Get daily request creation counts for the last N calendar days.
     *
     * @param int $days
     * @return array Key-value map of ['YYYY-MM-DD' => int count]
     */
    public function getRequestDailyCounts(int $days = 30): array
    {
        $stmt = $this->pdo->prepare('
            SELECT DATE(`created_at`) AS req_date, COUNT(*) AS count
            FROM `umrah_requests`
            WHERE `created_at` >= DATE_SUB(CURDATE(), INTERVAL :days DAY)
            GROUP BY DATE(`created_at`)
            ORDER BY req_date ASC
        ');
        $daysParam = max(1, $days - 1);
        $stmt->bindValue(':days', $daysParam, PDO::PARAM_INT);
        $stmt->execute();
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $map = [];
        foreach ($rows as $row) {
            $map[$row['req_date']] = (int)$row['count'];
        }
        return $map;
    }

    /**
     * Get latest Umrah requests for recent activity list.
     *
     * @param int $limit
     * @return array
     */
    public function getRecentUmrahRequests(int $limit = 5): array
    {
        $stmt = $this->pdo->prepare('
            SELECT 
                ur.`id`,
                ur.`request_number`,
                b.`full_name` AS beneficiary_name,
                ur.`current_status`,
                ur.`created_at`
            FROM `umrah_requests` ur
            JOIN `beneficiaries` b ON ur.`beneficiary_id` = b.`id`
            ORDER BY ur.`created_at` DESC
            LIMIT :limit
        ');
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

    /**
     * Get latest performer applications.
     *
     * @param int $limit
     * @return array
     */
    public function getRecentPerformerApplications(int $limit = 5): array
    {
        $stmt = $this->pdo->prepare('
            SELECT 
                pp.`id`,
                u.`full_name` AS applicant_name,
                pp.`application_status`,
                pp.`created_at`
            FROM `performer_profiles` pp
            JOIN `users` u ON pp.`user_id` = u.`id`
            ORDER BY pp.`created_at` DESC
            LIMIT :limit
        ');
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }
}
