<?php
/**
 * INABA (إنابة) — Performer Secure Evidence Viewer
 * Strictly scoped to authenticated performer's assigned tasks.
 * Prevents direct filesystem exposure, directory traversal, and unauthorized access.
 */

require_once __DIR__ . '/../bootstrap.php';

// Strict Performer Authorization
RequirePerformer::handle();
$userId = Auth::id();

$evidenceId = (int)($_GET['id'] ?? 0);
if ($evidenceId <= 0) {
    http_response_code(400);
    exit('Invalid evidence ID.');
}

$assignmentService = new PerformerAssignmentService();
$evidence = $assignmentService->getEvidenceForViewing($evidenceId, $userId);

if (!$evidence || empty($evidence['file_path'])) {
    http_response_code(404);
    exit('Evidence proof not found or access denied.');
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
if (str_starts_with($storedPath, 'uploads/')) {
    $targetDiskPath = uploads_path(substr($storedPath, 8));
} elseif (str_starts_with($storedPath, 'evidence/')) {
    $targetDiskPath = uploads_path($storedPath);
} else {
    $targetDiskPath = $evidenceRoot . DIRECTORY_SEPARATOR . basename($storedPath);
}

$realPath = realpath($targetDiskPath);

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

header('Content-Type: ' . $detectedMime);
header('Content-Length: ' . $fileSize);
header('X-Content-Type-Options: nosniff');
header('Cache-Control: private, no-transform, no-store, must-revalidate');
header('Pragma: no-cache');
header('Expires: 0');
header('Content-Disposition: inline; filename="' . $safeFilename . '"');

readfile($realPath);
exit;
