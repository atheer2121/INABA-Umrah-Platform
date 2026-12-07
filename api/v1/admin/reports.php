<?php
/**
 * INABA (إنابة) — REST API: Admin Reports & Analytics
 * Method: GET /api/v1/admin/reports.php
 * Header: Authorization: Bearer <session_id>
 * Enforces strict 'admin' role authentication.
 * Delivers genuine aggregate reports while clearly distinguishing simulated finances.
 */

require_once __DIR__ . '/../helpers.php';

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    api_response(false, 'Method Not Allowed', null, ['method' => ['Only GET is allowed.']], 405);
}

$auth = api_require_role('admin');
$adminId = (int)$auth['user']['id'];

try {
    $dashboardService = new AdminDashboardService();
    $paymentService   = new AdminPaymentService();
    $assignmentRepo   = new AdminAssignmentRepository();
    $certRepo         = new AdminCertificateRepository();
    $performerRepo    = new AdminPerformerRepository();

    $dashData = $dashboardService->getDashboardData();
    $payMetrics = $paymentService->getSummaryMetrics();
    $assignMetrics = $assignmentRepo->getSummaryMetrics();
    $certMetrics = $certRepo->getSummaryMetrics();
    $perfMetrics = $performerRepo->getSummaryMetrics();

    $responsePayload = [
        'overview_metrics' => [
            'total_users'        => (int)($dashData['metrics']['total_users']['raw'] ?? 0),
            'total_requests'     => (int)($dashData['metrics']['total_requests']['raw'] ?? 0),
            'active_executions'  => (int)($dashData['metrics']['active_executions']['raw'] ?? 0),
            'completed_umrahs'   => (int)($dashData['metrics']['completed_umrahs']['raw'] ?? 0),
            'total_certificates' => (int)($certMetrics['total'] ?? 0),
        ],
        'request_lifecycle' => $dashData['status_distribution'] ?? [],
        'performer_qualification' => [
            'total_applications' => (int)($perfMetrics['total'] ?? 0),
            'approved'           => (int)($perfMetrics['approved'] ?? 0),
            'pending_review'     => (int)($perfMetrics['pending_review'] ?? 0),
            'suspended'          => (int)($perfMetrics['suspended'] ?? 0),
            'rejected'           => (int)($perfMetrics['rejected'] ?? 0),
        ],
        'field_assignments' => [
            'total'        => (int)($assignMetrics['total'] ?? 0),
            'active_total' => (int)($assignMetrics['active_total'] ?? 0),
            'completed'    => (int)($assignMetrics['completed'] ?? 0),
            'reassigned'   => (int)($assignMetrics['reassigned'] ?? 0),
            'cancelled'    => (int)($assignMetrics['cancelled'] ?? 0),
        ],
        'financial_summary' => [
            'is_simulated'       => true,
            'simulation_notice'  => 'Academic Project Simulation (No real payments or financial processing)',
            'total_held_escrow'  => (string)($payMetrics['held_in_escrow']['amount_display'] ?? '0.00 SAR'),
            'total_released'     => (string)($payMetrics['released']['amount_display'] ?? '0.00 SAR'),
            'total_refunded'     => (string)($payMetrics['refunded']['amount_display'] ?? '0.00 SAR'),
            'transactions_count' => (int)($payMetrics['total']['count'] ?? 0),
        ],
        'monthly_trend' => $dashData['request_trend'] ?? [],
    ];

    api_response(true, 'Reports & Analytics retrieved successfully', $responsePayload, [], 200);

} catch (Throwable $e) {
    error_log('API Error in admin/reports.php: ' . $e->getMessage());
    api_response(false, 'Failed to retrieve reports', null, [
        'error' => ['An unexpected server error occurred.'],
    ], 500);
}
