<?php
/**
 * INABA (إنابة) — REST API: Change Password Endpoint
 * Method: POST /api/v1/user/change-password.php
 * Header: Authorization: Bearer <session_id>
 * Changes password securely requiring current password verification and established complexity rules.
 */

require_once __DIR__ . '/../helpers.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    api_response(false, 'Method Not Allowed', null, ['method' => ['Only POST is allowed.']], 405);
}

$auth = api_require_auth();
$userId = (int)$auth['user']['id'];

try {
    $input = api_get_json_input();

    $currentPassword = (string)($input['current_password'] ?? '');
    $newPassword = (string)($input['new_password'] ?? '');
    $newPasswordConf = (string)($input['new_password_confirmation'] ?? $input['password_confirmation'] ?? '');

    $authService = new AuthService();
    $result = $authService->changePassword($userId, $currentPassword, $newPassword, $newPasswordConf);

    if (!$result['success']) {
        api_response(false, __('auth_validation_failed', 'تعذر تغيير كلمة المرور.'), null, $result['errors'], 422);
    }

    api_response(true, __('password_change_success', 'تم تغيير كلمة المرور بنجاح.'), [
        'changed' => true,
    ], [], 200);

} catch (Throwable $e) {
    error_log('API Error in user/change-password.php: ' . $e->getMessage());
    api_response(false, 'Failed to change password', null, [
        'error' => ['An unexpected error occurred while changing password.'],
    ], 500);
}
