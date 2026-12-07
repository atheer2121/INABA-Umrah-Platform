<?php
/**
 * INABA (إنابة) — REST API: Admin & Supervisor Authenticated Document Streaming Endpoint
 * Method: GET /api/v1/admin/document.php?id={doc_id}&type={request|performer}
 * Header: Authorization: Bearer <session_id>
 * Role Requirement: 'admin' or 'supervisor'
 *
 * Securely streams sensitive legal, medical, and identity supporting documents.
 * Protects documents from direct web exposure (enforced by directory .htaccess)
 * and verifies Bearer token authentication and path containment.
 */

require_once __DIR__ . '/../helpers.php';

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    api_response(false, 'Method Not Allowed', null, ['method' => ['Only GET is allowed.']], 405);
}

// Authenticate via Bearer token
$auth = api_require_auth();
$roles = $auth['roles'] ?? [];

if (!in_array('admin', $roles, true) && !in_array('supervisor', $roles, true)) {
    api_response(false, 'Access denied', null, [
        'auth' => ['Administrator or supervisor role required to view supporting documents.'],
    ], 403);
}

$docId = (int)($_GET['id'] ?? 0);
if ($docId <= 0) {
    api_response(false, 'Invalid document ID', null, ['id' => ['Document ID must be greater than zero.']], 400);
}

$docType = trim((string)($_GET['type'] ?? 'request'));

try {
    $pdo = Database::getConnection();

    if ($docType === 'performer') {
        $stmt = $pdo->prepare('
            SELECT `id`, `performer_profile_id`, `document_type`, `file_path`, `file_name`, `mime_type`
            FROM `performer_documents`
            WHERE `id` = :id
            LIMIT 1
        ');
        $stmt->execute([':id' => $docId]);
        $doc = $stmt->fetch(PDO::FETCH_ASSOC);

        $storageSubdir = 'performers/documents';
    } else {
        $stmt = $pdo->prepare('
            SELECT `id`, `request_id`, `document_type`, `file_path`, `file_name`, `file_size_kb`, `mime_type`
            FROM `request_documents`
            WHERE `id` = :id
            LIMIT 1
        ');
        $stmt->execute([':id' => $docId]);
        $doc = $stmt->fetch(PDO::FETCH_ASSOC);

        $storageSubdir = 'requests/documents';
    }

    if (!$doc || empty($doc['file_path'])) {
        api_response(false, 'Document not found', null, ['document' => ['The requested document record does not exist.']], 404);
    }

    $uploadsDir = uploads_path();
    if (!is_dir($uploadsDir)) {
        @mkdir($uploadsDir, 0755, true);
    }
    $uploadsRoot = realpath($uploadsDir);
    if (!$uploadsRoot) {
        api_response(false, 'Document storage unavailable', null, ['storage' => ['Storage directory is not accessible.']], 500);
    }

    $safePrefixNorm = strtolower(rtrim(str_replace('/', DIRECTORY_SEPARATOR, $uploadsRoot), DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR);
    $storedPath = ltrim((string)$doc['file_path'], '/\\');

    // Build candidate resolution paths
    $candidates = [];
    if (str_starts_with($storedPath, 'uploads/')) {
        $candidates[] = uploads_path(substr($storedPath, 8));
    }
    $candidates[] = uploads_path($storedPath);
    $candidates[] = uploads_path($storageSubdir . '/' . basename($storedPath));
    $candidates[] = uploads_path('requests/documents/' . basename($storedPath));
    $candidates[] = uploads_path('performers/documents/' . basename($storedPath));
    $candidates[] = uploads_path('documents/' . basename($storedPath));
    $candidates[] = uploads_path(basename($storedPath));

    $realPath = null;
    foreach ($candidates as $cand) {
        $real = realpath($cand);
        if ($real && is_file($real)) {
            $realNorm = strtolower(str_replace('/', DIRECTORY_SEPARATOR, $real));
            if (str_starts_with($realNorm, $safePrefixNorm)) {
                $realPath = $real;
                break;
            }
        }
    }

    if (!$realPath) {
        api_response(false, 'Physical document file not found', null, [
            'file' => ['The document file could not be located on disk.'],
        ], 404);
    }

    // Detect MIME type securely
    $detectedMime = 'application/octet-stream';
    if (class_exists('finfo')) {
        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $detectedMime = strtolower((string)$finfo->file($realPath));
    } elseif (!empty($doc['mime_type'])) {
        $detectedMime = strtolower((string)$doc['mime_type']);
    }

    $allowedMimes = [
        'application/pdf' => 'pdf',
        'image/jpeg'      => 'jpg',
        'image/jpg'       => 'jpg',
        'image/png'       => 'png',
        'image/webp'      => 'webp',
    ];

    if (!isset($allowedMimes[$detectedMime])) {
        // Fallback for file extension
        $ext = strtolower(pathinfo($realPath, PATHINFO_EXTENSION));
        if ($ext === 'pdf') {
            $detectedMime = 'application/pdf';
        } elseif (in_array($ext, ['jpg', 'jpeg'], true)) {
            $detectedMime = 'image/jpeg';
        } elseif ($ext === 'png') {
            $detectedMime = 'image/png';
        } elseif ($ext === 'webp') {
            $detectedMime = 'image/webp';
        } else {
            api_response(false, 'Unsupported document type', null, ['mime' => ['The document format is not supported for streaming.']], 415);
        }
    }

    $fileSize = (int)filesize($realPath);
    $filename = preg_replace('/[^a-zA-Z0-9_\-\.]/', '_', (string)($doc['file_name'] ?? 'document'));

    // Clear output buffers
    while (ob_get_level()) {
        ob_end_clean();
    }

    header_remove('Content-Type');
    header('Content-Type: ' . $detectedMime);
    header('Content-Length: ' . $fileSize);
    header('Content-Disposition: inline; filename="' . $filename . '"');
    header('X-Content-Type-Options: nosniff');
    header('Cache-Control: private, no-transform, no-store, must-revalidate');
    header('Pragma: no-cache');
    header('Expires: 0');

    readfile($realPath);
    exit;

} catch (Throwable $e) {
    error_log('API Error in admin/document.php: ' . $e->getMessage());
    api_response(false, 'Failed to stream document', null, [
        'error' => ['An unexpected server error occurred.'],
    ], 500);
}

