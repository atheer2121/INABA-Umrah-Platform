<?php
/**
 * INABA (إنابة) — PerformerAchievementsRepository
 * Scoped data repository for the Performer Achievements (سجل الإنجازات) portal.
 * Strictly scopes all queries to the authenticated performer ID.
 * Strict 3NF schema compliance: Beneficiary name is retrieved from `beneficiaries.full_name`.
 */

class PerformerAchievementsRepository
{
    private PDO $pdo;

    public function __construct(?PDO $pdo = null)
    {
        $this->pdo = $pdo ?? Database::getConnection();
    }

    /**
     * Get real aggregate metrics for authenticated performer.
     * ZERO fake numbers: all counts are derived directly from canonical records.
     *
     * @param int $performerId
     * @return array
     */
    public function getAchievementMetrics(int $performerId): array
    {
        // 1. Completed Umrahs count
        $stmtUmrahs = $this->pdo->prepare('
            SELECT COUNT(*) 
            FROM `request_assignments` 
            WHERE `performer_id` = :pid AND `assignment_status` = "completed"
        ');
        $stmtUmrahs->execute([':pid' => $performerId]);
        $completedUmrahs = (int)$stmtUmrahs->fetchColumn();

        // 2. Completed Ritual Stages count
        $stmtSteps = $this->pdo->prepare('
            SELECT COUNT(rsp.`id`) 
            FROM `request_step_progress` rsp
            JOIN `request_assignments` ra ON rsp.`assignment_id` = ra.`id`
            WHERE ra.`performer_id` = :pid AND rsp.`step_status` = "completed"
        ');
        $stmtSteps->execute([':pid' => $performerId]);
        $completedSteps = (int)$stmtSteps->fetchColumn();

        // 3. Verified Evidences count
        $stmtEvidence = $this->pdo->prepare('
            SELECT COUNT(se.`id`) 
            FROM `step_evidences` se
            JOIN `request_step_progress` rsp ON se.`step_progress_id` = rsp.`id`
            JOIN `request_assignments` ra ON rsp.`assignment_id` = ra.`id`
            WHERE ra.`performer_id` = :pid AND se.`verification_status` = "verified"
        ');
        $stmtEvidence->execute([':pid' => $performerId]);
        $verifiedEvidence = (int)$stmtEvidence->fetchColumn();

        // 4. Certificates Issued count
        $stmtCertificates = $this->pdo->prepare('
            SELECT COUNT(DISTINCT cc.`id`) 
            FROM `completion_certificates` cc
            JOIN `request_assignments` ra ON cc.`request_id` = ra.`request_id`
            WHERE ra.`performer_id` = :pid AND ra.`assignment_status` = "completed"
        ');
        $stmtCertificates->execute([':pid' => $performerId]);
        $certificatesIssued = (int)$stmtCertificates->fetchColumn();

        return [
            'completed_umrahs'    => $completedUmrahs,
            'completed_steps'     => $completedSteps,
            'verified_evidences'  => $verifiedEvidence,
            'certificates_issued' => $certificatesIssued,
        ];
    }

    /**
     * Retrieve paginated list of completed Umrahs belonging strictly to authenticated performer.
     *
     * @param int $performerId
     * @param int $page
     * @param int $perPage
     * @return array
     */
    public function getCompletedUmrahs(int $performerId, int $page = 1, int $perPage = 10): array
    {
        $page = max(1, $page);
        $perPage = max(1, min(100, $perPage));
        $offset = ($page - 1) * $perPage;

        // Total count of completed assignments
        $stmtCount = $this->pdo->prepare('
            SELECT COUNT(*) 
            FROM `request_assignments` ra
            JOIN `umrah_requests` ur ON ra.`request_id` = ur.`id`
            JOIN `beneficiaries` b ON ur.`beneficiary_id` = b.`id`
            WHERE ra.`performer_id` = :pid AND ra.`assignment_status` = "completed"
        ');
        $stmtCount->execute([':pid' => $performerId]);
        $total = (int)$stmtCount->fetchColumn();

        $totalPages = $total > 0 ? (int)ceil($total / $perPage) : 1;

        // Paginated items
        $stmtData = $this->pdo->prepare('
            SELECT 
                ra.`id` AS assignment_id,
                ra.`request_id`,
                ra.`performer_id`,
                ra.`assignment_status`,
                ra.`assigned_at`,
                ra.`responded_at`,
                ra.`completed_at`,
                ur.`request_number`,
                ur.`current_status` AS request_status,
                ur.`proxy_reason`,
                ur.`special_supplications`,
                b.`full_name` AS beneficiary_name,
                b.`condition_type` AS beneficiary_condition,
                b.`country` AS beneficiary_country,
                b.`city` AS beneficiary_city,
                u_req.`full_name` AS requester_name,
                u_req.`email` AS requester_email,
                u_req.`phone_number` AS requester_phone,
                cc.`id` AS certificate_id,
                cc.`certificate_number`,
                cc.`issued_at` AS certificate_issued_at,
                cc.`certificate_pdf_path`,
                cc.`verification_hash_qr`,
                (
                    SELECT COUNT(*) 
                    FROM `request_step_progress` rsp 
                    WHERE rsp.`assignment_id` = ra.`id` AND rsp.`step_status` = "completed"
                ) AS completed_steps_count,
                (
                    SELECT COUNT(*) 
                    FROM `step_evidences` se 
                    JOIN `request_step_progress` rsp2 ON se.`step_progress_id` = rsp2.`id` 
                    WHERE rsp2.`assignment_id` = ra.`id` AND se.`verification_status` = "verified"
                ) AS verified_evidences_count
            FROM `request_assignments` ra
            JOIN `umrah_requests` ur ON ra.`request_id` = ur.`id`
            JOIN `beneficiaries` b ON ur.`beneficiary_id` = b.`id`
            LEFT JOIN `users` u_req ON ur.`requester_id` = u_req.`id`
            LEFT JOIN `completion_certificates` cc ON ur.`id` = cc.`request_id`
            WHERE ra.`performer_id` = :pid AND ra.`assignment_status` = "completed"
            ORDER BY COALESCE(ra.`completed_at`, ra.`assigned_at`) DESC, ra.`id` DESC
            LIMIT :limit OFFSET :offset
        ');
        $stmtData->bindValue(':pid', $performerId, PDO::PARAM_INT);
        $stmtData->bindValue(':limit', $perPage, PDO::PARAM_INT);
        $stmtData->bindValue(':offset', $offset, PDO::PARAM_INT);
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
     * Verify ownership and retrieve certificate details for performer.
     *
     * @param int $certificateId
     * @param int $performerId
     * @return array|null
     */
    public function getCertificateForPerformer(int $certificateId, int $performerId): ?array
    {
        $stmt = $this->pdo->prepare('
            SELECT 
                cc.*,
                ur.`request_number`,
                b.`full_name` AS beneficiary_name
            FROM `completion_certificates` cc
            JOIN `umrah_requests` ur ON cc.`request_id` = ur.`id`
            JOIN `beneficiaries` b ON ur.`beneficiary_id` = b.`id`
            JOIN `request_assignments` ra ON ra.`request_id` = ur.`id`
            WHERE cc.`id` = :cid AND ra.`performer_id` = :pid AND ra.`assignment_status` = "completed"
            LIMIT 1
        ');
        $stmt->execute([':cid' => $certificateId, ':pid' => $performerId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return $row ?: null;
    }
}
