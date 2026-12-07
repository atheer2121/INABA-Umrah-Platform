<?php
/**
 * INABA (إنابة) — Dedicated Requester Profile Route
 * Authoritative Requester Personal Profile entry point.
 * Directs to the established, stable Requester account/profile workspace.
 */

require_once __DIR__ . '/../bootstrap.php';

RequireAuth::handle();

$userId = Auth::id();

// Prevent cross-role entry
if (function_exists('auth_has_role') && auth_has_role('admin')) {
    header('Location: ' . url('admin/profile/index.php'));
    exit;
}
if (class_exists('RequirePerformer') && RequirePerformer::isApprovedPerformer($userId)) {
    header('Location: ' . url('performer/profile.php'));
    exit;
}
if (function_exists('auth_has_role') && auth_has_role('supervisor')) {
    header('Location: ' . url('admin/profile/index.php'));
    exit;
}

header('Location: ' . url('account.php'));
exit;
