<?php
/**
 * INABA (إنابة) — Production Application Configuration Template
 * For Hostinger Production Deployment (https://novacore.blog).
 *
 * Copy this file to app.production.php on the production server (inaba_app/backend/config/app.production.php).
 */

return [
    'app_name'              => 'INABA',
    'app_name_ar'           => 'إنابة',
    'app_env'               => 'production',
    'app_debug'             => false,
    'base_url'              => '',            // Empty for root domain: https://novacore.blog/
    'api_base_url'          => '/api/v1',     // REST API root: https://novacore.blog/api/v1/
    'default_locale'        => 'ar',
    'supported_locales'     => ['ar', 'en', 'ur', 'id'],
    'standard_umrah_amount' => '1500.00',
    'standard_currency'     => 'SAR',
];

