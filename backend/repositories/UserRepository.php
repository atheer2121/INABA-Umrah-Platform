<?php
/**
 * INABA (إنابة) — User Repository
 * Encapsulates database queries for the users and performer_profiles tables using prepared statements.
 */

class UserRepository
{
    /**
     * Find a user record by primary key ID.
     *
     * @param int|string $id
     * @return array|null
     */
    public function findById(int|string $id): ?array
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare('SELECT * FROM `users` WHERE `id` = :id LIMIT 1');
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    /**
     * Find a user record by email address.
     *
     * @param string $email
     * @return array|null
     */
    public function findByEmail(string $email): ?array
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare('SELECT * FROM `users` WHERE `email` = :email LIMIT 1');
        $stmt->execute([':email' => trim($email)]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    /**
     * Find a user record by login identifier (either email OR identity_number).
     *
     * @param string $identifier
     * @return array|null
     */
    public function findByIdentifier(string $identifier): ?array
    {
        $pdo = Database::getConnection();
        $cleanIdentifier = trim($identifier);
        $stmt = $pdo->prepare('
            SELECT * FROM `users` 
            WHERE `email` = :id1 OR `identity_number` = :id2 
            LIMIT 1
        ');
        $stmt->execute([
            ':id1' => $cleanIdentifier,
            ':id2' => $cleanIdentifier,
        ]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    /**
     * Find a user record by composite identity key.
     *
     * @param string $identityType
     * @param string $countryCode
     * @param string $identityNumber
     * @return array|null
     */
    public function findByIdentity(string $identityType, string $countryCode, string $identityNumber): ?array
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare('
            SELECT * FROM `users` 
            WHERE `identity_type` = :type 
              AND `identity_issuing_country_code` = :country 
              AND `identity_number` = :num 
            LIMIT 1
        ');
        $stmt->execute([
            ':type'    => $identityType,
            ':country' => strtoupper(trim($countryCode)),
            ':num'     => trim($identityNumber),
        ]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    /**
     * Check whether an email is already registered.
     *
     * @param string $email
     * @param int|string|null $excludeId
     * @return bool
     */
    public function isEmailTaken(string $email, int|string|null $excludeId = null): bool
    {
        $pdo = Database::getConnection();
        $sql = 'SELECT COUNT(*) FROM `users` WHERE `email` = :email';
        $params = [':email' => trim($email)];

        if ($excludeId !== null) {
            $sql .= ' AND `id` != :exclude_id';
            $params[':exclude_id'] = $excludeId;
        }

        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        return (int)$stmt->fetchColumn() > 0;
    }

    /**
     * Check whether a phone number is already registered.
     *
     * @param string $phoneNumber
     * @param int|string|null $excludeId
     * @return bool
     */
    public function isPhoneTaken(string $phoneNumber, int|string|null $excludeId = null): bool
    {
        $pdo = Database::getConnection();
        $sql = 'SELECT COUNT(*) FROM `users` WHERE `phone_number` = :phone';
        $params = [':phone' => trim($phoneNumber)];

        if ($excludeId !== null) {
            $sql .= ' AND `id` != :exclude_id';
            $params[':exclude_id'] = $excludeId;
        }

        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        return (int)$stmt->fetchColumn() > 0;
    }

    /**
     * Check whether an identity combination is already registered.
     *
     * @param string $identityType
     * @param string $countryCode
     * @param string $identityNumber
     * @param int|string|null $excludeId
     * @return bool
     */
    public function isIdentityTaken(string $identityType, string $countryCode, string $identityNumber, int|string|null $excludeId = null): bool
    {
        $pdo = Database::getConnection();
        $sql = '
            SELECT COUNT(*) FROM `users` 
            WHERE `identity_type` = :type 
              AND `identity_issuing_country_code` = :country 
              AND `identity_number` = :num
        ';
        $params = [
            ':type'    => $identityType,
            ':country' => strtoupper(trim($countryCode)),
            ':num'     => trim($identityNumber),
        ];

        if ($excludeId !== null) {
            $sql .= ' AND `id` != :exclude_id';
            $params[':exclude_id'] = $excludeId;
        }

        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        return (int)$stmt->fetchColumn() > 0;
    }

    /**
     * Create a new user record.
     *
     * @param array $data
     * @param PDO|null $externalPdo Optional PDO connection for transactions
     * @return int|string Newly inserted user ID
     */
    public function create(array $data, ?PDO $externalPdo = null): int|string
    {
        $pdo = $externalPdo ?? Database::getConnection();
        $stmt = $pdo->prepare('
            INSERT INTO `users` (
                `identity_type`,
                `identity_issuing_country_code`,
                `identity_number`,
                `full_name`,
                `email`,
                `phone_number`,
                `password_hash`,
                `account_status`
            ) VALUES (
                :identity_type,
                :identity_issuing_country_code,
                :identity_number,
                :full_name,
                :email,
                :phone_number,
                :password_hash,
                :account_status
            )
        ');

        $stmt->execute([
            ':identity_type'                => $data['identity_type'],
            ':identity_issuing_country_code'=> strtoupper(trim($data['identity_issuing_country_code'] ?? 'SAU')),
            ':identity_number'              => trim($data['identity_number']),
            ':full_name'                    => trim($data['full_name']),
            ':email'                        => trim($data['email']),
            ':phone_number'                 => trim($data['phone_number']),
            ':password_hash'                => $data['password_hash'],
            ':account_status'               => $data['account_status'] ?? 'active',
        ]);

        return $pdo->lastInsertId();
    }

    /**
     * Create a performer profile application in pending_review state.
     *
     * @param int|string $userId
     * @param PDO|null $externalPdo
     * @return int|string
     */
    public function createPerformerProfile(int|string $userId, ?PDO $externalPdo = null): int|string
    {
        $pdo = $externalPdo ?? Database::getConnection();
        $stmt = $pdo->prepare('
            INSERT INTO `performer_profiles` (
                `user_id`,
                `application_status`,
                `experience_years`
            ) VALUES (
                :user_id,
                :application_status,
                :experience_years
            )
        ');

        $stmt->execute([
            ':user_id'            => $userId,
            ':application_status' => 'pending_review',
            ':experience_years'   => 0,
        ]);

        return $pdo->lastInsertId();
    }

    /**
     * Find performer profile by user ID.
     *
     * @param int|string $userId
     * @return array|null
     */
    public function findPerformerProfileByUserId(int|string $userId): ?array
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare('SELECT * FROM `performer_profiles` WHERE `user_id` = :uid LIMIT 1');
        $stmt->execute([':uid' => $userId]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    /**
     * Update editable personal profile fields for a user.
     * Strictly whitelists full_name, email, phone_number.
     * Identity fields (identity_type, identity_number, identity_issuing_country_code) are never touched.
     *
     * @param int|string $userId
     * @param array $data
     * @return bool
     */
    public function updateProfile(int|string $userId, array $data): bool
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare('
            UPDATE `users`
            SET `full_name` = :full_name,
                `email` = :email,
                `phone_number` = :phone_number
            WHERE `id` = :id
        ');

        return $stmt->execute([
            ':id'           => (int)$userId,
            ':full_name'    => trim((string)$data['full_name']),
            ':email'        => strtolower(trim((string)$data['email'])),
            ':phone_number' => trim((string)$data['phone_number']),
        ]);
    }

    /**
     * Update password hash for a user.
     *
     * @param int|string $userId
     * @param string $passwordHash
     * @return bool
     */
    public function updatePassword(int|string $userId, string $passwordHash): bool
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare('
            UPDATE `users`
            SET `password_hash` = :password_hash
            WHERE `id` = :id
        ');

        return $stmt->execute([
            ':id'            => (int)$userId,
            ':password_hash' => $passwordHash,
        ]);
    }

    /**
     * Update or clear the profile image path for a user.
     *
     * @param int|string $userId
     * @param string|null $imagePath
     * @return bool
     */
    public function updateProfileImage(int|string $userId, ?string $imagePath): bool
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare('
            UPDATE `users`
            SET `profile_image_path` = :path
            WHERE `id` = :id
        ');

        return $stmt->execute([
            ':id'   => (int)$userId,
            ':path' => $imagePath,
        ]);
    }
}
