<?php
/**
 * INABA (إنابة) — REST API: Supervisor Authenticated Evidence Media Streaming Endpoint
 * Method: GET /api/v1/supervisor/evidence-stream.php?id={evidence_id}
 * Header: Authorization: Bearer <session_id>
 * Role Requirement: 'supervisor' or 'admin'
 * 
 * Securely streams media proof files for authorized supervisors with strict
 * directory traversal protection, real MIME detection, and Bearer token verification.
 */

require_once __DIR__ . '/../helpers.php';

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    api_response(false, 'Method Not Allowed', null, ['method' => ['Only GET is allowed.']], 405);
}

// Authenticate via Bearer token
$auth = api_require_auth();
$roles = $auth['roles'] ?? [];

if (!in_array('supervisor', $roles, true) && !in_array('admin', $roles, true)) {
    api_response(false, __('auth_access_denied_role', 'عذراً، لا تملك صلاحية الوصول إلى أدلة التوثيق.'), null, [
        'auth' => [__('auth_access_denied_role')],
    ], 403);
}

$evidenceId = max(0, (int)($_GET['id'] ?? $_GET['evidence_id'] ?? 0));
if ($evidenceId <= 0) {
    api_response(false, 'Evidence ID is required.', null, ['id' => ['Invalid evidence ID.']], 400);
}

try {
    $pdo = Database::getConnection();

    // Query evidence file path and metadata
    $stmt = $pdo->prepare('
        SELECT 
            se.`id`,
            se.`file_path`,
            se.`file_type`,
            se.`verification_status`
        FROM `step_evidences` se
        WHERE se.`id` = :id
        LIMIT 1
    ');
    $stmt->execute([':id' => $evidenceId]);
    $evidence = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$evidence || empty($evidence['file_path'])) {
        api_response(false, 'Evidence not found.', null, ['evidence' => ['Evidence record does not exist.']], 404);
    }

    $evidenceUploadDir = uploads_path('evidence');
    if (!is_dir($evidenceUploadDir)) {
        @mkdir($evidenceUploadDir, 0755, true);
    }
    $evidenceDir = realpath($evidenceUploadDir);
    if (!$evidenceDir) {
        api_response(false, 'Evidence storage directory unavailable.', null, [
            'storage' => ['Storage path is not configured on server.'],
        ], 500);
    }

    $safePrefix = rtrim($evidenceDir, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR;
    $stored = ltrim((string)$evidence['file_path'], '/\\');
    $storedNorm = str_replace('\\', '/', $stored);

    if (str_starts_with($storedNorm, 'uploads/evidence/')) {
        $candidate = uploads_path(substr($storedNorm, 8));
    } elseif (str_starts_with($storedNorm, 'evidence/')) {
        $candidate = uploads_path($storedNorm);
    } else {
        $candidate = $evidenceDir . DIRECTORY_SEPARATOR . basename($stored);
    }

    $realPath = realpath($candidate);
    $isWindows = DIRECTORY_SEPARATOR === '\\';
    $realPathNorm = $isWindows ? strtolower(str_replace('/', '\\', $realPath ?: '')) : ($realPath ?: '');
    $safePrefixNorm = $isWindows ? strtolower(str_replace('/', '\\', $safePrefix)) : $safePrefix;

    if (!$realPath || !is_file($realPath) || !str_starts_with($realPathNorm, $safePrefixNorm)) {
        api_response(false, 'Physical evidence file not found.', null, [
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
    $safeFilename = 'evidence-' . $evidenceId . '.' . $safeExt;
    $fileSize = (int)filesize($realPath);

    // Set secure binary streaming headers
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

    while (ob_get_level()) {
        ob_end_clean();
    }

    readfile($realPath);
    exit;

} catch (Throwable $e) {
    error_log('API Error in supervisor/evidence-stream.php: ' . $e->getMessage());
    api_response(false, 'Failed to stream evidence media.', null, [
        'error' => ['An unexpected server error occurred during streaming.'],
    ], 500);
}
