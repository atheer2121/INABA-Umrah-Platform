<?php
/**
 * INABA (إنابة) — REST API: Field Supervisor Assignments Listing & Operational Metrics
 * Method: GET /api/v1/supervisor/assignments.php
 * Header: Authorization: Bearer <session_id>
 * Strict Role Requirement: 'supervisor' (or 'admin')
 * 
 * Delivers paginated field assignments with performer progress, real ritual stage tracking,
 * pending review indicators, and operational KPIs scoped for field supervisors.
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
    api_response(false, __('auth_access_denied_role', 'عذراً، لا تملك الصلاحية للوصول إلى تكليفات المشرف.'), null, [
        'auth' => [__('auth_access_denied_role')],
    ], 403);
}

try {
    $pdo = Database::getConnection();
    $adminRepo = new AdminAssignmentRepository($pdo);

    // Sanitize query filters
    $search = trim((string)($_GET['q'] ?? $_GET['search'] ?? ''));
    $status = trim((string)($_GET['status'] ?? 'all'));
    $sort = trim((string)($_GET['sort'] ?? 'newest'));
    $page = max(1, (int)($_GET['page'] ?? 1));
    $perPage = max(1, min(50, (int)($_GET['per_page'] ?? 15)));
    $offset = ($page - 1) * $perPage;

    // 1. Build Query for Assignments
    $where = ['1=1'];
    $params = [];

    if ($status !== '' && $status !== 'all') {
        $where[] = 'ra.`assignment_status` = :status';
        $params[':status'] = $status;
    }

    if ($search !== '') {
        $where[] = '(
            ur.`request_number` LIKE :q OR
            perf.`full_name` LIKE :q OR
            b.`full_name` LIKE :q OR
            perf.`phone_number` LIKE :q
        )';
        $params[':q'] = '%' . $search . '%';
    }

    $whereClause = implode(' AND ', $where);

    // Sorting
    $orderClause = 'ra.`id` DESC';
    if ($sort === 'oldest') {
        $orderClause = 'ra.`id` ASC';
    }

    // Total Count
    $stmtCount = $pdo->prepare("
        SELECT COUNT(*)
        FROM `request_assignments` ra
        JOIN `umrah_requests` ur ON ra.`request_id` = ur.`id`
        JOIN `beneficiaries` b ON ur.`beneficiary_id` = b.`id`
        JOIN `users` perf ON ra.`performer_id` = perf.`id`
        WHERE $whereClause
    ");
    $stmtCount->execute($params);
    $totalCount = (int)$stmtCount->fetchColumn();
    $totalPages = (int)ceil($totalCount / $perPage);

    // Fetch Paginated Rows
    $stmtRows = $pdo->prepare("
        SELECT 
            ra.`id` AS assignment_id,
            ra.`request_id`,
            ra.`assignment_status`,
            ra.`assigned_at`,
            ra.`responded_at`,
            ra.`completed_at`,
            ra.`approved_execution_date`,
            ur.`request_number`,
            ur.`current_status` AS request_status,
            ur.`preferred_date`,
            b.`full_name` AS beneficiary_name,
            b.`condition_type` AS beneficiary_condition,
            perf.`id` AS performer_id,
            perf.`full_name` AS performer_name,
            perf.`phone_number` AS performer_phone,
            perf.`profile_image_path` AS performer_image
        FROM `request_assignments` ra
        JOIN `umrah_requests` ur ON ra.`request_id` = ur.`id`
        JOIN `beneficiaries` b ON ur.`beneficiary_id` = b.`id`
        JOIN `users` perf ON ra.`performer_id` = perf.`id`
        WHERE $whereClause
        ORDER BY $orderClause
        LIMIT :limit OFFSET :offset
    ");

    foreach ($params as $k => $v) {
        $stmtRows->bindValue($k, $v);
    }
    $stmtRows->bindValue(':limit', $perPage, PDO::PARAM_INT);
    $stmtRows->bindValue(':offset', $offset, PDO::PARAM_INT);
    $stmtRows->execute();
    $rawItems = $stmtRows->fetchAll(PDO::FETCH_ASSOC) ?: [];

    // Stage order map
    $stages = [
        1 => ['ar' => 'الإحرام', 'en' => 'Ihram', 'key' => 'ihram'],
        2 => ['ar' => 'طواف القدوم', 'en' => 'Tawaf', 'key' => 'tawaf'],
        3 => ['ar' => 'السعي', 'en' => 'Sa\'i', 'key' => 'sai'],
        4 => ['ar' => 'الحلق أو التقصير', 'en' => 'Halq/Taqsir', 'key' => 'halq'],
    ];

    $formattedItems = [];
    foreach ($rawItems as $item) {
        $reqId = (int)$item['request_id'];
        $assignId = (int)$item['assignment_id'];

        // Get step progress for ritual progression
        $steps = $adminRepo->getStepProgress($reqId, $assignId);

        $completedStepsCount = 0;
        $pendingEvidencesCount = 0;
        $totalEvidencesCount = 0;
        $currentStageOrder = 1;
        $currentStageKey = 'ihram';
        $currentStageNameAr = 'الإحرام';
        $currentStageNameEn = 'Ihram';

        foreach ($steps as $st) {
            $stOrder = (int)($st['step_order'] ?? 1);
            $stStatus = (string)($st['step_status'] ?? 'pending');
            $evidences = $st['evidences'] ?? [];
            $totalEvidencesCount += count($evidences);

            foreach ($evidences as $ev) {
                if (($ev['verification_status'] ?? '') === 'pending') {
                    $pendingEvidencesCount++;
                }
            }

            if ($stStatus === 'completed') {
                $completedStepsCount++;
            } elseif ($stStatus === 'active') {
                $currentStageOrder = $stOrder;
                $currentStageKey = $stages[$stOrder]['key'] ?? 'ihram';
                $currentStageNameAr = $stages[$stOrder]['ar'] ?? '';
                $currentStageNameEn = $stages[$stOrder]['en'] ?? '';
            }
        }

        if ($completedStepsCount >= 4) {
            $percentage = 100;
            $currentStageOrder = 4;
            $currentStageKey = 'completed';
            $currentStageNameAr = 'مكتملة المناسك';
            $currentStageNameEn = 'Completed';
        } else {
            $percentage = (int)round(($completedStepsCount / 4) * 100);
            if ($completedStepsCount > 0 && $currentStageKey === 'ihram') {
                $nextOrder = min(4, $completedStepsCount + 1);
                $currentStageOrder = $nextOrder;
                $currentStageKey = $stages[$nextOrder]['key'] ?? 'tawaf';
                $currentStageNameAr = $stages[$nextOrder]['ar'] ?? '';
                $currentStageNameEn = $stages[$nextOrder]['en'] ?? '';
            }
        }

        $perfImg = (string)($item['performer_image'] ?? '');
        $perfAvatar = !empty($perfImg) ? url($perfImg) : null;

        $formattedItems[] = [
            'id'                     => $assignId,
            'assignment_id'          => $assignId,
            'request_id'             => $reqId,
            'request_number'         => (string)$item['request_number'],
            'assignment_status'      => (string)$item['assignment_status'],
            'preferred_date'         => (string)($item['preferred_date'] ?? ''),
            'approved_execution_date'=> (string)($item['approved_execution_date'] ?? ''),
            'assigned_at'            => (string)($item['assigned_at'] ?? ''),
            'responded_at'           => (string)($item['responded_at'] ?? ''),
            'completed_at'           => (string)($item['completed_at'] ?? ''),
            'performer' => [
                'id'           => (int)$item['performer_id'],
                'full_name'    => (string)$item['performer_name'],
                'phone_number' => (string)$item['performer_phone'],
                'avatar_url'   => $perfAvatar,
            ],
            'beneficiary' => [
                'full_name'      => (string)$item['beneficiary_name'],
                'condition_type' => (string)$item['beneficiary_condition'],
            ],
            'ritual_progress' => [
                'completed_steps'          => $completedStepsCount,
                'total_steps'              => 4,
                'percentage'               => $percentage,
                'current_stage_order'      => $currentStageOrder,
                'current_stage_key'        => $currentStageKey,
                'current_stage_name_ar'    => $currentStageNameAr,
                'current_stage_name_en'    => $currentStageNameEn,
                'pending_evidences_count'  => $pendingEvidencesCount,
                'total_evidences_count'    => $totalEvidencesCount,
            ],
        ];
    }

    // 2. Aggregate Operational Metrics for Supervisor
    $stmtMetrics = $pdo->query('
        SELECT 
            COUNT(*) AS total,
            SUM(CASE WHEN `assignment_status` = "in_progress" THEN 1 ELSE 0 END) AS in_progress,
            SUM(CASE WHEN `assignment_status` = "accepted" THEN 1 ELSE 0 END) AS accepted,
            SUM(CASE WHEN `assignment_status` = "assigned" THEN 1 ELSE 0 END) AS assigned,
            SUM(CASE WHEN `assignment_status` = "completed" THEN 1 ELSE 0 END) AS completed,
            SUM(CASE WHEN `assignment_status` = "declined" THEN 1 ELSE 0 END) AS declined
        FROM `request_assignments`
    ');
    $mRow = $stmtMetrics->fetch(PDO::FETCH_ASSOC) ?: [];

    // Count assignments with pending review
    $stmtAwaiting = $pdo->query('
        SELECT COUNT(DISTINCT rsp.`assignment_id`) AS awaiting_review
        FROM `step_evidences` se
        JOIN `request_step_progress` rsp ON se.`step_progress_id` = rsp.`id`
        WHERE se.`verification_status` = "pending"
    ');
    $awaitingReviewCount = (int)($stmtAwaiting->fetchColumn() ?: 0);

    $metrics = [
        'total'           => (int)($mRow['total'] ?? 0),
        'in_progress'     => (int)($mRow['in_progress'] ?? 0),
        'accepted'        => (int)($mRow['accepted'] ?? 0),
        'assigned'        => (int)($mRow['assigned'] ?? 0),
        'completed'       => (int)($mRow['completed'] ?? 0),
        'declined'        => (int)($mRow['declined'] ?? 0),
        'awaiting_review' => $awaitingReviewCount,
    ];

    $response = [
        'metrics'     => $metrics,
        'items'       => $formattedItems,
        'page'        => $page,
        'per_page'    => $perPage,
        'total'       => $totalCount,
        'total_pages' => $totalPages,
    ];

    api_response(true, 'Supervisor assignments retrieved successfully', $response, [], 200);

} catch (Throwable $e) {
    error_log('API Error in supervisor/assignments.php: ' . $e->getMessage());
    api_response(false, 'Failed to retrieve supervisor assignments', null, [
        'error' => ['An unexpected server error occurred.'],
    ], 500);
}
