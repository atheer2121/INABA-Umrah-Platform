<?php
/**
 * INABA (إنابة) — Centralized Web Bootstrap Resolver
 *
 * Locates and initializes the canonical private Backend bootstrap across:
 * 1. Local XAMPP environment: INABA-PROJECT/backend/bootstrap.php
 * 2. Hostinger production (Standard): /home/u910275153/inaba_app/backend/bootstrap.php
 * 3. Hostinger production (Addon domain): /home/u910275153/inaba_app/backend/bootstrap.php
 *
 * Ensures fail-safe, non-silent reporting if the backend cannot be found.
 */

if (defined('INABA_BOOTSTRAPPED')) {
    return;
}

$webRoot = __DIR__;

$candidates = [
    // 1. Local development (INABA-PROJECT/website -> INABA-PROJECT/backend)
    dirname($webRoot) . '/backend/bootstrap.php',

    // 2. Hostinger standard layout: public_html -> inaba_app/backend
    dirname($webRoot) . '/inaba_app/backend/bootstrap.php',

    // 3. Hostinger addon layout: domains/novacore.blog/public_html -> inaba_app/backend
    dirname($webRoot, 2) . '/inaba_app/backend/bootstrap.php',
    dirname($webRoot, 3) . '/inaba_app/backend/bootstrap.php',

    // 4. Server DocumentRoot fallback
    isset($_SERVER['DOCUMENT_ROOT']) ? dirname($_SERVER['DOCUMENT_ROOT']) . '/inaba_app/backend/bootstrap.php' : false,
    isset($_SERVER['DOCUMENT_ROOT']) ? dirname(dirname($_SERVER['DOCUMENT_ROOT'])) . '/inaba_app/backend/bootstrap.php' : false,
];

$loaded = false;
foreach ($candidates as $candidate) {
    if ($candidate && file_exists($candidate)) {
        require_once $candidate;
        $loaded = true;
        break;
    }
}

if (!$loaded) {
    http_response_code(500);
    header('Content-Type: application/json; charset=UTF-8');
    echo json_encode([
        'success'   => false,
        'message'   => 'Critical Error: INABA backend bootstrap could not be located.',
        'timestamp' => date('c'),
    ], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
    exit(1);
}

if (!defined('INABA_BOOTSTRAPPED')) {
    define('INABA_BOOTSTRAPPED', true);
}

