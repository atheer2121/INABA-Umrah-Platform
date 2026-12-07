<?php
/**
 * INABA (إنابة) — User Profile Repository
 * Encapsulates read-side database queries for user identity, profile details, and assigned roles.
 * Authoritative schema binding: users.profile_image_path and user_roles JOIN roles.
 */

class UserProfileRepository
{
    protected PDO $pdo;

    public function __construct(?PDO $pdo = null)
    {
        $this->pdo = $pdo ?? Database::getConnection();
    }

    /**
     * Retrieve complete core user profile record.
     * Sourced authoritatively from users table using users.profile_image_path.
     *
     * @param int|string $userId
     * @return array|null
     */
    public function getUserProfile(int|string $userId): ?array
    {
        $stmt = $this->pdo->prepare('
            SELECT 
                u.`id`,
                u.`identity_type`,
                u.`identity_issuing_country_code`,
                u.`identity_number`,
                u.`full_name`,
                u.`email`,
                u.`phone_number`,
                u.`password_hash`,
                u.`account_status`,
                u.`profile_image_path`,
                u.`created_at`,
                u.`updated_at`
            FROM `users` u
            WHERE u.`id` = :id
            LIMIT 1
        ');
        $stmt->execute([':id' => (int)$userId]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        return $user ?: null;
    }

    /**
     * Retrieve all assigned role records for the user from user_roles JOIN roles.
     * Guaranteed to use roles.role_name (not role_code).
     *
     * @param int|string $userId
     * @return array List of roles with id, role_name, display_name_ar, description, assigned_at
     */
    public function getUserRoles(int|string $userId): array
    {
        $stmt = $this->pdo->prepare('
            SELECT 
                r.`id`, 
                r.`role_name`, 
                r.`display_name_ar`, 
                r.`description`, 
                ur.`assigned_at`
            FROM `user_roles` ur
            JOIN `roles` r ON ur.`role_id` = r.`id`
            WHERE ur.`user_id` = :user_id
            ORDER BY r.`id` ASC
        ');
        $stmt->execute([':user_id' => (int)$userId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }
}
