<?php
/**
 * INABA (إنابة) — REST API: Notifications Unread Count Endpoint
 * Method: GET /api/v1/notifications/unread-count.php
 * Header: Authorization: Bearer <session_id>
 * Returns real unread notification count for badge display across mobile shells.
 */

require_once __DIR__ . '/../helpers.php';

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    api_response(false, 'Method Not Allowed', null, ['method' => ['Only GET is allowed.']], 405);
}

$auth = api_require_auth();
$userId = (int)$auth['user']['id'];

try {
    $notifService = new UserNotificationService();
    $unreadCount = $notifService->getRepository()->getUnreadCount($userId);

    api_response(true, 'Unread count retrieved successfully', [
        'unread_count' => (int)$unreadCount,
        'has_unread'   => ($unreadCount > 0),
    ], [], 200);

} catch (Throwable $e) {
    error_log('API Error in notifications/unread-count.php: ' . $e->getMessage());
    api_response(false, 'Failed to retrieve unread count', null, [
        'error' => ['An unexpected error occurred.'],
    ], 500);
}
