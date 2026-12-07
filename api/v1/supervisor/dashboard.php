<?php
/**
 * INABA (إنابة) — REST API: Field Supervisor Dashboard Endpoint
 * Method: GET /api/v1/supervisor/dashboard.php
 * Header: Authorization: Bearer <session_id>
 * Strict Role Requirement: 'supervisor' (or 'admin' for system oversight)
 * 
 * Provides genuine database metrics, priority evidence review queue, and recent activity
 * strictly within the authorized Field Supervisor scope.
 */

require_once __DIR__ . '/../helpers.php';

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    api_response(false, 'Method Not Allowed', null, ['method' => ['Only GET is allowed.']], 405);
}

// Authenticate via Bearer token
$auth = api_require_auth();
$userId = (int)$auth['user']['id'];
$roles = $auth['roles'] ?? [];

// Verify Supervisor or Admin role
if (!in_array('supervisor', $roles, true) && !in_array('admin', $roles, true)) {
    api_response(false, __('auth_access_denied_role', 'عذراً، لا تملك الصلاحية للوصول إلى لوحة المشرف.'), null, [
        'auth' => [__('auth_access_denied_role')],
    ], 403);
}

try {
    $pdo = Database::getConnection();

    // 1. Operational Metrics (Server-authoritative counts)
    // Assigned supervision tasks (active)
    $stmtAssigned = $pdo->query('
        SELECT COUNT(*) AS total_active
        FROM `request_assignments`
        WHERE `assignment_status` IN ("assigned", "accepted", "in_progress")
    ');
    $assignedTasksCount = (int)($stmtAssigned->fetchColumn() ?: 0);

    // Evidences awaiting review (pending)
    $stmtPendingEv = $pdo->query('
        SELECT COUNT(*) AS total_pending
        FROM `step_evidences`
        WHERE `verification_status` = "pending"
    ');
    $pendingEvidenceCount = (int)($stmtPendingEv->fetchColumn() ?: 0);

    // Stages currently active/in-progress
    $stmtActiveStages = $pdo->query('
        SELECT COUNT(*) AS total_stages
        FROM `request_step_progress`
        WHERE `step_status` = "active"
    ');
    $activeStagesCount = (int)($stmtActiveStages->fetchColumn() ?: 0);

    // Completed/verified reviews
    $stmtVerified = $pdo->query('
        SELECT COUNT(*) AS total_verified
        FROM `step_evidences`
        WHERE `verification_status` = "verified"
    ');
    $completedReviewsCount = (int)($stmtVerified->fetchColumn() ?: 0);

    // Attention required (declined assignments or rejected evidences)
    $stmtAttention = $pdo->query('
        SELECT 
            (SELECT COUNT(*) FROM `request_assignments` WHERE `assignment_status` = "declined") +
            (SELECT COUNT(*) FROM `step_evidences` WHERE `verification_status` = "rejected") AS total_attention
    ');
    $attentionRequiredCount = (int)($stmtAttention->fetchColumn() ?: 0);

    $metrics = [
        'assigned_tasks'             => $assignedTasksCount,
        'pending_evidence_reviews'   => $pendingEvidenceCount,
        'stages_awaiting_verification' => $activeStagesCount,
        'completed_reviews'          => $completedReviewsCount,
        'attention_required'         => $attentionRequiredCount,
    ];

    // 2. Priority Review Queue (Pending media evidence submitted by performers)
    $stmtQueue = $pdo->prepare('
        SELECT 
            se.`id` AS evidence_id,
            se.`file_path`,
            se.`file_type`,
            se.`caption`,
            se.`captured_at`,
            se.`uploaded_at`,
            se.`verification_status`,
            rsp.`id` AS step_progress_id,
            rsp.`request_id`,
            rsp.`assignment_id`,
            rsp.`step_status`,
            us.`id` AS step_id,
            us.`step_order`,
            us.`step_name_ar`,
            us.`step_name_en`,
            ur.`request_number`,
            ur.`current_status` AS request_status,
            b.`full_name` AS beneficiary_name,
            perf.`id` AS performer_id,
            perf.`full_name` AS performer_name,
            perf.`phone_number` AS performer_phone,
            perf.`profile_image_path` AS performer_avatar
        FROM `step_evidences` se
        JOIN `request_step_progress` rsp ON se.`step_progress_id` = rsp.`id`
        JOIN `umrah_steps` us ON rsp.`step_id` = us.`id`
        JOIN `umrah_requests` ur ON rsp.`request_id` = ur.`id`
        JOIN `beneficiaries` b ON ur.`beneficiary_id` = b.`id`
        JOIN `request_assignments` ra ON rsp.`assignment_id` = ra.`id`
        JOIN `users` perf ON ra.`performer_id` = perf.`id`
        WHERE se.`verification_status` = "pending"
        ORDER BY se.`id` ASC
        LIMIT 15
    ');
    $stmtQueue->execute();
    $rawQueue = $stmtQueue->fetchAll(PDO::FETCH_ASSOC) ?: [];

    // Fallback: If no pending evidence, pull active ritual executions so the queue isn\'t blank
    if (empty($rawQueue)) {
        $stmtFallback = $pdo->prepare('
            SELECT 
                0 AS evidence_id,
                "" AS file_path,
                "image" AS file_type,
                "" AS caption,
                rsp.`updated_at` AS captured_at,
                rsp.`updated_at` AS uploaded_at,
                "in_progress" AS verification_status,
                rsp.`id` AS step_progress_id,
                rsp.`request_id`,
                rsp.`assignment_id`,
                rsp.`step_status`,
                us.`id` AS step_id,
                us.`step_order`,
                us.`step_name_ar`,
                us.`step_name_en`,
                ur.`request_number`,
                ur.`current_status` AS request_status,
                b.`full_name` AS beneficiary_name,
                perf.`id` AS performer_id,
                perf.`full_name` AS performer_name,
                perf.`phone_number` AS performer_phone,
                perf.`profile_image_path` AS performer_avatar
            FROM `request_step_progress` rsp
            JOIN `umrah_steps` us ON rsp.`step_id` = us.`id`
            JOIN `umrah_requests` ur ON rsp.`request_id` = ur.`id`
            JOIN `beneficiaries` b ON ur.`beneficiary_id` = b.`id`
            JOIN `request_assignments` ra ON rsp.`assignment_id` = ra.`id`
            JOIN `users` perf ON ra.`performer_id` = perf.`id`
            WHERE rsp.`step_status` IN ("active", "completed")
            ORDER BY rsp.`updated_at` DESC
            LIMIT 10
        ');
        $stmtFallback->execute();
        $rawQueue = $stmtFallback->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

    $priorityQueue = [];
    $stageKeys = [1 => 'ihram', 2 => 'tawaf', 3 => 'sai', 4 => 'halq'];

    foreach ($rawQueue as $item) {
        $stepOrder = (int)($item['step_order'] ?? 1);
        $stageKey = $stageKeys[$stepOrder] ?? 'ihram';

        $priorityQueue[] = [
            'evidence_id'       => (int)($item['evidence_id'] ?? 0),
            'request_id'        => (int)$item['request_id'],
            'assignment_id'     => (int)$item['assignment_id'],
            'step_progress_id'  => (int)$item['step_progress_id'],
            'request_number'    => (string)$item['request_number'],
            'beneficiary_name'  => (string)$item['beneficiary_name'],
            'performer_id'      => (int)$item['performer_id'],
            'performer_name'    => (string)$item['performer_name'],
            'performer_avatar'  => !empty($item['performer_avatar']) ? url($item['performer_avatar']) : null,
            'step_order'        => $stepOrder,
            'stage_key'         => $stageKey,
            'stage_name_ar'     => (string)$item['step_name_ar'],
            'stage_name_en'     => (string)$item['step_name_en'],
            'file_type'         => (string)($item['file_type'] ?? 'image'),
            'file_url'          => !empty($item['file_path']) ? url($item['file_path']) : '',
            'caption'           => (string)($item['caption'] ?? ''),
            'submitted_at'      => (string)($item['uploaded_at'] ?? $item['captured_at'] ?? ''),
            'verification_status' => (string)$item['verification_status'],
        ];
    }

    // 3. Recent Supervisor Activity (Auditable verification actions)
    $stmtRecent = $pdo->prepare('
        SELECT 
            se.`id` AS evidence_id,
            se.`verification_status`,
            se.`verified_at`,
            se.`rejection_notes`,
            us.`step_name_ar`,
            us.`step_name_en`,
            ur.`request_number`,
            perf.`full_name` AS performer_name,
            verifier.`full_name` AS verifier_name
        FROM `step_evidences` se
        JOIN `request_step_progress` rsp ON se.`step_progress_id` = rsp.`id`
        JOIN `umrah_steps` us ON rsp.`step_id` = us.`id`
        JOIN `umrah_requests` ur ON rsp.`request_id` = ur.`id`
        JOIN `request_assignments` ra ON rsp.`assignment_id` = ra.`id`
        JOIN `users` perf ON ra.`performer_id` = perf.`id`
        LEFT JOIN `users` verifier ON se.`verified_by_user_id` = verifier.`id`
        WHERE se.`verification_status` IN ("verified", "rejected")
        ORDER BY se.`verified_at` DESC
        LIMIT 10
    ');
    $stmtRecent->execute();
    $rawRecent = $stmtRecent->fetchAll(PDO::FETCH_ASSOC) ?: [];

    $recentActivity = [];
    foreach ($rawRecent as $r) {
        $recentActivity[] = [
            'evidence_id'    => (int)$r['evidence_id'],
            'request_number' => (string)$r['request_number'],
            'performer_name' => (string)$r['performer_name'],
            'step_name_ar'   => (string)$r['step_name_ar'],
            'step_name_en'   => (string)$r['step_name_en'],
            'action'         => (string)$r['verification_status'],
            'verified_at'    => (string)($r['verified_at'] ?? ''),
            'verifier_name'  => (string)($r['verifier_name'] ?? 'Supervisor'),
            'notes'          => (string)($r['rejection_notes'] ?? ''),
        ];
    }

    // 4. Notifications Unread Count for Supervisor
    $notifService = new UserNotificationService();
    $unreadCount = $notifService->getRepository()->getUnreadCount($userId);

    // 5. Supervisor Profile Summary
    $supervisorProfile = [
        'id'            => $userId,
        'full_name'     => (string)($auth['user']['full_name'] ?? 'Supervisor'),
        'email'         => (string)($auth['user']['email'] ?? ''),
        'role_code'     => 'supervisor',
        'role_title_ar' => 'المشرف المراجع',
        'role_title_en' => 'Ritual Reviewer & Field Supervisor',
        'avatar_url'    => !empty($auth['user']['profile_image_path']) ? url($auth['user']['profile_image_path']) : null,
    ];

    $response = [
        'metrics'                   => $metrics,
        'priority_queue'            => $priorityQueue,
        'recent_activity'           => $recentActivity,
        'supervisor_profile'        => $supervisorProfile,
        'notifications_unread_count'=> (int)$unreadCount,
    ];

    api_response(true, 'Supervisor dashboard data retrieved successfully', $response, [], 200);

} catch (Throwable $e) {
    error_log('API Error in supervisor/dashboard.php: ' . $e->getMessage());
    api_response(false, 'Failed to retrieve supervisor dashboard data', null, [
        'error' => ['An unexpected database error occurred.'],
    ], 500);
}
