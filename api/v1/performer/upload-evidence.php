<?php
/**
 * INABA (إنابة) — REST API: Performer Secure Evidence Upload Endpoint
 * Method: POST /api/v1/performer/upload-evidence.php
 * Header: Authorization: Bearer <session_id>
 * Content-Type: multipart/form-data
 * 
 * Supports:
 * 1. Standard ritual step evidence upload (action: upload)
 * 2. Authorized replacement of rejected evidence (action: replace_rejected / replace)
 * 
 * Strictly preserves server authority, strict assignment ownership, valid ritual stage association,
 * MIME type & file signature validation, size limits (20MB), canonical captured_at timestamps,
 * and database/filesystem consistency.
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
$action       = trim((string)($_POST['action'] ?? 'upload'));
$caption      = isset($_POST['caption']) ? trim((string)$_POST['caption']) : null;
$capturedAt   = isset($_POST['captured_at']) ? trim((string)$_POST['captured_at']) : null;
$evidenceId   = max(0, (int)($_POST['evidence_id'] ?? 0));

if ($assignmentId <= 0) {
    api_response(false, __('perf_err_invalid_action', 'معرف التكليف غير صالح.'), null, [
        'assignment_id' => ['Valid assignment_id is required.'],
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

$assignmentService = new PerformerAssignmentService();

// =========================================================================
// CASE A: REPLACEMENT OF REJECTED EVIDENCE
// =========================================================================
if ($action === 'replace' || $action === 'replace_rejected' || $action === 'replace_rejected_evidence' || $evidenceId > 0) {
    if ($evidenceId <= 0) {
        api_response(false, __('perf_err_invalid_action', 'معرف الدليل المرفوض غير صالح.'), null, [
            'evidence_id' => ['Valid evidence_id is required for replacement.'],
        ], 400);
    }

    try {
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
        error_log('API Error in performer/upload-evidence.php (replace): ' . $e->getMessage());
        api_response(false, 'Failed to replace rejected evidence.', null, [
            'error' => ['An unexpected server error occurred during replacement.'],
        ], 500);
    }
}

// =========================================================================
// CASE B: STANDARD RITUAL STEP EVIDENCE UPLOAD
// =========================================================================
$stepId    = max(0, (int)($_POST['step_id'] ?? 0));
$stepOrder = max(0, (int)($_POST['step_order'] ?? 0));

// Resolve step_id from step_order if step_id not supplied
if ($stepId <= 0 && $stepOrder >= 1 && $stepOrder <= 4) {
    try {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare('SELECT `id` FROM `umrah_steps` WHERE `step_order` = :order LIMIT 1');
        $stmt->execute([':order' => $stepOrder]);
        $stepId = (int)$stmt->fetchColumn();
    } catch (Throwable $e) {
        error_log('Failed to resolve step_id from step_order: ' . $e->getMessage());
    }
}

if ($stepId <= 0) {
    api_response(false, __('perf_err_step_not_found', 'معرف المرحلة غير صالح.'), null, [
        'step_id' => ['Valid step_id or step_order (1 to 4) is required.'],
    ], 400);
}

try {
    $result = $assignmentService->uploadEvidence(
        $assignmentId,
        $performerId,
        $stepId,
        $file,
        $caption,
        $effectiveCapturedAt
    );

    if (!$result['success']) {
        $errKey = $result['error'] ?? 'perf_err_upload_failed';
        api_response(false, __($errKey, 'فشل رفع دليل التوثيق.'), null, [
            'error' => [__($errKey)],
        ], 422);
    }

    $newEvidenceId = (int)($result['evidence_id'] ?? 0);

    api_response(true, __('perf_msg_evidence_upload_success', 'تم رفع دليل التوثيق بنجاح وإرساله للمراجعة.'), [
        'evidence_id'         => $newEvidenceId,
        'assignment_id'       => $assignmentId,
        'step_id'             => $stepId,
        'file_type'           => (string)($result['file_type'] ?? 'image'),
        'caption'             => $caption,
        'captured_at'         => $effectiveCapturedAt,
        'uploaded_at'         => (string)($result['uploaded_at'] ?? date('H:i')),
        'verification_status' => 'pending',
        'preview_url'         => '/api/v1/performer/evidence.php?action=stream&id=' . $newEvidenceId,
    ], [], 201);

} catch (Throwable $e) {
    error_log('API Error in performer/upload-evidence.php: ' . $e->getMessage());
    api_response(false, 'Failed to upload ritual evidence.', null, [
        'error' => ['An unexpected server error occurred during evidence upload.'],
    ], 500);
}
