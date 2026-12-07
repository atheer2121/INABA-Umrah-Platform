<?php
/**
 * INABA (إنابة) — REST API: Performer Dedicated Rejected Evidence Replacement Endpoint
 * Method: POST /api/v1/performer/replace-evidence.php
 * Header: Authorization: Bearer <session_id>
 * Content-Type: multipart/form-data
 * 
 * Specifically dedicated to replacing rejected evidence records during documentation review.
 * Enforces:
 * - Approved performer authentication
 * - Relational ownership of assignment and evidence
 * - Rejection status verification (only rejected evidences can be replaced)
 * - Safe file validation, randomized filename, atomic row update, and disk cleanup.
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

$assignmentId = max(0, (int)($_POST['assignment_id'] ?? 0));
$evidenceId   = max(0, (int)($_POST['evidence_id'] ?? 0));
$caption      = isset($_POST['caption']) ? trim((string)$_POST['caption']) : null;
$capturedAt   = isset($_POST['captured_at']) ? trim((string)$_POST['captured_at']) : null;

if ($assignmentId <= 0 || $evidenceId <= 0) {
    api_response(false, __('perf_err_invalid_action', 'معرف التكليف أو الدليل غير صالح.'), null, [
        'assignment_id' => ['Valid assignment_id is required.'],
        'evidence_id'   => ['Valid evidence_id is required.'],
    ], 400);
}

// Canonical captured_at validation and server fallback
$effectiveCapturedAt = date('Y-m-d H:i:s');
if (!empty($capturedAt)) {
    $parsedTime = strtotime($capturedAt);
    if ($parsedTime !== false && $parsedTime > 0) {
        $effectiveCapturedAt = date('Y-m-d H:i:s', $parsedTime);
    }
}

// Locate attached file
$file = $_FILES['evidence_file'] ?? $_FILES['file'] ?? $_FILES['replacement_file'] ?? null;
if (!$file || !isset($file['error']) || $file['error'] === UPLOAD_ERR_NO_FILE) {
    api_response(false, __('perf_err_no_file_selected', 'لم يتم اختيار أي ملف للرفع.'), null, [
        'file' => [__('perf_err_no_file_selected', 'يرجى تحديد ملف صورة أو فيديو أو صوت صالح.')],
    ], 400);
}

try {
    $assignmentService = new PerformerAssignmentService();
    $result = $assignmentService->replaceRejectedEvidence(
        $assignmentId,
        $performerId,
        $evidenceId,
        $file,
        $caption,
        $effectiveCapturedAt
    );

    if (!$result['success']) {
        $errKey = $result['error'] ?? 'perf_err_action_failed';
        api_response(false, __($errKey, 'تعذر استبدال الدليل المرفوض.'), null, [
            'error' => [__($errKey)],
        ], 422);
    }

    api_response(true, __('perf_msg_replacement_success', 'تم استبدال الدليل بنجاح وإعادته للمراجعة.'), [
        'evidence_id'         => $evidenceId,
        'assignment_id'       => $assignmentId,
        'action'              => 'replaced',
        'verification_status' => 'pending',
        'caption'             => $caption,
        'captured_at'         => $effectiveCapturedAt,
        'preview_url'         => '/api/v1/performer/evidence.php?action=stream&id=' . $evidenceId,
    ], [], 200);

} catch (Throwable $e) {
    error_log('API Error in performer/replace-evidence.php: ' . $e->getMessage());
    api_response(false, 'Failed to replace rejected evidence.', null, [
        'error' => ['An unexpected server error occurred during replacement.'],
    ], 500);
}
