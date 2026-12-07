<?php
/**
 * INABA (إنابة) — Admin Secure Document Viewer
 * Authoritative Admin-only endpoint for streaming performer verification documents.
 * Protects documents from direct unauthorized access and path traversal.
 */

require_once __DIR__ . '/../../bootstrap.php';

// Enforce Admin or Supervisor access to Performer Document Inspection
RequireRole::handle(['admin', 'supervisor']);

$docId = (int)($_GET['id'] ?? 0);
if ($docId <= 0) {
    http_response_code(400);
    exit('Invalid document ID.');
}

$performerService = new AdminPerformerService();
$doc = $performerService->getDocumentForViewing($docId);

if (!$doc || empty($doc['file_path'])) {
    http_response_code(404);
    exit('Document not found.');
}

// Security: Canonicalize performer documents storage root (Strictly Read-Only: No filesystem creation)
$documentsDir = uploads_path('performers/documents');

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
} elseif (str_starts_with($storedPath, 'performers/documents/')) {
    $targetDiskPath = uploads_path($storedPath);
} else {
    $targetDiskPath = $documentsRoot . DIRECTORY_SEPARATOR . basename($storedPath);
}

$realPath = realpath($targetDiskPath);

// Strict containment check:
// Reject missing realpath, non-file targets, directory traversal, or escape outside performer documents root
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

$filename = preg_replace('/[^a-zA-Z0-9_\-\.]/', '_', $doc['file_name'] ?? 'document');

// Send secure streaming headers
header('Content-Type: ' . $contentType);
header('Content-Disposition: inline; filename="' . $filename . '"');
header('Content-Length: ' . filesize($realPath));
header('X-Content-Type-Options: nosniff');
header('Cache-Control: private, max-age=3600');

// Stream file content safely
readfile($realPath);
exit;
