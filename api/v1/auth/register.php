<?php
/**
 * INABA (إنابة) — REST API: Registration Endpoint
 * Method: POST /api/v1/auth/register.php
 * Accepts: JSON payload matching standard registration contract.
 * Reuses existing AuthService::register() without logic or database query duplication.
 * Returns minimal privacy-preserving success payload with HTTP 201 Created.
 * Requires explicit login afterward (no automatic session establishment or bearer token).
 */

require_once __DIR__ . '/../helpers.php';

// Disallow all methods other than POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    api_response(false, 'Method Not Allowed', null, ['method' => ['Only POST is allowed.']], 405);
}

// Parse request data from JSON or urlencoded input
$input = api_get_json_input();

// Delegate registration to centralized AuthService business logic
$authService = new AuthService();
$result = $authService->register($input);

// Handle validation or transaction failure
if (!$result['success']) {
    $errors = $result['errors'] ?? [];
    $isGeneralError = isset($errors['general']) && count($errors) === 1;
    $statusCode = $isGeneralError ? 500 : 422;
    $message = $isGeneralError
        ? __('auth_registration_failed_try_again')
        : __('validation_failed');

    api_response(false, $message, null, $errors, $statusCode);
}

// Successful registration: return minimal privacy-preserving payload
$userId = (int)$result['user_id'];
$isPerformerApplied = !empty($input['apply_performer']) || !empty($input['apply_as_performer']);

api_response(true, __('auth_registration_success'), [
    'user_id'                         => $userId,
    'performer_application_submitted' => $isPerformerApplied,
], [], 201);
