<?php
/**
 * INABA (إنابة) — Admin Secure Evidence Viewer
 * Strictly scoped to authenticated Admin and Supervisor users.
 * Prevents direct filesystem exposure, directory traversal, and unauthorized access.
 */

require_once __DIR__ . '/../../bootstrap.php';

// Enforce Admin or Supervisor access
RequireRole::handle(['admin', 'supervisor']);

$evidenceId = (int)($_GET['id'] ?? 0);
if ($evidenceId <= 0) {
    http_response_code(400);
    exit('Invalid evidence ID.');
}

$pdo = Database::getConnection();
$stmt = $pdo->prepare('
    SELECT `id`, `file_path`, `file_type`, `caption` 
    FROM `step_evidences` 
    WHERE `id` = :id 
    LIMIT 1
');
$stmt->execute([':id' => $evidenceId]);
$evidence = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$evidence || empty($evidence['file_path'])) {
    http_response_code(404);
    exit('Evidence proof not found.');
}

$evidenceDir = uploads_path('evidence');

if (!is_dir($evidenceDir)) {
    http_response_code(404);
    exit('Evidence storage directory unavailable.');
}

$evidenceRoot = realpath($evidenceDir);
if (!$evidenceRoot) {
    http_response_code(404);
    exit('Evidence storage directory unavailable.');
}

$prefix = rtrim($evidenceRoot, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR;

$storedPath = ltrim((string)$evidence['file_path'], '/\\');
$filename = basename($storedPath);
$candidate = $evidenceRoot . DIRECTORY_SEPARATOR . $filename;

$realPath = realpath($candidate);

if (!$realPath || !is_file($realPath) || !str_starts_with($realPath, $prefix)) {
    http_response_code(404);
    exit('Physical evidence file not found or access denied.');
}

$finfo = new finfo(FILEINFO_MIME_TYPE);
$detectedMime = strtolower((string)$finfo->file($realPath));

$allowedMimes = [
    'image/jpeg'      => 'jpg',
    'image/png'       => 'png',
    'image/webp'      => 'webp',
    'image/gif'       => 'gif',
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
    http_response_code(415);
    exit('Unsupported media type.');
}

$safeExt = $allowedMimes[$detectedMime];
$safeFilename = 'evidence-' . $evidenceId . '.' . $safeExt;
$fileSize = (int)filesize($realPath);

// Clear any active output buffers to guarantee binary stream integrity
while (ob_get_level()) {
    ob_end_clean();
}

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
