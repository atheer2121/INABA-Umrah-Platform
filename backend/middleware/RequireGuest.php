<?php
/**
 * INABA (إنابة) — RequireGuest Middleware
 * Restricts access to guest-only routes (e.g. login, register).
 */

class RequireGuest
{
    /**
     * Handle incoming request check.
     */
    public static function handle(): void
    {
        if (Auth::check()) {
            Session::flash('info', __('auth_already_logged_in'));
            if (Auth::hasRole('admin') || Auth::hasRole('supervisor')) {
                header('Location: ' . url('admin/index.php'));
            } elseif (class_exists('RequirePerformer') && RequirePerformer::isApprovedPerformer(Auth::id())) {
                header('Location: ' . url('performer/index.php'));
            } elseif (Auth::hasRole('requester')) {
                header('Location: ' . url('requester/index.php'));
            } else {
                header('Location: ' . url('account.php'));
            }
            exit;
        }
    }
}
