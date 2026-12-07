<?php
/**
 * INABA (إنابة) — REST API: User Profile Update Endpoint
 * Method: POST /api/v1/user/profile.php
 * Header: Authorization: Bearer <session_id>
 * Updates allowlisted profile fields (full_name, email, phone_number) with identity immutability and duplicate checking.
 */

require_once __DIR__ . '/../helpers.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    api_response(false, 'Method Not Allowed', null, ['method' => ['Only POST is allowed.']], 405);
}

$auth = api_require_auth();
$userId = (int)$auth['user']['id'];

try {
    $input = api_get_json_input();

    $fullName = trim((string)($input['full_name'] ?? ''));
    $email = strtolower(trim((string)($input['email'] ?? '')));
    $phoneNumber = trim((string)($input['phone_number'] ?? $input['phone'] ?? ''));

    $authService = new AuthService();
    $result = $authService->updateProfile($userId, [
        'full_name'    => $fullName,
        'email'        => $email,
        'phone_number' => $phoneNumber,
    ]);

    if (!$result['success']) {
        api_response(false, __('auth_validation_failed', 'بيانات الحساب غير صالحة.'), null, $result['errors'], 422);
    }

    // Retrieve fresh user snapshot
    $userRepo = new UserRepository();
    $updatedUser = $userRepo->findById($userId);

    $avatarUrl = null;
    if (!empty($updatedUser['profile_image_path'])) {
        $avatarUrl = url($updatedUser['profile_image_path']);
    }

    $safeUser = [
        'id'                            => (int)$updatedUser['id'],
        'full_name'                     => (string)$updatedUser['full_name'],
        'email'                         => (string)$updatedUser['email'],
        'phone_number'                  => (string)$updatedUser['phone_number'],
        'identity_type'                 => (string)$updatedUser['identity_type'],
        'identity_issuing_country_code' => (string)$updatedUser['identity_issuing_country_code'],
        'identity_number'               => (string)$updatedUser['identity_number'],
        'account_status'                => (string)$updatedUser['account_status'],
        'profile_image_path'            => $updatedUser['profile_image_path'] ?? null,
        'avatar_url'                    => $avatarUrl,
    ];

    api_response(true, __('profile_update_success', 'تم تحديث البيانات الشخصية بنجاح.'), [
        'user' => $safeUser,
    ], [], 200);

} catch (Throwable $e) {
    error_log('API Error in user/profile.php: ' . $e->getMessage());
    api_response(false, 'Failed to update profile', null, [
        'error' => ['An unexpected error occurred while updating profile.'],
    ], 500);
}
