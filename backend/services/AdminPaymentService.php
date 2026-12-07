<?php
/**
 * INABA (إنابة) — Admin Payment Service
 * Business logic layer for Payments Management.
 * Enforces multi-currency financial safety, strict parameter sanitization,
 * and read-only administrative oversight.
 */

class AdminPaymentService
{
    private AdminPaymentRepository $repository;

    /**
     * @param AdminPaymentRepository|null $repository
     */
    public function __construct(?AdminPaymentRepository $repository = null)
    {
        $this->repository = $repository ?? new AdminPaymentRepository();
    }

    /**
     * Retrieve and compile summary metrics with multi-currency safety.
     * Guaranteed: Never sums different currencies together.
     *
     * @return array
     */
    public function getSummaryMetrics(): array
    {
        $raw = $this->repository->getSummaryMetrics();
        $statusRows = $raw['status_groups'] ?? [];
        $allCurrencies = $raw['all_currencies'] ?? [];
        $totalCount = (int)($raw['total_count'] ?? 0);

        // Helper to format currency buckets
        $formatCurrencyBuckets = function(array $buckets) {
            $count = 0;
            $currencyList = [];
            foreach ($buckets as $b) {
                $c = (int)($b['status_count'] ?? $b['currency_count'] ?? 0);
                $curr = strtoupper(trim((string)$b['currency']));
                $amt = (float)$b['total_amount'];
                $count += $c;
                if ($curr !== '') {
                    $currencyList[] = [
                        'currency'     => $curr,
                        'total_amount' => $amt,
                        'formatted'    => number_format($amt, 2) . ' ' . $curr,
                        'count'        => $c,
                    ];
                }
            }

            // Monetary display logic adhering to specification
            $amountDisplay = null;
            if (count($currencyList) === 1) {
                $amountDisplay = $currencyList[0]['formatted'];
            } elseif (count($currencyList) > 1) {
                $amountDisplay = implode(' + ', array_column($currencyList, 'formatted'));
            }

            return [
                'count'          => $count,
                'amount_display' => $amountDisplay,
                'currencies'     => $currencyList,
            ];
        };

        // Group rows by status
        $byStatus = [
            'paid_held_in_escrow'   => [],
            'released_to_performer' => [],
            'pending'               => [],
            'refunded'              => [],
        ];

        foreach ($statusRows as $row) {
            $st = $row['payment_status'] ?? '';
            if (isset($byStatus[$st])) {
                $byStatus[$st][] = $row;
            }
        }

        // Global total breakdown
        $totalBuckets = $formatCurrencyBuckets($allCurrencies);
        $totalBuckets['count'] = $totalCount; // ensure absolute count

        return [
            'total' => [
                'label_key'      => 'admin_payments_metric_total',
                'desc_key'       => 'admin_payments_metric_total_desc',
                'count'          => $totalBuckets['count'],
                'amount_display' => $totalBuckets['amount_display'],
                'currencies'     => $totalBuckets['currencies'],
                'icon_type'      => 'check',
                'color_class'    => 'metric-total',
            ],
            'held_in_escrow' => [
                'label_key'      => 'admin_payments_metric_held',
                'desc_key'       => 'admin_payments_metric_held_desc',
                'count'          => $formatCurrencyBuckets($byStatus['paid_held_in_escrow'])['count'],
                'amount_display' => $formatCurrencyBuckets($byStatus['paid_held_in_escrow'])['amount_display'],
                'currencies'     => $formatCurrencyBuckets($byStatus['paid_held_in_escrow'])['currencies'],
                'icon_type'      => 'shield',
                'color_class'    => 'metric-held',
            ],
            'released' => [
                'label_key'      => 'admin_payments_metric_released',
                'desc_key'       => 'admin_payments_metric_released_desc',
                'count'          => $formatCurrencyBuckets($byStatus['released_to_performer'])['count'],
                'amount_display' => $formatCurrencyBuckets($byStatus['released_to_performer'])['amount_display'],
                'currencies'     => $formatCurrencyBuckets($byStatus['released_to_performer'])['currencies'],
                'icon_type'      => 'award',
                'color_class'    => 'metric-released',
            ],
            'pending' => [
                'label_key'      => 'admin_payments_metric_pending',
                'desc_key'       => 'admin_payments_metric_pending_desc',
                'count'          => $formatCurrencyBuckets($byStatus['pending'])['count'],
                'amount_display' => $formatCurrencyBuckets($byStatus['pending'])['amount_display'],
                'currencies'     => $formatCurrencyBuckets($byStatus['pending'])['currencies'],
                'icon_type'      => 'clock',
                'color_class'    => 'metric-pending',
            ],
            'refunded' => [
                'label_key'      => 'admin_payments_metric_refunded',
                'desc_key'       => 'admin_payments_metric_refunded_desc',
                'count'          => $formatCurrencyBuckets($byStatus['refunded'])['count'],
                'amount_display' => $formatCurrencyBuckets($byStatus['refunded'])['amount_display'],
                'currencies'     => $formatCurrencyBuckets($byStatus['refunded'])['currencies'],
                'icon_type'      => 'x-circle',
                'color_class'    => 'metric-refunded',
            ],
        ];
    }

    /**
     * Get distinct currencies from data.
     *
     * @return array
     */
    public function getDistinctCurrencies(): array
    {
        return $this->repository->getDistinctCurrencies();
    }

    /**
     * Retrieve paginated and filtered payments list with parameter validation.
     *
     * @param array $params
     * @return array
     */
    public function getPaymentsList(array $params): array
    {
        $filters = [
            'search'   => isset($params['q']) ? mb_substr(trim((string)$params['q']), 0, 100) : '',
            'status'   => isset($params['status']) ? trim((string)$params['status']) : '',
            'currency' => isset($params['currency']) ? trim((string)$params['currency']) : '',
            'date'     => isset($params['date']) ? trim((string)$params['date']) : '',
            'sort'     => isset($params['sort']) ? trim((string)$params['sort']) : 'newest',
        ];

        $page = isset($params['page']) ? max(1, (int)$params['page']) : 1;
        $perPage = 20;

        $result = $this->repository->getPaginatedPayments($filters, $page, $perPage);
        $result['filters'] = $filters;

        return $result;
    }

    /**
     * Retrieve payment details by ID with safety validation.
     *
     * @param int $paymentId
     * @return array|null
     */
    public function getPaymentDetails(int $paymentId): ?array
    {
        if ($paymentId <= 0) {
            return null;
        }

        return $this->repository->getPaymentDetails($paymentId);
    }

    /**
     * Admin-only: Confirm a pending bank transfer.
     * Transitions payment strictly: pending -> paid_held_in_escrow.
     * Enforces pessimistic locking, idempotency, lifecycle safety, and audit logging.
     *
     * @param int $paymentId
     * @param int $adminId
     * @return array ['success' => bool, 'error' => ?string]
     */
    public function confirmBankTransfer(int $paymentId, int $adminId): array
    {
        if ($paymentId <= 0 || $adminId <= 0) {
            return ['success' => false, 'error' => 'admin_payments_err_invalid_input'];
        }

        $pdo = Database::getConnection();
        $pdo->beginTransaction();

        try {
            // 1. Initial lookup to safely discover request_id before locking
            $initialPayment = $this->repository->getPaymentDetails($paymentId);
            if (!$initialPayment) {
                $pdo->rollBack();
                return ['success' => false, 'error' => 'admin_payments_err_not_found'];
            }

            $requestId = (int)$initialPayment['request_id'];

            // 2. CANONICAL LOCK ORDER: Lock parent umrah_requests row FIRST (FOR UPDATE)
            $lockedRequest = $this->repository->findRequestForUpdate($requestId);
            if (!$lockedRequest) {
                $pdo->rollBack();
                return ['success' => false, 'error' => 'admin_payments_err_request_not_found'];
            }

            // 3. Revalidate parent request lifecycle: reject incompatible terminal states
            $reqStatus = $lockedRequest['current_status'];
            if ($reqStatus === 'cancelled') {
                $pdo->rollBack();
                return ['success' => false, 'error' => 'admin_payments_err_request_cancelled'];
            }
            if ($reqStatus === 'rejected') {
                $pdo->rollBack();
                return ['success' => false, 'error' => 'admin_payments_err_request_rejected'];
            }
            if ($reqStatus === 'completed') {
                $pdo->rollBack();
                return ['success' => false, 'error' => 'admin_payments_err_request_completed'];
            }

            // 4. CANONICAL LOCK ORDER: Lock target payments row SECOND (FOR UPDATE)
            $payment = $this->repository->findPaymentByIdForUpdate($paymentId);
            if (!$payment) {
                $pdo->rollBack();
                return ['success' => false, 'error' => 'admin_payments_err_not_found'];
            }

            // 2. Strict status & method validation
            if ($payment['payment_status'] !== 'pending') {
                $pdo->rollBack();
                return ['success' => false, 'error' => 'admin_payments_err_not_pending'];
            }

            // 6. Strict payment method validation
            if ($payment['payment_method'] !== 'bank_transfer') {
                $pdo->rollBack();
                return ['success' => false, 'error' => 'admin_payments_err_not_bank_transfer'];
            }

            // 7. Atomic state update: pending -> paid_held_in_escrow
            $paidAt = date('Y-m-d H:i:s');
            $updated = $this->repository->confirmPendingBankTransfer($paymentId, $paidAt);
            if (!$updated) {
                $pdo->rollBack();
                return ['success' => false, 'error' => 'admin_payments_err_state_changed'];
            }

            // 5. Audit Logging
            $this->repository->insertAudit(
                $adminId,
                'admin_confirm_bank_transfer',
                'payments',
                $paymentId,
                [
                    'request_id'            => (int)$payment['request_id'],
                    'request_number'        => $payment['request_number'],
                    'old_status'            => 'pending',
                    'new_status'            => 'paid_held_in_escrow',
                    'amount'                => $payment['amount'],
                    'currency'              => $payment['currency'],
                    'transaction_reference' => $payment['transaction_reference'],
                    'paid_at'               => $paidAt,
                ]
            );

            // 8. Dispatch in-app notifications inside transaction
            $userNotifService = new UserNotificationService();
            if (!empty($payment['requester_id'])) {
                $userNotifService->notifyPaymentConfirmed(
                    (int)$payment['requester_id'],
                    (int)$payment['request_id'],
                    (string)$payment['request_number'],
                    false,
                    $pdo
                );
            }
            // Dispatch notification to all active administrators
            $userNotifService->notifyAdminsNewPayment(
                $paymentId,
                (int)$payment['request_id'],
                (string)$payment['request_number'],
                (float)$payment['amount'],
                (string)$payment['currency'],
                'confirmed',
                $pdo
            );

            $pdo->commit();

            return ['success' => true, 'payment_id' => $paymentId];
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            return ['success' => false, 'error' => 'admin_payments_err_transaction_failed'];
        }
    }
}

