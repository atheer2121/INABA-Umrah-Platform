<?php
/**
 * INABA (إنابة) — RequireAuth Middleware
 * Restricts access to authenticated users only.
 */

class RequireAuth
{
    /**
     * Handle incoming request check.
     */
    public static function handle(): void
    {
        if (!Auth::check()) {
            Session::flash('error', __('auth_login_required'));
            header('Location: ' . url('auth/login.php'));
            exit;
        }

        if (!Auth::validateSessionState()) {
            Session::flash('error', __('auth_account_inactive'));
            header('Location: ' . url('auth/login.php'));
            exit;
        }
    }
}
