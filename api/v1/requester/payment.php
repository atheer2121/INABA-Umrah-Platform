<?php
/**
 * INABA (إنابة) — REST API: Request Payment Endpoint
 * Methods: GET, POST /api/v1/requester/payment.php
 * Header: Authorization: Bearer <session_id>
 * Checks eligibility and initiates server-authoritative payment simulation (escrow/bank transfer) for requester requests.
 */

require_once __DIR__ . '/../helpers.php';

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
if (!in_array($method, ['GET', 'POST'], true)) {
    api_response(false, 'Method Not Allowed', null, ['method' => ['Only GET and POST are allowed.']], 405);
}

$auth = api_require_role('requester');
$requesterId = (int)$auth['user']['id'];

$requesterService = new RequesterService();

try {
    if ($method === 'GET') {
        $requestId = isset($_GET['request_id']) ? (int)$_GET['request_id'] : (int)($_GET['id'] ?? 0);
        if ($requestId <= 0) {
            api_response(false, __('req_not_found', 'معرف الطلب غير صالح.'), null, [
                'request_id' => [__('req_not_found', 'يرجى تحديد رقم الطلب.')],
            ], 422);
        }

        $details = $requesterService->getRequestDetails($requestId, $requesterId);
        if (!$details) {
            api_response(false, __('req_not_found', 'الطلب غير موجود أو غير مسجل في حسابك.'), null, [
                'request' => [__('req_not_found', 'الطلب غير موجود.')],
            ], 404);
        }

        $paymentEligibility = $details['payment_eligibility'] ?? $requesterService->getPaymentEligibility($requestId, $requesterId);
        $rawPayment = $details['payment'];

        $paymentData = null;
        if (!empty($rawPayment)) {
            $paymentData = [
                'id'                    => (int)$rawPayment['id'],
                'amount'                => (string)$rawPayment['amount'],
                'currency'              => (string)($rawPayment['currency'] ?? 'SAR'),
                'payment_method'        => (string)$rawPayment['payment_method'],
                'transaction_reference' => (string)$rawPayment['transaction_reference'],
                'payment_status'        => (string)$rawPayment['payment_status'],
                'paid_at'               => !empty($rawPayment['paid_at']) ? (string)$rawPayment['paid_at'] : null,
            ];
        }

        api_response(true, 'Payment eligibility retrieved successfully', [
            'request_id'          => $requestId,
            'payment'             => $paymentData,
            'payment_eligibility' => $paymentEligibility,
        ], [], 200);

    } elseif ($method === 'POST') {
        $input = api_get_json_input();
        $requestId = (int)($input['request_id'] ?? $input['id'] ?? 0);
        if ($requestId <= 0) {
            api_response(false, __('req_not_found', 'معرف الطلب غير صالح.'), null, [
                'request_id' => [__('req_not_found', 'يرجى تحديد رقم الطلب.')],
            ], 422);
        }

        $paymentMethod = trim((string)($input['payment_method'] ?? ''));
        $allowedMethods = [PaymentRepository::METHOD_CARD_SIMULATION, PaymentRepository::METHOD_BANK_TRANSFER];
        if (!in_array($paymentMethod, $allowedMethods, true)) {
            api_response(false, __('req_pay_err_invalid_method', 'طريقة الدفع المحددة غير مدعومة.'), null, [
                'payment_method' => [__('req_pay_err_invalid_method', 'يرجى اختيار طريقة دفع معتمدة.')],
            ], 422);
        }

        $result = $requesterService->initiatePayment($requestId, $requesterId, $paymentMethod);

        if (!$result['success']) {
            api_response(false, $result['error'] ?? __('req_pay_err_failed', 'تعذر إتمام عملية السداد.'), null, [
                'payment' => [$result['error'] ?? __('req_pay_err_failed', 'تعذر استكمال السداد.')],
            ], 400);
        }

        $message = ($result['payment_method'] === PaymentRepository::METHOD_CARD_SIMULATION)
            ? __('req_pay_msg_card_success', 'تم سداد الرسوم بنجاح وحجز المبلغ في الضمان (Escrow).')
            : __('req_pay_msg_bank_success', 'تم تسجيل طلب التحويل البنكي بنجاح وهو بانتظار التأكيد الإداري.');

        api_response(true, $message, [
            'request_id'     => $requestId,
            'payment_method' => $result['payment_method'],
            'payment_status' => ($result['payment_method'] === PaymentRepository::METHOD_CARD_SIMULATION) ? 'paid_held_in_escrow' : 'pending',
            'amount'         => (string)($result['amount'] ?? '1500.00'),
            'currency'       => 'SAR',
        ], [], 200);
    }

} catch (Throwable $e) {
    error_log('API Error in requester/payment.php: ' . $e->getMessage());
    api_response(false, __('req_err_action_failed', 'حدث خطأ أثناء معالجة العملية المالية.'), null, [
        'error' => [__('req_err_action_failed', 'تعذر معالجة السداد حالياً.')],
    ], 500);
}
