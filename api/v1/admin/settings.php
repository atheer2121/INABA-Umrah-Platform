<?php
/**
 * INABA (إنابة) — REST API: Admin Safe System Settings
 * Method: GET /api/v1/admin/settings.php
 * Header: Authorization: Bearer <session_id>
 * Enforces strict 'admin' role authentication.
 * Exposes authorized configuration parameters only. Strictly excludes all secrets and server credentials.
 */

require_once __DIR__ . '/../helpers.php';

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    api_response(false, 'Method Not Allowed', null, ['method' => ['Only GET is allowed.']], 405);
}

$auth = api_require_role('admin');
$adminId = (int)$auth['user']['id'];

try {
    $appConfig = config();

    $safeSettings = [
        'general' => [
            'platform_name_ar'   => (string)($appConfig['app_name_ar'] ?? 'إنابة'),
            'platform_name_en'   => (string)($appConfig['app_name'] ?? 'INABA'),
            'project_type'       => 'Academic Graduation Project (مشروع تخرج أكاديمي)',
            'version'            => '1.0.0-production',
            'api_version'        => 'v1',
            'system_status'      => 'operational',
        ],
        'localization' => [
            'default_locale'     => (string)($appConfig['default_locale'] ?? 'ar'),
            'supported_locales'  => $appConfig['supported_locales'] ?? ['ar', 'en', 'ur', 'id'],
            'primary_direction'  => 'rtl',
        ],
        'financial_governance' => [
            'standard_tariff'        => (string)($appConfig['standard_umrah_amount'] ?? '1500.00'),
            'currency'               => (string)($appConfig['standard_currency'] ?? 'SAR'),
            'payment_simulation'     => true,
            'escrow_model'           => 'Tripartite Held-in-Escrow (طالب العمرة / المنصة / المؤدي)',
            'financial_disclaimer'   => 'Academic simulated card processing. No real banking gateway connected.',
        ],
        'operational_policies' => [
            'performer_qualification_required' => true,
            'supervisor_ritual_signoff'        => true,
            'immutable_audit_logging'          => true,
            'active_assignment_safeguards'     => true,
        ],
    ];

    api_response(true, 'System settings retrieved successfully', $safeSettings, [], 200);

} catch (Throwable $e) {
    error_log('API Error in admin/settings.php: ' . $e->getMessage());
    api_response(false, 'Failed to retrieve settings', null, [
        'error' => ['An unexpected server error occurred.'],
    ], 500);
}
