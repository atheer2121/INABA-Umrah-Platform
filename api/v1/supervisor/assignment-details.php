<?php
/**
 * INABA (إنابة) — REST API: Field Supervisor Assignment Details & Ritual Progress Inspection
 * Method: GET /api/v1/supervisor/assignment-details.php?id=<assignmentId>
 * Header: Authorization: Bearer <session_id>
 * Strict Role Requirement: 'supervisor' (or 'admin')
 * 
 * Delivers full operational details of an assignment, including performer profile,
 * beneficiary context, four canonical ritual stages with live progress, and media evidence summaries.
 */

require_once __DIR__ . '/../helpers.php';

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    api_response(false, 'Method Not Allowed', null, ['method' => ['Only GET is allowed.']], 405);
}

// Authenticate via Bearer token
$auth = api_require_auth();
$userId = (int)$auth['user']['id'];
$roles = $auth['roles'] ?? [];

// Verify Supervisor or Admin role
if (!in_array('supervisor', $roles, true) && !in_array('admin', $roles, true)) {
    api_response(false, __('auth_access_denied_role', 'عذراً، لا تملك الصلاحية للوصول إلى تفاصيل التكليف.'), null, [
        'auth' => [__('auth_access_denied_role')],
    ], 403);
}

$assignmentId = (int)($_GET['id'] ?? 0);
if ($assignmentId <= 0) {
    api_response(false, 'Assignment ID is required', null, ['id' => ['Invalid assignment ID.']], 400);
}

try {
    $pdo = Database::getConnection();
    $adminRepo = new AdminAssignmentRepository($pdo);

    $assign = $adminRepo->getAssignmentDetails($assignmentId);
    if (!$assign) {
        api_response(false, 'Assignment not found', null, ['id' => ['The requested assignment does not exist.']], 404);
    }

    $requestId = (int)$assign['request_id'];
    $perfImg = (string)($assign['performer_image'] ?? $assign['profile_image_path'] ?? '');
    $perfAvatar = !empty($perfImg) ? url($perfImg) : null;

    // Fetch step progress
    $rawSteps = $adminRepo->getStepProgress($requestId, $assignmentId);

    $completedStepsCount = 0;
    $pendingEvidencesCount = 0;
    $verifiedEvidencesCount = 0;
    $rejectedEvidencesCount = 0;
    $totalEvidencesCount = 0;

    $formattedSteps = [];
    foreach ($rawSteps as $st) {
        $stId = (int)$st['id'];
        $stOrder = (int)$st['step_order'];
        $stStatus = (string)($st['step_status'] ?? 'pending');

        if ($stStatus === 'completed') {
            $completedStepsCount++;
        }

        $evidences = $st['evidences'] ?? [];
        $formattedEvidences = [];

        foreach ($evidences as $ev) {
            $totalEvidencesCount++;
            $vStatus = (string)($ev['verification_status'] ?? 'pending');
            if ($vStatus === 'pending') {
                $pendingEvidencesCount++;
            } elseif ($vStatus === 'verified') {
                $verifiedEvidencesCount++;
            } elseif ($vStatus === 'rejected') {
                $rejectedEvidencesCount++;
            }

            $rawPath = (string)($ev['file_path'] ?? '');
            $fileUrl = !empty($rawPath) ? url($rawPath) : '';

            $formattedEvidences[] = [
                'id'                  => (int)$ev['id'],
                'step_progress_id'    => $stId,
                'file_type'           => (string)($ev['file_type'] ?? 'image'),
                'file_url'            => $fileUrl,
                'caption'             => (string)($ev['caption'] ?? ''),
                'captured_at'         => (string)($ev['captured_at'] ?? ''),
                'uploaded_at'         => (string)($ev['uploaded_at'] ?? ''),
                'verification_status' => $vStatus,
            ];
        }

        $formattedSteps[] = [
            'id'                     => $stId,
            'step_id'                => (int)$st['step_id'],
            'step_order'             => $stOrder,
            'step_name_ar'           => (string)$st['step_name_ar'],
            'step_name_en'           => (string)$st['step_name_en'],
            'step_description'       => (string)($st['step_description'] ?? ''),
            'step_status'            => $stStatus,
            'started_at'             => (string)($st['started_at'] ?? ''),
            'completed_at'           => (string)($st['completed_at'] ?? ''),
            'performer_notes'        => (string)($st['performer_notes'] ?? ''),
            'supervisor_verified_at' => (string)($st['supervisor_verified_at'] ?? ''),
            'evidences'              => $formattedEvidences,
        ];
    }

    $progressPercentage = (int)round(($completedStepsCount / 4) * 100);

    // Operational Timeline Events
    $timeline = [];
    if (!empty($assign['assigned_at'])) {
        $timeline[] = [
            'event'     => 'assigned',
            'title_ar'  => 'تم إسناد التكليف',
            'title_en'  => 'Assignment Dispatched',
            'timestamp' => (string)$assign['assigned_at'],
            'actor'     => (string)($assign['assigner_name'] ?? 'Supervisor'),
        ];
    }
    $acceptedAt = $assign['responded_at'] ?? $assign['accepted_at'] ?? null;
    if (!empty($acceptedAt)) {
        $timeline[] = [
            'event'     => 'accepted',
            'title_ar'  => 'قبول المؤدي للتكليف',
            'title_en'  => 'Accepted by Performer',
            'timestamp' => (string)$acceptedAt,
            'actor'     => (string)$assign['performer_name'],
        ];
    }
    if (!empty($assign['declined_at'])) {
        $timeline[] = [
            'event'     => 'declined',
            'title_ar'  => 'اعتذار المؤدي عن التكليف',
            'title_en'  => 'Declined by Performer',
            'timestamp' => (string)$assign['declined_at'],
            'actor'     => (string)$assign['performer_name'],
        ];
    }
    if (!empty($assign['started_at'])) {
        $timeline[] = [
            'event'     => 'started',
            'title_ar'  => 'بدء تنفيذ المناسك الميدانية',
            'title_en'  => 'Ritual Execution Commenced',
            'timestamp' => (string)$assign['started_at'],
            'actor'     => (string)$assign['performer_name'],
        ];
    }

    foreach ($formattedSteps as $s) {
        if (!empty($s['completed_at'])) {
            $timeline[] = [
                'event'     => 'step_completed',
                'title_ar'  => 'اكتمال نسك ' . $s['step_name_ar'],
                'title_en'  => 'Completed ' . $s['step_name_en'],
                'timestamp' => $s['completed_at'],
                'actor'     => (string)$assign['performer_name'],
            ];
        }
    }

    if (!empty($assign['completed_at'])) {
        $timeline[] = [
            'event'     => 'completed',
            'title_ar'  => 'اكتمال العمرة الميدانية بالكامل',
            'title_en'  => 'Umrah Operation Concluded',
            'timestamp' => (string)$assign['completed_at'],
            'actor'     => (string)$assign['performer_name'],
        ];
    }

    $payload = [
        'assignment' => [
            'id'                     => (int)$assign['id'],
            'assignment_id'          => (int)$assign['id'],
            'request_id'             => $requestId,
            'request_number'         => (string)$assign['request_number'],
            'request_status'         => (string)($assign['request_current_status'] ?? $assign['request_status'] ?? ''),
            'assignment_status'      => (string)$assign['assignment_status'],
            'preferred_date'         => (string)($assign['preferred_date'] ?? ''),
            'approved_execution_date'=> (string)($assign['approved_execution_date'] ?? ''),
            'assigned_at'            => (string)($assign['assigned_at'] ?? ''),
            'accepted_at'            => (string)($assign['responded_at'] ?? $assign['accepted_at'] ?? ''),
            'declined_at'            => (string)($assign['declined_at'] ?? ''),
            'started_at'             => (string)($assign['started_at'] ?? ''),
            'completed_at'           => (string)($assign['completed_at'] ?? ''),
            'reassignment_reason'    => (string)($assign['reassignment_reason'] ?? ''),
        ],
        'performer' => [
            'id'                     => (int)($assign['performer_id'] ?? $assign['performer_user_id'] ?? 0),
            'full_name'              => (string)$assign['performer_name'],
            'phone_number'           => (string)$assign['performer_phone'],
            'email'                  => (string)($assign['performer_email'] ?? ''),
            'experience_years'       => (int)($assign['performer_experience_years'] ?? 0),
            'emergency_phone'        => (string)($assign['performer_emergency_phone'] ?? ''),
            'avatar_url'             => $perfAvatar,
        ],
        'beneficiary' => [
            'full_name'              => (string)$assign['beneficiary_name'],
            'condition_type'         => (string)$assign['beneficiary_condition'],
        ],
        'requester' => [
            'full_name'              => (string)($assign['requester_name'] ?? ''),
        ],
        'metrics' => [
            'completed_steps'        => $completedStepsCount,
            'total_steps'            => 4,
            'progress_percentage'    => $progressPercentage,
            'pending_evidences'      => $pendingEvidencesCount,
            'verified_evidences'     => $verifiedEvidencesCount,
            'rejected_evidences'     => $rejectedEvidencesCount,
            'total_evidences'        => $totalEvidencesCount,
        ],
        'steps'                      => $formattedSteps,
        'timeline'                   => $timeline,
    ];

    api_response(true, 'Supervisor assignment details retrieved successfully', $payload, [], 200);

} catch (Throwable $e) {
    error_log('API Error in supervisor/assignment-details.php: ' . $e->getMessage());
    api_response(false, 'Failed to retrieve assignment details', null, [
        'error' => ['An unexpected server error occurred.'],
    ], 500);
}
