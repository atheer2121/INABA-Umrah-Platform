<?php
/**
 * INABA (إنابة) — Performer Secure Certificate Handler & Viewer
 *
 * Secure authenticated streaming and inline viewing of completion certificates
 * for authorized performers.
 * Prevents direct filesystem exposure, directory traversal, and unauthorized access.
 */

require_once __DIR__ . '/../bootstrap.php';

// 1. Strict Performer Authorization
RequirePerformer::handle();
$userId = (int)Auth::id();

$certId = (int)($_GET['id'] ?? 0);
$requestId = (int)($_GET['request_id'] ?? 0);
$isDownload = isset($_GET['download']) && $_GET['download'] === '1';

if ($certId <= 0 && $requestId <= 0) {
    http_response_code(400);
    exit('Invalid certificate request.');
}

// 2. Authoritative Relational Guard:
// The certificate must be linked to a request assigned to and completed by this performer.
$pdo = Database::getConnection();
if ($certId > 0) {
    $stmt = $pdo->prepare('
        SELECT 
            cc.`id`,
            cc.`request_id`,
            cc.`certificate_number`,
            cc.`certificate_pdf_path`,
            ur.`request_number`,
            b.`full_name` AS `beneficiary_name`
        FROM `completion_certificates` cc
        JOIN `umrah_requests` ur ON cc.`request_id` = ur.`id`
        JOIN `beneficiaries` b ON ur.`beneficiary_id` = b.`id`
        JOIN `request_assignments` ra ON ra.`request_id` = ur.`id`
        WHERE cc.`id` = :cid 
          AND ra.`performer_id` = :pid 
          AND ra.`assignment_status` = "completed"
        LIMIT 1
    ');
    $stmt->execute([':cid' => $certId, ':pid' => $userId]);
} else {
    $stmt = $pdo->prepare('
        SELECT 
            cc.`id`,
            cc.`request_id`,
            cc.`certificate_number`,
            cc.`certificate_pdf_path`,
            ur.`request_number`,
            b.`full_name` AS `beneficiary_name`
        FROM `completion_certificates` cc
        JOIN `umrah_requests` ur ON cc.`request_id` = ur.`id`
        JOIN `beneficiaries` b ON ur.`beneficiary_id` = b.`id`
        JOIN `request_assignments` ra ON ra.`request_id` = ur.`id`
        WHERE cc.`request_id` = :rid 
          AND ra.`performer_id` = :pid 
          AND ra.`assignment_status` = "completed"
        LIMIT 1
    ');
    $stmt->execute([':rid' => $requestId, ':pid' => $userId]);
}

$cert = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$cert || empty($cert['certificate_pdf_path'])) {
    http_response_code(404);
    exit('Certificate not found or access denied.');
}

// 3. Strict Filesystem Sandbox & Directory Traversal Protection
$certDir = uploads_path('certificates');

if (!is_dir($certDir)) {
    http_response_code(404);
    exit('Certificate storage directory unavailable.');
}

$certRoot = realpath($certDir);
if (!$certRoot) {
    http_response_code(404);
    exit('Certificate storage directory unavailable.');
}

$prefix = rtrim($certRoot, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR;

$storedPath = ltrim((string)$cert['certificate_pdf_path'], '/\\');
if (str_starts_with($storedPath, 'uploads/')) {
    $targetDiskPath = uploads_path(substr($storedPath, 8));
} elseif (str_starts_with($storedPath, 'certificates/')) {
    $targetDiskPath = uploads_path($storedPath);
} else {
    $targetDiskPath = $certRoot . DIRECTORY_SEPARATOR . basename($storedPath);
}

$realPath = realpath($targetDiskPath);

if (!$realPath || !is_file($realPath) || !str_starts_with($realPath, $prefix)) {
    http_response_code(404);
    exit('Physical certificate file not found or access denied.');
}

// 4. Secure File Serving
$safeCertNumber = preg_replace('/[^A-Za-z0-9_-]/', '_', (string)($cert['certificate_number'] ?? 'INABA_CERT'));
$filename = 'certificate_' . $safeCertNumber . '.pdf';
$disposition = $isDownload ? 'attachment' : 'inline';

header('Content-Type: application/pdf');
header('Content-Disposition: ' . $disposition . '; filename="' . $filename . '"');
header('Content-Length: ' . filesize($realPath));
header('X-Content-Type-Options: nosniff');
header('Cache-Control: private, no-transform, no-store, must-revalidate');
header('Pragma: no-cache');
header('Expires: 0');

readfile($realPath);
exit;
