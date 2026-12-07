<?php
/**
 * INABA (إنابة) — REST API: Request Details Endpoint
 * Method: GET /api/v1/requester/request-details.php?id={id}
 * Header: Authorization: Bearer <session_id>
 * Returns complete lifecycle and execution data for an authenticated requester-owned request.
 */

require_once __DIR__ . '/../helpers.php';

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    api_response(false, 'Method Not Allowed', null, ['method' => ['Only GET is allowed.']], 405);
}

$auth = api_require_role('requester');
$requesterId = (int)$auth['user']['id'];

$requestId = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($requestId <= 0) {
    api_response(false, __('req_not_found', 'الطلب غير موجود.'), null, [
        'id' => [__('req_not_found', 'معرف الطلب غير صالح.')],
    ], 404);
}

try {
    $requesterService = new RequesterService();
    $details = $requesterService->getRequestDetails($requestId, $requesterId);

    if (!$details) {
        api_response(false, __('req_not_found', 'الطلب غير موجود أو غير مسجل في حسابك.'), null, [
            'request' => [__('req_not_found', 'الطلب غير موجود.')],
        ], 404);
    }

    $rawReq = $details['request'];

    // 1. Privacy-filtered Request Core DTO
    $requestData = [
        'id'                          => (int)$rawReq['id'],
        'request_number'              => (string)$rawReq['request_number'],
        'beneficiary_id'              => (int)$rawReq['beneficiary_id'],
        'beneficiary_name'            => (string)($rawReq['beneficiary_name'] ?? ''),
        'beneficiary_condition'       => (string)($rawReq['beneficiary_condition'] ?? ''),
        'beneficiary_country'         => (string)($rawReq['beneficiary_country'] ?? ''),
        'beneficiary_city'            => !empty($rawReq['beneficiary_city']) ? (string)$rawReq['beneficiary_city'] : null,
        'relationship_to_beneficiary' => (string)($rawReq['relationship_to_beneficiary'] ?? ''),
        'proxy_reason'                => (string)($rawReq['proxy_reason'] ?? ''),
        'preferred_period'            => (string)($rawReq['preferred_period'] ?? 'asap'),
        'special_supplications'       => !empty($rawReq['special_supplications']) ? (string)$rawReq['special_supplications'] : null,
        'current_status'              => (string)($rawReq['current_status'] ?? 'new'),
        'created_at'                  => (string)($rawReq['created_at'] ?? ''),
        'updated_at'                  => (string)($rawReq['updated_at'] ?? ''),
    ];

    // 2. Safe Status History
    $historyData = [];
    foreach ($details['history'] as $h) {
        $historyData[] = [
            'id'                     => (int)$h['id'],
            'old_status'             => !empty($h['old_status']) ? (string)$h['old_status'] : null,
            'new_status'             => (string)$h['new_status'],
            'change_reason_or_notes' => !empty($h['change_reason_or_notes']) ? (string)$h['change_reason_or_notes'] : null,
            'created_at'             => (string)$h['created_at'],
        ];
    }

    // 3. Safe Documents Metadata (Never expose raw filesystem paths)
    $documentsData = [];
    foreach ($details['documents'] as $doc) {
        $documentsData[] = [
            'id'                  => (int)$doc['id'],
            'document_type'       => (string)$doc['document_type'],
            'file_name'           => (string)$doc['file_name'],
            'file_size_kb'        => (int)($doc['file_size_kb'] ?? 0),
            'mime_type'           => (string)($doc['mime_type'] ?? ''),
            'verification_status' => (string)($doc['verification_status'] ?? 'pending'),
            'uploaded_at'         => (string)($doc['uploaded_at'] ?? ''),
        ];
    }

    // 4. Safe 4-Step Progress
    $stepProgressData = [];
    foreach ($details['step_progress'] as $sp) {
        $stepProgressData[] = [
            'id'                     => (int)$sp['id'],
            'step_id'                => (int)($sp['step_id'] ?? 0),
            'step_order'             => (int)($sp['step_order'] ?? 0),
            'step_name_ar'           => (string)($sp['step_name_ar'] ?? ''),
            'step_name_en'           => (string)($sp['step_name_en'] ?? ''),
            'step_status'            => (string)($sp['step_status'] ?? 'pending'),
            'started_at'             => !empty($sp['started_at']) ? (string)$sp['started_at'] : null,
            'completed_at'           => !empty($sp['completed_at']) ? (string)$sp['completed_at'] : null,
            'is_supervisor_approved' => !empty($sp['supervisor_verified_at']),
        ];
    }

    // 5. Safe Verified Evidences (Relational, only verified or supervisor approved evidence shown; no raw paths)
    $evidencesData = [];
    foreach ($details['evidences'] as $ev) {
        $evidencesData[] = [
            'id'                  => (int)$ev['id'],
            'step_progress_id'    => (int)$ev['step_progress_id'],
            'file_type'           => (string)$ev['file_type'],
            'caption'             => !empty($ev['caption']) ? (string)$ev['caption'] : null,
            'captured_at'         => (string)$ev['captured_at'],
            'verification_status' => (string)$ev['verification_status'],
            'uploaded_at'         => (string)$ev['uploaded_at'],
        ];
    }

    // 6. Safe Assignment Summary (No personal contact data)
    $assignmentData = null;
    if (!empty($details['assignment'])) {
        $rawAssign = $details['assignment'];
        $assignmentData = [
            'assignment_status' => (string)($rawAssign['assignment_status'] ?? 'assigned'),
            'assigned_at'       => !empty($rawAssign['assigned_at']) ? (string)$rawAssign['assigned_at'] : null,
            'responded_at'      => !empty($rawAssign['responded_at']) ? (string)$rawAssign['responded_at'] : null,
            'completed_at'      => !empty($rawAssign['completed_at']) ? (string)$rawAssign['completed_at'] : null,
        ];
    }

    // 7. Safe Payment Summary
    $paymentData = null;
    if (!empty($details['payment'])) {
        $rawPay = $details['payment'];
        $paymentData = [
            'id'                    => (int)$rawPay['id'],
            'amount'                => (string)$rawPay['amount'],
            'currency'              => (string)($rawPay['currency'] ?? 'SAR'),
            'payment_method'        => (string)$rawPay['payment_method'],
            'transaction_reference' => (string)$rawPay['transaction_reference'],
            'payment_status'        => (string)$rawPay['payment_status'],
            'paid_at'               => !empty($rawPay['paid_at']) ? (string)$rawPay['paid_at'] : null,
        ];
    }

    // 8. Safe Certificate Summary (Never expose certificate_pdf_path)
    $certificateData = null;
    if (!empty($details['certificate'])) {
        $rawCert = $details['certificate'];
        $certificateData = [
            'id'                   => (int)$rawCert['id'],
            'certificate_number'   => (string)$rawCert['certificate_number'],
            'issued_at'            => (string)$rawCert['issued_at'],
            'verification_hash_qr' => (string)$rawCert['verification_hash_qr'],
        ];
    }

    // 9. Cancellation Policy
    $cancelPolicy = $details['cancellation_policy'] ?? ['can_cancel' => false];

    // 10. Payment Eligibility
    $paymentEligibility = $details['payment_eligibility'] ?? ['is_eligible' => false];

    api_response(true, 'Request details retrieved successfully', [
        'request'             => $requestData,
        'history'             => $historyData,
        'documents'           => $documentsData,
        'step_progress'       => $stepProgressData,
        'evidences'           => $evidencesData,
        'assignment'          => $assignmentData,
        'payment'             => $paymentData,
        'certificate'         => $certificateData,
        'cancellation_policy' => $cancelPolicy,
        'payment_eligibility' => $paymentEligibility,
    ], [], 200);

} catch (Throwable $e) {
    error_log('API Error in requester/request-details.php: ' . $e->getMessage());
    api_response(false, __('req_err_action_failed', 'حدث خطأ أثناء تحميل تفاصيل الطلب.'), null, [
        'error' => [__('req_err_action_failed', 'تعذر استرجاع تفاصيل الطلب حالياً.')],
    ], 500);
}
