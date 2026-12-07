<?php
/**
 * INABA (إنابة) — REST API: Beneficiaries Endpoint
 * Methods: GET, POST, PUT /api/v1/requester/beneficiaries.php
 * Header: Authorization: Bearer <session_id>
 * Manages saved beneficiaries strictly for the authenticated requester with historical immutability locks.
 */

require_once __DIR__ . '/../helpers.php';

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
if (!in_array($method, ['GET', 'POST', 'PUT'], true)) {
    api_response(false, 'Method Not Allowed', null, ['method' => ['Only GET, POST, and PUT are allowed.']], 405);
}

$auth = api_require_role('requester');
$requesterId = (int)$auth['user']['id'];

$requesterService = new RequesterService();

try {
    if ($method === 'GET') {
        $beneficiaryId = isset($_GET['id']) && is_numeric($_GET['id']) ? (int)$_GET['id'] : null;

        if ($beneficiaryId !== null) {
            // Retrieve single beneficiary for viewing/editing
            $data = $requesterService->getBeneficiaryForEdit($beneficiaryId, $requesterId);
            if (!$data) {
                api_response(false, __('beneficiary_form_not_found', 'المستفيد غير موجود أو غير مسجل في حسابك.'), null, [
                    'id' => [__('beneficiary_form_not_found', 'المستفيد غير موجود.')],
                ], 404);
            }

            $b = $data['beneficiary'];
            api_response(true, 'Beneficiary retrieved successfully', [
                'beneficiary' => [
                    'id'             => (int)$b['id'],
                    'full_name'      => (string)$b['full_name'],
                    'condition_type' => (string)$b['condition_type'],
                    'country'        => (string)$b['country'],
                    'city'           => !empty($b['city']) ? (string)$b['city'] : null,
                    'created_at'     => (string)$b['created_at'],
                    'updated_at'     => (string)$b['updated_at'],
                ],
                'request_count' => (int)$data['request_count'],
                'is_locked'     => (bool)$data['is_locked'],
            ], [], 200);

        } else {
            // Retrieve all beneficiaries for the authenticated requester
            $list = $requesterService->getBeneficiaries($requesterId);
            $items = [];
            foreach ($list as $b) {
                $items[] = [
                    'id'                      => (int)$b['id'],
                    'full_name'               => (string)$b['full_name'],
                    'condition_type'          => (string)$b['condition_type'],
                    'country'                 => (string)$b['country'],
                    'city'                    => !empty($b['city']) ? (string)$b['city'] : null,
                    'active_requests_count'   => (int)($b['active_requests_count'] ?? 0),
                    'completed_requests_count'=> (int)($b['completed_requests_count'] ?? 0),
                    'created_at'              => (string)$b['created_at'],
                    'updated_at'              => (string)$b['updated_at'],
                ];
            }

            api_response(true, 'Beneficiaries retrieved successfully', [
                'items' => $items,
            ], [], 200);
        }

    } elseif ($method === 'POST') {
        $input = api_get_json_input();
        $result = $requesterService->createBeneficiary($requesterId, $input);

        if (!$result['success']) {
            api_response(false, __('auth_validation_failed', 'بيانات المستفيد غير صالحة.'), null, $result['errors'], 422);
        }

        api_response(true, __('beneficiary_form_created_success', 'تمت إضافة المستفيد بنجاح.'), [
            'id' => (int)$result['id'],
        ], [], 201);

    } elseif ($method === 'PUT') {
        $input = api_get_json_input();
        $beneficiaryId = isset($_GET['id']) && is_numeric($_GET['id']) ? (int)$_GET['id'] : (int)($input['id'] ?? 0);

        if ($beneficiaryId <= 0) {
            api_response(false, __('beneficiary_form_not_found', 'معرف المستفيد غير صالح.'), null, [
                'id' => [__('beneficiary_form_not_found', 'يرجى تحديد المستفيد.')],
            ], 422);
        }

        $result = $requesterService->updateBeneficiary($beneficiaryId, $requesterId, $input);

        if (!empty($result['not_found'])) {
            api_response(false, __('beneficiary_form_not_found', 'المستفيد غير موجود أو غير مسجل في حسابك.'), null, [
                'id' => [__('beneficiary_form_not_found', 'المستفيد غير موجود.')],
            ], 404);
        }

        if (!$result['success']) {
            api_response(false, __('auth_validation_failed', 'بيانات تعديل المستفيد غير صالحة.'), null, $result['errors'], 422);
        }

        api_response(true, __('beneficiary_form_updated_success', 'تم تحديث بيانات المستفيد بنجاح.'), [
            'id'        => $beneficiaryId,
            'is_locked' => (bool)$result['is_locked'],
        ], [], 200);
    }

} catch (Throwable $e) {
    error_log('API Error in requester/beneficiaries.php: ' . $e->getMessage());
    api_response(false, __('req_err_action_failed', 'حدث خطأ أثناء معالجة بيانات المستفيدين.'), null, [
        'error' => [__('req_err_action_failed', 'تعذر استكمال العملية حالياً.')],
    ], 500);
}
