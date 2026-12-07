<?php
/**
 * INABA (إنابة) — PerformerDashboardRepository
 * Scoped data repository for the Performer Dashboard.
 * Strictly scopes all queries to the authenticated performer ID.
 * Strict 3NF schema compliance: Zero references to unconfirmed/non-existent columns.
 */

class PerformerDashboardRepository
{
    private PDO $pdo;

    public function __construct(?PDO $pdo = null)
    {
        $this->pdo = $pdo ?? Database::getConnection();
    }

    /**
     * Get the performer profile and base user details.
     *
     * @param int $userId
     * @return array|null
     */
    public function getPerformerProfile(int $userId): ?array
    {
        $stmt = $this->pdo->prepare('
            SELECT 
                u.`id` AS user_id,
                u.`full_name`,
                u.`email`,
                u.`phone_number`,
                u.`identity_type`,
                u.`identity_number`,
                u.`identity_issuing_country_code`,
                u.`account_status`,
                u.`profile_image_path`,
                pp.`id` AS profile_id,
                pp.`application_status`,
                pp.`experience_years`,
                pp.`emergency_phone`,
                pp.`reviewed_at`,
                pp.`created_at` AS profile_created_at
            FROM `users` u
            JOIN `performer_profiles` pp ON pp.`user_id` = u.`id`
            WHERE u.`id` = :uid
            LIMIT 1
        ');
        $stmt->execute([':uid' => $userId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return $row ?: null;
    }

    /**
     * Get assignment counts for the 5 dashboard metrics.
     * Calculated in a single efficient query without N+1.
     *
     * @param int $performerId
     * @return array
     */
    public function getAssignmentMetrics(int $performerId): array
    {
        $stmt = $this->pdo->prepare('
            SELECT 
                COUNT(*) AS total_count,
                SUM(CASE WHEN `assignment_status` = \'assigned\' THEN 1 ELSE 0 END) AS assigned_count,
                SUM(CASE WHEN `assignment_status` = \'accepted\' THEN 1 ELSE 0 END) AS accepted_count,
                SUM(CASE WHEN `assignment_status` = \'in_progress\' THEN 1 ELSE 0 END) AS in_progress_count,
                SUM(CASE WHEN `assignment_status` = \'completed\' THEN 1 ELSE 0 END) AS completed_count
            FROM `request_assignments`
            WHERE `performer_id` = :pid
        ');
        $stmt->execute([':pid' => $performerId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC) ?: [];

        return [
            'total'       => (int)($row['total_count'] ?? 0),
            'assigned'    => (int)($row['assigned_count'] ?? 0),
            'accepted'    => (int)($row['accepted_count'] ?? 0),
            'in_progress' => (int)($row['in_progress_count'] ?? 0),
            'completed'   => (int)($row['completed_count'] ?? 0),
        ];
    }

    /**
     * Fetch recent assignments for this performer with joined request, beneficiary, and requester.
     *
     * @param int $performerId
     * @param int $limit
     * @return array
     */
    public function getRecentAssignments(int $performerId, int $limit = 5): array
    {
        $appDateCol = PerformerAssignmentRepository::supportsApprovedExecutionDate() ? "ra.`approved_execution_date`," : "NULL AS `approved_execution_date`,";
        $prefDateCol = RequestRepository::supportsPreferredDate() ? "ur.`preferred_date`," : "NULL AS `preferred_date`,";
        $stmt = $this->pdo->prepare("
            SELECT 
                ra.`id` AS assignment_id,
                ra.`request_id`,
                ra.`assignment_status`,
                ra.`assigned_at`,
                ra.`responded_at`,
                ra.`completed_at`,
                {$appDateCol}
                ur.`request_number`,
                ur.`current_status` AS request_status,
                {$prefDateCol}
                ur.`proxy_reason`,
                ur.`special_supplications`,
                b.`full_name` AS beneficiary_name,
                b.`condition_type` AS beneficiary_condition,
                b.`country` AS beneficiary_country,
                b.`city` AS beneficiary_city,
                u_req.`full_name` AS requester_name,
                u_req.`email` AS requester_email,
                u_req.`phone_number` AS requester_phone
            FROM `request_assignments` ra
            JOIN `umrah_requests` ur ON ra.`request_id` = ur.`id`
            JOIN `beneficiaries` b ON ur.`beneficiary_id` = b.`id`
            JOIN `users` u_req ON ur.`requester_id` = u_req.`id`
            WHERE ra.`performer_id` = :pid
            ORDER BY ra.`assigned_at` DESC, ra.`id` DESC
            LIMIT :limit
        ");
        $stmt->bindValue(':pid', $performerId, PDO::PARAM_INT);
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

    /**
     * Fetch upcoming canonical ritual steps for accepted or in_progress assignments.
     * Real source backed: request_step_progress + umrah_steps.
     *
     * @param int $performerId
     * @param int $limit
     * @return array
     */
    public function getUpcomingTasks(int $performerId, int $limit = 4): array
    {
        $stmt = $this->pdo->prepare('
            SELECT 
                rsp.`id` AS progress_id,
                rsp.`request_id`,
                rsp.`step_id`,
                rsp.`assignment_id`,
                rsp.`step_status`,
                rsp.`started_at`,
                us.`step_order`,
                us.`step_name_ar`,
                us.`step_name_en`,
                us.`description` AS step_description,
                ur.`request_number`,
                b.`full_name` AS beneficiary_name
            FROM `request_step_progress` rsp
            JOIN `umrah_steps` us ON rsp.`step_id` = us.`id`
            JOIN `request_assignments` ra ON rsp.`assignment_id` = ra.`id`
            JOIN `umrah_requests` ur ON ra.`request_id` = ur.`id`
            JOIN `beneficiaries` b ON ur.`beneficiary_id` = b.`id`
            WHERE ra.`performer_id` = :pid
              AND ra.`assignment_status` IN (\'accepted\', \'in_progress\')
              AND rsp.`step_status` IN (\'pending\', \'active\')
            ORDER BY ra.`assigned_at` DESC, us.`step_order` ASC
            LIMIT :limit
        ');
        $stmt->bindValue(':pid', $performerId, PDO::PARAM_INT);
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

    /**
     * Get full details for a single assignment, strictly verifying performer ownership.
     *
     * @param int $assignmentId
     * @param int $performerId
     * @return array|null
     */
    public function getAssignmentDetails(int $assignmentId, int $performerId): ?array
    {
        $stmt = $this->pdo->prepare('
            SELECT 
                ra.`id` AS assignment_id,
                ra.`request_id`,
                ra.`assignment_status`,
                ra.`assigned_at`,
                ra.`responded_at`,
                ra.`completed_at`,
                ra.`reassignment_reason`,
                ur.`request_number`,
                ur.`current_status` AS request_status,
                ur.`proxy_reason`,
                ur.`preferred_period`,
                ur.`special_supplications`,
                b.`full_name` AS beneficiary_name,
                b.`condition_type` AS beneficiary_condition,
                b.`country` AS beneficiary_country,
                b.`city` AS beneficiary_city,
                u_req.`full_name` AS requester_name,
                u_req.`email` AS requester_email,
                u_req.`phone_number` AS requester_phone
            FROM `request_assignments` ra
            JOIN `umrah_requests` ur ON ra.`request_id` = ur.`id`
            JOIN `beneficiaries` b ON ur.`beneficiary_id` = b.`id`
            JOIN `users` u_req ON ur.`requester_id` = u_req.`id`
            WHERE ra.`id` = :aid AND ra.`performer_id` = :pid
            LIMIT 1
        ');
        $stmt->execute([
            ':aid' => $assignmentId,
            ':pid' => $performerId,
        ]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return $row ?: null;
    }
}
