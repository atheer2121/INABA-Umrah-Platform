<?php
/**
 * INABA (إنابة) — REST API: Performer Dashboard Endpoint
 * Method: GET /api/v1/performer/dashboard.php
 * Header: Authorization: Bearer <session_id>
 * Returns actual profile, availability, 5 assignment metrics, next assignment, and recent assignments.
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
    $dashboardService = new PerformerDashboardService();
    $dashboardData = $dashboardService->getDashboardData($performerId);

    $rawProfile = $dashboardData['profile'] ?? [];
    $rawMetrics = $dashboardData['metrics'] ?? [];
    $rawRecent   = $dashboardData['recent_assignments'] ?? [];
    $rawUpcoming = $dashboardData['upcoming_tasks'] ?? [];

    // Format Performer Profile & Qualification
    $avatarUrl = null;
    if (!empty($rawProfile['profile_image_path'])) {
        $avatarUrl = url($rawProfile['profile_image_path']);
    }

    // Determine availability from active workload
    $inProgressCount = (int)($rawMetrics['in_progress']['count'] ?? 0);
    $isBusy = ($inProgressCount > 0);
    $availability = $isBusy ? 'busy' : 'available';

    $profile = [
        'user_id'                       => (int)($rawProfile['user_id'] ?? $performerId),
        'full_name'                     => (string)($rawProfile['full_name'] ?? $auth['user']['full_name'] ?? ''),
        'email'                         => (string)($rawProfile['email'] ?? $auth['user']['email'] ?? ''),
        'phone_number'                  => (string)($rawProfile['phone_number'] ?? $auth['user']['phone_number'] ?? ''),
        'identity_type'                 => (string)($rawProfile['identity_type'] ?? 'national_id'),
        'identity_number'               => (string)($rawProfile['identity_number'] ?? ''),
        'identity_issuing_country_code' => (string)($rawProfile['identity_issuing_country_code'] ?? 'SAU'),
        'account_status'                => (string)($rawProfile['account_status'] ?? 'active'),
        'application_status'            => (string)($rawProfile['application_status'] ?? 'approved'),
        'experience_years'              => (int)($rawProfile['experience_years'] ?? 0),
        'emergency_phone'               => !empty($rawProfile['emergency_phone']) ? (string)$rawProfile['emergency_phone'] : null,
        'profile_image_path'            => !empty($rawProfile['profile_image_path']) ? (string)$rawProfile['profile_image_path'] : null,
        'avatar_url'                    => $avatarUrl,
        'availability'                  => $availability,
    ];

    // Format 5 Metrics DTO
    $metrics = [
        'total'       => (int)($rawMetrics['total']['count'] ?? 0),
        'assigned'    => (int)($rawMetrics['assigned']['count'] ?? 0),
        'accepted'    => (int)($rawMetrics['accepted']['count'] ?? 0),
        'in_progress' => $inProgressCount,
        'completed'   => (int)($rawMetrics['completed']['count'] ?? 0),
    ];

    $assignmentService = new PerformerAssignmentService();

    // Format Recent Assignments DTO
    $recentAssignments = [];
    foreach ($rawRecent as $ra) {
        $status = (string)($ra['assignment_status'] ?? 'assigned');
        $gate = $assignmentService->evaluateExecutionGate($ra);
        $isUnlocked = !empty($gate['allowed']);
        $approvedDate = $gate['approved_date'] ?? (!empty($ra['approved_execution_date']) ? (string)$ra['approved_execution_date'] : null);

        $recentAssignments[] = [
            'assignment_id'            => (int)$ra['assignment_id'],
            'request_id'               => (int)$ra['request_id'],
            'request_number'           => (string)$ra['request_number'],
            'assignment_status'        => $status,
            'approved_execution_date'  => $approvedDate,
            'preferred_date'           => !empty($ra['preferred_date']) ? (string)$ra['preferred_date'] : null,
            'is_execution_unlocked'    => $isUnlocked,
            'execution_waiting_reason' => (string)($gate['reason'] ?? ''),
            'days_remaining'           => $gate['days_remaining'] ?? null,
            'beneficiary_name'         => (string)($ra['beneficiary_name'] ?? '—'),
            'beneficiary_condition'    => !empty($ra['beneficiary_condition']) ? (string)$ra['beneficiary_condition'] : null,
            'requester_name'           => (string)($ra['requester_name'] ?? '—'),
            'assigned_at'              => !empty($ra['assigned_at']) ? (string)$ra['assigned_at'] : null,
            'responded_at'             => !empty($ra['responded_at']) ? (string)$ra['responded_at'] : null,
            'completed_at'             => !empty($ra['completed_at']) ? (string)$ra['completed_at'] : null,
            'proxy_reason'             => !empty($ra['proxy_reason']) ? (string)$ra['proxy_reason'] : null,
            'special_supplications'    => !empty($ra['special_supplications']) ? (string)$ra['special_supplications'] : null,
            'permitted_actions'        => [
                'can_accept'          => ($status === 'assigned'),
                'can_decline'         => ($status === 'assigned'),
                'can_start_execution' => ($status === 'accepted' && $isUnlocked),
                'can_execute_steps'   => ($status === 'in_progress'),
            ],
        ];
    }

    // Determine Next Actionable Assignment
    // Priority: 1. in_progress, 2. accepted, 3. assigned (latest)
    $nextAssignment = null;
    foreach ($recentAssignments as $candidate) {
        if ($candidate['assignment_status'] === 'in_progress') {
            $nextAssignment = $candidate;
            break;
        }
    }
    if ($nextAssignment === null) {
        foreach ($recentAssignments as $candidate) {
            if ($candidate['assignment_status'] === 'accepted') {
                $nextAssignment = $candidate;
                break;
            }
        }
    }
    if ($nextAssignment === null) {
        foreach ($recentAssignments as $candidate) {
            if ($candidate['assignment_status'] === 'assigned') {
                $nextAssignment = $candidate;
                break;
            }
        }
    }

    api_response(true, 'Performer dashboard data retrieved successfully', [
        'profile'            => $profile,
        'metrics'            => $metrics,
        'next_assignment'    => $nextAssignment,
        'recent_assignments' => $recentAssignments,
        'upcoming_tasks'     => $rawUpcoming,
    ], [], 200);

} catch (Throwable $e) {
    error_log('API Error in performer/dashboard.php: ' . $e->getMessage());
    api_response(false, 'Failed to retrieve performer dashboard data', null, [
        'error' => ['An unexpected error occurred while fetching dashboard data.'],
    ], 500);
}
