<?php
/**
 * INABA (إنابة) — REST API: Public Certificate Verification Endpoint
 * Method: GET or POST /api/v1/verify-certificate.php?token={64_hex_token} or {"token": "..."}
 * Mirrors the canonical website/verify-certificate.php security and data contracts.
 * Privacy-Safe: Returns only official verification metadata, never exposing contact info or payment data.
 */

require_once __DIR__ . '/helpers.php';

if (!in_array($_SERVER['REQUEST_METHOD'], ['GET', 'POST'], true)) {
    api_response(false, 'Method Not Allowed', null, ['method' => ['Only GET or POST is allowed.']], 405);
}

$input = api_get_json_input();
$token = trim((string)($_GET['token'] ?? $input['token'] ?? $_GET['code'] ?? $input['code'] ?? ''));

if ($token === '') {
    api_response(false, __('verify_err_empty_token', 'يرجى إدخال رمز التحقق الرقمي المشفر.'), null, [
        'token' => [__('verify_err_empty_token', 'رمز التحقق مطلوب.')],
    ], 422);
}

try {
    $certRepo = new AdminCertificateRepository();
    $cert = null;

    // 1. Primary verification: 64-character hexadecimal security hash token (unguessable 256-bit hash)
    if (preg_match('/^[a-f0-9]{64}$/i', $token)) {
        $cert = $certRepo->getCertificateByToken($token);
    } else {
        // 2. Secondary verification fallback: certificate number format (e.g. CERT-INB-2026-...)
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare('
            SELECT 
                cc.`id`,
                cc.`certificate_number`,
                cc.`issued_at`,
                cc.`verification_hash_qr`,
                ur.`id` AS `request_id`,
                ur.`request_number`,
                ur.`current_status` AS `request_status`,
                b.`full_name` AS `beneficiary_name`,
                b.`condition_type` AS `beneficiary_condition`,
                ra.`completed_at` AS `execution_completed_at`
            FROM `completion_certificates` cc
            INNER JOIN `umrah_requests` ur ON cc.`request_id` = ur.`id`
            INNER JOIN `beneficiaries` b ON ur.`beneficiary_id` = b.`id`
            LEFT JOIN `request_assignments` ra ON ra.`request_id` = ur.`id` AND ra.`assignment_status` = "completed"
            WHERE cc.`certificate_number` = :cert_num
              AND ur.`current_status` = "completed"
            LIMIT 1
        ');
        $stmt->execute([':cert_num' => $token]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($row) {
            $cert = $row;
        }
    }

    if (!$cert) {
        api_response(false, __('verify_invalid_desc', 'رمز التحقق المدخل غير صحيح أو لم يتم العثور على شهادة إتمام معتمدة مطابقة.'), null, [
            'token' => [__('verify_invalid_title', 'شهادة غير مسجلة أو غير معتمدة')],
        ], 404);
    }

    // Determine condition label
    $conditionKey = 'cond_' . ($cert['beneficiary_condition'] ?? '');
    $conditionLabel = __($conditionKey, (string)($cert['beneficiary_condition'] ?? ''));

    api_response(true, __('verify_valid_title', 'شهادة إتمام معتمدة وموثقة رسمياً'), [
        'id'                     => (int)$cert['id'],
        'certificate_number'     => (string)$cert['certificate_number'],
        'request_number'         => (string)$cert['request_number'],
        'beneficiary_name'       => (string)$cert['beneficiary_name'],
        'beneficiary_condition'  => $conditionLabel,
        'execution_completed_at' => !empty($cert['execution_completed_at']) ? (string)$cert['execution_completed_at'] : null,
        'issued_at'              => (string)$cert['issued_at'],
        'verification_hash_qr'   => (string)$cert['verification_hash_qr'],
        'is_verified'            => true,
    ], [], 200);

} catch (Throwable $e) {
    error_log('API Error in verify-certificate.php: ' . $e->getMessage());
    api_response(false, __('req_err_action_failed', 'حدث خطأ أثناء التحقق من الشهادة.'), null, [
        'general' => [$e->getMessage()],
    ], 500);
}

