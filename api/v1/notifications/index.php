<?php
/**
 * INABA (إنابة) — REST API: Notifications List Endpoint
 * Method: GET /api/v1/notifications/index.php
 * Header: Authorization: Bearer <session_id>
 * Lists paginated notifications strictly scoped to authenticated user with status filtering.
 */

require_once __DIR__ . '/../helpers.php';

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    api_response(false, 'Method Not Allowed', null, ['method' => ['Only GET is allowed.']], 405);
}

$auth = api_require_auth();
$userId = (int)$auth['user']['id'];

try {
    $page = max(1, (int)($_GET['page'] ?? 1));
    $perPage = max(1, min(50, (int)($_GET['per_page'] ?? 10)));
    $filter = isset($_GET['filter']) ? trim((string)$_GET['filter']) : 'all';
    if (!in_array($filter, ['all', 'unread', 'read'], true)) {
        $filter = 'all';
    }

    $notifService = new UserNotificationService();
    $paginated = $notifService->getPaginatedData($userId, $page, $perPage, $filter);

    $isPerformer = false;
    if (function_exists('auth_has_role') && auth_has_role('performer')) {
        $isPerformer = true;
    } elseif (isset($auth['user']['role']) && $auth['user']['role'] === 'performer') {
        $isPerformer = true;
    }

    $items = [];
    foreach ($paginated['items'] as $item) {
        $reqId = !empty($item['related_request_id']) ? (int)$item['related_request_id'] : null;
        $asgId = null;
        if ($reqId && $reqId > 0 && ($isPerformer || ($item['notification_type'] ?? '') === 'assignment')) {
            $asgId = $notifService->resolveRelatedRequestAssignmentId($reqId, $userId);
        }

        $items[] = [
            'id'                    => (int)$item['id'],
            'title'                 => (string)$item['title'],
            'message'               => (string)$item['message'],
            'notification_type'     => (string)$item['notification_type'],
            'is_read'               => (bool)$item['is_read'],
            'related_request_id'    => $reqId,
            'related_assignment_id' => $asgId,
            'created_at'            => DateHelper::toIsoUtc($item['created_at']),
        ];
    }

    api_response(true, 'Notifications retrieved successfully', [
        'items'        => $items,
        'unread_count' => (int)($paginated['unread_count'] ?? 0),
        'pagination'   => [
            'current_page' => (int)($paginated['page'] ?? $page),
            'per_page'     => (int)($paginated['perPage'] ?? $perPage),
            'total_items'  => (int)($paginated['total'] ?? 0),
            'total_pages'  => (int)($paginated['totalPages'] ?? 1),
        ],
    ], [], 200);

} catch (Throwable $e) {
    error_log('API Error in notifications/index.php: ' . $e->getMessage());
    api_response(false, 'Failed to retrieve notifications', null, [
        'error' => ['An unexpected error occurred while loading notifications.'],
    ], 500);
}
