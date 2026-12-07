<?php
/**
 * INABA (إنابة) — Safe Profile Route Dispatcher
 * Pure server-side router. Never renders visual HTML or portal shells.
 * Strictly redirects to the role-specific profile route based on authenticated server state.
 *
 * CRITICAL ARCHITECTURE:
 * - Admin -> website/admin/profile/index.php
 * - Performer -> website/performer/profile.php
 * - Supervisor -> website/admin/profile/index.php (shares Admin shell by design on Web)
 * - Requester -> website/requester/profile.php
 *
 * ABSOLUTE RULE:
 * Never renders a portal shell, sidebar, or topbar itself.
 */

require_once __DIR__ . '/../bootstrap.php';

// Enforce authenticated session
RequireAuth::handle();

$userId = Auth::id();

// 1. Administrator Context
if (function_exists('auth_has_role') && auth_has_role('admin')) {
    header('Location: ' . url('admin/profile/index.php'));
    exit;
}

// 2. Supervisor Context (Web platform shares Admin Review Shell)
if (function_exists('auth_has_role') && auth_has_role('supervisor')) {
    header('Location: ' . url('admin/profile/index.php'));
    exit;
}

// 3. Performer Context
if (class_exists('RequirePerformer') && RequirePerformer::isApprovedPerformer($userId)) {
    header('Location: ' . url('performer/profile.php'));
    exit;
}

// 4. Requester / Default Authenticated Context
header('Location: ' . url('requester/profile.php'));
exit;
