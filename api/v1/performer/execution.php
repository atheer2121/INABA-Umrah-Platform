<?php
/**
 * INABA (إنابة) — REST API: Performer Execution Workspace Overview
 * Method: GET /api/v1/performer/execution.php?assignment_id=<optional_id>
 * Header: Authorization: Bearer <session_id>
 * Returns the authenticated performer's eligible execution assignments (accepted & in_progress),
 * plus the complete authoritative ritual workspace data for the selected assignment.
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

$requestedId = max(0, (int)($_GET['assignment_id'] ?? $_GET['id'] ?? 0));

try {
    $pdo = Database::getConnection();
    $assignmentService = new PerformerAssignmentService();

    // 1. Retrieve all eligible assignments for ritual execution: 'in_progress' and 'accepted'
    $appDateCol = PerformerAssignmentRepository::supportsApprovedExecutionDate() ? "ra.`approved_execution_date`," : "NULL AS `approved_execution_date`,";
    $prefDateCol = RequestRepository::supportsPreferredDate() ? "ur.`preferred_date`," : "NULL AS `preferred_date`,";
    $stmt = $pdo->prepare("
        SELECT 
            ra.`id` AS assignment_id,
            ra.`request_id`,
            ra.`performer_id`,
            ra.`assignment_status`,
            ra.`assigned_at`,
            {$appDateCol}
            ur.`request_number`,
            ur.`current_status` AS request_status,
            {$prefDateCol}
            b.`full_name` AS beneficiary_name,
            b.`condition_type` AS beneficiary_condition,
            b.`city` AS beneficiary_city
        FROM `request_assignments` ra
        JOIN `umrah_requests` ur ON ra.`request_id` = ur.`id`
        JOIN `beneficiaries` b ON ur.`beneficiary_id` = b.`id`
        WHERE ra.`performer_id` = :pid 
          AND ra.`assignment_status` IN ('in_progress', 'accepted')
        ORDER BY 
            CASE ra.`assignment_status` WHEN 'in_progress' THEN 1 WHEN 'accepted' THEN 2 ELSE 3 END,
            ra.`id` DESC
    ");
    $stmt->execute([':pid' => $performerId]);
    $eligibleRaw = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

    if (empty($eligibleRaw)) {
        api_response(true, 'No eligible assignments for execution', [
            'has_eligible'         => false,
            'eligible_assignments' => [],
            'active_assignment'    => null,
            'step_progress'        => [],
        ], [], 200);
    }

    // 2. Compute summary info for each eligible assignment
    $stepStatsStmt = $pdo->prepare("
        SELECT 
            COUNT(CASE WHEN rsp.`step_status` = 'completed' THEN 1 END) AS completed_count,
            COUNT(*) AS total_count,
            MIN(CASE WHEN rsp.`step_status` = 'active' THEN us.`step_order` END) AS active_order,
            MIN(CASE WHEN rsp.`step_status` = 'active' THEN us.`step_name_ar` END) AS active_name_ar,
            MIN(CASE WHEN rsp.`step_status` = 'active' THEN us.`step_name_en` END) AS active_name_en
        FROM `request_step_progress` rsp
        JOIN `umrah_steps` us ON rsp.`step_id` = us.`id`
        WHERE rsp.`assignment_id` = :aid
    ");

    $eligibleSummaries = [];
    $selectedAssignmentId = 0;

    foreach ($eligibleRaw as $item) {
        $aid = (int)$item['assignment_id'];
        $stepStatsStmt->execute([':aid' => $aid]);
        $stats = $stepStatsStmt->fetch(PDO::FETCH_ASSOC);

        $completedCount = (int)($stats['completed_count'] ?? 0);
        $totalCount     = max(4, (int)($stats['total_count'] ?? 4));
        $activeOrder    = !empty($stats['active_order']) ? (int)$stats['active_order'] : ($completedCount >= 4 ? 4 : $completedCount + 1);
        $activeNameAr   = (string)($stats['active_name_ar'] ?? '');
        $activeNameEn   = (string)($stats['active_name_en'] ?? '');

        $progressPercent = (int)round(($completedCount / $totalCount) * 100);

        $itemGate = $assignmentService->evaluateExecutionGate($item);
        $itemUnlocked = !empty($itemGate['allowed']);
        $itemApprovedDate = !empty($itemGate['approved_date']) ? (string)$itemGate['approved_date'] : (!empty($item['approved_execution_date']) ? (string)$item['approved_execution_date'] : null);

        $eligibleSummaries[] = [
            'assignment_id'            => $aid,
            'request_id'               => (int)$item['request_id'],
            'request_number'           => (string)$item['request_number'],
            'assignment_status'        => (string)$item['assignment_status'],
            'approved_execution_date'  => $itemApprovedDate,
            'preferred_date'           => !empty($item['preferred_date']) ? (string)$item['preferred_date'] : null,
            'is_execution_unlocked'    => $itemUnlocked,
            'execution_waiting_reason' => (string)($itemGate['reason'] ?? ''),
            'days_remaining'           => $itemGate['days_remaining'] ?? null,
            'beneficiary_name'         => (string)$item['beneficiary_name'],
            'beneficiary_condition'    => !empty($item['beneficiary_condition']) ? (string)$item['beneficiary_condition'] : null,
            'beneficiary_city'         => !empty($item['beneficiary_city']) ? (string)$item['beneficiary_city'] : null,
            'assigned_at'              => !empty($item['assigned_at']) ? (string)$item['assigned_at'] : null,
            'current_step_order'       => $activeOrder,
            'current_step_name_ar'     => $activeNameAr,
            'current_step_name_en'     => $activeNameEn,
            'completed_steps_count'    => $completedCount,
            'total_steps_count'        => $totalCount,
            'progress_percent'         => $progressPercent,
        ];
    }

    // Determine target active assignment:
    if ($requestedId > 0) {
        foreach ($eligibleSummaries as $es) {
            if ($es['assignment_id'] === $requestedId) {
                $selectedAssignmentId = $requestedId;
                break;
            }
        }
    }

    if ($selectedAssignmentId <= 0) {
        // Fallback: Pick first in_progress or first item
        $selectedAssignmentId = $eligibleSummaries[0]['assignment_id'];
    }

    // 3. Retrieve complete detailed state for the selected assignment
    $details = $assignmentService->getAssignmentDetails($selectedAssignmentId, $performerId);
    if (!$details || empty($details['assignment'])) {
        api_response(false, __('perf_err_not_owned', 'تعذر تحميل بيانات التكليف المحدد.'), null, [], 404);
    }

    $rawAsg = $details['assignment'];
    $rawSteps = $details['step_progress'] ?? [];
    $status = (string)($rawAsg['assignment_status'] ?? 'assigned');

    $allCompleted = true;
    foreach ($rawSteps as $sp) {
        if (($sp['step_status'] ?? '') !== 'completed') {
            $allCompleted = false;
            break;
        }
    }

    $gate = $details['execution_gate'] ?? $assignmentService->evaluateExecutionGate($rawAsg);
    $isUnlocked = !empty($gate['allowed']);
    $waitingReason = (string)($gate['reason'] ?? '');
    $approvedExecDate = !empty($gate['approved_date']) ? (string)$gate['approved_date'] : (!empty($rawAsg['approved_execution_date']) ? (string)$rawAsg['approved_execution_date'] : null);

    $activeAssignment = [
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
            'can_accept'             => ($status === 'assigned'),
            'can_decline'            => ($status === 'assigned'),
            'can_start_execution'    => ($status === 'accepted' && $isUnlocked),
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
            'evidences'              => isset($step['evidences']) && is_array($step['evidences']) ? array_map(function ($ev) {
                return [
                    'id'                  => (int)($ev['id'] ?? 0),
                    'file_type'           => (string)($ev['file_type'] ?? 'image'),
                    'file_path'           => (string)($ev['file_path'] ?? ''),
                    'caption'             => !empty($ev['caption']) ? (string)$ev['caption'] : null,
                    'captured_at'         => !empty($ev['captured_at']) ? (string)$ev['captured_at'] : null,
                    'uploaded_at'         => !empty($ev['uploaded_at']) ? (string)$ev['uploaded_at'] : null,
                    'verification_status' => (string)($ev['verification_status'] ?? 'pending'),
                ];
            }, $step['evidences']) : [],
        ];
    }

    api_response(true, 'Execution workspace data retrieved successfully', [
        'has_eligible'         => true,
        'eligible_assignments' => $eligibleSummaries,
        'active_assignment'    => $activeAssignment,
        'step_progress'        => $stepProgress,
    ], [], 200);

} catch (Throwable $e) {
    error_log('API Error in performer/execution.php: ' . $e->getMessage());
    api_response(false, 'Failed to retrieve execution workspace', null, [
        'error' => ['An unexpected error occurred while fetching execution workspace.'],
    ], 500);
}
