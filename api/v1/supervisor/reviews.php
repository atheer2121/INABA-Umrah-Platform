<?php
/**
 * INABA (إنابة) — REST API: Supervisor Evidence Review Queue Endpoint
 * Method: GET /api/v1/supervisor/reviews.php
 * Header: Authorization: Bearer <session_id>
 * Role Requirement: 'supervisor' or 'admin'
 * 
 * Provides paginated evidence queue, real-time verification stats,
 * and comprehensive multi-filter support strictly for authorized supervisors.
 */

require_once __DIR__ . '/../helpers.php';

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    api_response(false, 'Method Not Allowed', null, ['method' => ['Only GET is allowed.']], 405);
}

// Authenticate via Bearer token
$auth = api_require_auth();
$roles = $auth['roles'] ?? [];

if (!in_array('supervisor', $roles, true) && !in_array('admin', $roles, true)) {
    api_response(false, __('auth_access_denied_role', 'عذراً، لا تملك الصلاحية للوصول إلى قائمة مراجعة الإثباتات.'), null, [
        'auth' => [__('auth_access_denied_role')],
    ], 403);
}

try {
    $pdo = Database::getConnection();

    // 1. Parse Query Filters & Pagination
    $page = max(1, (int)($_GET['page'] ?? 1));
    $perPageRaw = (int)($_GET['per_page'] ?? 15);
    $perPage = in_array($perPageRaw, [10, 15, 20, 50], true) ? $perPageRaw : 15;
    $offset = ($page - 1) * $perPage;

    $q = trim((string)($_GET['q'] ?? $_GET['search'] ?? ''));
    $status = trim((string)($_GET['status'] ?? ''));
    $stage = (int)($_GET['stage'] ?? $_GET['step_order'] ?? 0);
    $sort = trim((string)($_GET['sort'] ?? 'newest'));

    $where = ['1=1'];
    $params = [];

    // Search query
    if ($q !== '') {
        $term = '%' . $q . '%';
        $where[] = '(
            ur.`request_number` LIKE :q1
            OR b.`full_name` LIKE :q2
            OR perf.`full_name` LIKE :q3
            OR se.`caption` LIKE :q4
        )';
        $params[':q1'] = $term;
        $params[':q2'] = $term;
        $params[':q3'] = $term;
        $params[':q4'] = $term;
    }

    // Status filter: pending, verified, rejected
    if (in_array($status, ['pending', 'verified', 'rejected'], true)) {
        $where[] = 'se.`verification_status` = :v_status';
        $params[':v_status'] = $status;
    }

    // Stage filter: 1, 2, 3, 4
    if ($stage >= 1 && $stage <= 4) {
        $where[] = 'us.`step_order` = :step_order';
        $params[':step_order'] = $stage;
    }

    $whereClause = implode(' AND ', $where);

    // Sorting order
    $orderBy = 'se.`id` DESC';
    if ($sort === 'oldest') {
        $orderBy = 'se.`id` ASC';
    } elseif ($sort === 'pending_first') {
        $orderBy = 'CASE WHEN se.`verification_status` = "pending" THEN 0 ELSE 1 END ASC, se.`id` DESC';
    }

    // 2. Count Total Matching Records
    $countSql = "
        SELECT COUNT(*)
        FROM `step_evidences` se
        JOIN `request_step_progress` rsp ON se.`step_progress_id` = rsp.`id`
        JOIN `umrah_steps` us ON rsp.`step_id` = us.`id`
        JOIN `request_assignments` ra ON rsp.`assignment_id` = ra.`id`
        JOIN `umrah_requests` ur ON rsp.`request_id` = ur.`id`
        JOIN `beneficiaries` b ON ur.`beneficiary_id` = b.`id`
        JOIN `users` perf ON ra.`performer_id` = perf.`id`
        WHERE {$whereClause}
    ";
    $stmtCount = $pdo->prepare($countSql);
    foreach ($params as $k => $v) {
        $stmtCount->bindValue($k, $v);
    }
    $stmtCount->execute();
    $totalCount = (int)$stmtCount->fetchColumn();
    $totalPages = max(1, (int)ceil($totalCount / $perPage));

    // 3. Retrieve Paginated Evidences
    $dataSql = "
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
            rsp.`supervisor_verified_at`,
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
        WHERE {$whereClause}
        ORDER BY {$orderBy}
        LIMIT :limit OFFSET :offset
    ";

    $stmtData = $pdo->prepare($dataSql);
    foreach ($params as $k => $v) {
        $stmtData->bindValue($k, $v);
    }
    $stmtData->bindValue(':limit', $perPage, PDO::PARAM_INT);
    $stmtData->bindValue(':offset', $offset, PDO::PARAM_INT);
    $stmtData->execute();
    $rows = $stmtData->fetchAll(PDO::FETCH_ASSOC) ?: [];

    // Stage order keys mapping
    $stageKeys = [1 => 'ihram', 2 => 'tawaf', 3 => 'sai', 4 => 'halq'];

    $items = [];
    foreach ($rows as $r) {
        $evId = (int)$r['evidence_id'];
        $stepOrder = (int)($r['step_order'] ?? 1);
        $perfAvatar = !empty($r['performer_avatar']) ? url($r['performer_avatar']) : null;

        $items[] = [
            'id'                   => $evId,
            'evidence_id'          => $evId,
            'step_progress_id'     => (int)$r['step_progress_id'],
            'assignment_id'        => (int)$r['assignment_id'],
            'request_id'           => (int)$r['request_id'],
            'request_number'       => (string)$r['request_number'],
            'request_status'       => (string)$r['request_status'],
            'beneficiary_name'     => (string)$r['beneficiary_name'],
            'performer'            => [
                'id'           => (int)$r['performer_id'],
                'full_name'    => (string)$r['performer_name'],
                'phone_number' => (string)$r['performer_phone'],
                'avatar_url'   => $perfAvatar,
            ],
            'step_id'              => (int)$r['step_id'],
            'step_order'           => $stepOrder,
            'stage_key'            => $stageKeys[$stepOrder] ?? 'ihram',
            'step_name_ar'         => (string)$r['step_name_ar'],
            'step_name_en'         => (string)$r['step_name_en'],
            'step_status'          => (string)$r['step_status'],
            'supervisor_verified_at' => (string)($r['supervisor_verified_at'] ?? ''),
            'file_type'            => (string)$r['file_type'],
            'caption'              => !empty($r['caption']) ? (string)$r['caption'] : '',
            'captured_at'          => (string)($r['captured_at'] ?? ''),
            'uploaded_at'          => (string)($r['uploaded_at'] ?? ''),
            'verification_status'  => (string)$r['verification_status'],
            'verified_at'          => (string)($r['verified_at'] ?? ''),
            'verifier_name'        => (string)($r['verifier_name'] ?? ''),
            'rejection_notes'      => (string)($r['rejection_notes'] ?? ''),
            'preview_url'          => '/api/v1/supervisor/evidence-stream.php?id=' . $evId,
            'can_verify'           => ($r['verification_status'] === 'pending' || $r['verification_status'] === 'rejected'),
            'can_reject'           => ($r['verification_status'] === 'pending'),
        ];
    }

    // 4. Compute Aggregate Queue Summary Metrics
    $stmtMetrics = $pdo->query('
        SELECT 
            COUNT(*) AS total,
            SUM(CASE WHEN `verification_status` = "pending" THEN 1 ELSE 0 END) AS pending,
            SUM(CASE WHEN `verification_status` = "verified" THEN 1 ELSE 0 END) AS verified,
            SUM(CASE WHEN `verification_status` = "rejected" THEN 1 ELSE 0 END) AS rejected
        FROM `step_evidences`
    ');
    $mRow = $stmtMetrics->fetch(PDO::FETCH_ASSOC) ?: [];

    $stats = [
        'total'    => (int)($mRow['total'] ?? 0),
        'pending'  => (int)($mRow['pending'] ?? 0),
        'verified' => (int)($mRow['verified'] ?? 0),
        'rejected' => (int)($mRow['rejected'] ?? 0),
    ];

    $response = [
        'stats'      => $stats,
        'items'      => $items,
        'page'       => $page,
        'per_page'   => $perPage,
        'total'      => $totalCount,
        'total_pages'=> $totalPages,
        'has_more'   => ($page < $totalPages),
        'filters'    => [
            'q'      => $q,
            'status' => $status,
            'stage'  => $stage,
            'sort'   => $sort,
        ],
    ];

    api_response(true, 'Supervisor evidence review queue retrieved successfully.', $response, [], 200);

} catch (Throwable $e) {
    error_log('API Error in supervisor/reviews.php: ' . $e->getMessage());
    api_response(false, 'Failed to retrieve evidence review queue.', null, [
        'error' => ['An unexpected error occurred while fetching the evidence queue.'],
    ], 500);
}
