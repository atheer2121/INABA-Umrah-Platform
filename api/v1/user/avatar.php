<?php
/**
 * INABA (إنابة) — REST API: User Avatar Upload & Removal Endpoint
 * Method: POST /api/v1/user/avatar.php
 * Content-Type: multipart/form-data
 * Header: Authorization: Bearer <session_id>
 * Safely validates, stores, or removes profile photo with strict MIME and containment defenses.
 */

require_once __DIR__ . '/../helpers.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    api_response(false, 'Method Not Allowed', null, ['method' => ['Only POST is allowed.']], 405);
}

$auth = api_require_auth();
$userId = (int)$auth['user']['id'];

try {
    $authService = new AuthService();
    $action = trim((string)($_POST['action'] ?? ''));

    if ($action === 'remove' || !empty($_POST['remove'])) {
        $result = $authService->removeProfilePhoto($userId);
        if (!$result['success']) {
            api_response(false, $result['error'] ?? 'Failed to remove photo', null, [
                'avatar' => [$result['error'] ?? 'Failed to remove profile photo.'],
            ], 400);
        }

        api_response(true, 'Profile photo removed successfully', [
            'avatar_url'         => null,
            'profile_image_path' => null,
        ], [], 200);
    }

    $file = $_FILES['profile_photo'] ?? $_FILES['avatar'] ?? null;
    if (!$file || !is_array($file) || ($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        api_response(false, __('upload_failed_no_file', 'لم يتم اختيار أي ملف للرفع.'), null, [
            'avatar' => [__('upload_failed_no_file', 'يرجى اختيار صورة للرفع.')],
        ], 422);
    }

    $result = $authService->updateProfilePhoto($userId, $file);
    if (!$result['success']) {
        api_response(false, $result['error'] ?? __('upload_failed_generic', 'فشل رفع الصورة الشخصية.'), null, [
            'avatar' => [$result['error'] ?? __('upload_failed_generic', 'فشل حفظ الصورة.')],
        ], 422);
    }

    $avatarUrl = url($result['path']);

    api_response(true, __('profile_image_update_success', 'تم تحديث الصورة الشخصية بنجاح.'), [
        'avatar_url'         => $avatarUrl,
        'profile_image_path' => $result['path'],
    ], [], 200);

} catch (Throwable $e) {
    error_log('API Error in user/avatar.php: ' . $e->getMessage());
    api_response(false, 'Failed to process avatar', null, [
        'error' => ['An unexpected error occurred while processing avatar.'],
    ], 500);
}
