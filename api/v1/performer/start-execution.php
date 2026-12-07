<?php
/**
 * INABA (إنابة) — REST API: Performer Start Execution Endpoint
 * Method: POST /api/v1/performer/start-execution.php
 * Header: Authorization: Bearer <session_id>
 * Payload: { "assignment_id": int }
 * Transitions an accepted assignment to in_progress and safely initializes canonical ritual steps.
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

if ($assignmentId <= 0) {
    api_response(false, __('perf_err_invalid_action', 'معرف التكليف غير صالح.'), null, [
        'assignment_id' => ['Valid assignment_id is required.'],
    ], 400);
}

try {
    $assignmentService = new PerformerAssignmentService();
    $result = $assignmentService->startExecution($assignmentId, $performerId);

    if ($result['success']) {
        // Retrieve fresh assignment details and step progress
        $details = $assignmentService->getAssignmentDetails($assignmentId, $performerId);
        $rawAsg = $details['assignment'] ?? [];
        $rawSteps = $details['step_progress'] ?? [];
        $status = (string)($rawAsg['assignment_status'] ?? 'in_progress');

        $assignment = [
            'assignment_id'               => (int)($rawAsg['assignment_id'] ?? $assignmentId),
            'request_id'                  => (int)($rawAsg['request_id'] ?? 0),
            'request_number'              => (string)($rawAsg['request_number'] ?? ''),
            'request_status'              => (string)($rawAsg['request_status'] ?? ''),
            'assignment_status'           => $status,
            'assigned_at'                 => !empty($rawAsg['assigned_at']) ? (string)$rawAsg['assigned_at'] : null,
            'responded_at'                => !empty($rawAsg['responded_at']) ? (string)$rawAsg['responded_at'] : null,
            'completed_at'                => !empty($rawAsg['completed_at']) ? (string)$rawAsg['completed_at'] : null,
            'preferred_period'            => !empty($rawAsg['preferred_period']) ? (string)$rawAsg['preferred_period'] : 'asap',
            'proxy_reason'                => !empty($rawAsg['proxy_reason']) ? (string)$rawAsg['proxy_reason'] : null,
            'special_supplications'       => !empty($rawAsg['special_supplications']) ? (string)$rawAsg['special_supplications'] : null,
            'relationship_to_beneficiary' => !empty($rawAsg['relationship_to_beneficiary']) ? (string)$rawAsg['relationship_to_beneficiary'] : null,
            'beneficiary_name'            => (string)($rawAsg['beneficiary_name'] ?? '—'),
            'beneficiary_condition'       => !empty($rawAsg['beneficiary_condition']) ? (string)$rawAsg['beneficiary_condition'] : null,
            'beneficiary_country'         => !empty($rawAsg['beneficiary_country']) ? (string)$rawAsg['beneficiary_country'] : null,
            'beneficiary_city'            => !empty($rawAsg['beneficiary_city']) ? (string)$rawAsg['beneficiary_city'] : null,
            'requester_name'              => (string)($rawAsg['requester_name'] ?? '—'),
            'requester_phone'             => !empty($rawAsg['requester_phone']) ? (string)$rawAsg['requester_phone'] : null,
            'permitted_actions'           => [
                'can_accept'          => false,
                'can_decline'         => false,
                'can_start_execution' => false,
                'can_execute_steps'   => true,
            ],
        ];

        $stepProgress = [];
        foreach ($rawSteps as $step) {
            $stepProgress[] = [
                'step_id'                => (int)($step['step_id'] ?? 0),
                'step_order'             => (int)($step['step_order'] ?? 0),
                'step_name_ar'           => (string)($step['step_name_ar'] ?? ''),
                'step_name_en'           => (string)($step['step_name_en'] ?? ''),
                'step_description'       => (string)($step['step_description'] ?? ''),
                'step_status'            => (string)($step['step_status'] ?? 'pending'),
                'started_at'             => !empty($step['started_at']) ? (string)$step['started_at'] : null,
                'completed_at'           => !empty($step['completed_at']) ? (string)$step['completed_at'] : null,
                'performer_notes'        => !empty($step['performer_notes']) ? (string)$step['performer_notes'] : null,
                'supervisor_verified_at' => !empty($step['supervisor_verified_at']) ? (string)$step['supervisor_verified_at'] : null,
                'evidences_count'        => isset($step['evidences']) && is_array($step['evidences']) ? count($step['evidences']) : 0,
            ];
        }

        api_response(true, __('perf_msg_start_execution_success', 'تم بدء تنفيذ مناسك العمرة بنجاح وتجهيز مراحل النسك.'), [
            'assignment'    => $assignment,
            'step_progress' => $stepProgress,
        ], [], 200);

    } else {
        $errorCode = $result['error'] ?? 'perf_err_action_failed';
        $errorMessage = __($errorCode, 'تعذر بدء تنفيذ التكليف. يرجى التحقق من حالة التكليف.');
        $httpCode = 422;
        if (in_array($errorCode, ['perf_err_execution_date_not_reached', 'perf_err_awaiting_admin_date_confirmation'], true)) {
            $httpCode = 403;
            if (!empty($result['approved_date'])) {
                $errorMessage = strtr(__('perf_err_execution_date_not_reached'), [':date' => $result['approved_date']]);
            }
        }
        api_response(false, $errorMessage, [
            'error_code'     => $errorCode,
            'approved_date'  => $result['approved_date'] ?? null,
            'days_remaining' => $result['days_remaining'] ?? null,
        ], [
            'assignment' => [$errorMessage],
        ], $httpCode);
    }

} catch (Throwable $e) {
    error_log('API Error in performer/start-execution.php: ' . $e->getMessage());
    api_response(false, 'Failed to start execution', null, [
        'error' => ['An unexpected error occurred while starting execution.'],
    ], 500);
}
