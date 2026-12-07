<?php
/**
 * INABA (إنابة) — REST API: Admin Dashboard Endpoint
 * Method: GET /api/v1/admin/dashboard.php
 * Header: Authorization: Bearer <session_id>
 * Enforces strict 'admin' role authentication and returns genuine database metrics.
 */

require_once __DIR__ . '/../helpers.php';

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    api_response(false, 'Method Not Allowed', null, ['method' => ['Only GET is allowed.']], 405);
}

// Strict Admin authorization check
$auth = api_require_role('admin');
$adminId = (int)$auth['user']['id'];

try {
    $dashboardService = new AdminDashboardService();
    $data = $dashboardService->getDashboardData();

    // Attach unread notifications count for header badge
    $notifService = new UserNotificationService();
    $unreadCount = $notifService->getRepository()->getUnreadCount($adminId);
    $data['notifications_unread_count'] = (int)$unreadCount;

    // Attach admin profile summary
    $data['admin_profile'] = [
        'id'            => $adminId,
        'full_name'     => (string)($auth['user']['full_name'] ?? ''),
        'email'         => (string)($auth['user']['email'] ?? ''),
        'role_code'     => 'admin',
        'role_title_ar' => 'مدير النظام',
        'role_title_en' => 'Administrator',
        'avatar_url'    => !empty($auth['user']['profile_image_path']) ? url($auth['user']['profile_image_path']) : null,
    ];

    api_response(true, 'Admin dashboard data retrieved successfully', $data, [], 200);

} catch (Throwable $e) {
    error_log('API Error in admin/dashboard.php: ' . $e->getMessage());
    api_response(false, 'Failed to retrieve admin dashboard data', null, [
        'error' => ['An unexpected error occurred while retrieving admin dashboard data.'],
    ], 500);
}
