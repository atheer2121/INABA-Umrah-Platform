<?php
/**
 * INABA (إنابة) — Real Logout Handler
 * POST-only endpoint with strict CSRF verification and session regeneration.
 */

require_once __DIR__ . '/../bootstrap.php';

// Disallow GET requests for security
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    header('Allow: POST');
    echo 'Method Not Allowed. Logout must be submitted via POST.';
    exit;
}

// Validate CSRF token
if (!verify_csrf()) {
    Session::flash('error', __('auth_csrf_failed'));
    header('Location: ' . url('index.php'));
    exit;
}

// Perform safe logout
$authService = new AuthService();
$authService->logout();

header('Location: ' . url('auth/login.php'));
exit;
