<?php
/**
 * INABA (إنابة) — REST API: Admin Umrah Requests Listing Endpoint
 * Method: GET /api/v1/admin/requests.php
 * Header: Authorization: Bearer <session_id>
 * Enforces strict 'admin' role authentication and returns genuine database request listings.
 */

require_once __DIR__ . '/../helpers.php';

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    api_response(false, 'Method Not Allowed', null, ['method' => ['Only GET is allowed.']], 405);
}

// Strict Admin authorization check
$auth = api_require_role('admin');
$adminId = (int)$auth['user']['id'];

try {
    $requestService = new AdminRequestService();

    // Sanitize query parameters
    $filters = [
        'q'         => trim((string)($_GET['q'] ?? '')),
        'status'    => trim((string)($_GET['status'] ?? '')),
        'performer' => trim((string)($_GET['performer'] ?? '')),
        'date'      => trim((string)($_GET['date'] ?? '')),
        'sort'      => trim((string)($_GET['sort'] ?? 'newest')),
    ];

    $page = max(1, (int)($_GET['page'] ?? 1));
    $perPage = max(1, min(50, (int)($_GET['per_page'] ?? 15)));

    $overview = $requestService->getRequestsOverview($filters, $page, $perPage);
    $paged = $overview['pagination'];
    $rawItems = $paged['items'];

    // Enrich items with canonical labels and badge styling classes
    $formattedItems = [];
    foreach ($rawItems as $item) {
        $status = (string)($item['current_status'] ?? 'new');
        $formattedItems[] = [
            'id'                   => (int)$item['id'],
            'request_number'       => (string)$item['request_number'],
            'current_status'       => $status,
            'status_label'         => function_exists('request_status_name') ? request_status_name($status) : $status,
            'status_badge'         => function_exists('request_status_badge_class') ? request_status_badge_class($status) : 'badge-neutral',
            'created_at'           => (string)$item['created_at'],
            'beneficiary_name'     => (string)$item['beneficiary_name'],
            'beneficiary_condition'=> (string)($item['beneficiary_condition'] ?? ''),
            'beneficiary_country'  => (string)($item['beneficiary_country'] ?? ''),
            'requester_name'       => (string)$item['requester_name'],
            'requester_email'      => (string)$item['requester_email'],
            'performer_id'         => !empty($item['performer_id']) ? (int)$item['performer_id'] : null,
            'performer_name'       => !empty($item['performer_name']) ? (string)$item['performer_name'] : null,
            'assignment_status'    => !empty($item['assignment_status']) ? (string)$item['assignment_status'] : null,
        ];
    }

    $responsePayload = [
        'metrics'    => $overview['metrics'],
        'items'      => $formattedItems,
        'pagination' => [
            'page'        => (int)$paged['page'],
            'per_page'    => (int)$paged['per_page'],
            'total'       => (int)$paged['total'],
            'total_pages' => (int)$paged['total_pages'],
        ],
        'filters'    => $filters,
    ];

    api_response(true, 'Admin requests retrieved successfully', $responsePayload, [], 200);

} catch (Throwable $e) {
    error_log('API Error in admin/requests.php: ' . $e->getMessage());
    api_response(false, 'Failed to retrieve admin requests', null, [
        'error' => ['An unexpected error occurred while retrieving admin requests.'],
    ], 500);
}
