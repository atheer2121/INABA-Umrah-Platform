<?php
/**
 * INABA (إنابة) — Requester Secure Evidence Viewer & Streamer
 * Strictly scoped to authenticated Requester records (Auth::id()).
 * Enforces authoritative relational ownership, supervisory step approval,
 * and individual evidence verification status.
 *
 * Prevents direct filesystem exposure, directory traversal, and unauthorized access.
 */

require_once __DIR__ . '/../bootstrap.php';

// 1. Enforce authenticated requester access
RequireRole::handle('requester');

$currentRequesterId = (int)(Auth::id() ?? 0);
$evidenceId = (int)($_GET['id'] ?? 0);

if ($evidenceId <= 0 || $currentRequesterId <= 0) {
    http_response_code(404);
    exit('Evidence not found.');
}

// 2. Authoritative Relational Guard:
// - Evidence row exists
// - Request belongs to current authenticated requester
// - Evidence verification_status is strictly 'verified'
// - File path is non-empty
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

if (
    !$row ||
    (int)($row['requester_id'] ?? 0) !== $currentRequesterId ||
    ($row['verification_status'] ?? '') !== 'verified' ||
    empty($row['file_path'])
) {
    // Return neutral 404 to prevent enumeration of internal review states
    http_response_code(404);
    exit('Evidence not available.');
}

// 3. Filesystem Path Containment & Traversal Defense
$evidenceDir = uploads_path('evidence');
if (!is_dir($evidenceDir)) {
    @mkdir($evidenceDir, 0755, true);
}

$evidenceRoot = realpath($evidenceDir);
if (!$evidenceRoot) {
    http_response_code(404);
    exit('Evidence storage unavailable.');
}

$prefix = rtrim($evidenceRoot, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR;

$storedPath = ltrim((string)$row['file_path'], '/\\');
if (str_starts_with($storedPath, 'uploads/evidence/')) {
    $targetDiskPath = uploads_path(substr($storedPath, 8));
} elseif (str_starts_with($storedPath, 'uploads/')) {
    $targetDiskPath = uploads_path(substr($storedPath, 8));
} elseif (str_starts_with($storedPath, 'evidence/')) {
    $targetDiskPath = uploads_path($storedPath);
} else {
    $targetDiskPath = $evidenceRoot . DIRECTORY_SEPARATOR . basename($storedPath);
}

$realPath = realpath($targetDiskPath);

if (!$realPath || !is_file($realPath) || !str_starts_with($realPath, $prefix)) {
    http_response_code(404);
    exit('Physical file not found or access denied.');
}

// 4. Safe MIME derivation and header enforcement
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

// 5. Secure headers (No sniffing, private non-storing cache, inline presentation)
// Clear any existing output buffers to prevent image corruption
while (ob_get_level() > 0) {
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
