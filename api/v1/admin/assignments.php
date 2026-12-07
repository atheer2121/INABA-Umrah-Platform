<?php
/**
 * INABA (إنابة) — REST API: Admin Field Assignments Listing, Eligible Performers & Creation Handler
 * Methods: GET  /api/v1/admin/assignments.php
 *          POST /api/v1/admin/assignments.php
 * Header: Authorization: Bearer <session_id>
 * Enforces strict 'admin' role authentication.
 */

require_once __DIR__ . '/../helpers.php';

$auth = api_require_auth();
$roles = $auth['roles'] ?? [];
if (!in_array('admin', $roles, true) && !in_array('supervisor', $roles, true)) {
    api_response(false, __('auth_access_denied_role'), null, ['auth' => [__('auth_access_denied_role')]], 403);
}
$adminId = (int)$auth['user']['id'];
$assignmentService = new AdminAssignmentService();
$assignmentRepo = new AdminAssignmentRepository();

// ==========================================
// 1. GET: Retrieve Assignments List or Eligible Performers
// ==========================================
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    // Sub-action: list eligible performers for assigning requests
    if (($_GET['action'] ?? '') === 'eligible_performers') {
        try {
            $eligiblePerformers = $assignmentRepo->getEligiblePerformers();
            $formattedEligible = [];
            foreach ($eligiblePerformers as $ep) {
                $rawImg = (string)($ep['profile_image_path'] ?? '');
                $avatar = !empty($rawImg) ? url($rawImg) : null;
                $formattedEligible[] = [
                    'id'                       => (int)$ep['id'],
                    'full_name'                => (string)$ep['full_name'],
                    'email'                    => (string)$ep['email'],
                    'phone_number'             => (string)($ep['phone_number'] ?? ''),
                    'experience_years'         => (int)($ep['experience_years'] ?? 0),
                    'active_assignments_count' => (int)($ep['active_assignments_count'] ?? 0),
                    'avatar_url'               => $avatar,
                    'profile_image_url'        => $avatar,
                    'profile_image_path'       => $rawImg ?: null,
                ];
            }
            api_response(true, 'Eligible performers retrieved successfully', ['items' => $formattedEligible], [], 200);
        } catch (Throwable $e) {
            error_log('API Error in admin/assignments.php (eligible_performers): ' . $e->getMessage());
            api_response(false, 'Failed to retrieve eligible performers', null, ['error' => [$e->getMessage()]], 500);
        }
    }

    try {
        // Sanitize query parameters
        $filters = [
            'q'          => trim((string)($_GET['q'] ?? '')),
            'request_id' => trim((string)($_GET['request_id'] ?? '')),
            'performer'  => trim((string)($_GET['performer'] ?? '')),
            'status'     => trim((string)($_GET['status'] ?? '')),
            'date'       => trim((string)($_GET['date'] ?? '')),
            'sort'       => trim((string)($_GET['sort'] ?? 'newest')),
        ];

        $page = max(1, (int)($_GET['page'] ?? 1));
        $perPage = max(1, min(50, (int)($_GET['per_page'] ?? 15)));

        $overview = $assignmentService->getAssignmentsOverview($filters, $page, $perPage);
        $metrics = $overview['metrics'];
        $paged = $overview['pagination'];
        $rawItems = $paged['items'];

        $formattedItems = [];
        foreach ($rawItems as $item) {
            $perfImg = (string)($item['performer_image'] ?? $item['performer_image_path'] ?? '');
            $perfAvatar = !empty($perfImg) ? url($perfImg) : null;

            $assignStatus = (string)($item['assignment_status'] ?? 'assigned');

            // Permitted actions for General Admin
            $permittedActions = [];
            if (in_array($assignStatus, ['assigned', 'accepted', 'in_progress'], true)) {
                $permittedActions[] = 'reassign';
            }

            $formattedItems[] = [
                'id'                      => (int)$item['id'],
                'assignment_id'           => (int)$item['id'],
                'request_id'              => (int)$item['request_id'],
                'request_number'          => (string)($item['request_number'] ?? ''),
                'request_status'          => (string)($item['request_current_status'] ?? $item['request_status'] ?? ''),
                'performer_id'            => (int)$item['performer_id'],
                'performer_name'          => (string)($item['performer_name'] ?? ''),
                'performer_email'         => (string)($item['performer_email'] ?? ''),
                'performer_phone'         => (string)($item['performer_phone'] ?? ''),
                'performer_avatar'        => $perfAvatar,
                'performer_image_url'     => $perfAvatar,
                'performer_image_path'    => $perfImg ?: null,
                'beneficiary_name'        => (string)($item['beneficiary_name'] ?? ''),
                'beneficiary_condition'   => (string)($item['beneficiary_condition'] ?? ''),
                'requester_name'          => (string)($item['requester_name'] ?? ''),
                'requester_email'         => (string)($item['requester_email'] ?? ''),
                'assignment_status'       => $assignStatus,
                'approved_execution_date' => (string)($item['approved_execution_date'] ?? ''),
                'preferred_date'          => (string)($item['preferred_date'] ?? ''),
                'assigned_at'             => (string)($item['assigned_at'] ?? ''),
                'accepted_at'             => (string)($item['responded_at'] ?? $item['accepted_at'] ?? ''),
                'declined_at'             => (string)($item['declined_at'] ?? ''),
                'started_at'              => (string)($item['started_at'] ?? ''),
                'completed_at'            => (string)($item['completed_at'] ?? ''),
                'permitted_actions'       => $permittedActions,
            ];
        }

        $responsePayload = [
            'items' => $formattedItems,
            'metrics' => [
                'total'        => (int)($metrics['total'] ?? 0),
                'assigned'     => (int)($metrics['assigned'] ?? 0),
                'accepted'     => (int)($metrics['accepted'] ?? 0),
                'in_progress'  => (int)($metrics['in_progress'] ?? 0),
                'completed'    => (int)($metrics['completed'] ?? 0),
                'declined'     => (int)($metrics['declined'] ?? 0),
                'cancelled'    => (int)($metrics['cancelled'] ?? 0),
                'reassigned'   => (int)($metrics['reassigned'] ?? 0),
                'active_total' => (int)($metrics['active_total'] ?? 0),
            ],
            'pagination' => [
                'page'        => (int)$paged['page'],
                'per_page'    => (int)$paged['per_page'],
                'total'       => (int)$paged['total'],
                'total_pages' => (int)$paged['total_pages'],
            ],
            'filters' => $filters,
        ];

        api_response(true, 'Assignments retrieved successfully', $responsePayload, [], 200);

    } catch (Throwable $e) {
        error_log('API Error in admin/assignments.php: ' . $e->getMessage());
        api_response(false, 'Failed to retrieve assignments', null, [
            'error' => ['An unexpected server error occurred.'],
        ], 500);
    }
}

// ==========================================
// 2. POST: Create Authorized Field Assignment
// ==========================================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $input = api_get_json_input();

    $requestId = (int)($input['request_id'] ?? $input['id'] ?? 0);
    $performerId = (int)($input['performer_id'] ?? 0);
    $approvedDate = !empty($input['approved_execution_date']) ? trim((string)$input['approved_execution_date']) : null;
    $notes = !empty($input['notes']) ? trim((string)$input['notes']) : null;

    if ($requestId <= 0) {
        api_response(false, 'Invalid request ID', null, ['request_id' => ['Request ID is required.']], 400);
    }

    if ($performerId <= 0) {
        api_response(false, 'Performer required', null, ['performer_id' => ['Please select an eligible performer.']], 422);
    }

    if (!empty($approvedDate)) {
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $approvedDate)) {
            api_response(false, 'Invalid execution date', null, ['approved_execution_date' => ['Format must be YYYY-MM-DD.']], 422);
        }
        [$y, $m, $d] = explode('-', $approvedDate);
        if (!checkdate((int)$m, (int)$d, (int)$y)) {
            api_response(false, 'Invalid calendar date', null, ['approved_execution_date' => ['Date does not exist on the calendar.']], 422);
        }
    }

    try {
        $result = $assignmentService->createAssignment($requestId, $performerId, $adminId, $notes, $approvedDate);

        if (!empty($result['success'])) {
            api_response(true, 'Assignment created successfully', [
                'assignment_id'           => (int)($result['assignment_id'] ?? 0),
                'request_id'              => $requestId,
                'performer_id'            => $performerId,
                'approved_execution_date' => $approvedDate,
            ], [], 201);
        } else {
            $errorCode = $result['error'] ?? 'admin_assign_err_creation_failed';
            $errMsg = function_exists('__') ? __($errorCode, $errorCode) : $errorCode;
            api_response(false, $errMsg, null, ['error' => [$errorCode]], 422);
        }
    } catch (Throwable $e) {
        error_log('API Error in admin/assignments.php (POST): ' . $e->getMessage());
        api_response(false, 'Failed to create assignment', null, [
            'error' => ['An unexpected server error occurred.'],
        ], 500);
    }
}

api_response(false, 'Method Not Allowed', null, ['method' => ['Only GET and POST are allowed.']], 405);
