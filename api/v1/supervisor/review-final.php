<?php
/**
 * INABA (إنابة) — REST API: Supervisor Final Review Readiness & Completion Sign-Off Endpoint
 * Methods:
 *   GET  /api/v1/supervisor/review-final.php
 *   POST /api/v1/supervisor/review-final.php
 * Header: Authorization: Bearer <session_id>
 * Role Requirement: 'supervisor' or 'admin'
 */

require_once __DIR__ . '/../helpers.php';
require_once __DIR__ . '/../../../backend/repositories/AdminRequestRepository.php';
require_once __DIR__ . '/../../../backend/services/AdminCertificateService.php';

// Authenticate via Bearer token
$auth = api_require_auth();
$userId = (int)$auth['user']['id'];
$roles = $auth['roles'] ?? [];

if (!in_array('supervisor', $roles, true) && !in_array('admin', $roles, true)) {
    api_response(false, __('auth_access_denied_role', 'عذراً، لا تملك الصلاحية للوصول إلى لوحة المراجعة النهائية.'), null, [
        'auth' => [__('auth_access_denied_role')],
    ], 403);
}

$pdo = Database::getConnection();
$adminRepo = new AdminRequestRepository($pdo);

// =========================================================================
// METHOD: GET (Final Review Readiness & Blockers Checklist)
// =========================================================================
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $specificRequestId = max(0, (int)($_GET['request_id'] ?? 0));
    $page = max(1, (int)($_GET['page'] ?? 1));
    $perPageRaw = (int)($_GET['per_page'] ?? 10);
    $perPage = in_array($perPageRaw, [5, 10, 15, 20], true) ? $perPageRaw : 10;
    $offset = ($page - 1) * $perPage;

    $q = trim((string)($_GET['q'] ?? ''));

    try {
        $where = ['ur.`current_status` IN ("documentation_review", "in_progress", "completed")'];
        $params = [];

        if ($specificRequestId > 0) {
            $where[] = 'ur.`id` = :spec_id';
            $params[':spec_id'] = $specificRequestId;
        }

        if ($q !== '') {
            $term = '%' . $q . '%';
            $where[] = '(ur.`request_number` LIKE :q1 OR b.`full_name` LIKE :q2 OR perf.`full_name` LIKE :q3)';
            $params[':q1'] = $term;
            $params[':q2'] = $term;
            $params[':q3'] = $term;
        }

        $whereClause = implode(' AND ', $where);

        // Count matching requests
        $countSql = "
            SELECT COUNT(DISTINCT ur.`id`)
            FROM `umrah_requests` ur
            JOIN `beneficiaries` b ON ur.`beneficiary_id` = b.`id`
            LEFT JOIN `request_assignments` ra ON ra.`request_id` = ur.`id` AND ra.`assignment_status` IN ('in_progress', 'completed', 'accepted')
            LEFT JOIN `users` perf ON ra.`performer_id` = perf.`id`
            WHERE {$whereClause}
        ";
        $stmtCount = $pdo->prepare($countSql);
        foreach ($params as $k => $v) {
            $stmtCount->bindValue($k, $v);
        }
        $stmtCount->execute();
        $totalCount = (int)$stmtCount->fetchColumn();
        $totalPages = max(1, (int)ceil($totalCount / $perPage));

        // Fetch requests list
        $sql = "
            SELECT 
                ur.`id` AS request_id,
                ur.`request_number`,
                ur.`package_type`,
                ur.`current_status` AS request_status,
                ur.`created_at`,
                b.`id` AS beneficiary_id,
                b.`full_name` AS beneficiary_name,
                ra.`id` AS assignment_id,
                ra.`assignment_status`,
                ra.`assigned_at`,
                perf.`id` AS performer_id,
                perf.`full_name` AS performer_name,
                cert.`id` AS certificate_id,
                cert.`certificate_number`,
                cert.`issued_at` AS certificate_issued_at
            FROM `umrah_requests` ur
            JOIN `beneficiaries` b ON ur.`beneficiary_id` = b.`id`
            LEFT JOIN `request_assignments` ra ON ra.`request_id` = ur.`id` AND ra.`assignment_status` IN ('in_progress', 'completed', 'accepted')
            LEFT JOIN `users` perf ON ra.`performer_id` = perf.`id`
            LEFT JOIN `completion_certificates` cert ON cert.`request_id` = ur.`id`
            WHERE {$whereClause}
            ORDER BY 
                CASE WHEN ur.`current_status` = 'documentation_review' THEN 0 
                     WHEN ur.`current_status` = 'in_progress' THEN 1 
                     ELSE 2 END ASC,
                ur.`id` DESC
            LIMIT :limit OFFSET :offset
        ";

        $stmtList = $pdo->prepare($sql);
        foreach ($params as $k => $v) {
            $stmtList->bindValue($k, $v);
        }
        $stmtList->bindValue(':limit', $perPage, PDO::PARAM_INT);
        $stmtList->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmtList->execute();
        $rawRows = $stmtList->fetchAll(PDO::FETCH_ASSOC) ?: [];

        $items = [];
        $pdfAvailable = AdminCertificateService::isPdfGeneratorAvailable();

        foreach ($rawRows as $row) {
            $reqId = (int)$row['request_id'];
            $readiness = $adminRepo->getFinalReviewReadiness($reqId);

            // Fetch stage breakdown for this request
            $stmtStages = $pdo->prepare('
                SELECT 
                    rsp.`id` AS step_progress_id,
                    rsp.`step_id`,
                    rsp.`step_status`,
                    rsp.`supervisor_verified_at`,
                    us.`step_order`,
                    us.`step_name_ar`,
                    us.`step_name_en`,
                    (SELECT COUNT(*) FROM `step_evidences` se WHERE se.`step_progress_id` = rsp.`id`) AS total_evidences,
                    (SELECT COUNT(*) FROM `step_evidences` se WHERE se.`step_progress_id` = rsp.`id` AND se.`verification_status` = "verified") AS verified_evidences,
                    (SELECT COUNT(*) FROM `step_evidences` se WHERE se.`step_progress_id` = rsp.`id` AND se.`verification_status` = "pending") AS pending_evidences,
                    (SELECT COUNT(*) FROM `step_evidences` se WHERE se.`step_progress_id` = rsp.`id` AND se.`verification_status` = "rejected") AS rejected_evidences
                FROM `request_step_progress` rsp
                JOIN `umrah_steps` us ON rsp.`step_id` = us.`id`
                WHERE rsp.`request_id` = :req_id
                ORDER BY us.`step_order` ASC
            ');
            $stmtStages->execute([':req_id' => $reqId]);
            $stagesRows = $stmtStages->fetchAll(PDO::FETCH_ASSOC) ?: [];

            $stageList = [];
            $blockers = [];

            foreach ($stagesRows as $st) {
                $stCompleted = ($st['step_status'] === 'completed');
                $stVerified = !empty($st['supervisor_verified_at']);
                $stPendingEv = (int)$st['pending_evidences'];
                $stRejectedEv = (int)$st['rejected_evidences'];

                if (!$stCompleted) {
                    $blockers[] = "مرحلة ({$st['step_name_ar']}) لم تكتمل بعد ميدانياً.";
                } elseif (!$stVerified) {
                    $blockers[] = "مرحلة ({$st['step_name_ar']}) مكتملة ميدانياً ولكن لم تُعتمد من الإشراف بعد.";
                }

                if ($stPendingEv > 0) {
                    $blockers[] = "توجد ({$stPendingEv}) إثباتات بانتظار التدقيق في مرحلة ({$st['step_name_ar']}).";
                }
                if ($stRejectedEv > 0) {
                    $blockers[] = "توجد ({$stRejectedEv}) إثباتات مرفوضة في مرحلة ({$st['step_name_ar']}) بانتظار استبدالها من المؤدي.";
                }

                $stageList[] = [
                    'step_progress_id'       => (int)$st['step_progress_id'],
                    'step_id'                => (int)$st['step_id'],
                    'step_order'             => (int)$st['step_order'],
                    'step_name_ar'           => (string)$st['step_name_ar'],
                    'step_name_en'           => (string)$st['step_name_en'],
                    'is_completed'           => $stCompleted,
                    'is_verified'            => $stVerified,
                    'supervisor_verified_at' => (string)($st['supervisor_verified_at'] ?? ''),
                    'total_evidences'        => (int)$st['total_evidences'],
                    'verified_evidences'     => (int)$st['verified_evidences'],
                    'pending_evidences'      => $stPendingEv,
                    'rejected_evidences'     => $stRejectedEv,
                    'can_verify_stage'       => ($stCompleted && !$stVerified && $stPendingEv === 0 && $stRejectedEv === 0),
                ];
            }

            if (!$pdfAvailable) {
                $blockers[] = "مكتبة إصدار الشهادات الرقمية (PDF Engine) غير متوفرة حالياً على الخادم.";
            }

            $isAlreadyCompleted = ($row['request_status'] === 'completed');
            $isReadyForCompletion = $readiness['is_ready_for_completion'] && !$isAlreadyCompleted;

            $items[] = [
                'request_id'              => $reqId,
                'request_number'          => (string)$row['request_number'],
                'package_type'            => (string)$row['package_type'],
                'request_status'          => (string)$row['request_status'],
                'beneficiary'             => [
                    'id'   => (int)$row['beneficiary_id'],
                    'name' => (string)$row['beneficiary_name'],
                ],
                'performer'               => [
                    'id'   => (int)($row['performer_id'] ?? 0),
                    'name' => (string)($row['performer_name'] ?? '—'),
                ],
                'readiness'               => [
                    'completed_steps'       => (int)$readiness['completed_steps'],
                    'verified_steps'        => (int)$readiness['verified_steps'],
                    'total_steps'           => 4,
                    'all_steps_completed'   => (bool)$readiness['all_steps_completed'],
                    'all_steps_verified'    => (bool)$readiness['all_steps_verified'],
                    'total_evidence'        => (int)$readiness['total_evidence'],
                    'verified_evidence'     => (int)$readiness['verified_evidence'],
                    'pending_evidence'      => (int)$readiness['pending_evidence'],
                    'rejected_evidence'     => (int)$readiness['rejected_evidence'],
                    'all_evidence_verified' => (bool)$readiness['all_evidence_verified'],
                    'pdf_generator_available' => $pdfAvailable,
                    'is_ready_for_completion' => $isReadyForCompletion,
                    'is_already_completed'  => $isAlreadyCompleted,
                    'blockers'              => $blockers,
                ],
                'stages'                  => $stageList,
                'certificate'             => !empty($row['certificate_number']) ? [
                    'id'             => (int)$row['certificate_id'],
                    'number'         => (string)$row['certificate_number'],
                    'issued_at'      => (string)$row['certificate_issued_at'],
                ] : null,
            ];
        }

        api_response(true, 'بيانات المراجعة النهائية تم جلبها بنجاح.', [
            'items'       => $items,
            'page'        => $page,
            'per_page'    => $perPage,
            'total'       => $totalCount,
            'total_pages' => $totalPages,
            'has_more'    => ($page < $totalPages),
        ], [], 200);

    } catch (Throwable $e) {
        error_log('API Error in supervisor/review-final.php (GET): ' . $e->getMessage());
        api_response(false, 'فشل جلب بيانات المراجعة النهائية.', null, [
            'error' => ['حدث خطأ أثناء فحص جاهزية المراجعة النهائية.'],
        ], 500);
    }
}

// =========================================================================
// METHOD: POST (Final Completion Approval & Certificate Issuance)
// =========================================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $input = api_get_json_input();
    $requestId = max(0, (int)($input['request_id'] ?? 0));
    $notes = trim((string)($input['notes'] ?? ''));

    if ($requestId <= 0) {
        api_response(false, 'معرف الطلب إلزامي للاعتماد النهائي.', null, [
            'request_id' => ['Invalid request ID.'],
        ], 422);
    }

    try {
        // Enforce readiness gate before triggering atomic completion
        $readiness = $adminRepo->getFinalReviewReadiness($requestId);
        if (!$readiness['is_ready_for_completion']) {
            api_response(false, 'الطلب غير مستوفٍ لشروط الاعتماد النهائي لوجود متطلبات ناقصة أو إثباتات لم تُعتمد.', null, [
                'readiness' => $readiness,
            ], 422);
        }

        // Trigger canonical completion and certificate issuance
        $res = $adminRepo->approveCompletionAndIssueCertificate($requestId, $userId, $notes);

        if (!$res['success']) {
            api_response(false, $res['error'] ?? 'فشل الاعتماد النهائي للطلب.', null, [
                'completion' => [$res['blocker'] ?? 'تعذر إتمام عملية الاعتماد وإصدار الشهادة.'],
            ], 500);
        }

        api_response(true, 'تم الاعتماد النهائي لطلب العمرة وإصدار شهادة الإنجاز الرقمية بنجاح.', [
            'request_id'         => $requestId,
            'certificate_id'     => $res['certificate_id'] ?? null,
            'certificate_number' => $res['certificate_number'] ?? null,
            'completed_at'       => date('c'),
        ], [], 200);

    } catch (Throwable $e) {
        error_log('API Error in supervisor/review-final.php (POST completion): ' . $e->getMessage());
        api_response(false, 'فشل تنفيذ الاعتماد النهائي.', null, [
            'error' => ['حدث خطأ أثناء معالجة الاعتماد النهائي وإصدار الشهادة.'],
        ], 500);
    }
}
