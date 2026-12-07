<?php
/**
 * INABA (إنابة) — REST API: Requester Dashboard Endpoint
 * Method: GET /api/v1/requester/dashboard.php
 * Header: Authorization: Bearer <session_id>
 * Returns data-minimized metrics and up to 5 recent requests for the authenticated requester.
 */

require_once __DIR__ . '/../helpers.php';

// Disallow all methods other than GET
if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    api_response(false, 'Method Not Allowed', null, ['method' => ['Only GET is allowed.']], 405);
}

// Enforce mandatory Bearer token authentication and requester role
$auth = api_require_role('requester');
$requesterId = (int)$auth['user']['id'];

try {
    $requesterService = new RequesterService();
    $dashboardData = $requesterService->getDashboardData($requesterId);

    $rawCounts = $dashboardData['counts'] ?? [];
    $rawRecent = $dashboardData['recent_requests'] ?? [];

    // Data Minimization: counts DTO
    $counts = [
        'total'        => (int)($rawCounts['total'] ?? 0),
        'active'       => (int)($rawCounts['active'] ?? 0),
        'completed'    => (int)($rawCounts['completed'] ?? 0),
        'needs_update' => (int)($rawCounts['needs_update'] ?? 0),
    ];

    // Data Minimization: recent requests DTO (maximum 5 items, no foreign keys or private profile data)
    $recentRequests = [];
    $count = 0;
    foreach ($rawRecent as $req) {
        if ($count >= 5) {
            break;
        }
        $recentRequests[] = [
            'id'                          => (int)$req['id'],
            'request_number'              => (string)$req['request_number'],
            'beneficiary_name'            => (string)($req['beneficiary_name'] ?? ''),
            'beneficiary_condition'       => (string)($req['beneficiary_condition'] ?? ''),
            'relationship_to_beneficiary' => (string)($req['relationship_to_beneficiary'] ?? ''),
            'preferred_period'            => (string)($req['preferred_period'] ?? 'asap'),
            'current_status'              => (string)($req['current_status'] ?? 'new'),
            'created_at'                  => (string)($req['created_at'] ?? ''),
        ];
        $count++;
    }

    api_response(true, 'Dashboard data retrieved successfully', [
        'counts'          => $counts,
        'recent_requests' => $recentRequests,
    ], [], 200);

} catch (Throwable $e) {
    // Never expose internal exception, SQL, or stack details to the API response
    $genericMsg = __('req_err_action_failed', 'حدث خطأ أثناء معالجة الطلب. يرجى المحاولة لاحقاً.');

    api_response(false, $genericMsg, null, [], 500);
}
