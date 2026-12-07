<?php
/**
 * INABA (إنابة) — RequireRole Middleware
 * Verifies that the authenticated user possesses the required system role(s).
 */

class RequireRole
{
    /**
     * Handle incoming role check.
     *
     * @param string|array $requiredRoles Single role name or array of acceptable role names.
     */
    public static function handle(string|array $requiredRoles): void
    {
        RequireAuth::handle();

        if (is_array($requiredRoles)) {
            $rolesList = array_values(array_filter(array_map('trim', $requiredRoles), fn($r) => $r !== ''));
        } else {
            $trimmed = trim($requiredRoles);
            $rolesList = ($trimmed !== '') ? [$trimmed] : [];
        }

        if (!Auth::hasAnyRole($rolesList)) {
            Session::flash('error', __('auth_access_denied_role'));
            if (Auth::hasRole('admin') || Auth::hasRole('supervisor')) {
                header('Location: ' . url('admin/index.php'));
            } elseif (class_exists('RequirePerformer') && RequirePerformer::isApprovedPerformer(Auth::id())) {
                header('Location: ' . url('performer/index.php'));
            } else {
                header('Location: ' . url('account.php'));
            }
            exit;
        }
    }
}
