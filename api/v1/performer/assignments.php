<?php
/**
 * INABA (إنابة) — REST API: Performer Assignments Listing Endpoint
 * Method: GET /api/v1/performer/assignments.php
 * Header: Authorization: Bearer <session_id>
 * Supports pagination, status filtering, search, and sorting strictly for authenticated approved performer.
 */

require_once __DIR__ . '/../helpers.php';

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    api_response(false, 'Method Not Allowed', null, ['method' => ['Only GET is allowed.']], 405);
}

// Enforce mandatory Bearer token authentication and performer role
$auth = api_require_role('performer');
$performerId = (int)$auth['user']['id'];

// Enforce approved performer profile verification
if (!RequirePerformer::isApprovedPerformer($performerId)) {
    api_response(false, __('perf_err_not_approved', 'عذراً، ملف مؤدي العمرة الخاص بك غير معتمد أو قيد المراجعة.'), null, [
        'performer' => [__('perf_err_not_approved')],
    ], 403);
}

try {
    $assignmentService = new PerformerAssignmentService();
    $dashboardRepo = new PerformerDashboardRepository();

    // Query parameters
    $page = max(1, (int)($_GET['page'] ?? 1));
    $perPage = max(1, min(50, (int)($_GET['per_page'] ?? 15)));

    // Status filter alias support ('status' or 'assignment_status')
    $statusParam = trim((string)($_GET['status'] ?? $_GET['assignment_status'] ?? ''));
    if ($statusParam === 'all') {
        $statusParam = '';
    }

    $q = trim((string)($_GET['q'] ?? ''));
    $sort = (isset($_GET['sort']) && $_GET['sort'] === 'oldest') ? 'oldest' : 'newest';

    $rawFilters = [
        'assignment_status' => $statusParam,
        'q'                 => $q,
        'sort'              => $sort,
        'page'              => $page,
        'per_page'          => $perPage,
    ];

    $result = $assignmentService->getAssignmentsList($performerId, $rawFilters);
    $pagination = $result['pagination'];

    // Map items DTO with explicit canonical fields and permitted actions
    $items = [];
    foreach ($pagination['items'] as $item) {
        $status = (string)($item['assignment_status'] ?? 'assigned');
        $gate = $assignmentService->evaluateExecutionGate($item);
        $isUnlocked = !empty($gate['allowed']);
        $approvedDate = $gate['approved_date'] ?? (!empty($item['approved_execution_date']) ? (string)$item['approved_execution_date'] : null);

        $items[] = [
            'assignment_id'            => (int)$item['assignment_id'],
            'request_id'               => (int)$item['request_id'],
            'request_number'           => (string)$item['request_number'],
            'request_status'           => (string)($item['request_status'] ?? ''),
            'assignment_status'        => $status,
            'approved_execution_date'  => $approvedDate,
            'preferred_date'           => !empty($item['preferred_date']) ? (string)$item['preferred_date'] : null,
            'is_execution_unlocked'    => $isUnlocked,
            'execution_waiting_reason' => (string)($gate['reason'] ?? ''),
            'beneficiary_name'         => (string)($item['beneficiary_name'] ?? '—'),
            'beneficiary_condition'    => !empty($item['beneficiary_condition']) ? (string)$item['beneficiary_condition'] : null,
            'assigned_at'              => !empty($item['assigned_at']) ? (string)$item['assigned_at'] : null,
            'responded_at'             => !empty($item['responded_at']) ? (string)$item['responded_at'] : null,
            'completed_at'             => !empty($item['completed_at']) ? (string)$item['completed_at'] : null,
            'permitted_actions'        => [
                'can_accept'          => ($status === 'assigned'),
                'can_decline'         => ($status === 'assigned'),
                'can_start_execution' => ($status === 'accepted' && $isUnlocked),
                'can_execute_steps'   => ($status === 'in_progress' && $isUnlocked),
            ],
        ];
    }

    // Provide real status breakdown counts for interactive filter badges
    $rawMetrics = $dashboardRepo->getAssignmentMetrics($performerId);
    $countsByStatus = [
        'all'         => (int)($rawMetrics['total'] ?? 0),
        'assigned'    => (int)($rawMetrics['assigned'] ?? 0),
        'accepted'    => (int)($rawMetrics['accepted'] ?? 0),
        'in_progress' => (int)($rawMetrics['in_progress'] ?? 0),
        'completed'   => (int)($rawMetrics['completed'] ?? 0),
    ];

    api_response(true, 'Assignments retrieved successfully', [
        'items'            => $items,
        'pagination'       => [
            'total'       => (int)$pagination['total'],
            'page'        => (int)$pagination['page'],
            'per_page'    => (int)$pagination['per_page'],
            'total_pages' => (int)$pagination['total_pages'],
            'has_more'    => ((int)$pagination['page'] < (int)$pagination['total_pages']),
        ],
        'counts_by_status' => $countsByStatus,
        'filters'          => [
            'status' => $statusParam,
            'q'      => $q,
            'sort'   => $sort,
        ],
    ], [], 200);

} catch (Throwable $e) {
    error_log('API Error in performer/assignments.php: ' . $e->getMessage());
    api_response(false, 'Failed to retrieve assignments', null, [
        'error' => ['An unexpected error occurred while fetching assignments.'],
    ], 500);
}
