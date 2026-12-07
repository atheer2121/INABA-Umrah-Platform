<?php
/**
 * INABA (إنابة) — Payment Repository
 * Phase R7 — Payment & Financial Flow Data Access Layer.
 * Strictly adheres to 3NF database schema (database/schema.sql).
 * Enforces server-authoritative decimals, uniqueness, and pessimistic row locking.
 */

class PaymentRepository
{
    public const METHOD_CARD_SIMULATION = 'card_simulation';
    public const METHOD_BANK_TRANSFER   = 'bank_transfer';

    public const STATUS_PENDING               = 'pending';
    public const STATUS_PAID_HELD_IN_ESCROW   = 'paid_held_in_escrow';
    public const STATUS_RELEASED_TO_PERFORMER = 'released_to_performer';
    public const STATUS_REFUNDED              = 'refunded';

    public const STANDARD_CURRENCY = 'SAR';

    private PDO $pdo;

    /**
     * @param PDO|null $pdo
     */
    public function __construct(?PDO $pdo = null)
    {
        $this->pdo = $pdo ?? Database::getConnection();
    }

    /**
     * Get underlying PDO connection.
     *
     * @return PDO
     */
    public function getConnection(): PDO
    {
        return $this->pdo;
    }

    /**
     * Get the server-authoritative payable amount for a proxy Umrah request.
     * Guaranteed positive decimal string. Never derives from client input.
     * Single source of truth driven by canonical application configuration.
     *
     * @param int|string $requestId
     * @return string
     */
    public function getAuthoritativeAmount(int|string $requestId): string
    {
        $appConfig = require __DIR__ . '/../config/app.php';
        return (string)($appConfig['standard_umrah_amount'] ?? '1500.00');
    }

    /**
     * Get canonical bank transfer details.
     * Returns null when no project-controlled bank configuration exists.
     *
     * @return array|null
     */
    public function getBankTransferConfig(): ?array
    {
        return null;
    }

    /**
     * Get the canonical currency code.
     *
     * @return string
     */
    public function getAuthoritativeCurrency(): string
    {
        $appConfig = require __DIR__ . '/../config/app.php';
        return (string)($appConfig['standard_currency'] ?? self::STANDARD_CURRENCY);
    }

    /**
     * Find payment record for a request.
     *
     * @param int|string $requestId
     * @return array|null
     */
    public function findByRequestId(int|string $requestId): ?array
    {
        $stmt = $this->pdo->prepare('
            SELECT * FROM `payments`
            WHERE `request_id` = :request_id
            LIMIT 1
        ');
        $stmt->execute([':request_id' => (int)$requestId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    /**
     * Find payment record for a request with pessimistic row lock (FOR UPDATE).
     * Must be called within an active transaction.
     *
     * @param int|string $requestId
     * @return array|null
     */
    public function findByRequestIdForUpdate(int|string $requestId): ?array
    {
        $stmt = $this->pdo->prepare('
            SELECT * FROM `payments`
            WHERE `request_id` = :request_id
            LIMIT 1
            FOR UPDATE
        ');
        $stmt->execute([':request_id' => (int)$requestId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    /**
     * Find payment record by primary key ID.
     *
     * @param int $paymentId
     * @return array|null
     */
    public function findById(int $paymentId): ?array
    {
        $stmt = $this->pdo->prepare('
            SELECT * FROM `payments`
            WHERE `id` = :id
            LIMIT 1
        ');
        $stmt->execute([':id' => $paymentId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    /**
     * Find payment record by primary key ID with pessimistic row lock (FOR UPDATE).
     * Must be called within an active transaction.
     *
     * @param int $paymentId
     * @return array|null
     */
    public function findByIdForUpdate(int $paymentId): ?array
    {
        $stmt = $this->pdo->prepare('
            SELECT * FROM `payments`
            WHERE `id` = :id
            LIMIT 1
            FOR UPDATE
        ');
        $stmt->execute([':id' => $paymentId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    /**
     * Generate a cryptographically random, collision-free transaction reference.
     * Non-user-controlled, zero sensitive data embedded.
     *
     * @param string $method
     * @return string
     */
    public function generateTransactionReference(string $method = self::METHOD_CARD_SIMULATION): string
    {
        $prefix = ($method === self::METHOD_BANK_TRANSFER) ? 'BT' : 'SIM';
        $datePart = date('Ymd');
        $attempts = 0;
        $maxAttempts = 10;

        do {
            $attempts++;
            if ($attempts > $maxAttempts) {
                throw new RuntimeException('Failed to generate a unique transaction reference after ' . $maxAttempts . ' attempts.');
            }
            $randomHex = strtoupper(bin2hex(random_bytes(6)));
            $ref = sprintf('%s-%s-%s', $prefix, $datePart, $randomHex);

            $stmt = $this->pdo->prepare('SELECT COUNT(*) FROM `payments` WHERE `transaction_reference` = :ref');
            $stmt->execute([':ref' => $ref]);
            $exists = ((int)$stmt->fetchColumn() > 0);
        } while ($exists);

        return $ref;
    }

    /**
     * Insert a new payment record adhering strictly to the database schema.
     * Enforces CHECK (amount > 0.00) and UNIQUE(request_id) at DB level.
     *
     * @param array $data [request_id, amount, currency, payment_method, transaction_reference, payment_status, paid_at]
     * @return int Inserted payment ID
     */
    public function insertPayment(array $data): int
    {
        $stmt = $this->pdo->prepare('
            INSERT INTO `payments` (
                `request_id`,
                `amount`,
                `currency`,
                `payment_method`,
                `transaction_reference`,
                `payment_status`,
                `paid_at`,
                `released_at`,
                `created_at`,
                `updated_at`
            ) VALUES (
                :request_id,
                :amount,
                :currency,
                :payment_method,
                :transaction_reference,
                :payment_status,
                :paid_at,
                NULL,
                NOW(),
                NOW()
            )
        ');

        $stmt->execute([
            ':request_id'            => (int)$data['request_id'],
            ':amount'                => $data['amount'],
            ':currency'              => $data['currency'] ?? self::STANDARD_CURRENCY,
            ':payment_method'        => $data['payment_method'],
            ':transaction_reference' => $data['transaction_reference'],
            ':payment_status'        => $data['payment_status'],
            ':paid_at'               => $data['paid_at'] ?? null,
        ]);

        return (int)$this->pdo->lastInsertId();
    }

    /**
     * Atomically confirm a pending bank transfer payment.
     * Transitions strictly: pending -> paid_held_in_escrow.
     * Sets paid_at timestamp.
     *
     * @param int $paymentId
     * @param string $paidAt
     * @return bool True if row was updated, false if state changed concurrently
     */
    public function confirmBankTransfer(int $paymentId, string $paidAt): bool
    {
        $stmt = $this->pdo->prepare('
            UPDATE `payments`
            SET `payment_status` = :new_status,
                `paid_at` = :paid_at,
                `updated_at` = NOW()
            WHERE `id` = :id
              AND `payment_status` = :expected_status
              AND `payment_method` = :expected_method
        ');

        $stmt->execute([
            ':new_status'       => self::STATUS_PAID_HELD_IN_ESCROW,
            ':paid_at'          => $paidAt,
            ':id'               => $paymentId,
            ':expected_status'  => self::STATUS_PENDING,
            ':expected_method'  => self::METHOD_BANK_TRANSFER,
        ]);

        return ($stmt->rowCount() === 1);
    }
}
