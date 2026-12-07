<?php
/**
 * INABA (إنابة) — REST API: Logout Endpoint
 * Method: POST /api/v1/auth/logout.php
 * Header: Authorization: Bearer <token>
 * Terminates authenticated session safely.
 */

require_once __DIR__ . '/../helpers.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    api_response(false, 'Method Not Allowed', null, ['method' => ['Only POST is allowed.']], 405);
}

// Resume session from Bearer token
$bearerToken = api_get_bearer_token();
if ($bearerToken && session_id() !== $bearerToken) {
    if (session_status() === PHP_SESSION_ACTIVE) {
        session_write_close();
    }
    session_id($bearerToken);
    session_start();
}

$authService = new AuthService();
$authService->logout();

api_response(true, __('auth_logged_out_success'), null, [], 200);
