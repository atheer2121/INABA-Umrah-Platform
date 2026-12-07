<?php
/**
 * INABA (إنابة) — REST API: Admin Platform Notifications Center
 * Method: GET /api/v1/admin/notifications.php
 * Header: Authorization: Bearer <session_id>
 * Enforces strict 'admin' role authentication.
 * Delivers platform-wide notifications observability records and metrics.
 */

require_once __DIR__ . '/../helpers.php';

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    api_response(false, 'Method Not Allowed', null, ['method' => ['Only GET is allowed.']], 405);
}

$auth = api_require_role('admin');
$adminId = (int)$auth['user']['id'];

try {
    $notifService = new AdminNotificationService();

    $filters = [
        'q'          => trim((string)($_GET['q'] ?? '')),
        'type'       => trim((string)($_GET['type'] ?? '')),
        'read_state' => trim((string)($_GET['read_state'] ?? '')),
        'date'       => trim((string)($_GET['date'] ?? '')),
        'sort'       => trim((string)($_GET['sort'] ?? 'newest')),
    ];

    $page = max(1, (int)($_GET['page'] ?? 1));
    $perPage = max(1, min(50, (int)($_GET['per_page'] ?? 20)));

    $overview = $notifService->getNotificationsOverview($filters, $page, $perPage);
    $metrics = $overview['metrics'];
    $paged = $overview['pagination'];

    $formattedItems = [];
    foreach ($paged['items'] as $n) {
        $formattedItems[] = [
            'id'             => (int)$n['id'],
            'user_id'        => (int)$n['user_id'],
            'recipient_name' => (string)($n['recipient_name'] ?? 'System User'),
            'recipient_email'=> (string)($n['recipient_email'] ?? ''),
            'recipient_role' => (string)($n['recipient_role'] ?? ''),
            'type'           => (string)$n['type'],
            'title'          => (string)$n['title'],
            'message'        => (string)$n['message'],
            'is_read'        => (bool)($n['is_read'] ?? false),
            'related_entity' => (string)($n['related_entity'] ?? ''),
            'related_id'     => $n['related_id'] ? (int)$n['related_id'] : null,
            'created_at'     => DateHelper::toIsoUtc($n['created_at']),
        ];
    }

    $responsePayload = [
        'items' => $formattedItems,
        'metrics' => [
            'total'          => (int)($metrics['total'] ?? 0),
            'unread'         => (int)($metrics['unread'] ?? 0),
            'read'           => (int)($metrics['read'] ?? 0),
            'today'          => (int)($metrics['today'] ?? 0),
        ],
        'pagination' => [
            'page'        => (int)$paged['page'],
            'per_page'    => (int)$paged['per_page'],
            'total'       => (int)$paged['total'],
            'total_pages' => (int)$paged['total_pages'],
        ],
        'filters' => $overview['filters'] ?? $filters,
    ];

    api_response(true, 'Platform notifications retrieved successfully', $responsePayload, [], 200);

} catch (Throwable $e) {
    error_log('API Error in admin/notifications.php: ' . $e->getMessage());
    api_response(false, 'Failed to retrieve notifications', null, [
        'error' => ['An unexpected server error occurred.'],
    ], 500);
}
