<?php
/**
 * INABA (إنابة) — REST API: Login Endpoint
 * Method: POST /api/v1/auth/login.php
 * Accepts: JSON {"login_identifier": "...", "password": "..."} or x-www-form-urlencoded
 * Returns safe account data and token without credentials or password hashes.
 */

require_once __DIR__ . '/../helpers.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    api_response(false, 'Method Not Allowed', null, ['method' => ['Only POST is allowed.']], 405);
}

$input = api_get_json_input();
$identifier = trim((string)($input['login_identifier'] ?? $input['email'] ?? $input['identity_number'] ?? ''));
$password   = (string)($input['password'] ?? '');

if (empty($identifier) || empty($password)) {
    api_response(false, __('auth_fill_credentials'), null, [
        'credentials' => [__('auth_fill_credentials')]
    ], 422);
}

$authService = new AuthService();
$result = $authService->attemptLogin($identifier, $password);

if (!$result['success']) {
    $errKey = $result['error'] ?? 'auth_invalid_credentials';
    api_response(false, __($errKey), null, ['auth' => [__($errKey)]], 401);
}

// Successful login: generate or retrieve secure session token
$user = $result['user'];
$token = session_id(); // Uses the regenerated session ID as bearer token

// Fetch complete safe user profile
$userRepo = new UserRepository();
$userRecord = $userRepo->findById($user['id']);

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
    'roles'                         => $user['roles'],
];

api_response(true, 'Login successful', [
    'token' => $token,
    'user'  => $safeUser,
], [], 200);
