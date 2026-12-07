<?php
/**
 * INABA (إنابة) — REST API: Admin Audit & Security Logs
 * Method: GET /api/v1/admin/audit-logs.php
 * Header: Authorization: Bearer <session_id>
 * Enforces strict 'admin' role authentication.
 * Returns immutable audit records with sensitive-key redaction.
 */

require_once __DIR__ . '/../helpers.php';

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    api_response(false, 'Method Not Allowed', null, ['method' => ['Only GET is allowed.']], 405);
}

$auth = api_require_role('admin');
$adminId = (int)$auth['user']['id'];

try {
    $auditService = new AdminAuditLogService();

    $filters = [
        'q'      => trim((string)($_GET['q'] ?? '')),
        'actor'  => trim((string)($_GET['actor'] ?? '')),
        'role'   => trim((string)($_GET['role'] ?? '')),
        'action' => trim((string)($_GET['action'] ?? '')),
        'entity' => trim((string)($_GET['entity'] ?? '')),
        'date'   => trim((string)($_GET['date'] ?? '')),
        'sort'   => trim((string)($_GET['sort'] ?? 'newest')),
    ];

    $page = max(1, (int)($_GET['page'] ?? 1));
    $perPage = max(1, min(50, (int)($_GET['per_page'] ?? 20)));

    $overview = $auditService->getAuditLogsOverview($filters, $page, $perPage);
    $metrics = $overview['metrics'];
    $paged = $overview['pagination'];

    $formattedItems = [];
    foreach ($paged['items'] as $al) {
        $formattedItems[] = [
            'id'            => (int)$al['id'],
            'action_type'   => (string)$al['action_type'],
            'target_entity' => (string)($al['target_entity'] ?? ''),
            'target_id'     => $al['target_id'] ? (int)$al['target_id'] : null,
            'actor_id'      => $al['user_id'] ? (int)$al['user_id'] : null,
            'actor_name'    => (string)($al['actor_name'] ?? 'System / Unlinked'),
            'actor_role'    => (string)($al['actor_role_snapshot'] ?? ''),
            'details'       => $al['details'] ?? null,
            'ip_address'    => (string)($al['ip_address'] ?? ''),
            'created_at'    => (string)$al['created_at'],
        ];
    }

    $responsePayload = [
        'items' => $formattedItems,
        'metrics' => [
            'total'          => (int)($metrics['total'] ?? 0),
            'today'          => (int)($metrics['today'] ?? 0),
            'linked_actor'   => (int)($metrics['linked_actor'] ?? 0),
            'unlinked_actor' => (int)($metrics['unlinked_actor'] ?? 0),
        ],
        'pagination' => [
            'page'        => (int)$paged['page'],
            'per_page'    => (int)$paged['per_page'],
            'total'       => (int)$paged['total'],
            'total_pages' => (int)$paged['total_pages'],
        ],
        'filters' => $overview['filters'] ?? $filters,
    ];

    api_response(true, 'Audit logs retrieved successfully', $responsePayload, [], 200);

} catch (Throwable $e) {
    error_log('API Error in admin/audit-logs.php: ' . $e->getMessage());
    api_response(false, 'Failed to retrieve audit logs', null, [
        'error' => ['An unexpected server error occurred.'],
    ], 500);
}
