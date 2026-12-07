<?php
/**
 * INABA (إنابة) — REST API: Performer Decline Assignment Endpoint
 * Method: POST /api/v1/performer/decline-assignment.php
 * Header: Authorization: Bearer <session_id>
 * Payload: { "assignment_id": int, "reason": ?string }
 * Executes atomic assignment decline workflow, reverts request status, and appends audit trail.
 */

require_once __DIR__ . '/../helpers.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    api_response(false, 'Method Not Allowed', null, ['method' => ['Only POST is allowed.']], 405);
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

$input = api_get_json_input();
$assignmentId = max(0, (int)($input['assignment_id'] ?? $input['id'] ?? 0));
$reason = trim((string)($input['reason'] ?? ''));

if ($assignmentId <= 0) {
    api_response(false, __('perf_err_invalid_action', 'معرف التكليف غير صالح.'), null, [
        'assignment_id' => ['Valid assignment_id is required.'],
    ], 400);
}

try {
    $assignmentService = new PerformerAssignmentService();
    $result = $assignmentService->declineAssignment($assignmentId, $performerId);

    if ($result['success']) {
        api_response(true, __('perf_msg_decline_success', 'تم تسجيل الاعتذار عن التكليف وإعادته للائحة المشرف لإعادة الإسناد.'), [
            'assignment_id'     => $assignmentId,
            'assignment_status' => 'declined',
        ], [], 200);
    } else {
        $errorCode = $result['error'] ?? 'perf_err_action_failed';
        $errorMessage = __($errorCode, 'تعذر الاعتذار عن التكليف. يرجى التحقق من حالة التكليف.');
        api_response(false, $errorMessage, null, [
            'assignment' => [$errorMessage],
        ], 422);
    }

} catch (Throwable $e) {
    error_log('API Error in performer/decline-assignment.php: ' . $e->getMessage());
    api_response(false, 'Failed to decline assignment', null, [
        'error' => ['An unexpected error occurred while declining assignment.'],
    ], 500);
}
