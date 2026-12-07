<?php
/**
 * INABA (إنابة) — REST API: Admin Assignment Details & Reassignment Action Handler
 * Method: GET  /api/v1/admin/assignment-details.php?id=<id>
 *         POST /api/v1/admin/assignment-details.php
 * Header: Authorization: Bearer <session_id>
 * Enforces strict 'admin' role authentication.
 */

require_once __DIR__ . '/../helpers.php';

$auth = api_require_role('admin');
$adminId = (int)$auth['user']['id'];
$assignmentService = new AdminAssignmentService();
$adminRepo = new AdminAssignmentRepository();

// ==========================================
// 1. GET: Retrieve Full Assignment Details
// ==========================================
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $assignmentId = (int)($_GET['id'] ?? 0);
    if ($assignmentId <= 0) {
        api_response(false, 'Invalid assignment ID', null, ['id' => ['Assignment ID is required.']], 400);
    }

    try {
        $data = $assignmentService->getAssignmentDetails($assignmentId);
        if (!$data || empty($data['assignment'])) {
            api_response(false, 'Assignment not found', null, ['id' => ['The requested assignment does not exist.']], 404);
        }

        $assign = $data['assignment'];
        $history = $data['history'] ?? [];
        $stepProgress = $data['step_progress'] ?? [];

        // Format performer image
        $rawImg = (string)($assign['performer_image'] ?? '');
        $perfAvatar = !empty($rawImg) ? url($rawImg) : null;

        // Fetch eligible performers for potential reassignment
        $eligiblePerformers = $adminRepo->getEligiblePerformersForAssignment((int)$assign['performer_id']);

        $formattedEligible = [];
        foreach ($eligiblePerformers as $ep) {
            $epImg = (string)($ep['profile_image_path'] ?? '');
            $avatar = !empty($epImg) ? url($epImg) : null;
            $formattedEligible[] = [
                'user_id'            => (int)$ep['user_id'],
                'full_name'          => (string)$ep['full_name'],
                'email'              => (string)$ep['email'],
                'phone_number'       => (string)$ep['phone_number'],
                'experience_years'   => (int)($ep['experience_years'] ?? 0),
                'avatar_url'         => $avatar,
                'profile_image_url'  => $avatar,
                'profile_image_path' => $epImg ?: null,
            ];
        }

        $payload = [
            'assignment' => [
                'id'                     => (int)$assign['id'],
                'request_id'             => (int)$assign['request_id'],
                'request_number'         => (string)$assign['request_number'],
                'request_status'         => (string)$assign['request_status'],
                'assignment_status'      => (string)$assign['assignment_status'],
                'approved_execution_date' => (string)($assign['approved_execution_date'] ?? ''),
                'preferred_date'         => (string)($assign['preferred_date'] ?? ''),
                'assigned_at'            => (string)($assign['assigned_at'] ?? ''),
                'accepted_at'            => (string)($assign['responded_at'] ?? $assign['accepted_at'] ?? ''),
                'declined_at'            => (string)($assign['declined_at'] ?? ''),
                'started_at'             => (string)($assign['started_at'] ?? ''),
                'completed_at'           => (string)($assign['completed_at'] ?? ''),
                'performer' => [
                    'id'               => (int)$assign['performer_id'],
                    'full_name'        => (string)$assign['performer_name'],
                    'email'            => (string)$assign['performer_email'],
                    'phone_number'     => (string)$assign['performer_phone'],
                    'experience_years'   => (int)($assign['performer_experience'] ?? 0),
                    'avatar_url'         => $perfAvatar,
                    'profile_image_url'  => $perfAvatar,
                    'profile_image_path' => $rawImg ?: null,
                ],
                'beneficiary' => [
                    'full_name'      => (string)$assign['beneficiary_name'],
                    'condition_type' => (string)$assign['beneficiary_condition'],
                ],
                'requester' => [
                    'full_name'    => (string)$assign['requester_name'],
                    'email'        => (string)$assign['requester_email'],
                    'phone_number' => (string)$assign['requester_phone'],
                ],
            ],
            'step_progress'        => $stepProgress,
            'history'              => $history,
            'eligible_performers'  => $formattedEligible,
            'permitted_actions'    => in_array($assign['assignment_status'], ['assigned', 'accepted', 'in_progress'], true) ? ['reassign'] : [],
        ];

        api_response(true, 'Assignment details retrieved successfully', $payload, [], 200);

    } catch (Throwable $e) {
        error_log('API Error in admin/assignment-details.php (GET): ' . $e->getMessage());
        api_response(false, 'Failed to retrieve assignment details', null, [
            'error' => ['An unexpected server error occurred.'],
        ], 500);
    }
}

// ==========================================
// 2. POST: Execute Authorized Administrative Reassignment
// ==========================================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $input = api_get_json_input();

    $assignmentId = (int)($input['id'] ?? $input['assignment_id'] ?? 0);
    $action = trim((string)($input['action'] ?? ''));
    $newPerformerId = (int)($input['new_performer_id'] ?? 0);
    $reason = trim((string)($input['reason'] ?? $input['notes'] ?? ''));

    if ($assignmentId <= 0) {
        api_response(false, 'Invalid assignment ID', null, ['id' => ['Assignment ID is required.']], 400);
    }

    if ($action !== 'reassign') {
        api_response(false, 'Unsupported action', null, ['action' => ['Only reassign action is authorized.']], 422);
    }

    if ($newPerformerId <= 0) {
        api_response(false, 'New performer required', null, ['new_performer_id' => ['Please select an eligible performer.']], 422);
    }

    if (empty($reason) || mb_strlen($reason) < 3) {
        api_response(false, 'Reason required', null, ['reason' => ['A detailed reason is required for reassignment.']], 422);
    }

    try {
        $result = $assignmentService->reassignAssignment($assignmentId, $newPerformerId, $adminId, $reason);

        if (!empty($result['success'])) {
            api_response(true, 'Assignment reassigned successfully', [
                'old_assignment_id' => $assignmentId,
                'new_assignment_id' => (int)($result['assignment_id'] ?? 0),
            ], [], 200);
        } else {
            $errorCode = $result['error'] ?? 'admin_assign_err_transaction_failed';
            api_response(false, 'Reassignment failed: ' . $errorCode, null, [
                'error' => [$errorCode],
            ], 400);
        }

    } catch (Throwable $e) {
        error_log('API Error in admin/assignment-details.php (POST): ' . $e->getMessage());
        api_response(false, 'Failed to execute reassignment', null, [
            'error' => ['An unexpected server error occurred.'],
        ], 500);
    }
}
