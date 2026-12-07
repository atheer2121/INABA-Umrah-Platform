<?php
/**
 * INABA (إنابة) — REST API: New Umrah Request Endpoint
 * Method: POST /api/v1/requester/new-request.php
 * Content-Type: multipart/form-data
 * Header: Authorization: Bearer <session_id>
 * Creates a new proxy Umrah request with atomic beneficiary linking, document verification, and tracking number.
 */

require_once __DIR__ . '/../helpers.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    api_response(false, 'Method Not Allowed', null, ['method' => ['Only POST is allowed.']], 405);
}

$auth = api_require_role('requester');
$requesterId = (int)$auth['user']['id'];

try {
    $input = $_POST;
    $errors = [];

    $submittedMode = $input['beneficiary_mode'] ?? null;
    $mode = in_array($submittedMode, ['existing', 'new'], true) ? $submittedMode : null;

    if ($mode === null) {
        $errors['beneficiary_mode'] = [__('req_err_invalid_beneficiary_mode', 'نمط تحديد المستفيد غير صالح.')];
    }

    $allowedRelationships = ['son_daughter', 'parent', 'brother_sister', 'spouse', 'relative', 'agent'];
    $relationship = trim((string)($input['relationship_to_beneficiary'] ?? ''));
    if (empty($relationship) || !in_array($relationship, $allowedRelationships, true)) {
        $errors['relationship_to_beneficiary'] = [__('req_err_invalid_relationship', 'يرجى اختيار صلة القرابة المعتمدة.')];
    }

    $proxyReason = trim((string)($input['proxy_reason'] ?? ''));
    if (empty($proxyReason) || mb_strlen($proxyReason) < 10) {
        $errors['proxy_reason'] = [__('req_err_proxy_reason_min', 'مسوغ الإنابة مطلوب بحد أدنى 10 أحرف.')];
    }

    $allowedPeriods = ['asap', 'this_month', 'next_month', 'ramadan'];
    $preferredPeriod = trim((string)($input['preferred_period'] ?? 'asap'));
    if (!in_array($preferredPeriod, $allowedPeriods, true)) {
        $preferredPeriod = 'asap';
    }

    $preferredDate = null;
    $rawPreferredDate = trim((string)($input['preferred_date'] ?? ''));
    if (!empty($rawPreferredDate)) {
        $d = DateTimeImmutable::createFromFormat('Y-m-d', $rawPreferredDate);
        if ($d && $d->format('Y-m-d') === $rawPreferredDate) {
            $today = (new DateTimeImmutable('today', new DateTimeZone('Asia/Riyadh')))->format('Y-m-d');
            if ($rawPreferredDate < $today) {
                $errors['preferred_date'] = [__('req_err_past_date', 'تاريخ التنفيذ المفضل لا يمكن أن يكون في الماضي.')];
            } else {
                $preferredDate = $rawPreferredDate;
                if (empty($input['preferred_period'])) {
                    $diffDays = (int)(new DateTimeImmutable('today'))->diff($d)->format('%r%a');
                    if ($diffDays <= 7) {
                        $preferredPeriod = 'asap';
                    } elseif ($d->format('Y-m') === date('Y-m')) {
                        $preferredPeriod = 'this_month';
                    } else {
                        $preferredPeriod = 'next_month';
                    }
                }
            }
        } else {
            $errors['preferred_date'] = [__('req_err_invalid_date', 'صيغة تاريخ التنفيذ المفضل غير صالحة (YYYY-MM-DD).')];
        }
    }

    $pledge = $input['pledge_single_beneficiary'] ?? null;
    if (empty($pledge) || !in_array($pledge, [1, '1', true, 'true'], true)) {
        $errors['pledge_single_beneficiary'] = [__('req_pledge_label', 'يجب الإقرار بأن العمرة لمستفيد واحد فقط.')];
    }

    // Ownership verification for existing beneficiary or validation for new beneficiary
    $activeCondition = 'deceased';
    $beneficiaryRepo = new BeneficiaryRepository();

    if ($mode === 'existing') {
        $selectedBId = (int)($input['beneficiary_id'] ?? 0);
        if ($selectedBId <= 0) {
            $errors['beneficiary_id'] = [__('req_err_invalid_beneficiary', 'يرجى اختيار المستفيد.')];
        } else {
            $verifiedBeneficiary = $beneficiaryRepo->findByIdAndRequester($selectedBId, $requesterId);
            if (!$verifiedBeneficiary) {
                $errors['beneficiary_id'] = [__('req_err_invalid_beneficiary', 'المستفيد المحدد غير صالح أو غير مسجل في حسابك.')];
            } else {
                $activeCondition = $verifiedBeneficiary['condition_type'] ?? 'deceased';
            }
        }
    } elseif ($mode === 'new') {
        $bName = trim((string)($input['beneficiary_name'] ?? ''));
        if (mb_strlen($bName) < 3 || mb_strlen($bName) > 120) {
            $errors['beneficiary_name'] = [__('beneficiary_form_err_name', 'اسم المستفيد يجب أن يكون بين 3 و 120 حرفاً.')];
        }

        $bCond = trim((string)($input['beneficiary_condition'] ?? ''));
        if (!in_array($bCond, ['deceased', 'unable'], true)) {
            $errors['beneficiary_condition'] = [__('beneficiary_form_err_condition', 'يرجى تحديد حالة المستفيد (متوفى أو عاجز صحياً).')];
        } else {
            $activeCondition = $bCond;
        }

        $bCountry = trim((string)($input['beneficiary_country'] ?? ''));
        if (empty($bCountry) || mb_strlen($bCountry) > 80) {
            $errors['beneficiary_country'] = [__('beneficiary_form_err_country', 'دولة المستفيد مطلوبة بحد أقصى 80 حرفاً.')];
        }
    }

    // Supporting documents validation
    $docService = new RequestDocumentService();
    $validatedDocs = [];

    if ($mode !== null) {
        if ($activeCondition === 'deceased') {
            if (!isset($_FILES['doc_death_certificate']) || $_FILES['doc_death_certificate']['error'] === UPLOAD_ERR_NO_FILE) {
                $errors['doc_death_certificate'] = [__('req_err_doc_death_certificate_required', 'شهادة الوفاة مطلوبة للمستفيد المتوفى.')];
            } else {
                $valResult = $docService->validateUpload($_FILES['doc_death_certificate'], 'death_certificate');
                if (!$valResult['success']) {
                    $errors['doc_death_certificate'] = [$valResult['error']];
                } else {
                    $validatedDocs[] = $valResult['doc'];
                }
            }
        } else {
            if (!isset($_FILES['doc_medical_report']) || $_FILES['doc_medical_report']['error'] === UPLOAD_ERR_NO_FILE) {
                $errors['doc_medical_report'] = [__('req_err_doc_medical_report_required', 'التقرير الطبي مطلوب للمستفيد العاجز صحياً.')];
            } else {
                $valResult = $docService->validateUpload($_FILES['doc_medical_report'], 'medical_report');
                if (!$valResult['success']) {
                    $errors['doc_medical_report'] = [$valResult['error']];
                } else {
                    $validatedDocs[] = $valResult['doc'];
                }
            }
        }

        // Optional beneficiary ID document
        if (isset($_FILES['doc_beneficiary_id']) && $_FILES['doc_beneficiary_id']['error'] !== UPLOAD_ERR_NO_FILE) {
            $valResult = $docService->validateUpload($_FILES['doc_beneficiary_id'], 'beneficiary_id');
            if (!$valResult['success']) {
                $errors['doc_beneficiary_id'] = [$valResult['error']];
            } else {
                $validatedDocs[] = $valResult['doc'];
            }
        }

        // Optional other document
        if (isset($_FILES['doc_other']) && $_FILES['doc_other']['error'] !== UPLOAD_ERR_NO_FILE) {
            $valResult = $docService->validateUpload($_FILES['doc_other'], 'other');
            if (!$valResult['success']) {
                $errors['doc_other'] = [$valResult['error']];
            } else {
                $validatedDocs[] = $valResult['doc'];
            }
        }
    }

    if (!empty($errors)) {
        api_response(false, __('auth_validation_failed', 'بيانات الطلب غير مكتملة أو غير صالحة.'), null, $errors, 422);
    }

    // Build payloads
    $beneficiaryPayload = [
        'mode' => $mode,
    ];
    if ($mode === 'existing') {
        $beneficiaryPayload['beneficiary_id'] = (int)$input['beneficiary_id'];
    } else {
        $beneficiaryPayload['full_name']      = trim((string)$input['beneficiary_name']);
        $beneficiaryPayload['condition_type'] = trim((string)$input['beneficiary_condition']);
        $beneficiaryPayload['country']        = trim((string)$input['beneficiary_country']);
        $beneficiaryPayload['city']           = !empty($input['beneficiary_city']) ? trim((string)$input['beneficiary_city']) : null;
    }

    $requestData = [
        'relationship_to_beneficiary' => $relationship,
        'proxy_reason'                => $proxyReason,
        'preferred_period'            => $preferredPeriod,
        'preferred_date'              => $preferredDate,
        'special_supplications'       => !empty($input['special_supplications']) ? trim((string)$input['special_supplications']) : null,
    ];

    $requesterService = new RequesterService();
    $result = $requesterService->createRequest($requesterId, $beneficiaryPayload, $requestData, $validatedDocs);

    if (!$result['success']) {
        api_response(false, $result['error'] ?? __('req_err_action_failed', 'تعذر إنشاء الطلب.'), null, [
            'request' => [$result['error'] ?? __('req_err_action_failed', 'تعذر إنشاء الطلب.')],
        ], 400);
    }

    api_response(true, __('req_request_created_success', 'تم إنشاء طلب العمرة بنجاح.'), [
        'request_id'     => (int)$result['request_id'],
        'request_number' => (string)$result['request_number'],
        'current_status' => 'new',
    ], [], 201);

} catch (Throwable $e) {
    error_log('API Error in requester/new-request.php: ' . $e->getMessage());
    api_response(false, __('req_err_action_failed', 'حدث خطأ أثناء معالجة الطلب.'), null, [
        'error' => [__('req_err_action_failed', 'تعذر استكمال إنشاء الطلب.')],
    ], 500);
}
