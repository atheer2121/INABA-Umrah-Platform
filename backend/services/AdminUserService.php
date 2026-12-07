<?php
/**
 * INABA (إنابة) — Admin User Service
 * Coordinates user management operations, filter orchestration,
 * self-protection, last-admin protection, domain dependency safeguards, and audit logging.
 */

class AdminUserService
{
    protected AdminUserRepository $repository;

    public function __construct(?AdminUserRepository $repository = null)
    {
        $this->repository = $repository ?? new AdminUserRepository();
    }

    /**
     * Retrieve complete users overview package: role metrics, filters, and paginated user list.
     *
     * @param array $filters
     * @param int $page
     * @param int $perPage
     * @return array
     */
    public function getUsersOverview(array $filters = [], int $page = 1, int $perPage = 20): array
    {
        $roleCounts = $this->repository->getRoleSummaryCounts();
        $paginatedData = $this->repository->getPaginatedUsers($filters, $page, $perPage);

        return [
            'metrics'    => $roleCounts,
            'pagination' => $paginatedData,
            'filters'    => [
                'q'      => trim((string)($filters['q'] ?? '')),
                'role'   => trim((string)($filters['role'] ?? '')),
                'status' => trim((string)($filters['status'] ?? '')),
                'sort'   => trim((string)($filters['sort'] ?? 'newest')),
            ],
        ];
    }

    /**
     * Get user details with activity summary.
     *
     * @param int $userId
     * @return array|null
     */
    public function getUserDetails(int $userId): ?array
    {
        return $this->repository->getUserDetails($userId);
    }

    /**
     * Update a user's account status with self-protection and last-admin protection.
     *
     * @param int $targetUserId Target user ID
     * @param string $newStatus 'active', 'suspended', or 'pending'
     * @param int $currentAdminId Current authenticated admin ID
     * @return array ['success' => bool, 'error' => ?string]
     */
    public function updateAccountStatus(int $targetUserId, string $newStatus, int $currentAdminId): array
    {
        $allowed = ['active', 'suspended', 'pending'];
        if (!in_array($newStatus, $allowed, true)) {
            return [
                'success' => false,
                'error'   => 'admin_err_invalid_status',
            ];
        }

        $user = $this->repository->getUserDetails($targetUserId);
        if (!$user) {
            return [
                'success' => false,
                'error'   => 'admin_err_user_not_found',
            ];
        }

        // 1. Self-Suspension Protection: Current admin cannot suspend their own account
        if ($targetUserId === $currentAdminId && $newStatus !== 'active') {
            return [
                'success' => false,
                'error'   => 'admin_err_self_status',
            ];
        }

        // 2. Last-Admin Protection: An admin account cannot be deactivated if it is the only active admin
        $isAdmin = false;
        foreach ($user['roles'] as $r) {
            if ($r['role_name'] === 'admin') {
                $isAdmin = true;
                break;
            }
        }

        if ($isAdmin && $newStatus !== 'active') {
            $remainingAdmins = $this->repository->countActiveAdminsExcluding($targetUserId);
            if ($remainingAdmins <= 0) {
                return [
                    'success' => false,
                    'error'   => 'admin_err_last_admin',
                ];
            }
        }

        $oldStatus = $user['account_status'];

        $pdo = $this->repository->getConnection();
        $pdo->beginTransaction();

        try {
            $ok = $this->repository->updateStatus($targetUserId, $newStatus);
            if (!$ok) {
                $pdo->rollBack();
                return [
                    'success' => false,
                    'error'   => 'admin_err_status_update_failed',
                ];
            }

            // Insert audit log atomically within the same transaction
            $auditOk = $this->repository->insertAudit($currentAdminId, 'update_user_status', 'users', $targetUserId, [
                'old_status' => $oldStatus,
                'new_status' => $newStatus,
            ]);

            if (!$auditOk) {
                $pdo->rollBack();
                return [
                    'success' => false,
                    'error'   => 'admin_err_audit_failed',
                ];
            }

            $pdo->commit();

            return [
                'success' => true,
                'error'   => null,
            ];
        } catch (\Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            error_log('Admin update status transaction error: ' . $e->getMessage());
            return [
                'success' => false,
                'error'   => 'admin_err_status_update_failed',
            ];
        }
    }

    /**
     * Assign a role to a user with domain validation, performer approval check, and atomic audit logging.
     *
     * @param int $targetUserId
     * @param string $roleCode
     * @param int $currentAdminId
     * @return array ['success' => bool, 'error' => ?string]
     */
    public function assignRole(int $targetUserId, string $roleCode, int $currentAdminId): array
    {
        $allowedRoles = ['requester', 'performer', 'supervisor', 'admin'];
        if (!in_array($roleCode, $allowedRoles, true)) {
            return [
                'success' => false,
                'error'   => 'admin_err_invalid_role',
            ];
        }

        $user = $this->repository->getUserDetails($targetUserId);
        if (!$user) {
            return [
                'success' => false,
                'error'   => 'admin_err_user_not_found',
            ];
        }

        if ($this->repository->userHasRole($targetUserId, $roleCode)) {
            return [
                'success' => true,
                'error'   => null,
            ];
        }

        // Performer Vetting Safeguard: Performer role cannot bypass performer profile approval
        if ($roleCode === 'performer') {
            $hasProfile = !empty($user['activity_performer']['has_profile']);
            $appStatus  = $user['activity_performer']['application_status'] ?? null;
            if (!$hasProfile || $appStatus !== 'approved') {
                return [
                    'success' => false,
                    'error'   => 'admin_err_performer_not_approved',
                ];
            }
        }

        $pdo = $this->repository->getConnection();
        $pdo->beginTransaction();

        try {
            $ok = $this->repository->addRole($targetUserId, $roleCode, $currentAdminId);
            if (!$ok) {
                $pdo->rollBack();
                return [
                    'success' => false,
                    'error'   => 'admin_err_role_add_failed',
                ];
            }

            // Insert audit log atomically within the same transaction
            $auditOk = $this->repository->insertAudit($currentAdminId, 'add_user_role', 'users', $targetUserId, [
                'role_added' => $roleCode,
            ]);

            if (!$auditOk) {
                $pdo->rollBack();
                return [
                    'success' => false,
                    'error'   => 'admin_err_audit_failed',
                ];
            }

            $pdo->commit();

            return [
                'success' => true,
                'error'   => null,
            ];
        } catch (\Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            error_log('Admin add role transaction error: ' . $e->getMessage());
            return [
                'success' => false,
                'error'   => 'admin_err_role_add_failed',
            ];
        }
    }

    /**
     * Remove a role from a user with domain safeguards, self-protection, last-admin protection, and atomic audit logging.
     *
     * @param int $targetUserId
     * @param string $roleCode
     * @param int $currentAdminId
     * @return array ['success' => bool, 'error' => ?string]
     */
    public function removeRole(int $targetUserId, string $roleCode, int $currentAdminId): array
    {
        $allowedRoles = ['requester', 'performer', 'supervisor', 'admin'];
        if (!in_array($roleCode, $allowedRoles, true)) {
            return [
                'success' => false,
                'error'   => 'admin_err_invalid_role',
            ];
        }

        $user = $this->repository->getUserDetails($targetUserId);
        if (!$user) {
            return [
                'success' => false,
                'error'   => 'admin_err_user_not_found',
            ];
        }

        if (!$this->repository->userHasRole($targetUserId, $roleCode)) {
            return [
                'success' => false,
                'error'   => 'admin_err_user_lacks_role',
            ];
        }

        // 1. Self Admin Protection
        if ($targetUserId === $currentAdminId && $roleCode === 'admin') {
            return [
                'success' => false,
                'error'   => 'admin_err_self_role',
            ];
        }

        // 2. Last Admin Protection
        if ($roleCode === 'admin') {
            $remaining = $this->repository->countActiveAdminsExcluding($targetUserId);
            if ($remaining <= 0) {
                return [
                    'success' => false,
                    'error'   => 'admin_err_last_admin',
                ];
            }
        }

        // 3. Requester Dependency Protection
        if ($roleCode === 'requester') {
            $bCount = $user['activity_requester']['beneficiaries_count'] ?? 0;
            $rCount = $user['activity_requester']['requests_count'] ?? 0;
            if ($bCount > 0 || $rCount > 0) {
                return [
                    'success' => false,
                    'error'   => 'admin_err_requester_dependencies',
                ];
            }
        }

        // 4. Performer Dependency Protection
        if ($roleCode === 'performer') {
            $hasProfile = !empty($user['activity_performer']['has_profile']);
            $aCount = $user['activity_performer']['assignments_count'] ?? 0;
            if ($hasProfile || $aCount > 0) {
                return [
                    'success' => false,
                    'error'   => 'admin_err_performer_dependencies',
                ];
            }
        }

        $pdo = $this->repository->getConnection();
        $pdo->beginTransaction();

        try {
            $ok = $this->repository->removeRole($targetUserId, $roleCode);
            if (!$ok) {
                $pdo->rollBack();
                return [
                    'success' => false,
                    'error'   => 'admin_err_role_remove_failed',
                ];
            }

            // Insert audit log atomically within the same transaction
            $auditOk = $this->repository->insertAudit($currentAdminId, 'remove_user_role', 'users', $targetUserId, [
                'role_removed' => $roleCode,
            ]);

            if (!$auditOk) {
                $pdo->rollBack();
                return [
                    'success' => false,
                    'error'   => 'admin_err_audit_failed',
                ];
            }

            $pdo->commit();

            return [
                'success' => true,
                'error'   => null,
            ];
        } catch (\Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            error_log('Admin remove role transaction error: ' . $e->getMessage());
            return [
                'success' => false,
                'error'   => 'admin_err_role_remove_failed',
            ];
        }
    }

    /**
     * Evaluate permanent deletion eligibility for a user.
     * Enforces self-delete protection, last-admin protection, and referential integrity checks.
     *
     * @param int $targetUserId
     * @param int $currentAdminId
     * @return array
     */
    public function getPermanentDeletionEligibility(int $targetUserId, int $currentAdminId): array
    {
        if ($targetUserId <= 0) {
            return [
                'eligible'        => false,
                'error'           => 'admin_user_delete_not_found',
                'blocking_counts' => [],
                'safe_counts'     => [],
                'user'            => null,
            ];
        }

        $user = $this->repository->getUserDetails($targetUserId);
        if (!$user) {
            return [
                'eligible'        => false,
                'error'           => 'admin_user_delete_not_found',
                'blocking_counts' => [],
                'safe_counts'     => [],
                'user'            => null,
            ];
        }

        // 1. Self-Delete Protection
        if ($targetUserId === $currentAdminId) {
            return [
                'eligible'        => false,
                'error'           => 'admin_user_delete_self_forbidden',
                'blocking_counts' => [],
                'safe_counts'     => [],
                'user'            => $user,
            ];
        }

        // 2. Last-Admin Protection
        $isAdmin = false;
        foreach ($user['roles'] as $r) {
            if ($r['role_name'] === 'admin') {
                $isAdmin = true;
                break;
            }
        }

        if ($isAdmin) {
            $remainingAdmins = $this->repository->countActiveAdminsExcluding($targetUserId);
            if ($remainingAdmins <= 0) {
                return [
                    'eligible'        => false,
                    'error'           => 'admin_user_delete_last_admin_forbidden',
                    'blocking_counts' => [],
                    'safe_counts'     => [],
                    'user'            => $user,
                ];
            }
        }

        // 3. Referential Dependency Audit
        $eligibility = $this->repository->getPermanentDeletionEligibility($targetUserId);

        return [
            'eligible'        => $eligibility['eligible'],
            'error'           => $eligibility['eligible'] ? null : 'admin_user_delete_blocked',
            'blocking_counts' => $eligibility['blocking_counts'],
            'safe_counts'     => $eligibility['safe_counts'],
            'user'            => $user,
        ];
    }

    /**
     * Permanently hard-delete an eligible user account with strict transactional verification,
     * typed phrase confirmation, admin password re-authentication, and atomic audit logging.
     *
     * @param int $targetUserId
     * @param int $currentAdminId
     * @param string $confirmPhrase
     * @param string $adminPassword
     * @return array ['success' => bool, 'error' => ?string, 'blockers' => ?array]
     */
    public function permanentlyDeleteUser(int $targetUserId, int $currentAdminId, string $confirmPhrase, string $adminPassword): array
    {
        // 1. Validate Target User ID
        if ($targetUserId <= 0) {
            return [
                'success'  => false,
                'error'    => 'admin_user_delete_not_found',
                'blockers' => null,
            ];
        }

        // 2. Self-Delete Protection
        if ($targetUserId === $currentAdminId) {
            return [
                'success'  => false,
                'error'    => 'admin_user_delete_self_forbidden',
                'blockers' => null,
            ];
        }

        // 3. Strong Confirmation Phrase Verification (Strictly 'DELETE')
        if (trim($confirmPhrase) !== 'DELETE') {
            return [
                'success'  => false,
                'error'    => 'admin_user_delete_err_phrase_mismatch',
                'blockers' => null,
            ];
        }

        // 4. Admin Password Re-Authentication
        $userRepo = new UserRepository();
        $adminUser = $userRepo->findById($currentAdminId);
        if (!$adminUser || empty($adminPassword) || !password_verify($adminPassword, $adminUser['password_hash'])) {
            return [
                'success'  => false,
                'error'    => 'admin_user_delete_err_invalid_password',
                'blockers' => null,
            ];
        }

        // 5. Pre-check Target Existence
        $user = $this->repository->getUserDetails($targetUserId);
        if (!$user) {
            return [
                'success'  => false,
                'error'    => 'admin_user_delete_not_found',
                'blockers' => null,
            ];
        }

        // 6. Pre-check Last Admin Protection
        $isAdmin = false;
        foreach ($user['roles'] as $r) {
            if ($r['role_name'] === 'admin') {
                $isAdmin = true;
                break;
            }
        }

        if ($isAdmin) {
            $remainingAdmins = $this->repository->countActiveAdminsExcluding($targetUserId);
            if ($remainingAdmins <= 0) {
                return [
                    'success'  => false,
                    'error'    => 'admin_user_delete_last_admin_forbidden',
                    'blockers' => null,
                ];
            }
        }

        // 7. Atomic Transaction with Concurrency Lock and Recomputed Eligibility
        $pdo = $this->repository->getConnection();
        $pdo->beginTransaction();

        try {
            // Lock target row to prevent concurrent modification
            $stmtLock = $pdo->prepare('SELECT `id`, `full_name`, `email`, `account_status` FROM `users` WHERE `id` = :id FOR UPDATE');
            $stmtLock->execute([':id' => $targetUserId]);
            $lockedUser = $stmtLock->fetch(PDO::FETCH_ASSOC);

            if (!$lockedUser) {
                $pdo->rollBack();
                return [
                    'success'  => false,
                    'error'    => 'admin_user_delete_not_found',
                    'blockers' => null,
                ];
            }

            // Re-check Last Admin within transaction
            if ($isAdmin) {
                $remainingAdmins = $this->repository->countActiveAdminsExcluding($targetUserId);
                if ($remainingAdmins <= 0) {
                    $pdo->rollBack();
                    return [
                        'success'  => false,
                        'error'    => 'admin_user_delete_last_admin_forbidden',
                        'blockers' => null,
                    ];
                }
            }

            // Recompute referential dependencies inside the transaction
            $eligibility = $this->repository->getPermanentDeletionEligibility($targetUserId);
            if (!$eligibility['eligible']) {
                $pdo->rollBack();
                return [
                    'success'  => false,
                    'error'    => 'admin_user_delete_blocked',
                    'blockers' => array_filter($eligibility['blocking_counts'], fn($c) => $c > 0),
                ];
            }

            // Extract role names for non-sensitive audit metadata
            $roleNames = [];
            foreach ($user['roles'] as $r) {
                $roleNames[] = $r['role_name'];
            }

            $safeAuditDetails = [
                'deleted_user_id'    => $targetUserId,
                'deleted_user_email' => $lockedUser['email'],
                'deleted_user_name'  => $lockedUser['full_name'],
                'deleted_user_roles' => $roleNames,
                'safe_dependencies'  => $eligibility['safe_counts'],
            ];

            // Execute transactional deletion of safe account-local data and base user row
            $deleted = $this->repository->executePermanentDelete($targetUserId, $currentAdminId, $safeAuditDetails);

            if (!$deleted) {
                $pdo->rollBack();
                return [
                    'success'  => false,
                    'error'    => 'admin_user_delete_failed',
                    'blockers' => null,
                ];
            }

            $pdo->commit();

            return [
                'success'  => true,
                'error'    => null,
                'blockers' => null,
            ];
        } catch (\Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            error_log('Admin permanent delete transaction error: ' . $e->getMessage());
            return [
                'success'  => false,
                'error'    => 'admin_user_delete_failed',
                'blockers' => null,
            ];
        }
    }
}
