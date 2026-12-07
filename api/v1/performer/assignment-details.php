<?php
/**
 * INABA (إنابة) — REST API: Performer Assignment Details Endpoint
 * Method: GET /api/v1/performer/assignment-details.php?id=<id>
 * Header: Authorization: Bearer <session_id>
 * Returns complete authorized assignment context, beneficiary details, permitted actions, and ritual progress.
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

$assignmentId = max(0, (int)($_GET['id'] ?? $_GET['assignment_id'] ?? 0));
$requestId = max(0, (int)($_GET['request_id'] ?? 0));

$assignmentService = new PerformerAssignmentService();

if ($assignmentId <= 0 && $requestId > 0) {
    $resolvedId = $assignmentService->resolveAssignmentIdByRequestId($requestId, $performerId);
    if ($resolvedId !== null && $resolvedId > 0) {
        $assignmentId = $resolvedId;
    }
}

if ($assignmentId <= 0) {
    if ($requestId > 0) {
        api_response(false, __('perf_err_assignment_not_found', 'لم يتم العثور على تكليف نشط أو متاح مرتبط بهذا الطلب يتبع لحسابك.'), null, [
            'request_id' => ['No authorized assignment found for this request under your performer account.'],
        ], 404);
    }
    api_response(false, __('perf_err_invalid_action', 'معرف التكليف غير صالح.'), null, [
        'id' => ['Invalid assignment ID provided.'],
    ], 400);
}

try {
    $details = $assignmentService->getAssignmentDetails($assignmentId, $performerId);

    if (!$details || empty($details['assignment'])) {
        api_response(false, __('perf_err_not_owned', 'هذا التكليف غير موجود أو لا يتبع لحسابك.'), null, [
            'assignment' => ['Assignment not found or unauthorized.'],
        ], 404);
    }

    $rawAsg = $details['assignment'];
    $rawSteps = $details['step_progress'] ?? [];
    $gate = $details['execution_gate'] ?? [];
    $isUnlocked = !empty($gate['allowed']);
    $waitingReason = (string)($gate['reason'] ?? '');
    $approvedExecDate = !empty($gate['approved_date']) ? (string)$gate['approved_date'] : (!empty($rawAsg['approved_execution_date']) ? (string)$rawAsg['approved_execution_date'] : null);

    $status = (string)($rawAsg['assignment_status'] ?? 'assigned');

    $assignment = [
        'assignment_id'               => (int)$rawAsg['assignment_id'],
        'request_id'                  => (int)$rawAsg['request_id'],
        'request_number'              => (string)$rawAsg['request_number'],
        'request_status'              => (string)($rawAsg['request_status'] ?? ''),
        'assignment_status'           => $status,
        'assigned_at'                 => !empty($rawAsg['assigned_at']) ? (string)$rawAsg['assigned_at'] : null,
        'responded_at'                => !empty($rawAsg['responded_at']) ? (string)$rawAsg['responded_at'] : null,
        'completed_at'                => !empty($rawAsg['completed_at']) ? (string)$rawAsg['completed_at'] : null,
        'approved_execution_date'     => $approvedExecDate,
        'preferred_date'              => !empty($rawAsg['preferred_date']) ? (string)$rawAsg['preferred_date'] : null,
        'preferred_period'            => !empty($rawAsg['preferred_period']) ? (string)$rawAsg['preferred_period'] : 'asap',
        'is_execution_unlocked'       => $isUnlocked,
        'execution_waiting_reason'    => $waitingReason,
        'days_remaining'              => $gate['days_remaining'] ?? null,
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
            'can_accept'          => ($status === 'assigned'),
            'can_decline'         => ($status === 'assigned'),
            'can_start_execution' => ($status === 'accepted' && $isUnlocked),
            'can_execute_steps'   => ($status === 'in_progress' && $isUnlocked),
        ],
    ];

    $stepProgress = [];
    foreach ($rawSteps as $step) {
        $formattedEvidences = [];
        if (!empty($step['evidences']) && is_array($step['evidences'])) {
            foreach ($step['evidences'] as $ev) {
                $evId = (int)($ev['id'] ?? 0);
                $formattedEvidences[] = [
                    'id'                  => $evId,
                    'evidence_id'         => $evId,
                    'step_progress_id'    => (int)($ev['step_progress_id'] ?? 0),
                    'file_type'           => (string)($ev['file_type'] ?? 'image'),
                    'file_path'           => (string)($ev['file_path'] ?? ''),
                    'preview_url'         => '/api/v1/performer/evidence.php?action=stream&id=' . $evId,
                    'caption'             => !empty($ev['caption']) ? (string)$ev['caption'] : null,
                    'captured_at'         => !empty($ev['captured_at']) ? (string)$ev['captured_at'] : null,
                    'uploaded_at'         => !empty($ev['uploaded_at']) ? (string)$ev['uploaded_at'] : null,
                    'verification_status' => (string)($ev['verification_status'] ?? 'pending'),
                    'rejection_notes'     => !empty($ev['rejection_notes']) ? (string)$ev['rejection_notes'] : null,
                ];
            }
        }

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
            'evidences_count'        => count($formattedEvidences),
            'evidences'              => $formattedEvidences,
        ];
    }

    api_response(true, 'Assignment details retrieved successfully', [
        'assignment'    => $assignment,
        'step_progress' => $stepProgress,
    ], [], 200);

} catch (Throwable $e) {
    error_log('API Error in performer/assignment-details.php: ' . $e->getMessage());
    api_response(false, 'Failed to retrieve assignment details', null, [
        'error' => ['An unexpected error occurred while fetching assignment details.'],
    ], 500);
}
