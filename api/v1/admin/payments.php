<?php
/**
 * INABA (إنابة) — REST API: Admin Payments & Escrow Management
 * Method: GET  /api/v1/admin/payments.php
 *         POST /api/v1/admin/payments.php
 * Header: Authorization: Bearer <session_id>
 * Enforces strict 'admin' role authentication.
 * Explicitly distinguishes academic simulation records from real processor charges.
 */

require_once __DIR__ . '/../helpers.php';

$auth = api_require_role('admin');
$adminId = (int)$auth['user']['id'];
$paymentService = new AdminPaymentService();

// ==========================================
// 1. GET: Paginated Payments & Escrow Metrics
// ==========================================
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    try {
        $filters = [
            'q'        => trim((string)($_GET['q'] ?? '')),
            'status'   => trim((string)($_GET['status'] ?? '')),
            'currency' => trim((string)($_GET['currency'] ?? '')),
            'date'     => trim((string)($_GET['date'] ?? '')),
            'sort'     => trim((string)($_GET['sort'] ?? 'newest')),
            'page'     => max(1, (int)($_GET['page'] ?? 1)),
        ];

        $metrics = $paymentService->getSummaryMetrics();
        $currencies = $paymentService->getDistinctCurrencies();
        $paged = $paymentService->getPaymentsList($filters);

        $formattedItems = [];
        foreach ($paged['data'] as $p) {
            $status = (string)($p['payment_status'] ?? 'pending');

            // Permitted actions for General Admin: only confirm_bank_transfer if pending
            $permittedActions = [];
            if ($status === 'pending' && ($p['payment_method'] ?? '') === 'bank_transfer') {
                $permittedActions[] = 'confirm_bank_transfer';
            }

            $formattedItems[] = [
                'id'                   => (int)$p['id'],
                'payment_id'           => (int)$p['id'],
                'request_id'           => (int)$p['request_id'],
                'request_number'       => (string)($p['request_number'] ?? ''),
                'requester_name'       => (string)($p['requester_name'] ?? ''),
                'requester_email'      => (string)($p['requester_email'] ?? ''),
                'amount'               => (float)($p['amount'] ?? 0.0),
                'amount_formatted'     => number_format((float)($p['amount'] ?? 0), 2) . ' ' . (string)($p['currency'] ?? 'SAR'),
                'currency'             => (string)($p['currency'] ?? 'SAR'),
                'payment_method'       => (string)($p['payment_method'] ?? 'card'),
                'payment_status'       => $status,
                'is_simulated'         => true, // Academic simulation mode
                'simulation_notice'    => 'Academic simulation payment record (No real credit card charges)',
                'transaction_reference'=> (string)($p['transaction_reference'] ?? ''),
                'paid_at'              => (string)($p['paid_at'] ?? ''),
                'created_at'           => (string)($p['created_at'] ?? ''),
                'permitted_actions'    => $permittedActions,
            ];
        }

        $payload = [
            'items' => $formattedItems,
            'metrics' => [
                'total' => [
                    'count'          => (int)($metrics['total']['count'] ?? 0),
                    'amount_display' => (string)($metrics['total']['amount_display'] ?? '0.00 SAR'),
                ],
                'held_in_escrow' => [
                    'count'          => (int)($metrics['held_in_escrow']['count'] ?? 0),
                    'amount_display' => (string)($metrics['held_in_escrow']['amount_display'] ?? '0.00 SAR'),
                ],
                'released' => [
                    'count'          => (int)($metrics['released']['count'] ?? 0),
                    'amount_display' => (string)($metrics['released']['amount_display'] ?? '0.00 SAR'),
                ],
                'pending' => [
                    'count'          => (int)($metrics['pending']['count'] ?? 0),
                    'amount_display' => (string)($metrics['pending']['amount_display'] ?? '0.00 SAR'),
                ],
                'refunded' => [
                    'count'          => (int)($metrics['refunded']['count'] ?? 0),
                    'amount_display' => (string)($metrics['refunded']['amount_display'] ?? '0.00 SAR'),
                ],
            ],
            'currencies' => $currencies,
            'simulation_mode' => [
                'enabled'     => true,
                'disclaimer'  => 'INABA uses an academic card payment simulator. No real money or payment processor integrations exist.',
            ],
            'pagination' => [
                'page'        => (int)$paged['page'],
                'per_page'    => (int)$paged['per_page'],
                'total'       => (int)$paged['total'],
                'total_pages' => (int)$paged['total_pages'],
            ],
        ];

        api_response(true, 'Payments retrieved successfully', $payload, [], 200);

    } catch (Throwable $e) {
        error_log('API Error in admin/payments.php (GET): ' . $e->getMessage());
        api_response(false, 'Failed to retrieve payments', null, [
            'error' => ['An unexpected server error occurred.'],
        ], 500);
    }
}

// ==========================================
// 2. POST: Authorized Action (e.g. Bank Transfer Confirmation)
// ==========================================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $input = api_get_json_input();

    $paymentId = (int)($input['id'] ?? $input['payment_id'] ?? 0);
    $action = trim((string)($input['action'] ?? ''));

    if ($paymentId <= 0) {
        api_response(false, 'Invalid payment ID', null, ['id' => ['Payment ID is required.']], 400);
    }

    if ($action !== 'confirm_bank_transfer') {
        api_response(false, 'Unsupported action', null, ['action' => ['This financial action is not permitted.']], 422);
    }

    try {
        $result = $paymentService->confirmBankTransfer($paymentId, $adminId);

        if (!empty($result['success'])) {
            api_response(true, 'Bank transfer payment confirmed and held in escrow', [
                'payment_id' => $paymentId,
                'status'     => 'paid_held_in_escrow',
            ], [], 200);
        } else {
            $errorCode = $result['error'] ?? 'admin_payments_err_failed';
            api_response(false, 'Action failed: ' . $errorCode, null, [
                'error' => [$errorCode],
            ], 400);
        }

    } catch (Throwable $e) {
        error_log('API Error in admin/payments.php (POST): ' . $e->getMessage());
        api_response(false, 'Failed to execute payment action', null, [
            'error' => ['An unexpected server error occurred.'],
        ], 500);
    }
}
