<?php
/**
 * INABA (إنابة) — REST API: Needs Update Request Resubmission Endpoint
 * Method: POST /api/v1/requester/resubmit-request.php
 * Content-Type: multipart/form-data
 * Header: Authorization: Bearer <session_id>
 * Submits corrections and replacement documents for requests in 'needs_update' status, transitioning back to 'under_review'.
 */

require_once __DIR__ . '/../helpers.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    api_response(false, 'Method Not Allowed', null, ['method' => ['Only POST is allowed.']], 405);
}

$auth = api_require_role('requester');
$requesterId = (int)$auth['user']['id'];

$requestId = isset($_POST['request_id']) ? (int)$_POST['request_id'] : 0;
if ($requestId <= 0) {
    api_response(false, __('req_not_found', 'معرف الطلب غير صالح.'), null, [
        'request_id' => [__('req_not_found', 'يرجى تحديد رقم الطلب.')],
    ], 422);
}

try {
    $requesterService = new RequesterService();

    $formData = [
        'relationship_to_beneficiary' => trim((string)($_POST['relationship_to_beneficiary'] ?? '')),
        'preferred_period'            => trim((string)($_POST['preferred_period'] ?? 'asap')),
        'proxy_reason'                => trim((string)($_POST['proxy_reason'] ?? '')),
        'special_supplications'       => trim((string)($_POST['special_supplications'] ?? '')),
    ];

    $result = $requesterService->resubmitNeedsUpdateRequest(
        $requestId,
        $requesterId,
        $formData,
        $_FILES
    );

    if (!empty($result['not_found'])) {
        api_response(false, __('req_not_found', 'الطلب غير موجود أو غير مسجل في حسابك.'), null, [
            'request' => [__('req_not_found', 'الطلب غير موجود.')],
        ], 404);
    }

    if (!empty($result['status_changed'])) {
        api_response(false, __('req_err_status_changed', 'حالة الطلب تغيرت ولم تعد بانتظار التحديث.'), null, [
            'status' => [__('req_err_status_changed', 'لا يمكن تعديل هذا الطلب حالياً.')],
        ], 409);
    }

    if (!$result['success']) {
        $errors = $result['errors'] ?? [];
        if (!empty($result['error']) && empty($errors['general'])) {
            $errors['general'] = [$result['error']];
        }
        api_response(false, $result['error'] ?? __('auth_validation_failed', 'تعذر استكمال تصحيح الطلب.'), null, $errors, 422);
    }

    api_response(true, __('req_correction_success', 'تم إرسال التحديثات والمستندات بنجاح وإعادة الطلب للمراجعة.'), [
        'request_id'     => $requestId,
        'current_status' => 'under_review',
    ], [], 200);

} catch (Throwable $e) {
    error_log('API Error in requester/resubmit-request.php: ' . $e->getMessage());
    api_response(false, __('req_err_action_failed', 'حدث خطأ أثناء إعادة إرسال الطلب.'), null, [
        'error' => [__('req_err_action_failed', 'تعذر استكمال العملية حالياً.')],
    ], 500);
}
