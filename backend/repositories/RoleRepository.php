<?php
/**
 * INABA (إنابة) — Role Repository
 * Encapsulates role catalog and user-role assignments using prepared statements.
 */

class RoleRepository
{
    /**
     * Find a role by its unique technical name (e.g. 'requester', 'performer', 'supervisor', 'admin').
     *
     * @param string $roleName
     * @return array|null
     */
    public function findByName(string $roleName): ?array
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare('SELECT * FROM `roles` WHERE `role_name` = :role_name LIMIT 1');
        $stmt->execute([':role_name' => trim($roleName)]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    /**
     * Get all role records assigned to a given user.
     *
     * @param int|string $userId
     * @return array
     */
    public function getRolesForUser(int|string $userId): array
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare('
            SELECT r.`id`, r.`role_name`, r.`display_name_ar`, r.`description`, ur.`assigned_at`
            FROM `user_roles` ur
            JOIN `roles` r ON ur.`role_id` = r.`id`
            WHERE ur.`user_id` = :user_id
            ORDER BY r.`id` ASC
        ');
        $stmt->execute([':user_id' => $userId]);
        return $stmt->fetchAll() ?: [];
    }

    /**
     * Get a simple array of role names granted to a user.
     *
     * @param int|string $userId
     * @return array e.g. ['requester', 'performer']
     */
    public function getRoleNamesForUser(int|string $userId): array
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare('
            SELECT r.`role_name`
            FROM `user_roles` ur
            JOIN `roles` r ON ur.`role_id` = r.`id`
            WHERE ur.`user_id` = :user_id
        ');
        $stmt->execute([':user_id' => $userId]);
        return $stmt->fetchAll(PDO::FETCH_COLUMN) ?: [];
    }

    /**
     * Assign a role to a user by role ID.
     *
     * @param int|string $userId
     * @param int|string $roleId
     * @param int|string|null $assignedBy
     * @param PDO|null $externalPdo
     * @return bool
     */
    public function assignRoleToUser(int|string $userId, int|string $roleId, int|string|null $assignedBy = null, ?PDO $externalPdo = null): bool
    {
        $pdo = $externalPdo ?? Database::getConnection();
        $stmt = $pdo->prepare('
            INSERT INTO `user_roles` (`user_id`, `role_id`, `assigned_by`)
            VALUES (:user_id, :role_id, :assigned_by)
            ON DUPLICATE KEY UPDATE `assigned_at` = CURRENT_TIMESTAMP
        ');
        return $stmt->execute([
            ':user_id'     => $userId,
            ':role_id'     => $roleId,
            ':assigned_by' => $assignedBy,
        ]);
    }

    /**
     * Assign a role to a user dynamically by role technical name.
     *
     * @param int|string $userId
     * @param string $roleName
     * @param int|string|null $assignedBy
     * @param PDO|null $externalPdo
     * @return bool
     * @throws RuntimeException If role name does not exist in catalog
     */
    public function assignRoleByName(int|string $userId, string $roleName, int|string|null $assignedBy = null, ?PDO $externalPdo = null): bool
    {
        $role = $this->findByName($roleName);
        if (!$role) {
            throw new RuntimeException("Role '{$roleName}' does not exist in database roles catalog.");
        }
        return $this->assignRoleToUser($userId, $role['id'], $assignedBy, $externalPdo);
    }

    /**
     * Check whether a user currently possesses a specific role.
     *
     * @param int|string $userId
     * @param string $roleName
     * @return bool
     */
    public function userHasRole(int|string $userId, string $roleName): bool
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare('
            SELECT COUNT(*)
            FROM `user_roles` ur
            JOIN `roles` r ON ur.`role_id` = r.`id`
            WHERE ur.`user_id` = :user_id AND r.`role_name` = :role_name
        ');
        $stmt->execute([
            ':user_id'   => $userId,
            ':role_name' => trim($roleName),
        ]);
        return (int)$stmt->fetchColumn() > 0;
    }
}
