<?php
/**
 * INABA (إنابة) — REST API: Performer Achievements & Completed Umrah History Endpoint
 * Method: GET /api/v1/performer/achievements.php?page=1&per_page=10
 * Header: Authorization: Bearer <session_id>
 * 
 * Strictly exposes authorized achievement metrics and completed Umrah records
 * belonging to the authenticated approved performer.
 * Strictly 3NF compliant: Beneficiary name from `beneficiaries.full_name`.
 */

require_once __DIR__ . '/../helpers.php';

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    api_response(false, 'Method Not Allowed', null, ['method' => ['Only GET is allowed.']], 405);
}

// Enforce mandatory Bearer token authentication and performer role
$auth = api_require_role('performer');
$performerId = (int)$auth['user']['id'];

// Enforce approved performer profile verification
if (!RequirePerformer::isApprovedPerformer($performerId)) {
    api_response(false, __('perf_err_not_approved', 'عذراً، ملف مؤدي العمرة الخاص بك غير معتمد أو قيد المراجعة.'), null, [
        'performer' => [__('perf_err_not_approved')],
    ], 403);
}

try {
    $service = new PerformerAchievementsService();
    $page    = max(1, (int)($_GET['page'] ?? 1));
    $perPage = max(1, min(50, (int)($_GET['per_page'] ?? 10)));

    $pageData = $service->getAchievementsPageData($performerId, $page, $perPage);
    $rawMetrics = $pageData['metrics'] ?? [];
    $rawHistory = $pageData['history'] ?? [];

    $metrics = [
        'completed_umrahs'    => (int)($rawMetrics['completed_umrahs']['count'] ?? 0),
        'completed_steps'     => (int)($rawMetrics['completed_steps']['count'] ?? 0),
        'verified_evidences'  => (int)($rawMetrics['verified_evidences']['count'] ?? 0),
        'certificates_issued' => (int)($rawMetrics['certificates_issued']['count'] ?? 0),
    ];

    $sanitizedItems = [];
    foreach (($rawHistory['items'] ?? []) as $item) {
        $certStatus = $item['cert_status'] ?? [];
        $hasCert = !empty($certStatus['has_certificate']);
        $certId = !empty($certStatus['certificate_id']) ? (int)$certStatus['certificate_id'] : null;

        $certUrl = null;
        if ($hasCert && !empty($item['request_id'])) {
            $certUrl = url('website/requester/certificate.php?request_id=' . (int)$item['request_id']);
        }

        $sanitizedItems[] = [
            'assignment_id'       => (int)($item['assignment_id'] ?? 0),
            'request_id'          => (int)($item['request_id'] ?? 0),
            'request_number'      => (string)($item['request_number'] ?? ''),
            'beneficiary_name'    => (string)($item['beneficiary_name'] ?? '—'),
            'completed_date'      => (string)($item['completed_date'] ?? ''),
            'has_certificate'     => $hasCert,
            'certificate_number'  => !empty($certStatus['certificate_number']) ? (string)$certStatus['certificate_number'] : null,
            'certificate_issued_at' => !empty($certStatus['issued_at']) ? (string)$certStatus['issued_at'] : null,
            'certificate_url'     => $certUrl,
        ];
    }

    $history = [
        'items'       => $sanitizedItems,
        'total'       => (int)($rawHistory['total'] ?? 0),
        'page'        => (int)($rawHistory['page'] ?? $page),
        'per_page'    => (int)($rawHistory['per_page'] ?? $perPage),
        'total_pages' => (int)($rawHistory['total_pages'] ?? 1),
    ];

    api_response(true, 'Achievements data retrieved successfully', [
        'metrics' => $metrics,
        'history' => $history,
    ], [], 200);

} catch (Throwable $e) {
    error_log('API Error in performer/achievements.php: ' . $e->getMessage());
    api_response(false, 'Failed to retrieve achievements data', null, [
        'error' => ['An unexpected error occurred while fetching achievements.'],
    ], 500);
}
