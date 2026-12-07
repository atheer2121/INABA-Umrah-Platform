<?php
/**
 * INABA (إنابة) — REST API: Supervisor Evidence Details & Decision Mutation Endpoint
 * Methods:
 *   GET  /api/v1/supervisor/review-details.php?id={evidence_id}
 *   POST /api/v1/supervisor/review-details.php
 * Header: Authorization: Bearer <session_id>
 * Role Requirement: 'supervisor' or 'admin'
 */

require_once __DIR__ . '/../helpers.php';

// Authenticate via Bearer token
$auth = api_require_auth();
$userId = (int)$auth['user']['id'];
$roles = $auth['roles'] ?? [];

if (!in_array('supervisor', $roles, true) && !in_array('admin', $roles, true)) {
    api_response(false, __('auth_access_denied_role', 'عذراً، لا تملك الصلاحية لاتخاذ قرارات المراجعة.'), null, [
        'auth' => [__('auth_access_denied_role')],
    ], 403);
}

$pdo = Database::getConnection();

// =========================================================================
// METHOD: GET (Evidence Details Inspection)
// =========================================================================
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $evidenceId = max(0, (int)($_GET['id'] ?? $_GET['evidence_id'] ?? 0));
    if ($evidenceId <= 0) {
        api_response(false, 'Evidence ID is required.', null, ['id' => ['Invalid evidence ID.']], 400);
    }

    try {
        $stmt = $pdo->prepare('
            SELECT 
                se.`id` AS evidence_id,
                se.`step_progress_id`,
                se.`file_path`,
                se.`file_type`,
                se.`caption`,
                se.`captured_at`,
                se.`uploaded_at`,
                se.`verification_status`,
                se.`verified_at`,
                se.`rejection_notes`,
                rsp.`request_id`,
                rsp.`assignment_id`,
                rsp.`step_status`,
                rsp.`performer_notes`,
                rsp.`supervisor_verified_at`,
                us.`id` AS step_id,
                us.`step_order`,
                us.`step_name_ar`,
                us.`step_name_en`,
                us.`description` AS step_guidelines,
                ur.`request_number`,
                ur.`package_type`,
                ur.`current_status` AS request_status,
                b.`id` AS beneficiary_id,
                b.`full_name` AS beneficiary_name,
                b.`condition_type` AS beneficiary_condition,
                perf.`id` AS performer_id,
                perf.`full_name` AS performer_name,
                perf.`phone_number` AS performer_phone,
                perf.`profile_image_path` AS performer_avatar,
                verifier.`full_name` AS verifier_name
            FROM `step_evidences` se
            JOIN `request_step_progress` rsp ON se.`step_progress_id` = rsp.`id`
            JOIN `umrah_steps` us ON rsp.`step_id` = us.`id`
            JOIN `request_assignments` ra ON rsp.`assignment_id` = ra.`id`
            JOIN `umrah_requests` ur ON rsp.`request_id` = ur.`id`
            JOIN `beneficiaries` b ON ur.`beneficiary_id` = b.`id`
            JOIN `users` perf ON ra.`performer_id` = perf.`id`
            LEFT JOIN `users` verifier ON se.`verified_by_user_id` = verifier.`id`
            WHERE se.`id` = :id
            LIMIT 1
        ');
        $stmt->execute([':id' => $evidenceId]);
        $r = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$r) {
            api_response(false, 'Evidence record not found.', null, ['evidence' => ['Record does not exist.']], 404);
        }

        // Fetch location data associated with this assignment if recorded near captured_at
        $stmtLoc = $pdo->prepare('
            SELECT 
                `latitude`,
                `longitude`,
                `accuracy_meters`,
                `recorded_at`
            FROM `performer_locations`
            WHERE `assignment_id` = :asg_id
            ORDER BY ABS(TIMESTAMPDIFF(SECOND, `recorded_at`, :cap_time)) ASC
            LIMIT 1
        ');
        $stmtLoc->execute([
            ':asg_id'   => (int)$r['assignment_id'],
            ':cap_time' => !empty($r['captured_at']) ? $r['captured_at'] : date('Y-m-d H:i:s'),
        ]);
        $locRow = $stmtLoc->fetch(PDO::FETCH_ASSOC);

        $locationData = null;
        if ($locRow) {
            $locationData = [
                'latitude'        => (float)$locRow['latitude'],
                'longitude'       => (float)$locRow['longitude'],
                'accuracy_meters' => (float)($locRow['accuracy_meters'] ?? 0),
                'recorded_at'     => (string)$locRow['recorded_at'],
            ];
        }

        $stepOrder = (int)($r['step_order'] ?? 1);
        $stageKeys = [1 => 'ihram', 2 => 'tawaf', 3 => 'sai', 4 => 'halq'];
        $perfAvatar = !empty($r['performer_avatar']) ? url($r['performer_avatar']) : null;

        $details = [
            'id'                   => (int)$r['evidence_id'],
            'evidence_id'          => (int)$r['evidence_id'],
            'step_progress_id'     => (int)$r['step_progress_id'],
            'assignment_id'        => (int)$r['assignment_id'],
            'request_id'           => (int)$r['request_id'],
            'request_number'       => (string)$r['request_number'],
            'package_type'         => (string)$r['package_type'],
            'request_status'       => (string)$r['request_status'],
            'beneficiary'          => [
                'id'             => (int)$r['beneficiary_id'],
                'name'           => (string)$r['beneficiary_name'],
                'condition_type' => (string)$r['beneficiary_condition'],
            ],
            'performer'            => [
                'id'           => (int)$r['performer_id'],
                'name'         => (string)$r['performer_name'],
                'phone'        => (string)$r['performer_phone'],
                'avatar_url'   => $perfAvatar,
            ],
            'step'                 => [
                'id'           => (int)$r['step_id'],
                'order'        => $stepOrder,
                'stage_key'    => $stageKeys[$stepOrder] ?? 'ihram',
                'name_ar'      => (string)$r['step_name_ar'],
                'name_en'      => (string)$r['step_name_en'],
                'guidelines'   => (string)$r['step_guidelines'],
                'status'       => (string)$r['step_status'],
                'performer_notes' => (string)($r['performer_notes'] ?? ''),
                'supervisor_verified_at' => (string)($r['supervisor_verified_at'] ?? ''),
            ],
            'file_type'            => (string)$r['file_type'],
            'caption'              => (string)($r['caption'] ?? ''),
            'captured_at'          => (string)($r['captured_at'] ?? ''),
            'uploaded_at'          => (string)($r['uploaded_at'] ?? ''),
            'verification_status'  => (string)$r['verification_status'],
            'verified_at'          => (string)($r['verified_at'] ?? ''),
            'verifier_name'        => (string)($r['verifier_name'] ?? ''),
            'rejection_notes'      => (string)($r['rejection_notes'] ?? ''),
            'preview_url'          => '/api/v1/supervisor/evidence-stream.php?id=' . (int)$r['evidence_id'],
            'location'             => $locationData,
            'can_verify'           => ($r['verification_status'] === 'pending' || $r['verification_status'] === 'rejected'),
            'can_reject'           => ($r['verification_status'] === 'pending' || $r['verification_status'] === 'verified'),
        ];

        api_response(true, 'Evidence details retrieved successfully.', $details, [], 200);

    } catch (Throwable $e) {
        error_log('API Error in supervisor/review-details.php (GET): ' . $e->getMessage());
        api_response(false, 'Failed to retrieve evidence details.', null, [
            'error' => ['An unexpected error occurred while loading evidence details.'],
        ], 500);
    }
}

// =========================================================================
// METHOD: POST (Evidence Approval / Rejection Decision)
// =========================================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $input = api_get_json_input();

    $evidenceId = max(0, (int)($input['evidence_id'] ?? $input['id'] ?? 0));
    $action = strtolower(trim((string)($input['action'] ?? '')));
    $notes = trim((string)($input['notes'] ?? $input['rejection_notes'] ?? ''));

    if ($evidenceId <= 0) {
        api_response(false, 'Evidence ID is required.', null, ['evidence_id' => ['Evidence ID must be provided.']], 422);
    }

    // Map actions: 'verify', 'approve' -> 'verified'
    // 'reject' -> 'rejected'
    if (in_array($action, ['verify', 'approve'], true)) {
        $targetStatus = 'verified';
    } elseif ($action === 'reject') {
        $targetStatus = 'rejected';
        if (empty($notes)) {
            api_response(false, 'سبب الرفض إلزامي عند رفض الإثبات.', null, [
                'notes' => ['يجب تدوين سبب الرفض ليتمكن المؤدي من معالجة الملاحظات وإعادة الرفع.'],
            ], 422);
        }
    } else {
        api_response(false, 'Invalid review action.', null, [
            'action' => ['Permitted actions: "verify", "approve", "reject".'],
        ], 422);
    }

    try {
        $pdo->beginTransaction();

        // 1. Lock and inspect current evidence record
        $stmtLock = $pdo->prepare('
            SELECT 
                se.`id`,
                se.`step_progress_id`,
                se.`verification_status`,
                rsp.`request_id`,
                rsp.`assignment_id`,
                us.`step_name_ar`,
                ur.`request_number`,
                ra.`performer_id`
            FROM `step_evidences` se
            JOIN `request_step_progress` rsp ON se.`step_progress_id` = rsp.`id`
            JOIN `umrah_steps` us ON rsp.`step_id` = us.`id`
            JOIN `request_assignments` ra ON rsp.`assignment_id` = ra.`id`
            JOIN `umrah_requests` ur ON rsp.`request_id` = ur.`id`
            WHERE se.`id` = :id
            FOR UPDATE
        ');
        $stmtLock->execute([':id' => $evidenceId]);
        $lockedEvidence = $stmtLock->fetch(PDO::FETCH_ASSOC);

        if (!$lockedEvidence) {
            $pdo->rollBack();
            api_response(false, 'Evidence record not found.', null, ['evidence_id' => ['Evidence not found.']], 404);
        }

        // 2. Update step_evidences row
        $stmtUpdate = $pdo->prepare('
            UPDATE `step_evidences`
            SET `verification_status` = :status,
                `verified_by_user_id` = :verifier_id,
                `verified_at` = CURRENT_TIMESTAMP,
                `rejection_notes` = :rejection_notes
            WHERE `id` = :id
        ');
        $stmtUpdate->execute([
            ':status'          => $targetStatus,
            ':verifier_id'     => $userId,
            ':rejection_notes' => $targetStatus === 'rejected' ? $notes : null,
            ':id'              => $evidenceId,
        ]);

        // 3. Insert audit log record
        $auditDetails = [
            'evidence_id'     => $evidenceId,
            'action'          => $targetStatus,
            'previous_status' => $lockedEvidence['verification_status'],
            'new_status'      => $targetStatus,
            'notes'           => $notes,
            'request_number'  => $lockedEvidence['request_number'],
            'step_name_ar'    => $lockedEvidence['step_name_ar'],
        ];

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
                :action_type,
                "step_evidences",
                :target_id,
                :ip,
                :details_json,
                CURRENT_TIMESTAMP
            )
        ');
        $stmtAudit->execute([
            ':uid'          => $userId,
            ':action_type'  => $targetStatus === 'verified' ? 'verify_evidence' : 'reject_evidence',
            ':target_id'    => $evidenceId,
            ':ip'           => $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1',
            ':details_json' => json_encode($auditDetails, JSON_UNESCAPED_UNICODE),
        ]);

        // 4. Create in-app notification for the Performer
        $performerId = (int)$lockedEvidence['performer_id'];
        $stepName = (string)$lockedEvidence['step_name_ar'];
        $reqNum = (string)$lockedEvidence['request_number'];

        if ($targetStatus === 'verified') {
            $notifTitle = 'اعتماد إثبات نسك';
            $notifMessage = "تم اعتماد إثبات مرحلة ({$stepName}) لطلب العمرة ({$reqNum}) بنجاح من قبل المشرف المراجع.";
        } else {
            $notifTitle = 'ملاحظات تدقيق الإثبات';
            $notifMessage = "تم رفض إثبات مرحلة ({$stepName}) لطلب العمرة ({$reqNum}). السبب: {$notes}. يرجى إعادة رفع توثيق واضح.";
        }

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
                :title,
                :message,
                "document_review",
                0,
                :req_id,
                CURRENT_TIMESTAMP
            )
        ');
        $stmtNotif->execute([
            ':user_id' => $performerId,
            ':title'   => $notifTitle,
            ':message' => $notifMessage,
            ':req_id'  => (int)$lockedEvidence['request_id'],
        ]);

        $pdo->commit();

        $actionLabel = $targetStatus === 'verified' ? 'تم اعتماد الإثبات بنجاح' : 'تم تسجيل قرار الرفض بنجاح';

        api_response(true, $actionLabel, [
            'evidence_id'         => $evidenceId,
            'verification_status' => $targetStatus,
            'verified_at'         => date('c'),
            'rejection_notes'     => $targetStatus === 'rejected' ? $notes : null,
        ], [], 200);

    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        error_log('API Error in supervisor/review-details.php (POST decision): ' . $e->getMessage());
        api_response(false, 'Failed to save evidence decision.', null, [
            'error' => ['An unexpected error occurred while saving the review decision.'],
        ], 500);
    }
}
