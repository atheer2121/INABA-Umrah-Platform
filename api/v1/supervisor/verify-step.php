<?php
/**
 * INABA (إنابة) — REST API: Supervisor Ritual Stage Verification Action Endpoint
 * Method: POST /api/v1/supervisor/verify-step.php
 * Header: Authorization: Bearer <session_id>
 * Role Requirement: 'supervisor' or 'admin'
 * 
 * Atomically marks an Umrah ritual step as verified by supervisor
 * strictly when the step is completed and all attached media proofs are verified.
 */

require_once __DIR__ . '/../helpers.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    api_response(false, 'Method Not Allowed', null, ['method' => ['Only POST is allowed.']], 405);
}

// Authenticate via Bearer token
$auth = api_require_auth();
$userId = (int)$auth['user']['id'];
$roles = $auth['roles'] ?? [];

if (!in_array('supervisor', $roles, true) && !in_array('admin', $roles, true)) {
    api_response(false, __('auth_access_denied_role', 'عذراً، لا تملك الصلاحية لاعتماد مراحل المناسك.'), null, [
        'auth' => [__('auth_access_denied_role')],
    ], 403);
}

$input = api_get_json_input();
$stepProgressId = max(0, (int)($input['step_progress_id'] ?? 0));
$requestId = max(0, (int)($input['request_id'] ?? 0));
$stepId = max(0, (int)($input['step_id'] ?? 0));

if ($stepProgressId <= 0 && ($requestId <= 0 || $stepId <= 0)) {
    api_response(false, 'المرحلة المطلوبة غير محددة بدقة.', null, [
        'step_progress_id' => ['يجب تحديد معرف مرحلة النسك.'],
    ], 422);
}

try {
    $pdo = Database::getConnection();

    // 1. Fetch step progress record
    if ($stepProgressId > 0) {
        $stmtProg = $pdo->prepare('
            SELECT 
                rsp.`id`,
                rsp.`request_id`,
                rsp.`assignment_id`,
                rsp.`step_id`,
                rsp.`step_status`,
                rsp.`supervisor_verified_at`,
                us.`step_order`,
                us.`step_name_ar`,
                ur.`request_number`,
                ra.`performer_id`
            FROM `request_step_progress` rsp
            JOIN `umrah_steps` us ON rsp.`step_id` = us.`id`
            JOIN `request_assignments` ra ON rsp.`assignment_id` = ra.`id`
            JOIN `umrah_requests` ur ON rsp.`request_id` = ur.`id`
            WHERE rsp.`id` = :id
            LIMIT 1
        ');
        $stmtProg->execute([':id' => $stepProgressId]);
    } else {
        $stmtProg = $pdo->prepare('
            SELECT 
                rsp.`id`,
                rsp.`request_id`,
                rsp.`assignment_id`,
                rsp.`step_id`,
                rsp.`step_status`,
                rsp.`supervisor_verified_at`,
                us.`step_order`,
                us.`step_name_ar`,
                ur.`request_number`,
                ra.`performer_id`
            FROM `request_step_progress` rsp
            JOIN `umrah_steps` us ON rsp.`step_id` = us.`id`
            JOIN `request_assignments` ra ON rsp.`assignment_id` = ra.`id`
            JOIN `umrah_requests` ur ON rsp.`request_id` = ur.`id`
            WHERE rsp.`request_id` = :req_id AND rsp.`step_id` = :step_id
            LIMIT 1
        ');
        $stmtProg->execute([':req_id' => $requestId, ':step_id' => $stepId]);
    }

    $prog = $stmtProg->fetch(PDO::FETCH_ASSOC);
    if (!$prog) {
        api_response(false, 'سجل مرحلة النسك غير موجود.', null, ['step' => ['Step progress not found.']], 404);
    }

    $stepProgressId = (int)$prog['id'];

    // Invariant Check 1: Step must be completed by performer
    if ($prog['step_status'] !== 'completed') {
        api_response(false, 'لا يمكن اعتماد مرحلة لم يكتمل تنفيذها ميدانياً بعد من قبل المؤدي.', null, [
            'step_status' => ['يجب أن تكون حالة المرحلة مكتملة (completed).'],
        ], 422);
    }

    // Invariant Check 2: Check evidence verification consistency
    $stmtEv = $pdo->prepare('
        SELECT 
            COUNT(*) AS total_count,
            SUM(CASE WHEN `verification_status` = "pending" THEN 1 ELSE 0 END) AS pending_count,
            SUM(CASE WHEN `verification_status` = "rejected" THEN 1 ELSE 0 END) AS rejected_count
        FROM `step_evidences`
        WHERE `step_progress_id` = :prog_id
    ');
    $stmtEv->execute([':prog_id' => $stepProgressId]);
    $evCounts = $stmtEv->fetch(PDO::FETCH_ASSOC) ?: [];
    $totalEv    = (int)($evCounts['total_count'] ?? 0);
    $pendingEv  = (int)($evCounts['pending_count'] ?? 0);
    $rejectedEv = (int)($evCounts['rejected_count'] ?? 0);

    if ($totalEv > 0 && ($pendingEv > 0 || $rejectedEv > 0)) {
        api_response(false, 'لا يمكن اعتماد المرحلة نظراً لوجود إثباتات لم تُعتمد بعد أو قيد المراجعة أو مرفوضة.', null, [
            'evidence' => ["إثباتات بانتظار التدقيق: {$pendingEv}، إثباتات مرفوضة: {$rejectedEv}."],
        ], 422);
    }

    // 2. Perform Atomic Verification Update
    $pdo->beginTransaction();

    $stmtUpdate = $pdo->prepare('
        UPDATE `request_step_progress`
        SET `supervisor_verified_at` = CURRENT_TIMESTAMP,
            `verified_by_user_id` = :verifier_id
        WHERE `id` = :id
    ');
    $stmtUpdate->execute([
        ':verifier_id' => $userId,
        ':id'          => $stepProgressId,
    ]);

    // Insert audit log
    $stmtAudit = $pdo->prepare('
        INSERT INTO `audit_logs` (
            `user_id`,
            `actor_role_snapshot`,
            `action_type`,
            `target_entity`,
            `target_id`,
            `ip_address`,
            `details_json`,
            `created_at`
        ) VALUES (
            :uid,
            "supervisor",
            "verify_step",
            "request_step_progress",
            :target_id,
            :ip,
            :details_json,
            CURRENT_TIMESTAMP
        )
    ');
    $auditDetails = [
        'step_progress_id' => $stepProgressId,
        'step_name_ar'     => $prog['step_name_ar'],
        'step_order'       => $prog['step_order'],
        'request_number'   => $prog['request_number'],
    ];
    $stmtAudit->execute([
        ':uid'          => $userId,
        ':target_id'    => $stepProgressId,
        ':ip'           => $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1',
        ':details_json' => json_encode($auditDetails, JSON_UNESCAPED_UNICODE),
    ]);

    // Send notification to performer
    $stmtNotif = $pdo->prepare('
        INSERT INTO `notifications` (
            `user_id`,
            `title`,
            `message`,
            `notification_type`,
            `is_read`,
            `related_request_id`,
            `created_at`
        ) VALUES (
            :user_id,
            "اعتماد مرحلة نسك",
            :message,
            "document_review",
            0,
            :req_id,
            CURRENT_TIMESTAMP
        )
    ');
    $notifMsg = "تم اعتماد إنجاز مرحلة ({$prog['step_name_ar']}) لطلب العمرة ({$prog['request_number']}) رسمياً من الإشراف الميداني.";
    $stmtNotif->execute([
        ':user_id' => (int)$prog['performer_id'],
        ':message' => $notifMsg,
        ':req_id'  => (int)$prog['request_id'],
    ]);

    $pdo->commit();

    api_response(true, "تم اعتماد مرحلة ({$prog['step_name_ar']}) بنجاح من قبل المشرف المراجع.", [
        'step_progress_id'       => $stepProgressId,
        'supervisor_verified_at' => date('c'),
    ], [], 200);

} catch (Throwable $e) {
    if (isset($pdo) && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log('API Error in supervisor/verify-step.php: ' . $e->getMessage());
    api_response(false, 'فشل اعتماد مرحلة النسك.', null, [
        'error' => ['حدث خطأ أثناء اعتماد المرحلة في الخادم.'],
    ], 500);
}
