<?php
/**
 * INABA (إنابة) — Auth Facade & Helpers
 * Convenient static interface for checking authentication status and user roles.
 */

class Auth
{
    /**
     * Determine whether the current user is authenticated.
     *
     * @return bool
     */
    public static function check(): bool
    {
        Session::start();
        return Session::has('auth_user_id') && (int)Session::get('auth_user_id') > 0;
    }

    /**
     * Determine whether the current user is a guest (unauthenticated).
     *
     * @return bool
     */
    public static function guest(): bool
    {
        return !self::check();
    }

    /**
     * Get the authenticated user's ID.
     *
     * @return int|null
     */
    public static function id(): ?int
    {
        Session::start();
        $id = Session::get('auth_user_id');
        return $id ? (int)$id : null;
    }

    /**
     * Get the authenticated user's full name from session.
     *
     * @return string|null
     */
    public static function name(): ?string
    {
        Session::start();
        return Session::get('auth_user_name');
    }

    /**
     * Get the authenticated user's email from session.
     *
     * @return string|null
     */
    public static function email(): ?string
    {
        Session::start();
        return Session::get('auth_user_email');
    }

    /**
     * Get array of role names assigned to the authenticated user.
     *
     * @return array
     */
    public static function roles(): array
    {
        Session::start();
        return Session::get('auth_roles', []);
    }

    /**
     * Check if the authenticated user has a specific role.
     *
     * @param string $role
     * @return bool
     */
    public static function hasRole(string $role): bool
    {
        if (!self::check()) {
            return false;
        }
        return in_array(trim($role), self::roles(), true);
    }

    /**
     * Check if the authenticated user has any of the given roles.
     *
     * @param array $roles
     * @return bool
     */
    public static function hasAnyRole(array $roles): bool
    {
        if (!self::check()) {
            return false;
        }
        $userRoles = self::roles();
        foreach ($roles as $role) {
            if (in_array(trim($role), $userRoles, true)) {
                return true;
            }
        }
        return false;
    }

    private static ?array $cachedUser = null;
    private static ?bool $sessionValidated = null;

    /**
     * Retrieve the user record from the database for the currently authenticated ID.
     * Memoized per request lifecycle to prevent redundant queries.
     *
     * @return array|null
     */
    public static function user(): ?array
    {
        $id = self::id();
        if (!$id) {
            self::$cachedUser = null;
            return null;
        }

        if (self::$cachedUser !== null && (int)(self::$cachedUser['id'] ?? 0) === $id) {
            return self::$cachedUser;
        }

        $userRepo = new UserRepository();
        self::$cachedUser = $userRepo->findById($id);
        return self::$cachedUser;
    }

    /**
     * Clear request-level in-memory user and session validation caches.
     */
    public static function clearUserCache(): void
    {
        self::$cachedUser = null;
        self::$sessionValidated = null;
    }

    /**
     * Validate current session against authoritative database state.
     * Ensures user still exists, account_status === 'active',
     * and refreshes cached session roles directly from DB.
     * Memoized per request lifecycle to prevent redundant queries.
     *
     * @return bool
     */
    public static function validateSessionState(): bool
    {
        if (self::$sessionValidated !== null) {
            return self::$sessionValidated;
        }

        $userId = self::id();
        if (!$userId) {
            self::$sessionValidated = false;
            return false;
        }

        try {
            $pdo = Database::getConnection();

            // 1. Check user existence and account_status
            $stmt = $pdo->prepare('SELECT `id`, `account_status`, `full_name`, `email` FROM `users` WHERE `id` = :id LIMIT 1');
            $stmt->execute([':id' => $userId]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$user || $user['account_status'] !== 'active') {
                self::destroySessionAuth();
                self::$sessionValidated = false;
                return false;
            }

            // 2. Fetch authoritative roles from database
            $stmtRoles = $pdo->prepare('
                SELECT r.`role_name`
                FROM `user_roles` ur
                JOIN `roles` r ON ur.`role_id` = r.`id`
                WHERE ur.`user_id` = :uid
                ORDER BY r.`id` ASC
            ');
            $stmtRoles->execute([':uid' => $userId]);
            $currentRoles = $stmtRoles->fetchAll(PDO::FETCH_COLUMN) ?: [];

            // 3. Keep trusted session state in sync with DB
            Session::set('auth_roles', $currentRoles);
            Session::set('auth_user_name', $user['full_name']);
            Session::set('auth_user_email', $user['email']);

            self::$sessionValidated = true;
            return true;
        } catch (\Throwable $e) {
            error_log('Auth session validation error: ' . $e->getMessage());
            self::$sessionValidated = false;
            return false;
        }
    }

    /**
     * Clear all authenticated state from session and reset in-memory caches.
     * Purges all auth_* keys unconditionally.
     */
    public static function destroySessionAuth(): void
    {
        Session::start();
        foreach (array_keys($_SESSION) as $key) {
            if (str_starts_with((string)$key, 'auth_')) {
                unset($_SESSION[$key]);
            }
        }
        self::clearUserCache();
    }
}

