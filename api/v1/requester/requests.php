<?php
/**
 * INABA (إنابة) — REST API: Requester Requests List Endpoint
 * Method: GET /api/v1/requester/requests.php
 * Header: Authorization: Bearer <session_id>
 * Supports pagination, status filtering, search, and sorting strictly for authenticated requester.
 */

require_once __DIR__ . '/../helpers.php';

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    api_response(false, 'Method Not Allowed', null, ['method' => ['Only GET is allowed.']], 405);
}

$auth = api_require_role('requester');
$requesterId = (int)$auth['user']['id'];

try {
    $requesterService = new RequesterService();

    // Query parameters
    $page = max(1, (int)($_GET['page'] ?? 1));
    $perPage = max(1, min(50, (int)($_GET['per_page'] ?? 20)));

    $status = isset($_GET['status']) && $_GET['status'] !== '' ? trim((string)$_GET['status']) : null;
    $allowedStatuses = [
        'active',
        'needs_attention',
        'closed',
        'new',
        'under_review',
        'approved',
        'performer_assigned',
        'in_progress',
        'documentation_review',
        'completed',
        'needs_update',
        'rejected',
        'cancelled',
    ];
    if ($status !== null && !in_array($status, $allowedStatuses, true)) {
        $status = null;
    }

    $q = isset($_GET['q']) ? trim((string)$_GET['q']) : '';
    $sort = (isset($_GET['sort']) && $_GET['sort'] === 'oldest') ? 'oldest' : 'newest';

    $filters = [
        'status' => $status,
        'q'      => $q,
        'sort'   => $sort,
    ];

    $paginated = $requesterService->getMyRequestsPaginated($requesterId, $filters, $page, $perPage);

    // Sanitize items DTO ensuring exact canonical fields
    $items = [];
    foreach ($paginated['items'] as $item) {
        $items[] = [
            'id'                          => (int)$item['id'],
            'request_number'              => (string)$item['request_number'],
            'beneficiary_id'              => (int)$item['beneficiary_id'],
            'beneficiary_name'            => (string)($item['beneficiary_name'] ?? ''),
            'beneficiary_condition'       => (string)($item['beneficiary_condition'] ?? ''),
            'beneficiary_country'         => (string)($item['beneficiary_country'] ?? ''),
            'beneficiary_city'            => !empty($item['beneficiary_city']) ? (string)$item['beneficiary_city'] : null,
            'relationship_to_beneficiary' => (string)($item['relationship_to_beneficiary'] ?? ''),
            'preferred_period'            => (string)($item['preferred_period'] ?? 'asap'),
            'current_status'              => (string)($item['current_status'] ?? 'new'),
            'created_at'                  => (string)($item['created_at'] ?? ''),
            'updated_at'                  => (string)($item['updated_at'] ?? ''),
        ];
    }

    api_response(true, 'Requests retrieved successfully', [
        'items'      => $items,
        'pagination' => $paginated['pagination'],
    ], [], 200);

} catch (Throwable $e) {
    error_log('API Error in requester/requests.php: ' . $e->getMessage());
    api_response(false, __('req_err_action_failed', 'حدث خطأ أثناء تحميل الطلبات.'), null, [
        'error' => [__('req_err_action_failed', 'تعذر استرجاع الطلبات حالياً.')],
    ], 500);
}
