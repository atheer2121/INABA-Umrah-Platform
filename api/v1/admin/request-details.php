<?php
/**
 * INABA (إنابة) — REST API: Admin Umrah Request Details & Action Handler
 * Method: GET /api/v1/admin/request-details.php?id=<id>
 *         POST /api/v1/admin/request-details.php
 * Header: Authorization: Bearer <session_id>
 * Enforces strict 'admin' role authentication.
 */

require_once __DIR__ . '/../helpers.php';

$auth = api_require_role('admin');
$adminId = (int)$auth['user']['id'];
$requestService = new AdminRequestService();

// ==========================================
// 1. GET: Retrieve Full Request Aggregate
// ==========================================
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $requestId = (int)($_GET['id'] ?? 0);
    if ($requestId <= 0) {
        api_response(false, 'Invalid request ID', null, ['id' => ['Request ID is required and must be greater than zero.']], 400);
    }

    try {
        $details = $requestService->getRequestDetails($requestId);
        if (!$details || empty($details['request'])) {
            api_response(false, 'Umrah request not found', null, ['id' => ['The requested Umrah request does not exist.']], 404);
        }

        $rawReq = $details['request'];
        $currentStatus = (string)($rawReq['current_status'] ?? 'new');

        // Permitted Admin actions derived authoritatively from state machine
        $permittedActions = [];
        if ($currentStatus === 'new') {
            $permittedActions[] = 'start_review';
        } elseif ($currentStatus === 'under_review') {
            $permittedActions[] = 'approve';
            $permittedActions[] = 'needs_update';
            $permittedActions[] = 'reject';
        } elseif ($currentStatus === 'needs_update') {
            $permittedActions[] = 'reopen_review';
        }

        // Format Request Summary
        $formattedRequest = [
            'id'                          => (int)$rawReq['request_id'],
            'request_number'              => (string)$rawReq['request_number'],
            'current_status'              => $currentStatus,
            'status_label'                => function_exists('request_status_name') ? request_status_name($currentStatus) : $currentStatus,
            'status_badge'                => function_exists('request_status_badge_class') ? request_status_badge_class($currentStatus) : 'badge-neutral',
            'relationship_to_beneficiary' => (string)($rawReq['relationship_to_beneficiary'] ?? ''),
            'proxy_reason'                => (string)($rawReq['proxy_reason'] ?? ''),
            'preferred_period'            => (string)($rawReq['preferred_period'] ?? ''),
            'preferred_date'              => (string)($rawReq['preferred_date'] ?? ''),
            'special_supplications'       => (string)($rawReq['special_supplications'] ?? ''),
            'pledge_single_beneficiary'   => (bool)($rawReq['pledge_single_beneficiary'] ?? false),
            'created_at'                  => (string)($rawReq['request_created_at'] ?? ''),
            'updated_at'                  => (string)($rawReq['request_updated_at'] ?? ''),
        ];

        // Format Beneficiary
        $formattedBeneficiary = [
            'id'             => (int)($rawReq['beneficiary_id'] ?? 0),
            'name'           => (string)($rawReq['beneficiary_name'] ?? ''),
            'condition_type' => (string)($rawReq['beneficiary_condition'] ?? ''),
            'country'        => (string)($rawReq['beneficiary_country'] ?? ''),
            'city'           => (string)($rawReq['beneficiary_city'] ?? ''),
            'created_at'     => (string)($rawReq['beneficiary_created_at'] ?? ''),
        ];

        // Format Requester
        $formattedRequester = [
            'id'              => (int)($rawReq['requester_id'] ?? 0),
            'name'            => (string)($rawReq['requester_name'] ?? ''),
            'email'           => (string)($rawReq['requester_email'] ?? ''),
            'phone'           => (string)($rawReq['requester_phone'] ?? ''),
            'identity_type'   => (string)($rawReq['requester_identity_type'] ?? ''),
            'identity_number' => (string)($rawReq['requester_identity_number'] ?? ''),
            'country_code'    => (string)($rawReq['requester_country_code'] ?? ''),
            'account_status'     => (string)($rawReq['requester_account_status'] ?? 'active'),
            'profile_image'      => !empty($rawReq['requester_profile_image']) ? url($rawReq['requester_profile_image']) : null,
            'profile_image_url'  => !empty($rawReq['requester_profile_image']) ? url($rawReq['requester_profile_image']) : null,
            'avatar_url'         => !empty($rawReq['requester_profile_image']) ? url($rawReq['requester_profile_image']) : null,
            'profile_image_path' => (string)($rawReq['requester_profile_image'] ?? ''),
            'created_at'         => (string)($rawReq['requester_created_at'] ?? ''),
        ];

        // Format Payment
        $rawPay = $details['payment'];
        $formattedPayment = null;
        if (!empty($rawPay)) {
            $formattedPayment = [
                'id'                    => (int)($rawPay['id'] ?? 0),
                'transaction_reference' => (string)($rawPay['transaction_reference'] ?? ''),
                'payment_method'        => (string)($rawPay['payment_method'] ?? ''),
                'amount'                => (float)($rawPay['amount'] ?? 0.0),
                'currency'              => (string)($rawPay['currency'] ?? 'SAR'),
                'payment_status'        => (string)($rawPay['payment_status'] ?? 'pending'),
                'escrow_status'         => (string)($rawPay['escrow_status'] ?? 'held'),
                'paid_at'               => (string)($rawPay['paid_at'] ?? ''),
                'created_at'            => (string)($rawPay['created_at'] ?? ''),
            ];
        }

        // Format Assignments
        $formattedAssignments = [];
        foreach ($details['assignments'] as $a) {
            $formattedAssignments[] = [
                'id'                   => (int)$a['id'],
                'performer_id'         => (int)$a['performer_id'],
                'performer_name'       => (string)$a['performer_name'],
                'performer_email'      => (string)$a['performer_email'],
                'performer_phone'      => (string)($a['performer_phone'] ?? ''),
                'assignment_status'    => (string)$a['assignment_status'],
                'reassignment_reason'     => (string)($a['reassignment_reason'] ?? ''),
                'approved_execution_date' => (string)($a['approved_execution_date'] ?? ''),
                'assigned_at'             => (string)($a['assigned_at'] ?? ''),
                'responded_at'         => (string)($a['responded_at'] ?? ''),
                'completed_at'         => (string)($a['completed_at'] ?? ''),
                'assigner_name'        => (string)($a['assigner_name'] ?? ''),
            ];
        }

        // Format Step Progress
        $formattedSteps = [];
        foreach ($details['step_progress'] as $s) {
            $formattedSteps[] = [
                'step_id'                => (int)$s['step_id'],
                'step_order'             => (int)$s['step_order'],
                'step_name_ar'           => (string)$s['step_name_ar'],
                'step_name_en'           => (string)$s['step_name_en'],
                'step_status'            => (string)$s['step_status'],
                'started_at'             => (string)($s['started_at'] ?? ''),
                'completed_at'           => (string)($s['completed_at'] ?? ''),
                'supervisor_verified_at' => (string)($s['supervisor_verified_at'] ?? ''),
                'verifier_name'          => (string)($s['verifier_name'] ?? ''),
                'performer_notes'        => (string)($s['performer_notes'] ?? ''),
                'evidences_count'        => count($s['evidences'] ?? []),
            ];
        }

        // Format Supporting Documents
        $formattedDocuments = [];
        foreach ($details['documents'] as $d) {
            $rawDocPath = (string)($d['file_path'] ?? '');
            $docId = (int)$d['id'];
            $streamUrl = !empty($rawDocPath) ? api_url('admin/document.php?id=' . $docId . '&type=request') : null;
            $formattedDocuments[] = [
                'id'                  => $docId,
                'document_type'       => (string)$d['document_type'],
                'file_name'           => (string)$d['file_name'],
                'file_size_kb'        => (int)($d['file_size_kb'] ?? 0),
                'mime_type'           => (string)($d['mime_type'] ?? ''),
                'file_path'           => $rawDocPath,
                'file_url'            => $streamUrl,
                'verification_status' => (string)($d['verification_status'] ?? 'pending'),
                'uploaded_at'         => (string)($d['uploaded_at'] ?? ''),
            ];
        }

        // Format Status History Timeline
        $formattedHistory = [];
        foreach ($details['history'] as $h) {
            $formattedHistory[] = [
                'id'             => (int)$h['id'],
                'old_status'     => (string)$h['old_status'],
                'new_status'     => (string)$h['new_status'],
                'notes'          => (string)($h['change_reason_or_notes'] ?? ''),
                'created_at'     => (string)$h['created_at'],
                'changer_name'   => (string)($h['changer_name'] ?? ''),
                'changer_email'  => (string)($h['changer_email'] ?? ''),
            ];
        }

        // Format Certificate
        $rawCert = $details['certificate'];
        $formattedCertificate = null;
        if (!empty($rawCert)) {
            $formattedCertificate = [
                'id'                 => (int)($rawCert['id'] ?? 0),
                'certificate_number' => (string)($rawCert['certificate_number'] ?? ''),
                'issued_at'          => (string)($rawCert['issued_at'] ?? ''),
                'issuer_name'        => (string)($rawCert['issuer_name'] ?? ''),
                'web_url'            => url('website/requester/certificate.php?request_id=' . $requestId),
            ];
        }

        $payload = [
            'request'           => $formattedRequest,
            'beneficiary'       => $formattedBeneficiary,
            'requester'         => $formattedRequester,
            'payment'           => $formattedPayment,
            'assignments'       => $formattedAssignments,
            'step_progress'     => $formattedSteps,
            'documents'         => $formattedDocuments,
            'history'           => $formattedHistory,
            'certificate'       => $formattedCertificate,
            'permitted_actions' => $permittedActions,
        ];

        api_response(true, 'Request details retrieved successfully', $payload, [], 200);

    } catch (Throwable $e) {
        error_log('API Error in admin/request-details.php (GET): ' . $e->getMessage());
        api_response(false, 'Failed to retrieve request details', null, [
            'error' => ['An unexpected error occurred while retrieving request details.'],
        ], 500);
    }
}

// ==========================================
// 2. POST: Execute Authorized Administrative Action
// ==========================================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Read JSON body or POST form data
    $input = json_decode(file_get_contents('php://input'), true);
    if (!is_array($input)) {
        $input = $_POST;
    }

    $requestId = (int)($input['id'] ?? $input['request_id'] ?? 0);
    $action = trim((string)($input['action'] ?? ''));
    $notes = trim((string)($input['notes'] ?? $input['reason'] ?? ''));

    if ($requestId <= 0) {
        api_response(false, 'Invalid request ID', null, ['id' => ['Request ID is required.']], 400);
    }

    if (empty($action)) {
        api_response(false, 'Action required', null, ['action' => ['An administrative action must be specified.']], 400);
    }

    try {
        $result = ['success' => false, 'error' => 'Invalid action'];

        switch ($action) {
            case 'start_review':
                $result = $requestService->startReview($requestId, $adminId, $notes ?: null);
                break;

            case 'approve':
                $result = $requestService->approveRequest($requestId, $adminId, $notes ?: null);
                break;

            case 'needs_update':
                if (empty($notes) || mb_strlen($notes) < 3) {
                    api_response(false, 'Reason required', null, [
                        'notes' => ['A detailed reason is required when requesting updates from the requester.'],
                    ], 422);
                }
                $result = $requestService->requestUpdate($requestId, $adminId, $notes);
                break;

            case 'reject':
                if (empty($notes) || mb_strlen($notes) < 3) {
                    api_response(false, 'Rejection reason required', null, [
                        'notes' => ['A detailed reason is required when rejecting a request.'],
                    ], 422);
                }
                $result = $requestService->rejectRequest($requestId, $adminId, $notes);
                break;

            case 'reopen_review':
                $result = $requestService->transitionStatus($requestId, 'under_review', $adminId, $notes ?: null);
                break;

            default:
                api_response(false, 'Unsupported action', null, [
                    'action' => ["Action '$action' is not supported for Umrah request administration."],
                ], 400);
        }

        if ($result['success']) {
            $updatedDetails = $requestService->getRequestDetails($requestId);
            $newStatus = (string)($updatedDetails['request']['current_status'] ?? '');

            api_response(true, 'Administrative action executed successfully', [
                'request_id'   => $requestId,
                'action'       => $action,
                'new_status'   => $newStatus,
                'status_label' => function_exists('request_status_name') ? request_status_name($newStatus) : $newStatus,
            ], [], 200);
        } else {
            $errKey = $result['error'] ?? 'admin_err_status_update_failed';
            $errMsg = function_exists('__') ? __($errKey, $errKey) : $errKey;
            api_response(false, $errMsg, null, ['error' => [$errMsg]], 422);
        }

    } catch (Throwable $e) {
        error_log('API Error in admin/request-details.php (POST): ' . $e->getMessage());
        api_response(false, 'Failed to execute administrative action', null, [
            'error' => ['An unexpected error occurred while executing the action.'],
        ], 500);
    }
}

api_response(false, 'Method Not Allowed', null, ['method' => ['Only GET and POST are allowed.']], 405);
