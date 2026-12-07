<?php
/**
 * INABA (إنابة) — REST API: Request Cancellation Endpoint
 * Method: POST /api/v1/requester/cancel-request.php
 * Header: Authorization: Bearer <session_id>
 * Cancels an eligible requester-owned request adhering to canonical cancellation policy and audit logging.
 */

require_once __DIR__ . '/../helpers.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    api_response(false, 'Method Not Allowed', null, ['method' => ['Only POST is allowed.']], 405);
}

$auth = api_require_role('requester');
$requesterId = (int)$auth['user']['id'];

$input = api_get_json_input();
$requestId = (int)($input['request_id'] ?? 0);
if ($requestId <= 0) {
    api_response(false, __('req_not_found', 'معرف الطلب غير صالح.'), null, [
        'request_id' => [__('req_not_found', 'يرجى تحديد رقم الطلب.')],
    ], 422);
}

$reason = (string)($input['cancellation_reason'] ?? $input['reason'] ?? '');
$confirmed = !empty($input['confirm_cancellation']) || !empty($input['confirmed']);

try {
    $requesterService = new RequesterService();

    // Verify ownership and fetch details for policy check
    $details = $requesterService->getRequestDetails($requestId, $requesterId);
    if (!$details) {
        api_response(false, __('req_not_found', 'الطلب غير موجود أو غير مسجل في حسابك.'), null, [
            'request' => [__('req_not_found', 'الطلب غير موجود.')],
        ], 404);
    }

    $cancelPolicy = $details['cancellation_policy'] ?? $requesterService->canRequesterCancelRequest(
        $details['request'],
        $details['assignment'],
        $details['payment']
    );

    if (empty($cancelPolicy['can_cancel'])) {
        $msg = !empty($cancelPolicy['reason_key']) ? __($cancelPolicy['reason_key']) : __('req_cancel_err_status_blocked', 'لا يمكن إلغاء هذا الطلب وفقاً لسياسة الإلغاء المعتمدة.');
        api_response(false, $msg, null, [
            'cancellation' => [$msg],
        ], 400);
    }

    $result = $requesterService->cancelRequest(
        $requestId,
        $requesterId,
        $reason,
        $confirmed
    );

    if (!$result['success']) {
        $errors = $result['errors'] ?? [];
        if (!empty($result['error']) && empty($errors['general'])) {
            $errors['general'] = [$result['error']];
        }
        api_response(false, $result['error'] ?? __('req_err_action_failed', 'تعذر إلغاء الطلب.'), null, $errors, 422);
    }

    api_response(true, __('req_cancel_success', 'تم إلغاء الطلب بنجاح.'), [
        'request_id'     => $requestId,
        'current_status' => 'cancelled',
    ], [], 200);

} catch (Throwable $e) {
    error_log('API Error in requester/cancel-request.php: ' . $e->getMessage());
    api_response(false, __('req_err_action_failed', 'حدث خطأ أثناء إلغاء الطلب.'), null, [
        'error' => [__('req_err_action_failed', 'تعذر استكمال عملية الإلغاء حالياً.')],
    ], 500);
}
