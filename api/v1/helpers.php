<?php
/**
 * INABA (إنابة) — REST API Helpers & Common Response Foundation
 * Production-ready JSON responses, CORS headers, and error handling.
 */

// Load backend bootstrap
$bootstrapCandidates = [
    __DIR__ . '/../../backend/bootstrap.php',              // Local XAMPP (INABA-PROJECT/api/v1/ -> INABA-PROJECT/backend)
    __DIR__ . '/../../../inaba_app/backend/bootstrap.php',  // Hostinger (public_html/api/v1/ -> inaba_app/backend)
    dirname(__DIR__, 3) . '/inaba_app/backend/bootstrap.php',
];
$loadedBootstrap = false;
foreach ($bootstrapCandidates as $candidate) {
    if (file_exists($candidate)) {
        require_once $candidate;
        $loadedBootstrap = true;
        break;
    }
}
if (!$loadedBootstrap) {
    http_response_code(500);
    header('Content-Type: application/json; charset=UTF-8');
    echo json_encode(['success' => false, 'message' => 'Critical: Backend bootstrap could not be located.']);
    exit;
}

// Set JSON headers and CORS for mobile app requests
header('Content-Type: application/json; charset=UTF-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, PATCH, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With, Accept-Language');

// Handle preflight OPTIONS request
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

/**
 * Send JSON API response
 */
function api_response(bool $success, string $message = '', mixed $data = null, array $errors = [], int $statusCode = 200): void
{
    http_response_code($statusCode);
    echo json_encode([
        'success'   => $success,
        'message'   => $message,
        'data'      => $data,
        'errors'    => !empty($errors) ? $errors : null,
        'timestamp' => date('c'),
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

/**
 * Generate relative URL for REST API endpoints
 */
function api_url(string $path = ''): string
{
    $base = rtrim((string)config('api_base_url', '/INABA-PROJECT/api/v1'), '/');
    $cleanPath = ltrim($path, '/');
    return empty($cleanPath) ? $base : $base . '/' . $cleanPath;
}

/**
 * Read parsed JSON request body
 */
function api_get_json_input(): array
{
    $raw = file_get_contents('php://input');
    if (empty($raw)) {
        return $_POST;
    }
    $decoded = json_decode($raw, true);
    if (is_array($decoded)) {
        return array_merge($_POST, $decoded);
    }
    if (in_array($_SERVER['REQUEST_METHOD'] ?? '', ['PUT', 'PATCH'], true)) {
        parse_str($raw, $parsed);
        if (is_array($parsed)) {
            return array_merge($_POST, $parsed);
        }
    }
    return $_POST;
}

/**
 * Extract Bearer Token from Authorization Header
 */
function api_get_bearer_token(): ?string
{
    $headers = function_exists('getallheaders') ? getallheaders() : [];
    $authHeader = $headers['Authorization'] ?? $headers['authorization'] ?? $_SERVER['HTTP_AUTHORIZATION'] ?? '';
    if (preg_match('/Bearer\s+(\S+)/', $authHeader, $matches)) {
        return $matches[1];
    }
    return null;
}

/**
 * Detect client language from Accept-Language header or ?lang query parameter
 */
function api_resolve_locale_from_header(): void
{
    $headerLang = $_SERVER['HTTP_ACCEPT_LANGUAGE'] ?? null;
    if (!$headerLang && function_exists('getallheaders')) {
        $headers = getallheaders();
        $headerLang = $headers['Accept-Language'] ?? $headers['accept-language'] ?? null;
    }

    if ($headerLang) {
        $requested = strtolower(substr(trim($headerLang), 0, 2));
        if (in_array($requested, Localization::SUPPORTED_LOCALES, true)) {
            Localization::setLocale($requested);
        }
    }
}

// Automatically resolve locale for API requests
api_resolve_locale_from_header();

/**
 * Resume session from Bearer token and verify authenticated active user.
 * Explicitly requires Authorization: Bearer <token>. Ambient cookie sessions are rejected.
 *
 * @return array ['user' => array, 'roles' => array]
 */
function api_require_auth(): array
{
    $bearerToken = api_get_bearer_token();
    if (!$bearerToken) {
        api_response(false, __('auth_login_required'), null, ['auth' => [__('auth_login_required')]], 401);
    }

    if (session_id() !== $bearerToken) {
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_write_close();
        }
        session_id($bearerToken);
        session_start();
    }

    $authService = new AuthService();
    $userRecord = $authService->getCurrentUser();

    if (!$userRecord || $userRecord['account_status'] !== 'active') {
        api_response(false, __('auth_login_required'), null, ['auth' => [__('auth_login_required')]], 401);
    }

    return [
        'user'  => $userRecord,
        'roles' => $authService->getUserRoles(),
    ];
}

/**
 * Enforce that the authenticated user possesses a required system role.
 *
 * @param string $requiredRole
 * @return array Verified auth data
 */
function api_require_role(string $requiredRole): array
{
    $auth = api_require_auth();

    if (!in_array($requiredRole, $auth['roles'], true)) {
        api_response(false, __('auth_access_denied_role'), null, ['auth' => [__('auth_access_denied_role')]], 403);
    }

    return $auth;
}

