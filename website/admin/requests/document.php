<?php
/**
 * INABA (إنابة) — Admin Secure Request Document Viewer
 * Authoritative Admin-only endpoint for streaming Umrah request supporting documents.
 * Strictly read-only; protects files from path traversal and unauthorized exposure.
 */

require_once __DIR__ . '/../../bootstrap.php';

// Enforce Admin or Supervisor access to Umrah Request Document Inspection
RequireRole::handle(['admin', 'supervisor']);

$docId = (int)($_GET['id'] ?? 0);
if ($docId <= 0) {
    http_response_code(400);
    exit('Invalid document ID.');
}

$requestService = new AdminRequestService();
$doc = $requestService->getDocumentForViewing($docId);

if (!$doc || empty($doc['file_path'])) {
    http_response_code(404);
    exit('Document not found.');
}

// Security: Canonicalize request documents storage root (Strictly Read-Only: No filesystem creation)
$documentsDir = uploads_path('requests/documents');

if (!is_dir($documentsDir)) {
    http_response_code(404);
    exit('Document storage directory unavailable.');
}

$documentsRoot = realpath($documentsDir);
if (!$documentsRoot) {
    http_response_code(404);
    exit('Document storage directory unavailable.');
}

// Separator-safe containment prefix
$prefix = rtrim($documentsRoot, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR;

// Resolve target disk path solely from trusted database record
$storedPath = ltrim((string)$doc['file_path'], '/\\');
if (str_starts_with($storedPath, 'uploads/')) {
    $targetDiskPath = uploads_path(substr($storedPath, 8));
} elseif (str_starts_with($storedPath, 'requests/documents/')) {
    $targetDiskPath = uploads_path($storedPath);
} else {
    $targetDiskPath = $documentsRoot . DIRECTORY_SEPARATOR . basename($storedPath);
}

$realPath = realpath($targetDiskPath);

// Strict containment check:
// Reject missing realpath, non-file targets, directory traversal, or escape outside request documents root
if (!$realPath || !is_file($realPath) || !str_starts_with($realPath, $prefix)) {
    http_response_code(404);
    exit('Physical document file not found or access denied.');
}

// Security: Validate MIME type against allowed safe types
$allowedMimes = [
    'application/pdf' => 'application/pdf',
    'image/jpeg'      => 'image/jpeg',
    'image/jpg'       => 'image/jpeg',
    'image/png'       => 'image/png',
    'image/webp'      => 'image/webp',
];

$mime = $doc['mime_type'] ?? '';
$contentType = $allowedMimes[strtolower($mime)] ?? 'application/octet-stream';

$filename = preg_replace('/[^a-zA-Z0-9_\-\.]/', '_', $doc['file_name'] ?? 'request_document');

// Clear any active output buffers to guarantee binary stream integrity
while (ob_get_level()) {
    ob_end_clean();
}

// Send secure streaming headers
header_remove('Content-Type');
header('Content-Type: ' . $contentType);
header('Content-Disposition: inline; filename="' . $filename . '"');
header('Content-Length: ' . filesize($realPath));
header('X-Content-Type-Options: nosniff');
header('Cache-Control: private, max-age=3600');

// Stream file content safely
readfile($realPath);
exit;
