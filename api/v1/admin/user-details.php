<?php
/**
 * INABA (إنابة) — REST API: Admin User Details & Governance Action Handler
 * Method: GET /api/v1/admin/user-details.php?id=<id>
 *         POST /api/v1/admin/user-details.php
 * Header: Authorization: Bearer <session_id>
 * Enforces strict 'admin' role authentication.
 */

require_once __DIR__ . '/../helpers.php';

$auth = api_require_role('admin');
$currentAdminId = (int)$auth['user']['id'];
$userService = new AdminUserService();
$userRepo = new AdminUserRepository();

// ==========================================
// 1. GET: Retrieve User Details Aggregate
// ==========================================
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $userId = (int)($_GET['id'] ?? 0);
    if ($userId <= 0) {
        api_response(false, 'Invalid user ID', null, ['id' => ['User ID is required and must be greater than zero.']], 400);
    }

    try {
        $user = $userService->getUserDetails($userId);
        if (!$user) {
            api_response(false, 'User not found', null, ['id' => ['The requested user does not exist.']], 404);
        }

        $isSelf = ($userId === $currentAdminId);
        $currentStatus = (string)($user['account_status'] ?? 'active');

        // Check if user is an admin and if they are the last admin
        $hasAdminRole = false;
        $heldRoles = [];
        foreach ($user['roles'] as $r) {
            $heldRoles[] = $r['role_name'];
            if ($r['role_name'] === 'admin') {
                $hasAdminRole = true;
            }
        }

        $remainingAdmins = $userRepo->countActiveAdminsExcluding($userId);
        $isLastAdmin = ($hasAdminRole && $remainingAdmins <= 0);

        // Status action permissions
        $canSuspend = (!$isSelf && !$isLastAdmin && $currentStatus === 'active');
        $canActivate = ($currentStatus !== 'active');

        // Assignable roles calculation
        $allRoles = ['requester', 'performer', 'supervisor', 'admin'];
        $assignableRoles = [];
        foreach ($allRoles as $rCode) {
            if (!in_array($rCode, $heldRoles, true)) {
                if ($rCode === 'performer') {
                    // Only assignable if performer profile is approved
                    $hasProfile = !empty($user['activity_performer']['has_profile']);
                    $appStatus = $user['activity_performer']['application_status'] ?? null;
                    if ($hasProfile && $appStatus === 'approved') {
                        $assignableRoles[] = $rCode;
                    }
                } else {
                    $assignableRoles[] = $rCode;
                }
            }
        }

        // Removable roles calculation
        $removableRoles = [];
        foreach ($heldRoles as $rCode) {
            if ($rCode === 'admin') {
                if (!$isSelf && !$isLastAdmin) {
                    $removableRoles[] = $rCode;
                }
            } elseif ($rCode === 'requester') {
                $bCount = $user['activity_requester']['beneficiaries_count'] ?? 0;
                $rCount = $user['activity_requester']['requests_count'] ?? 0;
                if ($bCount === 0 && $rCount === 0) {
                    $removableRoles[] = $rCode;
                }
            } elseif ($rCode === 'performer') {
                $hasProfile = !empty($user['activity_performer']['has_profile']);
                $aCount = $user['activity_performer']['assignments_count'] ?? 0;
                if (!$hasProfile && $aCount === 0) {
                    $removableRoles[] = $rCode;
                }
            } else {
                $removableRoles[] = $rCode;
            }
        }

        // Deletion eligibility
        $deletionEligibility = $userService->getPermanentDeletionEligibility($userId, $currentAdminId);

        // Fetch recent audit logs relating to this user
        $pdo = $userRepo->getConnection();
        $stmtLogs = $pdo->prepare('
            SELECT 
                al.`id`,
                al.`user_id` AS actor_id,
                al.`actor_role_snapshot`,
                al.`action_type`,
                al.`target_entity`,
                al.`target_id`,
                al.`details_json` AS details_payload,
                al.`created_at`,
                actor.`full_name` AS actor_name
            FROM `audit_logs` al
            LEFT JOIN `users` actor ON al.`user_id` = actor.`id`
            WHERE (al.`target_entity` = "users" AND al.`target_id` = :uid1)
               OR al.`user_id` = :uid2
            ORDER BY al.`created_at` DESC
            LIMIT 15
        ');
        $stmtLogs->execute([':uid1' => $userId, ':uid2' => $userId]);
        $rawLogs = $stmtLogs->fetchAll(PDO::FETCH_ASSOC);

        $formattedLogs = [];
        foreach ($rawLogs as $l) {
            $formattedLogs[] = [
                'id'            => (int)$l['id'],
                'actor_id'      => (int)$l['actor_id'],
                'actor_name'    => (string)($l['actor_name'] ?? 'System'),
                'actor_role'    => (string)($l['actor_role_snapshot'] ?? ''),
                'action_type'   => (string)$l['action_type'],
                'target_entity' => (string)$l['target_entity'],
                'target_id'     => (int)$l['target_id'],
                'details'       => !empty($l['details_payload']) ? json_decode($l['details_payload'], true) : null,
                'created_at'    => (string)$l['created_at'],
            ];
        }

        $rawImg = (string)($user['profile_image_path'] ?? '');
        $img = !empty($rawImg) ? url($rawImg) : null;

        $badgeClass = match ($currentStatus) {
            'active'    => 'badge-success',
            'suspended' => 'badge-danger',
            'pending'   => 'badge-warning',
            default     => 'badge-neutral',
        };

        $rolesList = [];
        foreach ($user['roles'] as $r) {
            $rolesList[] = [
                'role_id'         => (int)$r['role_id'],
                'role_name'       => (string)$r['role_name'],
                'display_name_ar' => (string)($r['display_name_ar'] ?? $r['role_name']),
                'description'     => (string)($r['description'] ?? ''),
                'assigned_at'     => (string)($r['assigned_at'] ?? ''),
            ];
        }

        $payload = [
            'user' => [
                'id'                            => (int)$user['id'],
                'full_name'                     => (string)$user['full_name'],
                'email'                         => (string)$user['email'],
                'phone_number'                  => (string)($user['phone_number'] ?? ''),
                'identity_type'                 => (string)($user['identity_type'] ?? ''),
                'identity_issuing_country_code' => (string)($user['identity_issuing_country_code'] ?? ''),
                'identity_number'               => (string)($user['identity_number'] ?? ''),
                'account_status'                => $currentStatus,
                'status_label'                  => function_exists('__') ? __('account_status_' . $currentStatus, $currentStatus) : $currentStatus,
                'status_badge'                  => $badgeClass,
                'profile_image_url'             => $img,
                'avatar_url'                    => $img,
                'profile_image_path'            => $rawImg ?: null,
                'created_at'                    => (string)$user['created_at'],
                'updated_at'                    => (string)($user['updated_at'] ?? ''),
                'roles'                         => $rolesList,
            ],
            'activity' => [
                'requester' => [
                    'beneficiaries_count' => (int)($user['activity_requester']['beneficiaries_count'] ?? 0),
                    'requests_count'      => (int)($user['activity_requester']['requests_count'] ?? 0),
                ],
                'performer' => [
                    'has_profile'        => !empty($user['activity_performer']['has_profile']),
                    'application_status' => (string)($user['activity_performer']['application_status'] ?? ''),
                    'experience_years'   => $user['activity_performer']['experience_years'] !== null ? (int)$user['activity_performer']['experience_years'] : null,
                    'assignments_count'  => (int)($user['activity_performer']['assignments_count'] ?? 0),
                ],
                'supervisor' => [
                    'assigned_count' => (int)($user['activity_supervisor']['assigned_count'] ?? 0),
                ],
            ],
            'permitted_actions' => [
                'is_self'             => $isSelf,
                'is_last_admin'       => $isLastAdmin,
                'can_suspend'         => $canSuspend,
                'can_activate'        => $canActivate,
                'assignable_roles'    => $assignableRoles,
                'removable_roles'     => $removableRoles,
                'can_delete'          => (bool)($deletionEligibility['eligible'] ?? false),
                'deletion_blockers'   => !empty($deletionEligibility['blocking_counts']) ? $deletionEligibility['blocking_counts'] : null,
            ],
            'audit_logs' => $formattedLogs,
        ];

        api_response(true, 'User details retrieved successfully', $payload, [], 200);

    } catch (\Throwable $e) {
        error_log('API Error in admin/user-details.php (GET): ' . $e->getMessage());
        api_response(false, 'Failed to retrieve user details', null, [
            'error' => ['An unexpected error occurred while retrieving user details.'],
        ], 500);
    }
}

// ==========================================
// 2. POST: Execute Authorized Account Action
// ==========================================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $input = json_decode(file_get_contents('php://input'), true);
    if (!is_array($input)) {
        $input = $_POST;
    }

    $targetUserId = (int)($input['id'] ?? $input['user_id'] ?? 0);
    $action = trim((string)($input['action'] ?? ''));
    $notes = trim((string)($input['notes'] ?? $input['reason'] ?? ''));

    if ($targetUserId <= 0) {
        api_response(false, 'Invalid user ID', null, ['id' => ['User ID is required.']], 400);
    }

    if (empty($action)) {
        api_response(false, 'Action required', null, ['action' => ['An administrative action must be specified.']], 400);
    }

    try {
        switch ($action) {
            case 'update_status':
                $newStatus = trim((string)($input['new_status'] ?? ''));
                if (!in_array($newStatus, ['active', 'suspended', 'pending'], true)) {
                    api_response(false, 'Invalid status', null, ['new_status' => ['Invalid account status. Allowed: active, suspended, pending.']], 422);
                }

                $res = $userService->updateAccountStatus($targetUserId, $newStatus, $currentAdminId);
                if ($res['success']) {
                    api_response(true, 'Account status updated successfully', [
                        'user_id'    => $targetUserId,
                        'new_status' => $newStatus,
                    ], [], 200);
                } else {
                    $errKey = $res['error'] ?? 'admin_err_status_update_failed';
                    $errMsg = function_exists('__') ? __($errKey, $errKey) : $errKey;
                    api_response(false, $errMsg, null, ['error' => [$errMsg]], 422);
                }
                break;

            case 'add_role':
                $roleCode = trim((string)($input['role_code'] ?? ''));
                if (!in_array($roleCode, ['requester', 'performer', 'supervisor', 'admin'], true)) {
                    api_response(false, 'Invalid role', null, ['role_code' => ['Invalid role specified.']], 422);
                }

                $res = $userService->assignRole($targetUserId, $roleCode, $currentAdminId);
                if ($res['success']) {
                    api_response(true, 'Role assigned successfully', [
                        'user_id'   => $targetUserId,
                        'role_code' => $roleCode,
                    ], [], 200);
                } else {
                    $errKey = $res['error'] ?? 'admin_err_role_add_failed';
                    $errMsg = function_exists('__') ? __($errKey, $errKey) : $errKey;
                    api_response(false, $errMsg, null, ['error' => [$errMsg]], 422);
                }
                break;

            case 'remove_role':
                $roleCode = trim((string)($input['role_code'] ?? ''));
                if (!in_array($roleCode, ['requester', 'performer', 'supervisor', 'admin'], true)) {
                    api_response(false, 'Invalid role', null, ['role_code' => ['Invalid role specified.']], 422);
                }

                $res = $userService->removeRole($targetUserId, $roleCode, $currentAdminId);
                if ($res['success']) {
                    api_response(true, 'Role removed successfully', [
                        'user_id'   => $targetUserId,
                        'role_code' => $roleCode,
                    ], [], 200);
                } else {
                    $errKey = $res['error'] ?? 'admin_err_role_remove_failed';
                    $errMsg = function_exists('__') ? __($errKey, $errKey) : $errKey;
                    api_response(false, $errMsg, null, ['error' => [$errMsg]], 422);
                }
                break;

            case 'delete_user':
                $confirmPhrase = trim((string)($input['confirm_phrase'] ?? ''));
                $adminPassword = (string)($input['admin_password'] ?? '');

                if ($confirmPhrase !== 'DELETE') {
                    api_response(false, 'Confirmation mismatch', null, [
                        'confirm_phrase' => ['Confirmation phrase must be DELETE.'],
                    ], 422);
                }

                if (empty($adminPassword)) {
                    api_response(false, 'Password required', null, [
                        'admin_password' => ['Admin password is required to verify permanent account deletion.'],
                    ], 422);
                }

                $res = $userService->permanentlyDeleteUser($targetUserId, $currentAdminId, $confirmPhrase, $adminPassword);
                if ($res['success']) {
                    api_response(true, 'User permanently deleted successfully', [
                        'user_id' => $targetUserId,
                    ], [], 200);
                } else {
                    $errKey = $res['error'] ?? 'admin_user_delete_failed';
                    $errMsg = function_exists('__') ? __($errKey, $errKey) : $errKey;
                    api_response(false, $errMsg, null, [
                        'error'    => [$errMsg],
                        'blockers' => $res['blockers'] ?? null,
                    ], 422);
                }
                break;

            default:
                api_response(false, 'Unsupported action', null, [
                    'action' => ["Action '$action' is not supported."],
                ], 400);
        }

    } catch (\Throwable $e) {
        error_log('API Error in admin/user-details.php (POST): ' . $e->getMessage());
        api_response(false, 'Failed to execute user management action', null, [
            'error' => ['An unexpected error occurred while processing action.'],
        ], 500);
    }
}

api_response(false, 'Method Not Allowed', null, ['method' => ['Only GET and POST are allowed.']], 405);
