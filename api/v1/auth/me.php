<?php
/**
 * INABA (إنابة) — REST API: Current Authenticated User (Me)
 * Method: GET /api/v1/auth/me.php
 * Header: Authorization: Bearer <token>
 * Returns safe account profile and active roles without sensitive internals.
 */

require_once __DIR__ . '/../helpers.php';

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    api_response(false, 'Method Not Allowed', null, ['method' => ['Only GET is allowed.']], 405);
}

// Check for Bearer token and resume session if provided
$bearerToken = api_get_bearer_token();
if ($bearerToken && session_id() !== $bearerToken) {
    if (session_status() === PHP_SESSION_ACTIVE) {
        session_write_close();
    }
    session_id($bearerToken);
    session_start();
}

$authService = new AuthService();
$userRecord = $authService->getCurrentUser();

if (!$userRecord || $userRecord['account_status'] !== 'active') {
    api_response(false, __('auth_login_required'), null, ['auth' => [__('auth_login_required')]], 401);
}

$roleNames = $authService->getUserRoles();

$avatarUrl = null;
if (!empty($userRecord['profile_image_path'])) {
    $avatarUrl = url($userRecord['profile_image_path']);
}

$safeUser = [
    'id'                            => (int)$userRecord['id'],
    'identity_type'                 => $userRecord['identity_type'],
    'identity_issuing_country_code' => $userRecord['identity_issuing_country_code'],
    'identity_number'               => $userRecord['identity_number'],
    'full_name'                     => $userRecord['full_name'],
    'email'                         => $userRecord['email'],
    'phone_number'                  => $userRecord['phone_number'],
    'account_status'                => $userRecord['account_status'],
    'profile_image_path'            => $userRecord['profile_image_path'] ?? null,
    'avatar_url'                    => $avatarUrl,
    'roles'                         => $roleNames,
];

api_response(true, 'User authenticated', [
    'user' => $safeUser,
], [], 200);
