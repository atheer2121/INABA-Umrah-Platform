<?php
/**
 * INABA (إنابة) — REST API: Admin Performer Application Details & Review Action Handler
 * Method: GET  /api/v1/admin/performer-application-details.php?id=<id>
 *         POST /api/v1/admin/performer-application-details.php
 * Header: Authorization: Bearer <session_id>
 * Enforces strict 'admin' role authentication.
 */

require_once __DIR__ . '/../helpers.php';

$auth = api_require_role('admin');
$adminId = (int)$auth['user']['id'];
$performerService = new AdminPerformerService();

// ==========================================
// 1. GET: Retrieve Full Application Details
// ==========================================
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $profileId = (int)($_GET['id'] ?? 0);
    if ($profileId <= 0) {
        api_response(false, 'Invalid application ID', null, ['id' => ['Application ID is required and must be greater than zero.']], 400);
    }

    try {
        $details = $performerService->getApplicationDetails($profileId);
        if (!$details) {
            api_response(false, 'Performer application not found', null, ['id' => ['The requested application profile does not exist.']], 404);
        }

        $appStatus = (string)($details['application_status'] ?? 'pending_review');
        $activeAssignments = (int)($details['assignments_summary']['active'] ?? 0);

        // Calculate permitted actions based on authoritative status
        $permittedActions = [];
        if ($appStatus === 'pending_review') {
            $permittedActions = ['approve', 'reject'];
        } elseif ($appStatus === 'approved') {
            // Cannot suspend if active assignments exist
            if ($activeAssignments === 0) {
                $permittedActions = ['suspend'];
            }
        } elseif ($appStatus === 'suspended') {
            $permittedActions = ['reactivate'];
        }

        // Format avatar
        $rawImg = (string)($details['profile_image_path'] ?? '');
        $avatarUrl = !empty($rawImg) ? url($rawImg) : null;

        // Format documents with secure document viewer URL
        $formattedDocs = [];
        foreach (($details['documents'] ?? []) as $doc) {
            $docId = (int)$doc['id'];
            $formattedDocs[] = [
                'id'                  => $docId,
                'document_type'       => (string)($doc['document_type'] ?? ''),
                'file_name'           => (string)($doc['file_name'] ?? ''),
                'file_size_kb'        => (int)($doc['file_size_kb'] ?? 0),
                'mime_type'           => (string)($doc['mime_type'] ?? ''),
                'verification_status' => (string)($doc['verification_status'] ?? 'pending'),
                'uploaded_at'         => (string)($doc['uploaded_at'] ?? ''),
                'view_url'            => url('website/admin/performers/document.php?id=' . $docId),
                'file_url'            => api_url('admin/document.php?id=' . $docId . '&type=performer'),
            ];
        }

        // Fetch audit logs for this performer profile
        $pdo = Database::getConnection();
        $stmtAudit = $pdo->prepare('
            SELECT 
                a.`id`,
                a.`action_type`,
                a.`details_json`,
                a.`created_at`,
                u.`full_name` AS actor_name,
                a.`actor_role_snapshot` AS actor_role
            FROM `audit_logs` a
            LEFT JOIN `users` u ON a.`user_id` = u.`id`
            WHERE a.`target_entity` = "performer_profiles" AND a.`target_id` = :pid
            ORDER BY a.`created_at` DESC, a.`id` DESC
            LIMIT 20
        ');
        $stmtAudit->execute([':pid' => $profileId]);
        $rawAudit = $stmtAudit->fetchAll(PDO::FETCH_ASSOC) ?: [];

        $formattedAudit = [];
        foreach ($rawAudit as $al) {
            $detailsDecoded = null;
            if (!empty($al['details_json'])) {
                $detailsDecoded = json_decode((string)$al['details_json'], true);
            }

            $formattedAudit[] = [
                'id'          => (int)$al['id'],
                'action_type' => (string)$al['action_type'],
                'actor_name'  => (string)($al['actor_name'] ?? 'System'),
                'actor_role'  => (string)($al['actor_role'] ?? ''),
                'details'     => $detailsDecoded,
                'created_at'  => (string)$al['created_at'],
            ];
        }

        $payload = [
            'application' => [
                'id'                           => (int)$details['profile_id'],
                'profile_id'                   => (int)$details['profile_id'],
                'user_id'                      => (int)$details['user_id'],
                'full_name'                    => (string)($details['full_name'] ?? ''),
                'email'                        => (string)($details['email'] ?? ''),
                'phone_number'                 => (string)($details['phone_number'] ?? ''),
                'emergency_phone'              => (string)($details['emergency_phone'] ?? ''),
                'application_status'           => $appStatus,
                'experience_years'             => (int)($details['experience_years'] ?? 0),
                'identity_type'                => (string)($details['identity_type'] ?? ''),
                'identity_number'              => (string)($details['identity_number'] ?? ''),
                'identity_issuing_country_code'=> (string)($details['identity_issuing_country_code'] ?? ''),
                'account_status'               => (string)($details['account_status'] ?? 'active'),
                'avatar_url'                   => $avatarUrl,
                'profile_image_url'            => $avatarUrl,
                'profile_image_path'           => $rawImg ?: null,
                'review_notes'                 => (string)($details['review_notes'] ?? ''),
                'reviewed_by'                  => $details['reviewed_by'] ? (int)$details['reviewed_by'] : null,
                'reviewed_at'                  => (string)($details['reviewed_at'] ?? ''),
                'reviewer_name'                => (string)($details['reviewer_name'] ?? ''),
                'reviewer_email'               => (string)($details['reviewer_email'] ?? ''),
                'created_at'                   => (string)($details['created_at'] ?? ''),
                'updated_at'                   => (string)($details['updated_at'] ?? ''),
                'user_registered_at'           => (string)($details['user_registered_at'] ?? ''),
                'roles'                        => $details['roles'] ?? [],
            ],
            'assignments_summary' => [
                'total'     => (int)($details['assignments_summary']['total'] ?? 0),
                'active'    => (int)($details['assignments_summary']['active'] ?? 0),
                'completed' => (int)($details['assignments_summary']['completed'] ?? 0),
            ],
            'documents'           => $formattedDocs,
            'audit_history'       => $formattedAudit,
            'permitted_actions'   => $permittedActions,
        ];

        api_response(true, 'Application details retrieved successfully', $payload, [], 200);

    } catch (Throwable $e) {
        error_log('API Error in admin/performer-application-details.php (GET): ' . $e->getMessage());
        api_response(false, 'Failed to retrieve application details', null, [
            'error' => ['An unexpected server error occurred.'],
        ], 500);
    }
}

// ==========================================
// 2. POST: Execute Authorized Review Decision
// ==========================================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $input = api_get_json_input();

    $profileId = (int)($input['id'] ?? $input['profile_id'] ?? 0);
    $action = trim((string)($input['action'] ?? ''));
    $notes = trim((string)($input['notes'] ?? $input['reason'] ?? ''));

    if ($profileId <= 0) {
        api_response(false, 'Invalid application ID', null, ['id' => ['Application ID is required.']], 400);
    }

    if (empty($action)) {
        api_response(false, 'Action required', null, ['action' => ['An administrative review action must be specified.']], 400);
    }

    try {
        $result = ['success' => false, 'error' => 'Invalid action'];

        switch ($action) {
            case 'approve':
                $result = $performerService->approveApplication($profileId, $adminId, $notes ?: null);
                break;

            case 'reject':
                if (empty($notes) || mb_strlen($notes) < 3) {
                    api_response(false, 'Rejection reason required', null, [
                        'notes' => ['A detailed reason is required when rejecting a qualification application.'],
                    ], 422);
                }
                $result = $performerService->rejectApplication($profileId, $adminId, $notes);
                break;

            case 'suspend':
                if (empty($notes) || mb_strlen($notes) < 3) {
                    api_response(false, 'Suspension reason required', null, [
                        'notes' => ['A detailed reason is required when suspending a performer.'],
                    ], 422);
                }
                $result = $performerService->suspendPerformer($profileId, $adminId, $notes);
                break;

            case 'reactivate':
                $result = $performerService->reactivatePerformer($profileId, $adminId, $notes ?: null);
                break;

            default:
                api_response(false, 'Unsupported action', null, [
                    'action' => ['The specified review action is not supported.'],
                ], 422);
        }

        if ($result['success']) {
            api_response(true, 'Review action executed successfully', [
                'profile_id' => $profileId,
                'action'     => $action,
            ], [], 200);
        } else {
            $errorCode = $result['error'] ?? 'admin_err_status_update_failed';
            api_response(false, 'Action failed: ' . $errorCode, null, [
                'error' => [$errorCode],
            ], 400);
        }

    } catch (Throwable $e) {
        error_log('API Error in admin/performer-application-details.php (POST): ' . $e->getMessage());
        api_response(false, 'Failed to execute review action', null, [
            'error' => ['An unexpected server error occurred.'],
        ], 500);
    }
}
