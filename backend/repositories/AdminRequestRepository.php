<?php
/**
 * INABA (إنابة) — Admin Request Repository
 * Primary data access layer for Umrah Requests administration,
 * aggregate metrics, server-side filtering, status history, and atomic updates.
 */

class AdminRequestRepository
{
    private PDO $pdo;

    public function __construct(?PDO $pdo = null)
    {
        $this->pdo = $pdo ?? Database::getConnection();
    }

    /**
     * Get underlying PDO connection for transactional orchestration.
     *
     * @return PDO
     */
    public function getConnection(): PDO
    {
        return $this->pdo;
    }

    /**
     * Retrieve aggregate summary metrics from umrah_requests.
     * 5 truthful metrics matching Approved Visual Reference:
     * 1. Total Requests
     * 2. In Progress / Active Execution (approved, performer_assigned, in_progress, documentation_review)
     * 3. Completed (completed)
     * 4. Pending Review (new, under_review, needs_update)
     * 5. Cancelled / Rejected (cancelled, rejected)
     *
     * @return array
     */
    public function getSummaryMetrics(): array
    {
        $stmt = $this->pdo->query('
            SELECT 
                COUNT(*) AS total,
                SUM(CASE WHEN `current_status` IN ("approved", "performer_assigned", "in_progress", "documentation_review") THEN 1 ELSE 0 END) AS in_progress,
                SUM(CASE WHEN `current_status` = "completed" THEN 1 ELSE 0 END) AS completed,
                SUM(CASE WHEN `current_status` IN ("new", "under_review", "needs_update") THEN 1 ELSE 0 END) AS pending,
                SUM(CASE WHEN `current_status` IN ("cancelled", "rejected") THEN 1 ELSE 0 END) AS cancelled
            FROM `umrah_requests`
        ');
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return [
            'total'       => (int)($row['total'] ?? 0),
            'in_progress' => (int)($row['in_progress'] ?? 0),
            'completed'   => (int)($row['completed'] ?? 0),
            'pending'     => (int)($row['pending'] ?? 0),
            'cancelled'   => (int)($row['cancelled'] ?? 0),
        ];
    }

    /**
     * Get list of approved performers for filter dropdown.
     *
     * @return array
     */
    public function getPerformersFilterList(): array
    {
        $stmt = $this->pdo->query('
            SELECT DISTINCT u.`id`, u.`full_name`
            FROM `users` u
            JOIN `user_roles` ur ON u.`id` = ur.`user_id`
            JOIN `roles` r ON ur.`role_id` = r.`id` AND r.`role_name` = "performer"
            ORDER BY u.`full_name` ASC
        ');
        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

    /**
     * Server-side paginated list of Umrah requests with search, filters, and sorting.
     * Employs deterministic current assignment subquery to guarantee zero row duplication.
     *
     * @param array $filters
     * @param int $page
     * @param int $perPage
     * @return array
     */
    public function getPaginatedRequests(array $filters, int $page = 1, int $perPage = 20): array
    {
        $page = max(1, $page);
        $perPage = max(1, min(100, $perPage));
        $offset = ($page - 1) * $perPage;

        $params = [];
        $whereClauses = ['1=1'];

        // 1. Search Query (Request number, Beneficiary name, Requester name, Requester email)
        if (!empty($filters['q'])) {
            $q = trim((string)$filters['q']);
            $whereClauses[] = '(
                ur.`request_number` LIKE :q OR
                b.`full_name` LIKE :q OR
                u.`full_name` LIKE :q OR
                u.`email` LIKE :q OR
                cur_assign.`performer_name` LIKE :q
            )';
            $params[':q'] = '%' . $q . '%';
        }

        // 2. Status Filter
        $validStatuses = [
            'new', 'under_review', 'approved', 'performer_assigned',
            'in_progress', 'documentation_review', 'completed',
            'needs_update', 'rejected', 'cancelled'
        ];
        if (!empty($filters['status']) && in_array($filters['status'], $validStatuses, true)) {
            $whereClauses[] = 'ur.`current_status` = :status';
            $params[':status'] = $filters['status'];
        }

        // 3. Performer / Assignment Filter
        if (!empty($filters['performer'])) {
            $perfVal = trim((string)$filters['performer']);
            if ($perfVal === 'assigned') {
                $whereClauses[] = 'cur_assign.`performer_id` IS NOT NULL';
            } elseif ($perfVal === 'unassigned') {
                $whereClauses[] = 'cur_assign.`performer_id` IS NULL';
            } elseif (ctype_digit($perfVal)) {
                $whereClauses[] = 'cur_assign.`performer_id` = :performer_id';
                $params[':performer_id'] = (int)$perfVal;
            }
        }

        // 4. Date Filter
        if (!empty($filters['date'])) {
            $dateVal = trim((string)$filters['date']);
            if ($dateVal === 'today') {
                $whereClauses[] = 'DATE(ur.`created_at`) = CURDATE()';
            } elseif ($dateVal === 'last_7_days') {
                $whereClauses[] = 'ur.`created_at` >= DATE_SUB(NOW(), INTERVAL 7 DAY)';
            } elseif ($dateVal === 'last_30_days') {
                $whereClauses[] = 'ur.`created_at` >= DATE_SUB(NOW(), INTERVAL 30 DAY)';
            }
        }

        // 5. Strict Sorting Whitelist
        $sortOrder = match ($filters['sort'] ?? 'newest') {
            'oldest'             => 'ur.`created_at` ASC, ur.`id` ASC',
            'request_number_asc' => 'ur.`request_number` ASC',
            'request_number_desc'=> 'ur.`request_number` DESC',
            'beneficiary_asc'    => 'b.`full_name` ASC',
            default              => 'ur.`created_at` DESC, ur.`id` DESC',
        };

        $whereSql = implode(' AND ', $whereClauses);

        // Core JOIN structure with single-row current assignment subquery
        $fromSql = '
            FROM `umrah_requests` ur
            JOIN `beneficiaries` b ON ur.`beneficiary_id` = b.`id`
            JOIN `users` u ON ur.`requester_id` = u.`id`
            LEFT JOIN (
                SELECT 
                    ra1.`request_id`,
                    ra1.`performer_id`,
                    ra1.`assignment_status`,
                    perf.`full_name` AS performer_name,
                    perf.`email` AS performer_email
                FROM `request_assignments` ra1
                JOIN `users` perf ON ra1.`performer_id` = perf.`id`
                WHERE ra1.`id` = (
                    SELECT ra2.`id`
                    FROM `request_assignments` ra2
                    WHERE ra2.`request_id` = ra1.`request_id`
                    ORDER BY 
                        CASE 
                            WHEN ra2.`assignment_status` IN ("in_progress", "accepted", "assigned") THEN 1
                            WHEN ra2.`assignment_status` = "completed" THEN 2
                            ELSE 3
                        END ASC,
                        ra2.`id` DESC
                    LIMIT 1
                )
            ) cur_assign ON ur.`id` = cur_assign.`request_id`
        ';

        // Total Count Query
        $countStmt = $this->pdo->prepare("SELECT COUNT(*) {$fromSql} WHERE {$whereSql}");
        $countStmt->execute($params);
        $total = (int)$countStmt->fetchColumn();

        // Paginated Items Query
        $querySql = "
            SELECT 
                ur.`id`,
                ur.`request_number`,
                ur.`current_status`,
                ur.`created_at`,
                b.`full_name` AS beneficiary_name,
                b.`condition_type` AS beneficiary_condition,
                b.`country` AS beneficiary_country,
                u.`full_name` AS requester_name,
                u.`email` AS requester_email,
                cur_assign.`performer_id`,
                cur_assign.`performer_name`,
                cur_assign.`assignment_status`
            {$fromSql}
            WHERE {$whereSql}
            ORDER BY {$sortOrder}
            LIMIT :limit OFFSET :offset
        ";

        $stmt = $this->pdo->prepare($querySql);
        foreach ($params as $k => $v) {
            $stmt->bindValue($k, $v);
        }
        $stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();
        $items = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

        $totalPages = $total > 0 ? (int)ceil($total / $perPage) : 1;

        return [
            'items'       => $items,
            'total'       => $total,
            'page'        => $page,
            'per_page'    => $perPage,
            'total_pages' => $totalPages,
        ];
    }

    /**
     * Retrieve complete request details including requester and beneficiary data.
     *
     * @param int $requestId
     * @return array|null
     */
    public function getRequestDetails(int $requestId): ?array
    {
        $dateCol = RequestRepository::supportsPreferredDate() ? "ur.`preferred_date`," : "NULL AS `preferred_date`,";
        $stmt = $this->pdo->prepare('
            SELECT 
                ur.`id` AS request_id,
                ur.`request_number`,
                ur.`requester_id`,
                ur.`beneficiary_id`,
                ur.`relationship_to_beneficiary`,
                ur.`proxy_reason`,
                ur.`preferred_period`,
                ' . $dateCol . '
                ur.`special_supplications`,
                ur.`pledge_single_beneficiary`,
                ur.`current_status`,
                ur.`created_at` AS request_created_at,
                ur.`updated_at` AS request_updated_at,
                -- Beneficiary Info
                b.`full_name` AS beneficiary_name,
                b.`condition_type` AS beneficiary_condition,
                b.`country` AS beneficiary_country,
                b.`city` AS beneficiary_city,
                b.`created_at` AS beneficiary_created_at,
                -- Requester Account Info
                u.`full_name` AS requester_name,
                u.`email` AS requester_email,
                u.`phone_number` AS requester_phone,
                u.`identity_type` AS requester_identity_type,
                u.`identity_number` AS requester_identity_number,
                u.`identity_issuing_country_code` AS requester_country_code,
                u.`account_status` AS requester_account_status,
                u.`created_at` AS requester_created_at,
                u.`profile_image_path` AS requester_profile_image
            FROM `umrah_requests` ur
            JOIN `beneficiaries` b ON ur.`beneficiary_id` = b.`id`
            JOIN `users` u ON ur.`requester_id` = u.`id`
            WHERE ur.`id` = :id
            LIMIT 1
        ');
        $stmt->execute([':id' => $requestId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return $row ?: null;
    }

    /**
     * Retrieve all supporting documents for a request.
     *
     * @param int $requestId
     * @return array
     */
    public function getRequestDocuments(int $requestId): array
    {
        $stmt = $this->pdo->prepare('
            SELECT 
                rd.`id`,
                rd.`request_id`,
                rd.`document_type`,
                rd.`file_path`,
                rd.`file_name`,
                rd.`file_size_kb`,
                rd.`mime_type`,
                rd.`verification_status`,
                rd.`reviewed_at`,
                rd.`review_notes`,
                rd.`uploaded_at`,
                u.`full_name` AS reviewer_name
            FROM `request_documents` rd
            LEFT JOIN `users` u ON rd.`reviewed_by_user_id` = u.`id`
            WHERE rd.`request_id` = :id
            ORDER BY rd.`uploaded_at` ASC
        ');
        $stmt->execute([':id' => $requestId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

    /**
     * Retrieve status history chronologically.
     *
     * @param int $requestId
     * @return array
     */
    public function getRequestStatusHistory(int $requestId): array
    {
        $stmt = $this->pdo->prepare('
            SELECT 
                h.`id`,
                h.`old_status`,
                h.`new_status`,
                h.`change_reason_or_notes`,
                h.`created_at`,
                u.`full_name` AS changer_name,
                u.`email` AS changer_email
            FROM `request_status_history` h
            LEFT JOIN `users` u ON h.`changed_by_user_id` = u.`id`
            WHERE h.`request_id` = :id
            ORDER BY h.`created_at` ASC, h.`id` ASC
        ');
        $stmt->execute([':id' => $requestId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

    /**
     * Retrieve assignment records for a request.
     *
     * @param int $requestId
     * @return array
     */
    public function getRequestAssignments(int $requestId): array
    {
        $stmt = $this->pdo->prepare('
            SELECT 
                ra.`id`,
                ra.`performer_id`,
                ra.`assignment_status`,
                ra.`reassignment_reason`,
                ra.`assigned_at`,
                ra.`responded_at`,
                ra.`completed_at`,
                ra.`approved_execution_date`,
                p.`full_name` AS performer_name,
                p.`email` AS performer_email,
                p.`phone_number` AS performer_phone,
                assigner.`full_name` AS assigner_name
            FROM `request_assignments` ra
            JOIN `users` p ON ra.`performer_id` = p.`id`
            JOIN `users` assigner ON ra.`assigned_by_user_id` = assigner.`id`
            WHERE ra.`request_id` = :id
            ORDER BY ra.`id` DESC
        ');
        $stmt->execute([':id' => $requestId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

    /**
     * Retrieve the 4 canonical ritual steps progress for a request.
     *
     * @param int $requestId
     * @return array
     */
    public function getRequestStepProgress(int $requestId): array
    {
        $stmt = $this->pdo->prepare('
            SELECT 
                s.`id` AS step_id,
                s.`step_order`,
                s.`step_name_ar`,
                s.`step_name_en`,
                s.`description` AS step_description,
                p.`id` AS progress_id,
                p.`assignment_id`,
                COALESCE(p.`step_status`, "pending") AS step_status,
                p.`started_at`,
                p.`completed_at`,
                p.`performer_notes`,
                p.`supervisor_verified_at`,
                v.`full_name` AS verifier_name
            FROM `umrah_steps` s
            LEFT JOIN `request_step_progress` p ON s.`id` = p.`step_id` AND p.`request_id` = :id
            LEFT JOIN `users` v ON p.`verified_by_user_id` = v.`id`
            ORDER BY s.`step_order` ASC
        ');
        $stmt->execute([':id' => $requestId]);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
        foreach ($rows as &$r) {
            $progId = (int)($r['progress_id'] ?? 0);
            $r['evidences'] = $progId > 0 ? $this->getStepEvidences($progId) : [];
        }
        unset($r);
        return $rows;
    }

    /**
     * Retrieve evidence media count per step progress.
     *
     * @param int $stepProgressId
     * @return array
     */
    public function getStepEvidences(int $stepProgressId): array
    {
        $stmt = $this->pdo->prepare('
            SELECT 
                se.`id`,
                se.`file_type`,
                se.`caption`,
                se.`captured_at`,
                se.`verification_status`,
                se.`rejection_notes`,
                se.`uploaded_at`
            FROM `step_evidences` se
            WHERE se.`step_progress_id` = :id
            ORDER BY se.`captured_at` ASC
        ');
        $stmt->execute([':id' => $stepProgressId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

    /**
     * Retrieve simulated escrow payment record for a request.
     *
     * @param int $requestId
     * @return array|null
     */
    public function getRequestPayment(int $requestId): ?array
    {
        $stmt = $this->pdo->prepare('
            SELECT * FROM `payments`
            WHERE `request_id` = :id
            LIMIT 1
        ');
        $stmt->execute([':id' => $requestId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    /**
     * Retrieve electronic completion certificate record for a request.
     *
     * @param int $requestId
     * @return array|null
     */
    public function getRequestCertificate(int $requestId): ?array
    {
        $stmt = $this->pdo->prepare('
            SELECT 
                cc.*,
                u.`full_name` AS issuer_name
            FROM `completion_certificates` cc
            LEFT JOIN `users` u ON cc.`issued_by_user_id` = u.`id`
            WHERE cc.`request_id` = :id
            LIMIT 1
        ');
        $stmt->execute([':id' => $requestId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    /**
     * Fetch document record by ID for secure streaming.
     *
     * @param int $docId
     * @return array|null
     */
    public function getDocumentById(int $docId): ?array
    {
        $stmt = $this->pdo->prepare('
            SELECT `id`, `request_id`, `document_type`, `file_path`, `file_name`, `file_size_kb`, `mime_type`
            FROM `request_documents`
            WHERE `id` = :id
            LIMIT 1
        ');
        $stmt->execute([':id' => $docId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    /**
     * Atomically update request current_status with optimistic concurrency guard.
     *
     * @param int $requestId
     * @param string $newStatus
     * @param string $expectedOldStatus
     * @return bool
     */
    public function updateRequestStatus(int $requestId, string $newStatus, string $expectedOldStatus): bool
    {
        $stmt = $this->pdo->prepare('
            UPDATE `umrah_requests`
            SET `current_status` = :new_status,
                `updated_at` = CURRENT_TIMESTAMP
            WHERE `id` = :id AND `current_status` = :expected_old_status
        ');
        $stmt->execute([
            ':new_status'            => $newStatus,
            ':id'                    => $requestId,
            ':expected_old_status'   => $expectedOldStatus,
        ]);
        return $stmt->rowCount() > 0;
    }

    /**
     * Insert record into request_status_history within active transaction.
     *
     * @param int $requestId
     * @param string|null $oldStatus
     * @param string $newStatus
     * @param int|null $adminId
     * @param string|null $notes
     * @return bool
     */
    public function insertStatusHistory(int $requestId, ?string $oldStatus, string $newStatus, ?int $adminId, ?string $notes): bool
    {
        $stmt = $this->pdo->prepare('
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
                :notes
            )
        ');
        return $stmt->execute([
            ':request_id'         => $requestId,
            ':old_status'         => $oldStatus,
            ':new_status'         => $newStatus,
            ':changed_by_user_id' => $adminId,
            ':notes'              => $notes ? trim($notes) : null,
        ]);
    }

    /**
     * Insert audit log entry within active transaction.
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
        $roleSnapshot = (function_exists('auth_has_role') && auth_has_role('supervisor') && !auth_has_role('admin')) ? 'supervisor' : 'admin';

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

    /**
     * Mark an Umrah ritual step as verified by supervisor.
     * Enforces real schema columns only: supervisor_verified_at and verified_by_user_id.
     *
     * @param int $requestId
     * @param int $stepId
     * @param int $adminId
     * @return bool
     */
    public function verifyStep(int $requestId, int $stepId, int $adminId): bool
    {
        if ($requestId <= 0 || $stepId <= 0 || $adminId <= 0) {
            return false;
        }

        // 1. Authoritative check: Confirm step progress exists, is completed, and parent request is in documentation_review
        $stmtProg = $this->pdo->prepare('
            SELECT rsp.`id`, rsp.`step_status`, ur.`current_status`
            FROM `request_step_progress` rsp
            INNER JOIN `umrah_requests` ur ON rsp.`request_id` = ur.`id`
            WHERE rsp.`request_id` = :request_id
              AND rsp.`step_id` = :step_id
            LIMIT 1
        ');
        $stmtProg->execute([
            ':request_id' => $requestId,
            ':step_id'    => $stepId,
        ]);
        $prog = $stmtProg->fetch(PDO::FETCH_ASSOC);
        if (!$prog) {
            return false;
        }

        if (($prog['current_status'] ?? '') !== 'documentation_review' || ($prog['step_status'] ?? '') !== 'completed') {
            return false;
        }

        $progId = (int)$prog['id'];

        // 2. Evidence Consistency Guard:
        // Evidence is optional (zero rows allowed). But if any evidence rows exist,
        // ALL must be 'verified' (zero pending, zero rejected).
        $stmtEv = $this->pdo->prepare('
            SELECT 
                COUNT(*) AS total_count,
                SUM(CASE WHEN `verification_status` = "pending" THEN 1 ELSE 0 END) AS pending_count,
                SUM(CASE WHEN `verification_status` = "rejected" THEN 1 ELSE 0 END) AS rejected_count
            FROM `step_evidences`
            WHERE `step_progress_id` = :prog_id
        ');
        $stmtEv->execute([':prog_id' => $progId]);
        $evCounts = $stmtEv->fetch(PDO::FETCH_ASSOC) ?: [];
        $totalEv    = (int)($evCounts['total_count'] ?? 0);
        $pendingEv  = (int)($evCounts['pending_count'] ?? 0);
        $rejectedEv = (int)($evCounts['rejected_count'] ?? 0);

        if ($totalEv > 0 && ($pendingEv > 0 || $rejectedEv > 0)) {
            return false;
        }

        $stmt = $this->pdo->prepare('
            UPDATE `request_step_progress` rsp
            INNER JOIN `umrah_requests` ur ON rsp.`request_id` = ur.`id`
            SET rsp.`supervisor_verified_at` = CURRENT_TIMESTAMP,
                rsp.`verified_by_user_id` = :admin_id
            WHERE rsp.`id` = :prog_id
              AND rsp.`step_status` = "completed"
              AND ur.`current_status` = "documentation_review"
        ');

        $stmt->execute([
            ':admin_id' => $adminId,
            ':prog_id'  => $progId,
        ]);

        return ($stmt->rowCount() > 0);
    }

    /**
     * Retrieve aggregated evidence verification counts for a specific step in a request.
     *
     * @param int $requestId
     * @param int $stepId
     * @return array
     */
    public function getStepEvidenceCounts(int $requestId, int $stepId): array
    {
        if ($requestId <= 0 || $stepId <= 0) {
            return ['total_count' => 0, 'pending_count' => 0, 'rejected_count' => 0, 'verified_count' => 0];
        }

        $stmt = $this->pdo->prepare('
            SELECT 
                COUNT(*) AS total_count,
                SUM(CASE WHEN se.`verification_status` = "pending" THEN 1 ELSE 0 END) AS pending_count,
                SUM(CASE WHEN se.`verification_status` = "rejected" THEN 1 ELSE 0 END) AS rejected_count,
                SUM(CASE WHEN se.`verification_status` = "verified" THEN 1 ELSE 0 END) AS verified_count
            FROM `step_evidences` se
            INNER JOIN `request_step_progress` rsp ON se.`step_progress_id` = rsp.`id`
            WHERE rsp.`request_id` = :request_id
              AND rsp.`step_id` = :step_id
        ');
        $stmt->execute([
            ':request_id' => $requestId,
            ':step_id'    => $stepId,
        ]);

        $res = $stmt->fetch(PDO::FETCH_ASSOC);
        return [
            'total_count'    => (int)($res['total_count'] ?? 0),
            'pending_count'  => (int)($res['pending_count'] ?? 0),
            'rejected_count' => (int)($res['rejected_count'] ?? 0),
            'verified_count' => (int)($res['verified_count'] ?? 0),
        ];
    }

    /**
     * Retrieve an evidence record by ID with linked request ID.
     *
     * @param int $evidenceId
     * @return array|null
     */
    public function getEvidenceById(int $evidenceId): ?array
    {
        if ($evidenceId <= 0) {
            return null;
        }

        $stmt = $this->pdo->prepare('
            SELECT 
                se.*,
                rsp.`request_id`,
                rsp.`step_id`,
                rsp.`assignment_id`,
                ra.`performer_id`,
                ur.`request_number`,
                ur.`current_status` AS `request_status`
            FROM `step_evidences` se
            INNER JOIN `request_step_progress` rsp ON se.`step_progress_id` = rsp.`id`
            INNER JOIN `umrah_requests` ur ON rsp.`request_id` = ur.`id`
            LEFT JOIN `request_assignments` ra ON rsp.`assignment_id` = ra.`id`
            WHERE se.`id` = :id
            LIMIT 1
        ');
        $stmt->execute([':id' => $evidenceId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    /**
     * Mark an evidence item as verified or rejected with real schema columns:
     * verification_status, verified_by_user_id, verified_at, rejection_notes.
     *
     * @param int $evidenceId
     * @param string $status 'verified'|'rejected'
     * @param string|null $rejectionNotes
     * @param int $adminId
     * @return bool
     */
    public function verifyEvidence(int $evidenceId, string $status, ?string $rejectionNotes, int $adminId): bool
    {
        if ($evidenceId <= 0 || $adminId <= 0 || !in_array($status, ['verified', 'rejected'], true)) {
            return false;
        }

        $stmt = $this->pdo->prepare('
            UPDATE `step_evidences` se
            INNER JOIN `request_step_progress` rsp ON se.`step_progress_id` = rsp.`id`
            INNER JOIN `umrah_requests` ur ON rsp.`request_id` = ur.`id`
            SET se.`verification_status` = :status,
                se.`verified_by_user_id` = :admin_id,
                se.`verified_at` = CURRENT_TIMESTAMP,
                se.`rejection_notes` = :rejection_notes
            WHERE se.`id` = :id
              AND ur.`current_status` = "documentation_review"
        ');

        $stmt->execute([
            ':status'          => $status,
            ':admin_id'        => $adminId,
            ':rejection_notes' => $status === 'rejected' ? ($rejectionNotes ? trim($rejectionNotes) : null) : null,
            ':id'              => $evidenceId,
        ]);

        return ($stmt->rowCount() > 0);
    }

    /**
     * Compute comprehensive final review readiness state for an Umrah request under review.
     *
     * @param int $requestId
     * @return array
     */
    public function getFinalReviewReadiness(int $requestId): array
    {
        // 1. Check steps completion & supervisor verification
        $stmtSteps = $this->pdo->prepare('
            SELECT 
                COUNT(*) AS total_steps,
                SUM(CASE WHEN `step_status` = "completed" THEN 1 ELSE 0 END) AS completed_steps,
                SUM(CASE WHEN `step_status` = "completed" AND `supervisor_verified_at` IS NOT NULL AND `verified_by_user_id` IS NOT NULL THEN 1 ELSE 0 END) AS verified_steps
            FROM `request_step_progress`
            WHERE `request_id` = :id
        ');
        $stmtSteps->execute([':id' => $requestId]);
        $stepRow = $stmtSteps->fetch(PDO::FETCH_ASSOC) ?: [];

        $completedSteps = (int)($stepRow['completed_steps'] ?? 0);
        $verifiedSteps = (int)($stepRow['verified_steps'] ?? 0);
        $allStepsCompleted = ($completedSteps >= 4);
        $allStepsVerified = ($verifiedSteps >= 4);

        // 2. Check evidence verification status
        $stmtEv = $this->pdo->prepare('
            SELECT 
                COUNT(*) AS total_evidence,
                SUM(CASE WHEN se.`verification_status` = "verified" THEN 1 ELSE 0 END) AS verified_count,
                SUM(CASE WHEN se.`verification_status` = "pending" THEN 1 ELSE 0 END) AS pending_count,
                SUM(CASE WHEN se.`verification_status` = "rejected" THEN 1 ELSE 0 END) AS rejected_count
            FROM `step_evidences` se
            INNER JOIN `request_step_progress` rsp ON se.`step_progress_id` = rsp.`id`
            WHERE rsp.`request_id` = :id
        ');
        $stmtEv->execute([':id' => $requestId]);
        $evRow = $stmtEv->fetch(PDO::FETCH_ASSOC) ?: [];

        $totalEvidence = (int)($evRow['total_evidence'] ?? 0);
        $verifiedEvidence = (int)($evRow['verified_count'] ?? 0);
        $pendingEvidence = (int)($evRow['pending_count'] ?? 0);
        $rejectedEvidence = (int)($evRow['rejected_count'] ?? 0);

        // All existing evidence must be verified (pending or rejected blocks completion)
        $allEvidenceVerified = ($pendingEvidence === 0 && $rejectedEvidence === 0);

        // 3. Check PDF generator library availability
        $pdfGeneratorAvailable = AdminCertificateService::isPdfGeneratorAvailable();

        $isReady = $allStepsCompleted && $allStepsVerified && $allEvidenceVerified && $pdfGeneratorAvailable;

        return [
            'completed_steps'         => $completedSteps,
            'verified_steps'          => $verifiedSteps,
            'all_steps_completed'     => $allStepsCompleted,
            'all_steps_verified'      => $allStepsVerified,
            'total_evidence'          => $totalEvidence,
            'verified_evidence'       => $verifiedEvidence,
            'pending_evidence'        => $pendingEvidence,
            'rejected_evidence'       => $rejectedEvidence,
            'all_evidence_verified'   => $allEvidenceVerified,
            'pdf_generator_available' => $pdfGeneratorAvailable,
            'is_ready_for_completion' => $isReady,
        ];
    }

    /**
     * Atomically approve request completion, mark assignment completed,
     * issue completion certificate with genuine server-side PDF artifact,
     * and record immutable audit history.
     * Payments table remains strictly paid_held_in_escrow (payout/refund deferred).
     *
     * Artifact-First Guarantee:
     * PDF is generated and validated BEFORE final database completion mutations.
     * If database mutations fail, transaction is rolled back and newly generated PDF is unlinked.
     *
     * @param int $requestId
     * @param int $adminId
     * @param string|null $notes
     * @return array ['success' => bool, 'error' => ?string, 'blocker' => ?string, 'certificate_id' => ?int, 'certificate_number' => ?string]
     */
    public function approveCompletionAndIssueCertificate(int $requestId, int $adminId, ?string $notes = null): array
    {
        if ($requestId <= 0 || $adminId <= 0) {
            return ['success' => false, 'error' => 'admin_err_invalid_params'];
        }

        // 0. INVARIANT GATE: Check PDF generation library availability
        if (!AdminCertificateService::isPdfGeneratorAvailable()) {
            return [
                'success' => false,
                'error'   => 'admin_err_pdf_generator_missing',
                'blocker' => 'CERTIFICATE PDF GENERATION LIBRARY BLOCKER — FINAL COMPLETION PAUSED',
            ];
        }

        $generatedPdfAbsolutePath = null;

        $this->pdo->beginTransaction();

        try {
            // 1. Lock and validate Umrah Request state
            $stmtReq = $this->pdo->prepare('
                SELECT 
                    ur.`id`, 
                    ur.`request_number`, 
                    ur.`requester_id`, 
                    ur.`beneficiary_id`, 
                    ur.`current_status`,
                    b.`full_name` AS `beneficiary_name`
                FROM `umrah_requests` ur
                LEFT JOIN `beneficiaries` b ON ur.`beneficiary_id` = b.`id`
                WHERE ur.`id` = :id
                FOR UPDATE
            ');
            $stmtReq->execute([':id' => $requestId]);
            $req = $stmtReq->fetch(PDO::FETCH_ASSOC);

            if (!$req) {
                $this->pdo->rollBack();
                return ['success' => false, 'error' => 'admin_err_req_not_found'];
            }

            // Duplicate / Replay Protection: If already completed and certificate exists, return safe result
            if ($req['current_status'] === 'completed') {
                $stmtExistingCert = $this->pdo->prepare('
                    SELECT `id`, `certificate_number` 
                    FROM `completion_certificates` 
                    WHERE `request_id` = :id 
                    LIMIT 1
                ');
                $stmtExistingCert->execute([':id' => $requestId]);
                $existingCert = $stmtExistingCert->fetch(PDO::FETCH_ASSOC);
                $this->pdo->rollBack();
                if ($existingCert) {
                    return [
                        'success'            => true,
                        'already_completed'  => true,
                        'certificate_id'     => (int)$existingCert['id'],
                        'certificate_number' => $existingCert['certificate_number'],
                    ];
                }
                return ['success' => false, 'error' => 'admin_err_already_completed_no_cert'];
            }

            if ($req['current_status'] !== 'documentation_review') {
                $this->pdo->rollBack();
                return ['success' => false, 'error' => 'admin_err_invalid_completion_state'];
            }

            // 2. Lock and validate active assignment
            $stmtAssign = $this->pdo->prepare('
                SELECT `id`, `performer_id`, `assignment_status`, `completed_at`
                FROM `request_assignments`
                WHERE `request_id` = :id
                  AND `assignment_status` = "in_progress"
                ORDER BY `id` DESC
                LIMIT 1
                FOR UPDATE
            ');
            $stmtAssign->execute([':id' => $requestId]);
            $assignment = $stmtAssign->fetch(PDO::FETCH_ASSOC);

            if (!$assignment || $assignment['completed_at'] !== null) {
                $this->pdo->rollBack();
                return ['success' => false, 'error' => 'admin_err_no_active_assignment'];
            }

            // 3. Verify all 4 canonical ritual steps are completed AND supervisor-verified
            $stmtSteps = $this->pdo->prepare('
                SELECT COUNT(*) 
                FROM `request_step_progress`
                WHERE `request_id` = :id
                  AND `step_status` = "completed"
                  AND `supervisor_verified_at` IS NOT NULL
                  AND `verified_by_user_id` IS NOT NULL
            ');
            $stmtSteps->execute([':id' => $requestId]);
            $verifiedStepsCount = (int)$stmtSteps->fetchColumn();

            if ($verifiedStepsCount < 4) {
                $this->pdo->rollBack();
                return ['success' => false, 'error' => 'admin_err_steps_incomplete_or_unverified'];
            }

            // 4. Verify all existing evidence is verified (zero pending and zero rejected)
            $stmtEvUnverified = $this->pdo->prepare('
                SELECT COUNT(*) 
                FROM `step_evidences` se
                INNER JOIN `request_step_progress` rsp ON se.`step_progress_id` = rsp.`id`
                WHERE rsp.`request_id` = :id
                  AND se.`verification_status` != "verified"
            ');
            $stmtEvUnverified->execute([':id' => $requestId]);
            $unverifiedCount = (int)$stmtEvUnverified->fetchColumn();

            if ($unverifiedCount > 0) {
                $this->pdo->rollBack();
                return ['success' => false, 'error' => 'admin_err_evidence_unverified_pending'];
            }

            // 5. Verify no certificate already exists for this request
            $stmtCertCheck = $this->pdo->prepare('
                SELECT `id` 
                FROM `completion_certificates` 
                WHERE `request_id` = :id 
                LIMIT 1 
                FOR UPDATE
            ');
            $stmtCertCheck->execute([':id' => $requestId]);
            if ($stmtCertCheck->fetch()) {
                $this->pdo->rollBack();
                return ['success' => false, 'error' => 'admin_err_certificate_already_exists'];
            }

            // Fetch execution completion timestamp from steps
            $stmtStepTime = $this->pdo->prepare('
                SELECT MAX(`completed_at`) AS `last_completed` 
                FROM `request_step_progress` 
                WHERE `request_id` = :id
            ');
            $stmtStepTime->execute([':id' => $requestId]);
            $lastCompletedTime = $stmtStepTime->fetchColumn() ?: date('Y-m-d H:i:s');
            $completionDateFormatted = date('Y-m-d', strtotime($lastCompletedTime));

            // 6. Generate unique Certificate Number & Verification Token
            $certNumber = null;
            for ($attempt = 0; $attempt < 5; $attempt++) {
                $candidateNum = 'CERT-INB-' . date('Y') . '-' . strtoupper(bin2hex(random_bytes(4)));
                $stmtCheckNum = $this->pdo->prepare('SELECT `id` FROM `completion_certificates` WHERE `certificate_number` = :num LIMIT 1');
                $stmtCheckNum->execute([':num' => $candidateNum]);
                if (!$stmtCheckNum->fetch()) {
                    $certNumber = $candidateNum;
                    break;
                }
            }
            if (!$certNumber) {
                $certNumber = 'CERT-INB-' . date('Y') . '-' . strtoupper(bin2hex(random_bytes(6)));
            }

            $verificationHash = bin2hex(random_bytes(32));
            $issuedAt = date('Y-m-d H:i:s');

            // Public verification URL
            $appUrl = function_exists('base_url') ? base_url() : '';
            $verificationUrl = rtrim($appUrl, '/') . '/verify-certificate.php?token=' . urlencode($verificationHash);

            // 7. ARTIFACT-FIRST: Generate genuine server-side PDF certificate using mPDF
            $certService = new AdminCertificateService();
            $pdfResult = $certService->generatePdfCertificate([
                'certificate_number' => $certNumber,
                'request_number'     => $req['request_number'],
                'beneficiary_name'   => $req['beneficiary_name'] ?? '—',
                'completion_date'    => $completionDateFormatted,
                'issued_at'          => $issuedAt,
                'verification_hash'  => $verificationHash,
                'verification_url'   => $verificationUrl,
            ]);

            if (empty($pdfResult['success']) || empty($pdfResult['absolute_path']) || empty($pdfResult['relative_path'])) {
                $this->pdo->rollBack();
                return [
                    'success' => false,
                    'error'   => 'admin_err_pdf_generation_failed',
                    'details' => $pdfResult['error'] ?? null,
                ];
            }

            // Track newly generated absolute path for filesystem compensation on failure
            $generatedPdfAbsolutePath = $pdfResult['absolute_path'];
            $relativePdfPath = $pdfResult['relative_path'];

            // 8. Verify generated file actually exists on filesystem and size > 0
            if (!is_file($generatedPdfAbsolutePath) || filesize($generatedPdfAbsolutePath) === 0) {
                $this->pdo->rollBack();
                if (is_file($generatedPdfAbsolutePath)) {
                    @unlink($generatedPdfAbsolutePath);
                }
                return [
                    'success' => false,
                    'error'   => 'admin_err_pdf_artifact_empty',
                ];
            }

            // 9. Insert into completion_certificates with real verified relative path
            $stmtInsertCert = $this->pdo->prepare('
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
            $stmtInsertCert->execute([
                ':request_id'           => $requestId,
                ':certificate_number'   => $certNumber,
                ':issued_at'            => $issuedAt,
                ':certificate_pdf_path' => $relativePdfPath,
                ':verification_hash_qr' => $verificationHash,
                ':issued_by_user_id'    => $adminId,
            ]);
            $certificateId = (int)$this->pdo->lastInsertId();

            // 10. Update request_assignments: in_progress -> completed, completed_at = CURRENT_TIMESTAMP
            $stmtUpdAssign = $this->pdo->prepare('
                UPDATE `request_assignments`
                SET `assignment_status` = "completed",
                    `completed_at` = CURRENT_TIMESTAMP
                WHERE `id` = :assignment_id
            ');
            $stmtUpdAssign->execute([':assignment_id' => $assignment['id']]);

            // 11. Update umrah_requests: documentation_review -> completed
            $stmtUpdReq = $this->pdo->prepare('
                UPDATE `umrah_requests`
                SET `current_status` = "completed",
                    `updated_at` = CURRENT_TIMESTAMP
                WHERE `id` = :id
            ');
            $stmtUpdReq->execute([':id' => $requestId]);

            // 12. Insert into request_status_history
            $this->insertStatusHistory(
                $requestId,
                'documentation_review',
                'completed',
                $adminId,
                $notes ? trim($notes) : null
            );

            // 13. Insert Audit Log (no verification tokens or filesystem paths stored)
            $this->insertAudit(
                $adminId,
                'admin_approve_completion_and_issue_certificate',
                'umrah_requests',
                $requestId,
                [
                    'request_number'       => $req['request_number'],
                    'assignment_id'        => $assignment['id'],
                    'certificate_id'       => $certificateId,
                    'certificate_number'   => $certNumber,
                    'old_status'           => 'documentation_review',
                    'new_status'           => 'completed',
                    'notes'                => $notes ? mb_substr(trim($notes), 0, 500) : null,
                ]
            );

            // 14. Dispatch authoritative in-app completion notifications inside transaction
            $userNotifService = new UserNotificationService();
            // A. Notify Requester of completion and certificate issuance
            $userNotifService->notifyCompletion((int)$req['requester_id'], $requestId, $req['request_number'], $certNumber, $this->pdo);
            // B. Notify Performer of final approval and task completion
            if (!empty($assignment['performer_id'])) {
                $userNotifService->notifyFinalApprovalToPerformer((int)$assignment['performer_id'], $requestId, $req['request_number'], $this->pdo);
            }
            // C. Notify all active administrators of certificate issuance
            $userNotifService->notifyAdminsCertificateIssued($certificateId, $certNumber, $requestId, $req['request_number'], $this->pdo);

            $this->pdo->commit();

            return [
                'success'            => true,
                'error'              => null,
                'certificate_id'     => $certificateId,
                'certificate_number' => $certNumber,
            ];
        } catch (\Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }

            // Section 14: Filesystem Compensation
            // Delete ONLY the newly generated PDF artifact if database transaction fails
            if ($generatedPdfAbsolutePath && is_file($generatedPdfAbsolutePath)) {
                $realUploadDir = realpath(uploads_path('certificates'));
                $realFilePath = realpath($generatedPdfAbsolutePath);
                if ($realUploadDir && $realFilePath && strpos($realFilePath, $realUploadDir . DIRECTORY_SEPARATOR) === 0) {
                    @unlink($realFilePath);
                }
            }

            return [
                'success' => false,
                'error'   => 'admin_err_completion_failed',
            ];
        }
    }
}

