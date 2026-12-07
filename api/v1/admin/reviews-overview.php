<?php
/**
 * INABA (إنابة) — REST API: Admin Reviews & Operational Oversight Overview
 * Method: GET /api/v1/admin/reviews-overview.php
 * Header: Authorization: Bearer <session_id>
 * Enforces strict 'admin' role authentication.
 * Delivers real KPI metrics, active ritual oversight, and review decision audit history.
 */

require_once __DIR__ . '/../helpers.php';

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    api_response(false, 'Method Not Allowed', null, ['method' => ['Only GET is allowed.']], 405);
}

$auth = api_require_role('admin');
$adminId = (int)$auth['user']['id'];

try {
    $performerService = new AdminPerformerService();
    $assignmentRepo = new AdminAssignmentRepository();
    $pdo = Database::getConnection();

    // 1. Performer Qualification Summary Metrics
    $perfMetrics = $performerService->getApplicationsOverview([], 1, 1)['metrics'];

    // 2. Assignment & Ritual Execution Summary Metrics
    $assignMetrics = $assignmentRepo->getSummaryMetrics();

    // 3. Evidence Status Counts (from step_evidences)
    $stmtEvidence = $pdo->query('
        SELECT 
            COUNT(*) AS total_evidences,
            SUM(CASE WHEN `verification_status` = "verified" THEN 1 ELSE 0 END) AS verified_evidences,
            SUM(CASE WHEN `verification_status` = "pending" THEN 1 ELSE 0 END) AS pending_evidences,
            SUM(CASE WHEN `verification_status` = "rejected" THEN 1 ELSE 0 END) AS rejected_evidences
        FROM `step_evidences`
    ');
    $evidRow = $stmtEvidence->fetch(PDO::FETCH_ASSOC) ?: [];

    // 4. Active Ritual Executions for Admin Oversight (Read-Only)
    $stmtActive = $pdo->prepare('
        SELECT 
            ra.`id` AS assignment_id,
            ra.`request_id`,
            ra.`assignment_status`,
            ra.`assigned_at`,
            ra.`responded_at` AS accepted_at,
            NULL AS started_at,
            ur.`request_number`,
            ur.`current_status` AS request_status,
            b.`full_name` AS beneficiary_name,
            b.`condition_type` AS beneficiary_condition,
            perf.`full_name` AS performer_name,
            perf.`phone_number` AS performer_phone,
            perf.`profile_image_path` AS performer_image
        FROM `request_assignments` ra
        JOIN `umrah_requests` ur ON ra.`request_id` = ur.`id`
        JOIN `beneficiaries` b ON ur.`beneficiary_id` = b.`id`
        JOIN `users` perf ON ra.`performer_id` = perf.`id`
        WHERE ra.`assignment_status` IN ("assigned", "accepted", "in_progress")
        ORDER BY ra.`id` DESC
        LIMIT 20
    ');
    $stmtActive->execute();
    $activeRows = $stmtActive->fetchAll(PDO::FETCH_ASSOC) ?: [];

    $formattedOversight = [];
    foreach ($activeRows as $row) {
        $reqId = (int)$row['request_id'];
        $assignId = (int)$row['assignment_id'];

        // Get step progress for this active assignment
        $stepProgress = $assignmentRepo->getStepProgress($reqId, $assignId);

        // Determine current ritual stage and evidence counts
        $totalEvidences = 0;
        $verifiedEvidences = 0;
        $pendingEvidences = 0;
        $completedStepsCount = 0;
        $currentStageNameAr = 'الإحرام';
        $currentStageNameEn = 'Ihram';
        $currentStageKey = 'ihram';

        $stages = [
            1 => ['ar' => 'الإحرام', 'en' => 'Ihram', 'key' => 'ihram'],
            2 => ['ar' => 'طواف القدوم', 'en' => 'Tawaf', 'key' => 'tawaf'],
            3 => ['ar' => 'السعي', 'en' => 'Sa\'i', 'key' => 'sai'],
            4 => ['ar' => 'الحلق أو التقصير', 'en' => 'Halq/Taqsir', 'key' => 'halq'],
        ];

        foreach ($stepProgress as $step) {
            $stepOrder = (int)($step['step_order'] ?? 1);
            $stepStatus = (string)($step['status'] ?? 'pending');
            $evidences = $step['evidences'] ?? [];
            $totalEvidences += count($evidences);

            foreach ($evidences as $ev) {
                $vStatus = (string)($ev['verification_status'] ?? 'pending');
                if ($vStatus === 'verified') {
                    $verifiedEvidences++;
                } elseif ($vStatus === 'pending') {
                    $pendingEvidences++;
                }
            }

            if ($stepStatus === 'completed') {
                $completedStepsCount++;
            } elseif ($stepStatus === 'in_progress') {
                if (isset($stages[$stepOrder])) {
                    $currentStageNameAr = $stages[$stepOrder]['ar'];
                    $currentStageNameEn = $stages[$stepOrder]['en'];
                    $currentStageKey = $stages[$stepOrder]['key'];
                }
            }
        }

        $rawImg = (string)($row['performer_image'] ?? '');
        $avatarUrl = !empty($rawImg) ? url($rawImg) : null;

        $formattedOversight[] = [
            'assignment_id'          => $assignId,
            'request_id'             => $reqId,
            'request_number'         => (string)$row['request_number'],
            'performer_name'         => (string)$row['performer_name'],
            'performer_phone'        => (string)$row['performer_phone'],
            'performer_avatar'       => $avatarUrl,
            'beneficiary_name'       => (string)$row['beneficiary_name'],
            'beneficiary_condition'  => (string)$row['beneficiary_condition'],
            'assignment_status'      => (string)$row['assignment_status'],
            'assigned_at'            => (string)($row['assigned_at'] ?? ''),
            'started_at'             => (string)($row['started_at'] ?? ''),
            'completed_steps'        => $completedStepsCount,
            'total_steps'            => 4,
            'current_stage_key'      => $currentStageKey,
            'current_stage_ar'       => $currentStageNameAr,
            'current_stage_en'       => $currentStageNameEn,
            'total_evidences'        => $totalEvidences,
            'verified_evidences'     => $verifiedEvidences,
            'pending_evidences'      => $pendingEvidences,
            'supervisor_state'       => ($pendingEvidences > 0) ? 'pending_verification' : (($verifiedEvidences > 0) ? 'verified' : 'in_progress'),
        ];
    }

    // 5. Review Decision History from audit_logs
    $stmtHistory = $pdo->prepare('
        SELECT 
            a.`id`,
            a.`action_type`,
            a.`target_entity`,
            a.`target_id`,
            a.`details_json`,
            a.`created_at`,
            a.`actor_role_snapshot` AS actor_role,
            u.`full_name` AS actor_name,
            u.`email` AS actor_email
        FROM `audit_logs` a
        LEFT JOIN `users` u ON a.`user_id` = u.`id`
        WHERE a.`target_entity` IN ("performer_profiles", "step_evidences", "request_assignments", "umrah_requests")
           OR a.`action_type` LIKE "%approve%"
           OR a.`action_type` LIKE "%reject%"
           OR a.`action_type` LIKE "%suspend%"
           OR a.`action_type` LIKE "%review%"
        ORDER BY a.`created_at` DESC, a.`id` DESC
        LIMIT 25
    ');
    $stmtHistory->execute();
    $rawHistory = $stmtHistory->fetchAll(PDO::FETCH_ASSOC) ?: [];

    $formattedHistory = [];
    foreach ($rawHistory as $h) {
        $details = null;
        if (!empty($h['details_json'])) {
            $details = json_decode((string)$h['details_json'], true);
        }

        $formattedHistory[] = [
            'id'            => (int)$h['id'],
            'action_type'   => (string)$h['action_type'],
            'target_entity' => (string)$h['target_entity'],
            'target_id'     => $h['target_id'] ? (int)$h['target_id'] : null,
            'actor_name'    => (string)($h['actor_name'] ?? 'System'),
            'actor_role'    => (string)($h['actor_role'] ?? ''),
            'details'       => $details,
            'created_at'    => (string)$h['created_at'],
        ];
    }

    $responsePayload = [
        'metrics' => [
            // Performer qualification metrics
            'total_applications'       => (int)($perfMetrics['total'] ?? 0),
            'pending_applications'     => (int)($perfMetrics['pending_review'] ?? 0),
            'approved_performers'      => (int)($perfMetrics['approved'] ?? 0),
            'rejected_applications'    => (int)($perfMetrics['rejected'] ?? 0),
            'suspended_performers'     => (int)($perfMetrics['suspended'] ?? 0),
            // Ritual oversight metrics
            'active_executions'        => (int)($assignMetrics['active_total'] ?? 0),
            'completed_executions'     => (int)($assignMetrics['completed'] ?? 0),
            // Evidence metrics
            'total_evidences'          => (int)($evidRow['total_evidences'] ?? 0),
            'verified_evidences'       => (int)($evidRow['verified_evidences'] ?? 0),
            'pending_evidences'        => (int)($evidRow['pending_evidences'] ?? 0),
            'rejected_evidences'       => (int)($evidRow['rejected_evidences'] ?? 0),
            // History metrics
            'total_decision_records'   => count($formattedHistory),
        ],
        'active_executions' => $formattedOversight,
        'recent_history'    => $formattedHistory,
    ];

    api_response(true, 'Reviews overview retrieved successfully', $responsePayload, [], 200);

} catch (Throwable $e) {
    error_log('API Error in admin/reviews-overview.php: ' . $e->getMessage());
    api_response(false, 'Failed to retrieve reviews overview', null, [
        'error' => ['An unexpected server error occurred.'],
    ], 500);
}
