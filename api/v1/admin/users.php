<?php
/**
 * INABA (إنابة) — REST API: Admin Users Listing & Filter Endpoint
 * Method: GET /api/v1/admin/users.php
 * Header: Authorization: Bearer <session_id>
 * Enforces strict 'admin' role authentication and returns genuine database user listings.
 */

require_once __DIR__ . '/../helpers.php';

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    api_response(false, 'Method Not Allowed', null, ['method' => ['Only GET is allowed.']], 405);
}

// Strict Admin authorization check
$auth = api_require_role('admin');
$adminId = (int)$auth['user']['id'];

try {
    $userService = new AdminUserService();

    // Sanitize query parameters
    $filters = [
        'q'      => trim((string)($_GET['q'] ?? '')),
        'role'   => trim((string)($_GET['role'] ?? '')),
        'status' => trim((string)($_GET['status'] ?? '')),
        'sort'   => trim((string)($_GET['sort'] ?? 'newest')),
    ];

    $page = max(1, (int)($_GET['page'] ?? 1));
    $perPage = max(1, min(50, (int)($_GET['per_page'] ?? 15)));

    $overview = $userService->getUsersOverview($filters, $page, $perPage);
    $paged = $overview['pagination'];
    $rawUsers = $paged['users'];
    $metrics = $overview['metrics'];

    // Fetch live status counts from database
    $pdo = Database::getConnection();
    $stmtStatus = $pdo->query('
        SELECT `account_status`, COUNT(*) as cnt 
        FROM `users` 
        GROUP BY `account_status`
    ');
    $statusRows = $stmtStatus->fetchAll(PDO::FETCH_ASSOC);
    $statusCounts = [
        'active'    => 0,
        'suspended' => 0,
        'pending'   => 0,
    ];
    foreach ($statusRows as $sr) {
        $st = (string)$sr['account_status'];
        if (isset($statusCounts[$st])) {
            $statusCounts[$st] = (int)$sr['cnt'];
        }
    }

    $formattedItems = [];
    foreach ($rawUsers as $u) {
        $rawImg = (string)($u['profile_image_path'] ?? '');
        $img = !empty($rawImg) ? url($rawImg) : null;
        $status = (string)($u['account_status'] ?? 'active');

        // Status badge class
        $badgeClass = match ($status) {
            'active'    => 'badge-success',
            'suspended' => 'badge-danger',
            'pending'   => 'badge-warning',
            default     => 'badge-neutral',
        };

        // Formatted roles
        $rolesList = [];
        if (!empty($u['roles']) && is_array($u['roles'])) {
            foreach ($u['roles'] as $r) {
                $rolesList[] = [
                    'role_name'       => (string)$r['role_name'],
                    'display_name_ar' => (string)($r['display_name_ar'] ?? $r['role_name']),
                ];
            }
        }

        $formattedItems[] = [
            'id'                => (int)$u['id'],
            'full_name'         => (string)$u['full_name'],
            'email'             => (string)$u['email'],
            'phone_number'      => (string)($u['phone_number'] ?? ''),
            'identity_type'     => (string)($u['identity_type'] ?? ''),
            'account_status'    => $status,
            'status_label'      => function_exists('__') ? __('account_status_' . $status, $status) : $status,
            'status_badge'      => $badgeClass,
            'profile_image_url'  => $img,
            'avatar_url'         => $img,
            'profile_image_path' => $rawImg ?: null,
            'roles'             => $rolesList,
            'created_at'        => (string)$u['created_at'],
            'updated_at'        => (string)($u['updated_at'] ?? ''),
        ];
    }

    $responsePayload = [
        'metrics' => [
            'total'      => (int)($metrics['total'] ?? 0),
            'requester'  => (int)($metrics['requester'] ?? 0),
            'performer'  => (int)($metrics['performer'] ?? 0),
            'supervisor' => (int)($metrics['supervisor'] ?? 0),
            'admin'      => (int)($metrics['admin'] ?? 0),
            'active'     => $statusCounts['active'],
            'suspended'  => $statusCounts['suspended'],
            'pending'    => $statusCounts['pending'],
        ],
        'pagination' => [
            'page'        => (int)$paged['page'],
            'per_page'    => (int)$paged['per_page'],
            'total'       => (int)$paged['total'],
            'total_pages' => (int)$paged['total_pages'],
        ],
        'items' => $formattedItems,
    ];

    api_response(true, 'Users retrieved successfully', $responsePayload, [], 200);

} catch (\Throwable $e) {
    error_log('API Error in admin/users.php: ' . $e->getMessage());
    api_response(false, 'Failed to retrieve users', null, [
        'error' => ['An unexpected error occurred while fetching users.'],
    ], 500);
}
