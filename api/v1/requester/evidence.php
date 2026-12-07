<?php
/**
 * INABA (إنابة) — REST API: Ritual Evidence Streaming Endpoint
 * Method: GET /api/v1/requester/evidence.php?id={id}
 * Header: Authorization: Bearer <session_id>
 * Streams verified ritual media (photos/videos/audio) with strict relational ownership and supervisory verification guards.
 */

require_once __DIR__ . '/../helpers.php';

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    api_response(false, 'Method Not Allowed', null, ['method' => ['Only GET is allowed.']], 405);
}

$auth = api_require_role('requester');
$requesterId = (int)$auth['user']['id'];

$evidenceId = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($evidenceId <= 0) {
    api_response(false, 'Evidence not found', null, ['id' => ['Invalid evidence ID.']], 404);
}

try {
    $pdo = Database::getConnection();
    $stmt = $pdo->prepare('
        SELECT 
            se.`id`,
            se.`file_path`,
            se.`file_type`,
            se.`verification_status`,
            rsp.`step_status`,
            rsp.`supervisor_verified_at`,
            ur.`requester_id`
        FROM `step_evidences` se
        INNER JOIN `request_step_progress` rsp ON se.`step_progress_id` = rsp.`id`
        INNER JOIN `umrah_requests` ur ON rsp.`request_id` = ur.`id`
        WHERE se.`id` = :evidence_id
        LIMIT 1
    ');
    $stmt->execute([':evidence_id' => $evidenceId]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);

    // Relational guard:
    // - Row exists
    // - Belongs to current requester
    // - Individual evidence verification status is verified (or step is approved)
    if (
        !$row ||
        (int)($row['requester_id'] ?? 0) !== $requesterId ||
        ($row['verification_status'] ?? '') !== 'verified' ||
        empty($row['file_path'])
    ) {
        api_response(false, 'Evidence not available', null, ['evidence' => ['Evidence not available or access denied.']], 404);
    }

    $evidenceUploadDir = uploads_path('evidence');
    if (!is_dir($evidenceUploadDir)) {
        @mkdir($evidenceUploadDir, 0755, true);
    }
    $evidenceDir = realpath($evidenceUploadDir);
    if (!$evidenceDir) {
        api_response(false, 'Storage unavailable', null, ['storage' => ['Evidence storage directory unavailable.']], 500);
    }

    $safePrefix = rtrim($evidenceDir, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR;
    $stored = ltrim((string)$row['file_path'], '/\\');
    if (str_starts_with($stored, 'uploads/evidence/')) {
        $candidate = uploads_path(substr($stored, 8));
    } elseif (str_starts_with($stored, 'evidence/')) {
        $candidate = uploads_path($stored);
    } else {
        $candidate = $evidenceDir . DIRECTORY_SEPARATOR . basename($stored);
    }

    $realPath = realpath($candidate);
    if (!$realPath || !is_file($realPath) || !str_starts_with($realPath, $safePrefix)) {
        api_response(false, 'Physical file not found', null, ['file' => ['Evidence file does not exist on disk.']], 404);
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
        api_response(false, 'Unsupported media type', null, ['mime' => ['The requested media format is unsupported.']], 415);
    }

    $safeExt = $allowedMimes[$detectedMime];
    $safeFilename = 'evidence-' . $evidenceId . '.' . $safeExt;
    $fileSize = (int)filesize($realPath);

    // Clear any previous output buffers to guarantee pristine binary stream
    while (ob_get_level() > 0) {
        ob_end_clean();
    }

    // Stream binary content
    header_remove('Content-Type');
    header('Content-Type: ' . $detectedMime);
    header('Content-Length: ' . $fileSize);
    header('X-Content-Type-Options: nosniff');
    header('Cache-Control: private, no-transform, no-store, must-revalidate');
    header('Pragma: no-cache');
    header('Expires: 0');
    header('Content-Disposition: inline; filename="' . $safeFilename . '"');

    readfile($realPath);
    exit;

} catch (Throwable $e) {
    error_log('API Error in requester/evidence.php: ' . $e->getMessage());
    api_response(false, 'Failed to stream evidence', null, ['error' => ['An unexpected error occurred.']], 500);
}
