<?php
/**
 * INABA (إنابة) — REST API: Performer Ritual Step Action Endpoint
 * Method: POST /api/v1/performer/step-action.php
 * Header: Authorization: Bearer <session_id>
 * Payload:
 * {
 *   "assignment_id": int,
 *   "step_id": int,
 *   "action": "start_step" | "complete_step" | "submit_for_review",
 *   "notes": ?string
 * }
 * Strictly enforces ritual sequence, stage lifecycle, double-submission protection, and server authority.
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
$stepId       = max(0, (int)($input['step_id'] ?? 0));
$action       = trim((string)($input['action'] ?? ''));
$notes        = isset($input['notes']) ? trim((string)$input['notes']) : null;

if ($assignmentId <= 0) {
    api_response(false, __('perf_err_invalid_action', 'معرف التكليف غير صالح.'), null, [
        'assignment_id' => ['Valid assignment_id is required.'],
    ], 400);
}

$allowedActions = ['start_step', 'complete_step', 'submit_for_review'];
if (!in_array($action, $allowedActions, true)) {
    api_response(false, __('perf_err_invalid_action', 'الإجراء المطلوب غير صالح.'), null, [
        'action' => ['Valid action must be one of: ' . implode(', ', $allowedActions)],
    ], 400);
}

if ($action !== 'submit_for_review' && $stepId <= 0) {
    api_response(false, __('perf_err_step_not_found', 'معرف المرحلة غير صالح.'), null, [
        'step_id' => ['Valid step_id is required for this action.'],
    ], 400);
}

try {
    $assignmentService = new PerformerAssignmentService();

    if ($action === 'start_step') {
        $result = $assignmentService->startStep($assignmentId, $performerId, $stepId);
        $successMsg = __('perf_msg_start_step_success', 'تم بدء مرحلة النسك بنجاح.');
    } elseif ($action === 'complete_step') {
        $result = $assignmentService->completeStep($assignmentId, $performerId, $stepId, $notes);
        $successMsg = __('perf_msg_complete_step_success', 'تم إتمام مرحلة النسك بنجاح وتفعيل المرحلة التالية تلقائياً.');
    } else { // submit_for_review
        $result = $assignmentService->submitExecutionForReview($assignmentId, $performerId);
        $successMsg = __('perf_msg_submit_review_success', 'تم إرسال توثيق المناسك للمراجعة والاعتماد الإداري بنجاح.');
    }

    if ($result['success']) {
        // Retrieve authoritative fresh progress data
        $details = $assignmentService->getAssignmentDetails($assignmentId, $performerId);
        $rawAsg = $details['assignment'] ?? [];
        $rawSteps = $details['step_progress'] ?? [];
        $status = (string)($rawAsg['assignment_status'] ?? 'in_progress');

        // Check if all steps are completed
        $allCompleted = true;
        foreach ($rawSteps as $sp) {
            if (($sp['step_status'] ?? '') !== 'completed') {
                $allCompleted = false;
                break;
            }
        }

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
                'can_accept'             => false,
                'can_decline'            => false,
                'can_start_execution'    => false,
                'can_execute_steps'      => ($status === 'in_progress'),
                'can_submit_for_review'  => ($status === 'in_progress' && $allCompleted),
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

        api_response(true, $successMsg, [
            'assignment'    => $assignment,
            'step_progress' => $stepProgress,
        ], [], 200);

    } else {
        $errorCode = $result['error'] ?? 'perf_err_action_failed';
        $errorMessage = __($errorCode, 'تعذر تنفيذ إجراء المرحلة. يرجى التحقق من الترتيب والاشتراطات.');
        $httpCode = 422;
        if (in_array($errorCode, ['perf_err_execution_date_not_reached', 'perf_err_awaiting_admin_date_confirmation'], true)) {
            $httpCode = 403;
            if (!empty($result['approved_date'])) {
                $errorMessage = strtr(__('perf_err_execution_date_not_reached'), [':date' => $result['approved_date']]);
            }
        }
        api_response(false, $errorMessage, [
            'error_code'    => $errorCode,
            'approved_date' => $result['approved_date'] ?? null,
        ], [
            'action' => [$errorMessage],
        ], $httpCode);
    }

} catch (Throwable $e) {
    error_log('API Error in performer/step-action.php: ' . $e->getMessage());
    api_response(false, 'Failed to process ritual step action', null, [
        'error' => ['An unexpected error occurred while processing the step action.'],
    ], 500);
}
