<?php
/**
 * INABA (إنابة) — REST API: Admin Contact Messages Inbox
 * Method: GET  /api/v1/admin/messages.php
 *         POST /api/v1/admin/messages.php
 * Header: Authorization: Bearer <session_id>
 * Enforces strict 'admin' role authentication.
 */

require_once __DIR__ . '/../helpers.php';

$auth = api_require_role('admin');
$adminId = (int)$auth['user']['id'];
$messageService = new AdminContactMessageService();

// ==========================================
// 1. GET: Messages Inbox Listing & Unread Counts
// ==========================================
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    try {
        $filters = [
            'q'       => trim((string)($_GET['q'] ?? '')),
            'status'  => trim((string)($_GET['status'] ?? '')),
            'subject' => trim((string)($_GET['subject'] ?? '')),
            'sort'    => trim((string)($_GET['sort'] ?? 'newest')),
        ];

        $page = max(1, (int)($_GET['page'] ?? 1));
        $perPage = max(1, min(50, (int)($_GET['per_page'] ?? 15)));

        $overview = $messageService->getInboxOverview($filters, $page, $perPage);
        $metrics = $overview['metrics'];
        $paged = $overview['pagination'];

        $formattedItems = [];
        foreach ($paged['items'] as $m) {
            $formattedItems[] = [
                'id'             => (int)$m['id'],
                'message_number' => (string)$m['message_number'],
                'full_name'      => (string)$m['full_name'],
                'email'          => (string)$m['email'],
                'phone'          => (string)($m['phone'] ?? ''),
                'subject'        => (string)$m['subject'],
                'subject_label'  => function_exists('__') ? __('contact_subject_' . $m['subject'], $m['subject']) : $m['subject'],
                'message'        => (string)$m['message'],
                'status'         => (string)($m['status'] ?? 'new'),
                'is_read'        => ($m['status'] ?? 'new') !== 'new',
                'created_at'     => (string)$m['created_at'],
                'admin_notes'    => (string)($m['admin_notes'] ?? ''),
            ];
        }

        $payload = [
            'items' => $formattedItems,
            'metrics' => [
                'total'       => (int)($metrics['total'] ?? 0),
                'unread'      => (int)($metrics['new'] ?? 0),
                'read'        => (int)($metrics['read'] ?? 0),
                'replied'     => (int)($metrics['replied'] ?? 0),
                'archived'    => (int)($metrics['archived'] ?? 0),
            ],
            'pagination' => [
                'page'        => (int)$paged['page'],
                'per_page'    => (int)$paged['per_page'],
                'total'       => (int)$paged['total'],
                'total_pages' => (int)$paged['total_pages'],
            ],
            'filters' => $filters,
        ];

        api_response(true, 'Contact messages retrieved successfully', $payload, [], 200);

    } catch (Throwable $e) {
        error_log('API Error in admin/messages.php (GET): ' . $e->getMessage());
        api_response(false, 'Failed to retrieve messages', null, [
            'error' => ['An unexpected server error occurred.'],
        ], 500);
    }
}

// ==========================================
// 2. POST: Update Message Status (e.g. mark_read, archive)
// ==========================================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $input = api_get_json_input();

    $messageId = (int)($input['id'] ?? $input['message_id'] ?? 0);
    $action = trim((string)($input['action'] ?? ''));
    $notes = trim((string)($input['notes'] ?? ''));

    if ($messageId <= 0) {
        api_response(false, 'Invalid message ID', null, ['id' => ['Message ID is required.']], 400);
    }

    $validActions = ['mark_read', 'archive', 'mark_new'];
    if (!in_array($action, $validActions, true)) {
        api_response(false, 'Unsupported action', null, ['action' => ['Authorized actions are mark_read, archive, mark_new.']], 422);
    }

    $newStatus = match ($action) {
        'mark_read' => 'read',
        'archive'   => 'archived',
        'mark_new'  => 'new',
    };

    try {
        $result = $messageService->changeStatus($messageId, $newStatus, $adminId, $notes ?: null);

        if (!empty($result['success'])) {
            api_response(true, 'Message status updated successfully', [
                'message_id' => $messageId,
                'status'     => $newStatus,
            ], [], 200);
        } else {
            api_response(false, 'Failed to update message status', null, [
                'error' => [$result['error'] ?? 'Update failed.'],
            ], 400);
        }

    } catch (Throwable $e) {
        error_log('API Error in admin/messages.php (POST): ' . $e->getMessage());
        api_response(false, 'Failed to update message', null, [
            'error' => ['An unexpected server error occurred.'],
        ], 500);
    }
}
