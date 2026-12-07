<?php
/**
 * INABA (إنابة) — RequirePerformer Middleware
 * Enforces strict Performer Portal authorization:
 * 1. Authenticated session.
 * 2. Active user account in `users` (account_status === 'active').
 * 3. Fresh verification of `performer` role in `user_roles`.
 * 4. Existing record in `performer_profiles` with `application_status === 'approved'`.
 */

class RequirePerformer
{
    /**
     * Check whether a user is an active user with an approved performer profile.
     * Checks against current database state.
     *
     * @param int|null $userId
     * @return bool
     */
    public static function isApprovedPerformer(?int $userId = null): bool
    {
        $uid = $userId ?? Auth::id();
        if (!$uid || (int)$uid <= 0) {
            return false;
        }

        try {
            $pdo = Database::getConnection();

            // 1. Verify user exists and is active
            $stmtUser = $pdo->prepare('SELECT `account_status` FROM `users` WHERE `id` = :uid LIMIT 1');
            $stmtUser->execute([':uid' => $uid]);
            $accountStatus = $stmtUser->fetchColumn();
            if ($accountStatus !== 'active') {
                return false;
            }

            // 2. Verify performer role in user_roles
            $stmtRole = $pdo->prepare('
                SELECT COUNT(*)
                FROM `user_roles` ur
                JOIN `roles` r ON ur.`role_id` = r.`id`
                WHERE ur.`user_id` = :uid AND r.`role_name` = \'performer\'
            ');
            $stmtRole->execute([':uid' => $uid]);
            if ((int)$stmtRole->fetchColumn() === 0) {
                return false;
            }

            // 3. Verify approved performer profile in performer_profiles
            $stmtProfile = $pdo->prepare('
                SELECT `application_status`
                FROM `performer_profiles`
                WHERE `user_id` = :uid
                LIMIT 1
            ');
            $stmtProfile->execute([':uid' => $uid]);
            $appStatus = $stmtProfile->fetchColumn();

            return ($appStatus === 'approved');
        } catch (\Throwable $e) {
            error_log('RequirePerformer::isApprovedPerformer check error: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Enforce strict performer access. Redirects with truthful localized flash message on denial.
     *
     * @return array Returns performer profile array on success
     */
    public static function handle(): array
    {
        // 1. Enforce active authenticated account
        RequireAuth::handle();

        $userId = Auth::id();
        if (!$userId) {
            Session::flash('error', __('auth_login_required'));
            header('Location: ' . url('auth/login.php'));
            exit;
        }

        try {
            $pdo = Database::getConnection();

            // 2. Authoritative role check from DB
            $stmtRole = $pdo->prepare('
                SELECT COUNT(*)
                FROM `user_roles` ur
                JOIN `roles` r ON ur.`role_id` = r.`id`
                WHERE ur.`user_id` = :uid AND r.`role_name` = \'performer\'
            ');
            $stmtRole->execute([':uid' => $userId]);
            $hasRole = ((int)$stmtRole->fetchColumn() > 0);

            if (!$hasRole) {
                Session::flash('error', __('auth_access_denied_role'));
                header('Location: ' . url('index.php'));
                exit;
            }

            // 3. Authoritative performer profile check from DB
            $stmtProfile = $pdo->prepare('
                SELECT `id`, `user_id`, `application_status`, `experience_years`, `emergency_phone`, `review_notes`
                FROM `performer_profiles`
                WHERE `user_id` = :uid
                LIMIT 1
            ');
            $stmtProfile->execute([':uid' => $userId]);
            $profile = $stmtProfile->fetch(PDO::FETCH_ASSOC);

            if (!$profile) {
                Session::flash('error', __('perf_err_no_profile', 'لا يوجد ملف مؤدي عمرة معتمد مرتبط بهذا الحساب.'));
                header('Location: ' . url('index.php'));
                exit;
            }

            $appStatus = $profile['application_status'] ?? '';

            if ($appStatus !== 'approved') {
                $errorMsg = match ($appStatus) {
                    'pending_review' => __('perf_err_pending_review', 'طلب انضمامك كمؤدي عمرة قيد المراجعة حالياً.'),
                    'rejected'       => __('perf_err_rejected', 'تم رفض طلب انضمامك كمؤدي عمرة. يمكنك التواصل مع الإدارة للاستفسار.'),
                    'suspended'      => __('perf_err_suspended', 'تم تعليق صلاحية مؤدي العمرة مؤقتاً. يرجى مراجعة إدارة المنصة.'),
                    default          => __('perf_err_not_approved', 'عذراً، لا تملك صلاحية الوصول إلى بوابة مؤدي العمرة.')
                };

                Session::flash('error', $errorMsg);
                header('Location: ' . url('index.php'));
                exit;
            }

            return $profile;
        } catch (\Throwable $e) {
            error_log('RequirePerformer handle failed: ' . $e->getMessage());
            Session::flash('error', __('common_system_error', 'حدث خطأ في النظام. يرجى المحاولة لاحقاً.'));
            header('Location: ' . url('index.php'));
            exit;
        }
    }
}
