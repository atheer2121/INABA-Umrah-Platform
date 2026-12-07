<?php
/**
 * INABA (إنابة) — REST API: Supervisor Decision History & Audit Trail Endpoint
 * Method: GET /api/v1/supervisor/review-history.php
 * Header: Authorization: Bearer <session_id>
 * Role Requirement: 'supervisor' or 'admin'
 * 
 * Provides paginated immutable decision history logs for evidence audits,
 * ritual stage verifications, and final completion approvals.
 */

require_once __DIR__ . '/../helpers.php';

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    api_response(false, 'Method Not Allowed', null, ['method' => ['Only GET is allowed.']], 405);
}

// Authenticate via Bearer token
$auth = api_require_auth();
$roles = $auth['roles'] ?? [];

if (!in_array('supervisor', $roles, true) && !in_array('admin', $roles, true)) {
    api_response(false, __('auth_access_denied_role', 'عذراً، لا تملك الصلاحية للوصول إلى سجل قرارات المراجعة.'), null, [
        'auth' => [__('auth_access_denied_role')],
    ], 403);
}

try {
    $pdo = Database::getConnection();

    $page = max(1, (int)($_GET['page'] ?? 1));
    $perPageRaw = (int)($_GET['per_page'] ?? 15);
    $perPage = in_array($perPageRaw, [10, 15, 20, 50], true) ? $perPageRaw : 15;
    $offset = ($page - 1) * $perPage;

    $q = trim((string)($_GET['q'] ?? ''));
    $actionType = trim((string)($_GET['action_type'] ?? ''));

    $where = ['al.`target_entity` IN ("step_evidences", "request_step_progress", "umrah_requests")'];
    $params = [];

    if ($actionType !== '' && in_array($actionType, ['verify_evidence', 'reject_evidence', 'verify_step', 'complete_request'], true)) {
        $where[] = 'al.`action_type` = :action_type';
        $params[':action_type'] = $actionType;
    }

    if ($q !== '') {
        $term = '%' . $q . '%';
        $where[] = '(al.`details_json` LIKE :q1 OR u.`full_name` LIKE :q2)';
        $params[':q1'] = $term;
        $params[':q2'] = $term;
    }

    $whereClause = implode(' AND ', $where);

    // Count total records
    $countSql = "
        SELECT COUNT(*)
        FROM `audit_logs` al
        LEFT JOIN `users` u ON al.`user_id` = u.`id`
        WHERE {$whereClause}
    ";
    $stmtCount = $pdo->prepare($countSql);
    foreach ($params as $k => $v) {
        $stmtCount->bindValue($k, $v);
    }
    $stmtCount->execute();
    $totalCount = (int)$stmtCount->fetchColumn();
    $totalPages = max(1, (int)ceil($totalCount / $perPage));

    // Retrieve paginated audit history
    $sql = "
        SELECT 
            al.`id`,
            al.`user_id`,
            al.`actor_role_snapshot`,
            al.`action_type`,
            al.`target_entity`,
            al.`target_id`,
            al.`details_json`,
            al.`created_at`,
            u.`full_name` AS user_name
        FROM `audit_logs` al
        LEFT JOIN `users` u ON al.`user_id` = u.`id`
        WHERE {$whereClause}
        ORDER BY al.`id` DESC
        LIMIT :limit OFFSET :offset
    ";

    $stmt = $pdo->prepare($sql);
    foreach ($params as $k => $v) {
        $stmt->bindValue($k, $v);
    }
    $stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
    $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
    $stmt->execute();
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

    $items = [];
    foreach ($rows as $r) {
        $details = json_decode((string)($r['details_json'] ?? '{}'), true) ?: [];

        $items[] = [
            'id'           => (int)$r['id'],
            'action_type'  => (string)$r['action_type'],
            'target_entity'=> (string)$r['target_entity'],
            'target_id'    => (int)$r['target_id'],
            'actor_name'   => (string)($r['user_name'] ?? 'المشرف المراجع'),
            'actor_role'   => (string)$r['actor_role_snapshot'],
            'created_at'   => (string)$r['created_at'],
            'details'      => $details,
        ];
    }

    api_response(true, 'سجل قرارات المراجعة تم استرجاعه بنجاح.', [
        'items'       => $items,
        'page'        => $page,
        'per_page'    => $perPage,
        'total'       => $totalCount,
        'total_pages' => $totalPages,
        'has_more'    => ($page < $totalPages),
    ], [], 200);

} catch (Throwable $e) {
    error_log('API Error in supervisor/review-history.php: ' . $e->getMessage());
    api_response(false, 'فشل جلب سجل قرارات المراجعة.', null, [
        'error' => ['حدث خطأ أثناء تحميل سجل العمليات.'],
    ], 500);
}
