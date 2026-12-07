<?php
/**
 * INABA (إنابة) — REST API: Notifications Mark Read Endpoint
 * Method: POST /api/v1/notifications/mark-read.php
 * Header: Authorization: Bearer <session_id>
 * Marks an individual notification or all unread notifications as read for the authenticated user.
 */

require_once __DIR__ . '/../helpers.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    api_response(false, 'Method Not Allowed', null, ['method' => ['Only POST is allowed.']], 405);
}

$auth = api_require_auth();
$userId = (int)$auth['user']['id'];

try {
    $input = api_get_json_input();
    $notifService = new UserNotificationService();

    $isAll = !empty($input['all']);
    $notifId = (int)($input['id'] ?? $input['notification_id'] ?? 0);

    if ($isAll) {
        $success = $notifService->markAllAsRead($userId);
        api_response(true, __('personal_notif_all_marked_read', 'تم تحديد جميع الإشعارات كمقروءة.'), [
            'marked_all' => true,
        ], [], 200);
    }

    if ($notifId <= 0) {
        api_response(false, 'Invalid notification ID', null, [
            'id' => ['Please specify an ID or set all: true.'],
        ], 422);
    }

    $success = $notifService->markAsRead($notifId, $userId);
    if (!$success) {
        api_response(false, 'Notification not found or access denied', null, [
            'id' => ['Notification not found or does not belong to your account.'],
        ], 404);
    }

    api_response(true, __('personal_notif_marked_read', 'تم تحديد الإشعار كمقروء.'), [
        'id'      => $notifId,
        'is_read' => true,
    ], [], 200);

} catch (Throwable $e) {
    error_log('API Error in notifications/mark-read.php: ' . $e->getMessage());
    api_response(false, 'Failed to update notification status', null, [
        'error' => ['An unexpected error occurred.'],
    ], 500);
}
