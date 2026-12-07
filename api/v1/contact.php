<?php
/**
 * INABA (إنابة) — REST API: Contact Us Endpoint
 * Method: POST /api/v1/contact.php
 * Accepts: JSON {"full_name": "...", "email": "...", "subject": "...", "message": "..."}
 * Persists directly into MariaDB contact_messages table via AdminContactMessageService
 * for review by General Admin.
 */

require_once __DIR__ . '/helpers.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    api_response(false, 'Method Not Allowed', null, ['method' => ['Only POST is allowed.']], 405);
}

$input = api_get_json_input();

$fullName = trim((string)($input['full_name'] ?? ''));
$email    = trim((string)($input['email'] ?? ''));
$subject  = trim((string)($input['subject'] ?? 'general'));
$message  = trim((string)($input['message'] ?? ''));

// Attempt to resolve authenticated user if Bearer token is provided
$userId = null;
$authHeader = $_SERVER['HTTP_AUTHORIZATION'] ?? '';
if (!empty($authHeader) && preg_match('/Bearer\s+(\S+)/i', $authHeader, $matches)) {
    $token = $matches[1];
    if (session_status() !== PHP_SESSION_ACTIVE) {
        session_id($token);
        @session_start();
    }
    if (!empty($_SESSION['user_id'])) {
        $userId = (int)$_SESSION['user_id'];
    }
}

try {
    $contactService = new AdminContactMessageService();
    // Ensure table exists
    $contactService->getRepository()->ensureTableExists();

    $result = $contactService->submitContactForm([
        'full_name' => $fullName,
        'email'     => $email,
        'subject'   => $subject,
        'message'   => $message,
        'user_id'   => $userId,
    ]);

    if ($result['success']) {
        api_response(
            true,
            $result['feedback'] ?: __('contact_success_feedback', 'تم استلام رسالتك بنجاح، وسيتواصل معك فريق الدعم قريباً.'),
            [
                'message_number' => $result['message_number'],
                'created_at'     => date('c'),
            ],
            [],
            201
        );
    } else {
        $errors = $result['errors'] ?? [];
        $firstMsg = reset($errors);
        if (is_array($firstMsg)) {
            $firstMsg = reset($firstMsg);
        }
        api_response(
            false,
            (string)($firstMsg ?: __('contact_err_submit_failed', 'تعذر إرسال الرسالة، يرجى التحقق من البيانات المدخلة.')),
            null,
            $errors,
            422
        );
    }
} catch (Throwable $e) {
    error_log('API Error in contact.php: ' . $e->getMessage());
    api_response(false, __('req_err_action_failed', 'حدث خطأ غير متوقع أثناء إرسال رسالتك.'), null, [
        'general' => [$e->getMessage()],
    ], 500);
}

