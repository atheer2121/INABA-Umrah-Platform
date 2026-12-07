<?php
/**
 * INABA (إنابة) — REST API: Completion Certificate Endpoint
 * Method: GET /api/v1/requester/certificate.php?id={id}&download={0|1}
 * Header: Authorization: Bearer <session_id>
 * Provides certificate metadata or streams verified binary PDF with strict ownership and path containment.
 */

require_once __DIR__ . '/../helpers.php';

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    api_response(false, 'Method Not Allowed', null, ['method' => ['Only GET is allowed.']], 405);
}

$auth = api_require_role('requester');
$requesterId = (int)$auth['user']['id'];

$certId = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$requestId = isset($_GET['request_id']) ? (int)$_GET['request_id'] : 0;
$isDownload = isset($_GET['download']) && $_GET['download'] === '1';

if ($certId <= 0 && $requestId <= 0) {
    api_response(false, __('req_cert_not_found', 'معرف الشهادة أو الطلب غير صالح.'), null, [
        'id' => [__('req_cert_not_found', 'يرجى تحديد الشهادة المطلوبة.')],
    ], 422);
}

try {
    $certService = new AdminCertificateService();

    if ($certId > 0) {
        $cert = $certService->getCertificateForRequester($certId, $requesterId);
    } else {
        $cert = $certService->getCertificateByRequestIdForRequester($requestId, $requesterId);
    }

    if (!$cert || ($cert['request_status'] ?? '') !== 'completed') {
        api_response(false, __('req_cert_not_found', 'الشهادة غير متوفرة أو لم يتم استكمال الطلب بعد.'), null, [
            'certificate' => [__('req_cert_not_found', 'الشهادة غير متوفرة.')],
        ], 404);
    }

    $certUploadDir = uploads_path('certificates');
    if (!is_dir($certUploadDir)) {
        @mkdir($certUploadDir, 0755, true);
    }
    $certDir = realpath($certUploadDir);
    $pdfRelativePath = $cert['certificate_pdf_path'] ?? '';
    $hasPdf = false;
    $realPdfPath = null;

    if (!empty($pdfRelativePath) && $certDir) {
        $safePrefix = rtrim($certDir, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR;
        $stored = ltrim($pdfRelativePath, '/\\');
        if (str_starts_with($stored, 'uploads/certificates/')) {
            $candidate = uploads_path(substr($stored, 8));
        } elseif (str_starts_with($stored, 'certificates/')) {
            $candidate = uploads_path($stored);
        } else {
            $candidate = $certDir . DIRECTORY_SEPARATOR . basename($stored);
        }

        $resolved = realpath($candidate);
        if ($resolved && is_file($resolved) && str_starts_with($resolved, $safePrefix)) {
            $hasPdf = true;
            $realPdfPath = $resolved;
        }
    }

    // If PDF does not exist on disk, generate it dynamically using canonical mPDF engine
    if (!$hasPdf || !$realPdfPath) {
        if (AdminCertificateService::isPdfGeneratorAvailable()) {
            $genResult = $certService->generatePdfCertificate($cert);
            if ($genResult['success'] && !empty($genResult['absolute_path']) && is_file($genResult['absolute_path'])) {
                $hasPdf = true;
                $realPdfPath = $genResult['absolute_path'];
                if (!empty($genResult['relative_path'])) {
                    $pdo = Database::getConnection();
                    $updateStmt = $pdo->prepare('UPDATE `completion_certificates` SET `certificate_pdf_path` = :path WHERE `id` = :id');
                    $updateStmt->execute([
                        ':path' => $genResult['relative_path'],
                        ':id'   => (int)$cert['id'],
                    ]);
                }
            }
        }
    }

    if ($isDownload) {
        if (!$hasPdf || !$realPdfPath) {
            api_response(false, __('req_cert_not_found_desc', 'ملف الشهادة الرقمي غير متوفر حالياً للتنزيل.'), null, [
                'file' => [__('req_cert_not_found_desc', 'ملف PDF غير موجود على الخادم.')],
            ], 404);
        }

        $safeNumber = preg_replace('/[^a-zA-Z0-9_\-]/', '_', (string)$cert['certificate_number']);
        $downloadName = 'INABA-Certificate-' . $safeNumber . '.pdf';
        $fileSize = filesize($realPdfPath);

        // Reset response headers for binary PDF streaming
        header_remove('Content-Type');
        while (ob_get_level()) {
            ob_end_clean();
        }
        header('Content-Type: application/pdf');
        header('Content-Disposition: attachment; filename="' . $downloadName . '"');
        header('Content-Length: ' . $fileSize);
        header('X-Content-Type-Options: nosniff');
        header('Cache-Control: private, no-transform, no-store, must-revalidate');
        header('Pragma: no-cache');
        header('Expires: 0');

        readfile($realPdfPath);
        exit;
    }

    // JSON metadata response
    api_response(true, 'Certificate retrieved successfully', [
        'id'                     => (int)$cert['id'],
        'certificate_number'     => (string)$cert['certificate_number'],
        'request_id'             => (int)$cert['request_id'],
        'request_number'         => (string)$cert['request_number'],
        'beneficiary_name'       => (string)$cert['beneficiary_name'],
        'beneficiary_condition'  => (string)$cert['beneficiary_condition'],
        'performer_name'         => (string)($cert['performer_name'] ?? ''),
        'execution_completed_at' => !empty($cert['execution_completed_at']) ? (string)$cert['execution_completed_at'] : null,
        'issued_at'              => (string)$cert['issued_at'],
        'verification_hash_qr'   => (string)$cert['verification_hash_qr'],
        'has_pdf'                => $hasPdf,
    ], [], 200);

} catch (Throwable $e) {
    error_log('API Error in requester/certificate.php: ' . $e->getMessage());
    api_response(false, __('req_err_action_failed', 'حدث خطأ أثناء تحميل الشهادة.'), null, [
        'error' => [__('req_err_action_failed', 'تعذر استرجاع بيانات الشهادة حالياً.')],
    ], 500);
}
