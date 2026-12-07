<?php
/**
 * INABA (إنابة) — REST API: Admin Completion Certificates Center
 * Method: GET /api/v1/admin/certificates.php
 * Header: Authorization: Bearer <session_id>
 * Enforces strict 'admin' role authentication.
 */

require_once __DIR__ . '/../helpers.php';

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    api_response(false, 'Method Not Allowed', null, ['method' => ['Only GET is allowed.']], 405);
}

$auth = api_require_role('admin');
$adminId = (int)$auth['user']['id'];

try {
    $certService = new AdminCertificateService();

    $filters = [
        'q'              => trim((string)($_GET['q'] ?? '')),
        'date'           => trim((string)($_GET['date'] ?? '')),
        'issuer'         => trim((string)($_GET['issuer'] ?? '')),
        'request_status' => trim((string)($_GET['request_status'] ?? '')),
        'sort'           => trim((string)($_GET['sort'] ?? 'newest')),
    ];

    $page = max(1, (int)($_GET['page'] ?? 1));
    $perPage = max(1, min(50, (int)($_GET['per_page'] ?? 15)));

    $overview = $certService->getCertificatesOverview($filters, $page, $perPage);
    $metrics = $overview['metrics'];
    $paged = $overview['pagination'];

    $formattedItems = [];
    foreach ($paged['items'] as $c) {
        $reqId = (int)$c['request_id'];
        $formattedItems[] = [
            'id'                 => (int)$c['certificate_id'],
            'certificate_id'     => (int)$c['certificate_id'],
            'certificate_number' => (string)$c['certificate_number'],
            'request_id'         => $reqId,
            'request_number'     => (string)$c['request_number'],
            'beneficiary_name'   => (string)$c['beneficiary_name'],
            'performer_name'     => (string)$c['performer_name'],
            'issuer_name'        => (string)($c['issuer_name'] ?? 'System / Supervisor'),
            'issued_at'          => (string)($c['issued_at'] ?? ''),
            'verification_token' => (string)($c['verification_hash'] ?? $c['certificate_number']),
            'web_view_url'       => url('website/requester/certificate.php?request_id=' . $reqId),
            'verification_url'   => url('website/verify.php?cert=' . urlencode((string)$c['certificate_number'])),
        ];
    }

    $responsePayload = [
        'items' => $formattedItems,
        'metrics' => [
            'total'          => (int)($metrics['total'] ?? 0),
            'issued_today'   => (int)($metrics['issued_today'] ?? 0),
            'issued_month'   => (int)($metrics['issued_month'] ?? 0),
        ],
        'issuers' => $overview['issuers'] ?? [],
        'pagination' => [
            'page'        => (int)$paged['page'],
            'per_page'    => (int)$paged['per_page'],
            'total'       => (int)$paged['total'],
            'total_pages' => (int)$paged['total_pages'],
        ],
        'filters' => $filters,
    ];

    api_response(true, 'Certificates retrieved successfully', $responsePayload, [], 200);

} catch (Throwable $e) {
    error_log('API Error in admin/certificates.php: ' . $e->getMessage());
    api_response(false, 'Failed to retrieve certificates', null, [
        'error' => ['An unexpected server error occurred.'],
    ], 500);
}
