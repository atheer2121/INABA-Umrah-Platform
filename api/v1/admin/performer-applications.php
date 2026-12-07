<?php
/**
 * INABA (إنابة) — REST API: Admin Performer Applications Listing & Filter Endpoint
 * Method: GET /api/v1/admin/performer-applications.php
 * Header: Authorization: Bearer <session_id>
 * Enforces strict 'admin' role authentication.
 */

require_once __DIR__ . '/../helpers.php';

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    api_response(false, 'Method Not Allowed', null, ['method' => ['Only GET is allowed.']], 405);
}

// Strict Admin authorization check
$auth = api_require_role('admin');
$adminId = (int)$auth['user']['id'];

try {
    $performerService = new AdminPerformerService();

    // Sanitize query parameters
    $filters = [
        'q'      => trim((string)($_GET['q'] ?? '')),
        'status' => trim((string)($_GET['status'] ?? '')),
        'date'   => trim((string)($_GET['date'] ?? '')),
        'sort'   => trim((string)($_GET['sort'] ?? 'newest')),
    ];

    $page = max(1, (int)($_GET['page'] ?? 1));
    $perPage = max(1, min(50, (int)($_GET['per_page'] ?? 15)));

    $overview = $performerService->getApplicationsOverview($filters, $page, $perPage);
    $metrics = $overview['metrics'];
    $paged = $overview['pagination'];
    $rawItems = $paged['items'];

    $formattedItems = [];
    foreach ($rawItems as $item) {
        $rawImg = (string)($item['profile_image_path'] ?? '');
        $avatarUrl = null;
        if (!empty($rawImg)) {
            $avatarUrl = url($rawImg);
        }

        $appStatus = (string)($item['application_status'] ?? 'pending_review');

        // Permitted actions derived authoritatively from status
        $permittedActions = [];
        if ($appStatus === 'pending_review') {
            $permittedActions = ['approve', 'reject'];
        } elseif ($appStatus === 'approved') {
            $permittedActions = ['suspend'];
        } elseif ($appStatus === 'suspended') {
            $permittedActions = ['reactivate'];
        }

        $formattedItems[] = [
            'id'                           => (int)$item['profile_id'],
            'profile_id'                   => (int)$item['profile_id'],
            'user_id'                      => (int)$item['user_id'],
            'full_name'                    => (string)($item['full_name'] ?? ''),
            'email'                        => (string)($item['email'] ?? ''),
            'phone_number'                 => (string)($item['phone_number'] ?? ''),
            'emergency_phone'              => (string)($item['emergency_phone'] ?? ''),
            'application_status'           => $appStatus,
            'experience_years'             => (int)($item['experience_years'] ?? 0),
            'identity_type'                => (string)($item['identity_type'] ?? ''),
            'identity_number'              => (string)($item['identity_number'] ?? ''),
            'identity_issuing_country_code'=> (string)($item['identity_issuing_country_code'] ?? ''),
            'account_status'               => (string)($item['account_status'] ?? 'active'),
            'avatar_url'                   => $avatarUrl,
            'profile_image_url'            => $avatarUrl,
            'profile_image_path'           => $rawImg ?: null,
            'review_notes'                 => (string)($item['review_notes'] ?? ''),
            'reviewed_by'                  => $item['reviewed_by'] ? (int)$item['reviewed_by'] : null,
            'reviewed_at'                  => (string)($item['reviewed_at'] ?? ''),
            'created_at'                   => (string)($item['created_at'] ?? ''),
            'updated_at'                   => (string)($item['updated_at'] ?? ''),
            'permitted_actions'            => $permittedActions,
        ];
    }

    $responsePayload = [
        'items' => $formattedItems,
        'metrics' => [
            'total'          => (int)($metrics['total'] ?? 0),
            'pending_review' => (int)($metrics['pending_review'] ?? 0),
            'approved'       => (int)($metrics['approved'] ?? 0),
            'rejected'       => (int)($metrics['rejected'] ?? 0),
            'suspended'      => (int)($metrics['suspended'] ?? 0),
        ],
        'pagination' => [
            'page'        => (int)$paged['page'],
            'per_page'    => (int)$paged['per_page'],
            'total'       => (int)$paged['total'],
            'total_pages' => (int)$paged['total_pages'],
        ],
        'filters' => $filters,
    ];

    api_response(true, 'Performer applications retrieved successfully', $responsePayload, [], 200);

} catch (Throwable $e) {
    error_log('API Error in admin/performer-applications.php: ' . $e->getMessage());
    api_response(false, 'Failed to retrieve performer applications', null, [
        'error' => ['An unexpected server error occurred.'],
    ], 500);
}
