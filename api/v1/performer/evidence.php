<?php
/**
 * INABA (إنابة) — REST API: Performer Evidence Management & Secure Media Streaming Endpoint
 * 
 * Provides:
 * 1. GET /api/v1/performer/evidence.php
 *    Returns aggregate counts, assignments list, and paginated/filtered evidence proofs strictly
 *    scoped to the authenticated approved performer.
 * 
 * 2. GET /api/v1/performer/evidence.php?action=stream&id={evidence_id}
 *    Securely streams authenticated ritual evidence media with strict relational ownership guards,
 *    directory traversal defense, real MIME detection, and mobile Bearer authentication.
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

$assignmentService = new PerformerAssignmentService();

// =========================================================================
// OPERATION 1: SECURE MEDIA STREAMING / PREVIEW
// =========================================================================
$isStreaming = isset($_GET['stream']) || isset($_GET['preview']) || (isset($_GET['action']) && $_GET['action'] === 'stream');
$requestedId = max(0, (int)($_GET['id'] ?? $_GET['evidence_id'] ?? 0));

if ($isStreaming || ($requestedId > 0 && !isset($_GET['page']) && !isset($_GET['assignment_id']) && !isset($_GET['step_order']) && !isset($_GET['status']) && !isset($_GET['q']))) {
    if ($requestedId <= 0) {
        api_response(false, 'Evidence not found', null, ['id' => ['Invalid evidence ID.']], 404);
    }

    try {
        $evidence = $assignmentService->getEvidenceForViewing($requestedId, $performerId);
        if (!$evidence || empty($evidence['file_path'])) {
            api_response(false, 'Evidence proof not found or access denied.', null, [
                'evidence' => ['Evidence proof does not exist or does not belong to your authorized tasks.'],
            ], 404);
        }

        $evidenceUploadDir = uploads_path('evidence');
        if (!is_dir($evidenceUploadDir)) {
            @mkdir($evidenceUploadDir, 0755, true);
        }
        $evidenceDir = realpath($evidenceUploadDir);
        if (!$evidenceDir) {
            api_response(false, 'Evidence storage directory unavailable.', null, [
                'storage' => ['Storage path is not configured.'],
            ], 500);
        }

        $safePrefix = rtrim($evidenceDir, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR;
        $stored = ltrim((string)$evidence['file_path'], '/\\');

        if (str_starts_with($stored, 'uploads/evidence/')) {
            $candidate = uploads_path(substr($stored, 8));
        } elseif (str_starts_with($stored, 'evidence/')) {
            $candidate = uploads_path($stored);
        } else {
            $candidate = $evidenceDir . DIRECTORY_SEPARATOR . basename($stored);
        }

        $realPath = realpath($candidate);
        if (!$realPath || !is_file($realPath) || !str_starts_with($realPath, $safePrefix)) {
            api_response(false, 'Physical evidence file not found or access denied.', null, [
                'file' => ['The media proof file could not be located on disk.'],
            ], 404);
        }

        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $detectedMime = strtolower((string)$finfo->file($realPath));

        $allowedMimes = [
            'image/jpeg'      => 'jpg',
            'image/png'       => 'png',
            'image/webp'      => 'webp',
            'video/mp4'       => 'mp4',
            'video/webm'      => 'webm',
            'video/quicktime' => 'mov',
            'audio/mpeg'      => 'mp3',
            'audio/ogg'       => 'ogg',
            'audio/wav'       => 'wav',
            'audio/x-wav'     => 'wav',
            'audio/mp4'       => 'm4a',
            'audio/x-m4a'     => 'm4a',
        ];

        if (!isset($allowedMimes[$detectedMime])) {
            api_response(false, 'Unsupported media type.', null, [
                'mime' => ['The requested media format is unsupported.'],
            ], 415);
        }

        $safeExt = $allowedMimes[$detectedMime];
        $safeFilename = 'evidence-' . $requestedId . '.' . $safeExt;
        $fileSize = (int)filesize($realPath);

        // Stream authenticated binary media directly
        header_remove('Content-Type');
        while (ob_get_level()) {
            ob_end_clean();
        }
        header('Content-Type: ' . $detectedMime);
        header('Content-Length: ' . $fileSize);
        header('X-Content-Type-Options: nosniff');
        header('Cache-Control: private, no-transform, no-store, must-revalidate');
        header('Pragma: no-cache');
        header('Expires: 0');
        header('Content-Disposition: inline; filename="' . $safeFilename . '"');

        // Clear output buffer if any
        while (ob_get_level()) {
            ob_end_clean();
        }

        readfile($realPath);
        exit;

    } catch (Throwable $e) {
        error_log('API Error in performer/evidence.php (streaming): ' . $e->getMessage());
        api_response(false, 'Failed to stream evidence media.', null, [
            'error' => ['An unexpected server error occurred during streaming.'],
        ], 500);
    }
}

// =========================================================================
// OPERATION 2: PAGINATED EVIDENCE LISTING & EVIDENCE CENTER STATS
// =========================================================================
try {
    $rawFilters = [
        'q'             => $_GET['q'] ?? '',
        'assignment_id' => $_GET['assignment_id'] ?? '',
        'step_order'    => $_GET['step_order'] ?? '',
        'status'        => $_GET['status'] ?? '',
    ];

    $page = max(1, (int)($_GET['page'] ?? 1));
    $perPageRaw = (int)($_GET['per_page'] ?? 15);
    $perPage = in_array($perPageRaw, [10, 15, 20, 50], true) ? $perPageRaw : 15;

    $bundle = $assignmentService->getEvidenceCenterData($performerId, $rawFilters, $page, $perPage);

    $stats       = $bundle['stats'];
    $assignments = $bundle['assignments'];
    $list        = $bundle['list'];
    $filters     = $bundle['filters'];

    $sanitizedItems = [];
    foreach ($list['items'] as $item) {
        $evId = (int)$item['evidence_id'];
        $sanitizedItems[] = [
            'evidence_id'         => $evId,
            'assignment_id'       => (int)$item['assignment_id'],
            'step_progress_id'    => (int)$item['step_progress_id'],
            'request_number'      => (string)$item['request_number'],
            'beneficiary_name'    => (string)$item['beneficiary_name'],
            'step_order'          => (int)$item['step_order'],
            'step_name_ar'        => (string)$item['step_name_ar'],
            'step_name_en'        => (string)$item['step_name_en'],
            'file_type'           => (string)$item['file_type'],
            'caption'             => !empty($item['caption']) ? (string)$item['caption'] : null,
            'captured_at'         => !empty($item['captured_at']) ? (string)$item['captured_at'] : null,
            'uploaded_at'         => !empty($item['uploaded_at']) ? (string)$item['uploaded_at'] : null,
            'verification_status' => (string)$item['verification_status'],
            'rejection_notes'     => !empty($item['rejection_notes']) ? (string)$item['rejection_notes'] : null,
            'is_replaceable'      => ($item['verification_status'] === 'rejected'),
            'preview_url'         => '/api/v1/performer/evidence.php?action=stream&id=' . $evId,
        ];
    }

    $sanitizedAssignments = [];
    foreach ($assignments as $asg) {
        $gate = $assignmentService->evaluateExecutionGate($asg);
        $isUnlocked = !empty($gate['allowed']);
        $approvedDate = $gate['approved_date'] ?? (!empty($asg['approved_execution_date']) ? (string)$asg['approved_execution_date'] : null);
        $sanitizedAssignments[] = [
            'assignment_id'            => (int)$asg['assignment_id'],
            'request_number'           => (string)$asg['request_number'],
            'beneficiary_name'         => (string)$asg['beneficiary_name'],
            'assignment_status'        => (string)($asg['assignment_status'] ?? ''),
            'approved_execution_date'  => $approvedDate,
            'is_execution_unlocked'    => $isUnlocked,
            'execution_waiting_reason' => (string)($gate['reason'] ?? ''),
            'days_remaining'           => $gate['days_remaining'] ?? null,
        ];
    }

    api_response(true, 'Evidence data retrieved successfully', [
        'stats' => [
            'total'    => (int)($stats['total'] ?? 0),
            'pending'  => (int)($stats['pending'] ?? 0),
            'verified' => (int)($stats['verified'] ?? 0),
            'rejected' => (int)($stats['rejected'] ?? 0),
        ],
        'assignments' => $sanitizedAssignments,
        'items'       => $sanitizedItems,
        'pagination'  => [
            'total'       => (int)($list['total'] ?? 0),
            'page'        => (int)($list['page'] ?? 1),
            'per_page'    => (int)($list['per_page'] ?? $perPage),
            'total_pages' => (int)($list['total_pages'] ?? 1),
        ],
        'filters'     => [
            'assignment_id' => (int)($filters['assignment_id'] ?? 0),
            'step_order'    => (int)($filters['step_order'] ?? 0),
            'status'        => (string)($filters['status'] ?? ''),
            'q'             => (string)($filters['q'] ?? ''),
        ],
    ], [], 200);

} catch (Throwable $e) {
    error_log('API Error in performer/evidence.php (listing): ' . $e->getMessage());
    api_response(false, 'Failed to retrieve evidence records.', null, [
        'error' => ['An unexpected error occurred while fetching evidence records.'],
    ], 500);
}
