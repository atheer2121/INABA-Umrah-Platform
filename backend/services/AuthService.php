<?php
/**
 * INABA (إنابة) — Authentication Service
 * Implements business authentication logic, registration transactions, credential verification, and session lifecycle.
 */

class AuthService
{
    private UserRepository $userRepo;
    private RoleRepository $roleRepo;

    public function __construct(?UserRepository $userRepo = null, ?RoleRepository $roleRepo = null)
    {
        $this->userRepo = $userRepo ?? new UserRepository();
        $this->roleRepo = $roleRepo ?? new RoleRepository();
    }

    /**
     * Register a new user account with transaction atomicity.
     *
     * @param array $input Raw form input data
     * @return array ['success' => bool, 'user_id' => ?int, 'errors' => ?array]
     */
    public function register(array $input): array
    {
        // 1. Sanitize & Normalize Inputs
        $fullName     = trim((string)($input['full_name'] ?? ''));
        $identityType = trim((string)($input['identity_type'] ?? 'national_id'));
        $countryCode  = strtoupper(trim((string)($input['identity_issuing_country_code'] ?? '')));
        $identityNum  = trim((string)($input['identity_number'] ?? ''));
        $email        = strtolower(trim((string)($input['email'] ?? '')));
        $phoneNumber  = trim((string)($input['phone_number'] ?? ''));
        $password     = (string)($input['password'] ?? '');
        $passwordConf = (string)($input['password_confirmation'] ?? '');
        $applyPerf    = !empty($input['apply_performer']) || !empty($input['apply_as_performer']);

        // Default country code for national ID or Iqama is SAU per accepted schema
        if ($identityType !== 'passport' || empty($countryCode)) {
            $countryCode = 'SAU';
        }

        // 2. Validate Input Fields
        $validator = Validator::make([
            'full_name'                      => $fullName,
            'identity_type'                  => $identityType,
            'identity_issuing_country_code'  => $countryCode,
            'identity_number'                => $identityNum,
            'email'                          => $email,
            'phone_number'                   => $phoneNumber,
            'password'                       => $password,
            'password_confirmation'          => $passwordConf,
        ]);

        $rules = [
            'full_name'             => 'required|min:3|max:120',
            'identity_type'         => 'required|in:national_id,iqama,passport',
            'identity_number'       => 'required|min:6|max:30',
            'email'                 => 'required|email|max:120',
            'phone_number'          => 'required|phone|max:30',
            'password'              => 'required|min:8|max:100',
            'password_confirmation' => 'required|matches:password',
        ];

        // If passport, issuing country code is strictly required and must be 3 letters
        if ($identityType === 'passport') {
            $rules['identity_issuing_country_code'] = 'required|country_code';
        }

        $validator->validate($rules);

        // 3. Uniqueness Checks
        if (!$validator->has('email') && $this->userRepo->isEmailTaken($email)) {
            $validator->addError('email', 'validation_duplicate_email');
        }

        if (!$validator->has('phone_number') && $this->userRepo->isPhoneTaken($phoneNumber)) {
            $validator->addError('phone_number', 'validation_duplicate_phone');
        }

        if (!$validator->has('identity_number') && $this->userRepo->isIdentityTaken($identityType, $countryCode, $identityNum)) {
            $validator->addError('identity_number', 'validation_duplicate_identity');
        }

        if ($validator->fails()) {
            return [
                'success' => false,
                'errors'  => $validator->errors(),
            ];
        }

        // 4. Atomic Database Transaction
        $pdo = Database::getConnection();
        try {
            $pdo->beginTransaction();

            // Step A: Hash password securely
            $passwordHash = password_hash($password, PASSWORD_DEFAULT);

            // Step B: Create base user record
            $userId = $this->userRepo->create([
                'identity_type'                 => $identityType,
                'identity_issuing_country_code' => $countryCode,
                'identity_number'               => $identityNum,
                'full_name'                     => $fullName,
                'email'                         => $email,
                'phone_number'                  => $phoneNumber,
                'password_hash'                 => $passwordHash,
                'account_status'                => 'active',
            ], $pdo);

            // Step C: Assign default 'requester' role dynamically by role name
            $this->roleRepo->assignRoleByName($userId, 'requester', null, $pdo);

            // Step D: If performer application requested, create performer profile in pending_review
            // (CRITICAL: Do NOT grant performer role yet!)
            if ($applyPerf) {
                $this->userRepo->createPerformerProfile($userId, $pdo);
            }

            $pdo->commit();

            // Dispatch administrative notifications
            try {
                $userNotifService = new UserNotificationService();
                $userNotifService->notifyAdminsNewUserRegistered($userId, $fullName, $email);
                if ($applyPerf) {
                    $userNotifService->notifyAdminsNewPerformerApplication($userId, $fullName);
                }
            } catch (\Throwable $ne) {
                error_log("Admin Notification Dispatch Error on Registration: " . $ne->getMessage());
            }

            return [
                'success' => true,
                'user_id' => $userId,
            ];

        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            error_log("INABA Registration Error: " . $e->getMessage());

            return [
                'success' => false,
                'errors'  => [
                    'general' => [__('auth_registration_failed_try_again')]
                ],
            ];
        }
    }

    /**
     * Attempt login using email OR identity number plus password.
     *
     * @param string $identifier Email or identity number
     * @param string $password Plaintext password
     * @return array ['success' => bool, 'user' => ?array, 'error' => ?string]
     */
    public function attemptLogin(string $identifier, string $password): array
    {
        $cleanIdentifier = trim($identifier);

        if (empty($cleanIdentifier) || empty($password)) {
            return [
                'success' => false,
                'error'   => 'auth_fill_credentials',
            ];
        }

        // Lookup user by email or identity number
        $user = $this->userRepo->findByIdentifier($cleanIdentifier);

        if (!$user) {
            return [
                'success' => false,
                'error'   => 'auth_invalid_credentials',
            ];
        }

        // Verify account status
        if ($user['account_status'] !== 'active') {
            return [
                'success' => false,
                'error'   => 'auth_account_inactive',
            ];
        }

        // Verify password hash
        if (!password_verify($password, $user['password_hash'])) {
            return [
                'success' => false,
                'error'   => 'auth_invalid_credentials',
            ];
        }

        // 1. Purge ANY existing auth session state completely before binding new identity
        Auth::destroySessionAuth();

        // 2. Regenerate session ID to prevent session fixation
        Session::start();
        session_regenerate_id(true);

        // 3. Load granted roles for newly authenticated user
        $roleNames = $this->roleRepo->getRoleNamesForUser($user['id']);

        // 4. Store fresh safe authenticated session state
        Session::set('auth_user_id', (int)$user['id']);
        Session::set('auth_user_name', $user['full_name']);
        Session::set('auth_user_email', $user['email']);
        Session::set('auth_roles', $roleNames);

        return [
            'success' => true,
            'user'    => [
                'id'        => (int)$user['id'],
                'full_name' => $user['full_name'],
                'email'     => $user['email'],
                'roles'     => $roleNames,
            ],
        ];
    }

    /**
     * Terminate authenticated session safely.
     * Purges all auth session keys and regenerates the session ID.
     */
    public function logout(): void
    {
        Auth::destroySessionAuth();
        session_regenerate_id(true);
    }

    /**
     * Load current authenticated user record from database.
     *
     * @return array|null
     */
    public function getCurrentUser(): ?array
    {
        Session::start();
        $userId = Session::get('auth_user_id');
        if (!$userId) {
            return null;
        }
        return $this->userRepo->findById($userId);
    }

    /**
     * Retrieve roles array for the current session.
     *
     * @return array
     */
    public function getUserRoles(): array
    {
        Session::start();
        return Session::get('auth_roles', []);
    }

    /**
     * Update editable personal profile fields for the authenticated user.
     * Strictly whitelists full_name, email, phone_number.
     * Identity fields are never accepted.
     *
     * @param int $userId
     * @param array $input
     * @return array ['success' => bool, 'errors' => array]
     */
    public function updateProfile(int $userId, array $input): array
    {
        $fullName    = trim((string)($input['full_name'] ?? ''));
        $email       = strtolower(trim((string)($input['email'] ?? '')));
        $phoneNumber = trim((string)($input['phone_number'] ?? ''));

        $validator = Validator::make([
            'full_name'    => $fullName,
            'email'        => $email,
            'phone_number' => $phoneNumber,
        ]);

        $validator->validate([
            'full_name'    => 'required|min:3|max:120',
            'email'        => 'required|email|max:120',
            'phone_number' => 'required|phone|max:30',
        ]);

        // Uniqueness checks excluding current user
        if (!$validator->has('email') && $this->userRepo->isEmailTaken($email, $userId)) {
            $validator->addError('email', 'validation_duplicate_email');
        }

        if (!$validator->has('phone_number') && $this->userRepo->isPhoneTaken($phoneNumber, $userId)) {
            $validator->addError('phone_number', 'validation_duplicate_phone');
        }

        if ($validator->fails()) {
            return [
                'success' => false,
                'errors'  => $validator->errors(),
            ];
        }

        // Whitelisted fields only (identity fields are strictly immutable)
        try {
            $updated = $this->userRepo->updateProfile($userId, [
                'full_name'    => $fullName,
                'email'        => $email,
                'phone_number' => $phoneNumber,
            ]);
        } catch (\PDOException $e) {
            // Handle concurrency race condition on unique email/phone constraints safely
            $isDuplicate = ($e->getCode() === '23000') || (isset($e->errorInfo[1]) && $e->errorInfo[1] === 1062);
            if ($isDuplicate) {
                $errContent = $e->getMessage();
                if (stripos($errContent, 'email') !== false) {
                    return [
                        'success' => false,
                        'errors'  => ['email' => [__('validation_duplicate_email')]],
                    ];
                }
                if (stripos($errContent, 'phone') !== false) {
                    return [
                        'success' => false,
                        'errors'  => ['phone_number' => [__('validation_duplicate_phone')]],
                    ];
                }
            }

            // Safe fallback without leaking database or PDO details
            return [
                'success' => false,
                'errors'  => ['general' => [__('profile_update_failed_db')]],
            ];
        }

        if (!$updated) {
            return [
                'success' => false,
                'errors'  => ['general' => [__('profile_update_failed_db')]],
            ];
        }

        // Refresh authenticated session caches with trusted sanitized values
        Session::start();
        Session::set('auth_user_name', $fullName);
        Session::set('auth_user_email', $email);
        Auth::clearUserCache();

        return ['success' => true, 'errors' => []];
    }

    /**
     * Change password securely for the authenticated user.
     * Enforces the application's established password policy and requires current password verification.
     *
     * @param int $userId
     * @param string $currentPassword
     * @param string $newPassword
     * @param string $newPasswordConfirmation
     * @return array ['success' => bool, 'errors' => array]
     */
    public function changePassword(int $userId, string $currentPassword, string $newPassword, string $newPasswordConfirmation): array
    {
        $user = $this->userRepo->findById($userId);
        if (!$user) {
            return [
                'success' => false,
                'errors'  => ['general' => [__('auth_user_not_found')]],
            ];
        }

        // 1. Verify current password against database hash
        if (empty($currentPassword) || !password_verify($currentPassword, $user['password_hash'])) {
            return [
                'success' => false,
                'errors'  => ['current_password' => [__('validation_current_password_incorrect')]],
            ];
        }

        // 2. Validate new password matching application registration policy (min 8, max 100, matches confirmation)
        $validator = Validator::make([
            'new_password'              => $newPassword,
            'new_password_confirmation' => $newPasswordConfirmation,
        ]);

        $validator->validate([
            'new_password'              => 'required|min:8|max:100',
            'new_password_confirmation' => 'required|matches:new_password',
        ]);

        if ($validator->fails()) {
            return [
                'success' => false,
                'errors'  => $validator->errors(),
            ];
        }

        // 3. Hash with project standard PASSWORD_DEFAULT
        $newHash = password_hash($newPassword, PASSWORD_DEFAULT);
        $updated = $this->userRepo->updatePassword($userId, $newHash);

        if (!$updated) {
            return [
                'success' => false,
                'errors'  => ['general' => [__('password_change_failed_db')]],
            ];
        }

        return ['success' => true, 'errors' => []];
    }

    /**
     * Safely upload and replace profile photo for the authenticated user.
     * Strict transport verification (UPLOAD_ERR_OK, is_uploaded_file, move_uploaded_file).
     * Strict validation (finfo MIME + getimagesize, max 2MB, random_bytes hex filename).
     * Atomic persistence: old photo unlinked ONLY after database update succeeds.
     *
     * @param int $userId
     * @param array $file $_FILES['profile_photo']
     * @return array ['success' => bool, 'error' => ?string, 'path' => ?string]
     */
    public function updateProfilePhoto(int $userId, array $file): array
    {
        // 1. Explicit Transport & Upload Status Checks
        if (!isset($file['error']) || !is_int($file['error'])) {
            return ['success' => false, 'error' => __('upload_failed_generic')];
        }

        if ($file['error'] !== UPLOAD_ERR_OK) {
            $errorMsg = match ($file['error']) {
                UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE => __('upload_max_size_exceeded'),
                UPLOAD_ERR_PARTIAL                        => __('upload_failed_partial', 'تم رفع الملف جزئياً فقط، يرجى إعادة المحاولة.'),
                UPLOAD_ERR_NO_FILE                        => __('upload_failed_no_file', 'لم يتم اختيار أي ملف للرفع.'),
                default                                   => __('upload_failed_generic'),
            };
            return ['success' => false, 'error' => $errorMsg];
        }

        $tmpPath = (string)($file['tmp_name'] ?? '');
        if (empty($tmpPath) || !is_uploaded_file($tmpPath)) {
            return ['success' => false, 'error' => __('upload_failed_generic')];
        }

        // 2. Strict Server-Side Size Validation (Max 2 MB = 2,097,152 bytes)
        $maxBytes = 2 * 1024 * 1024;
        $fileSize = (int)($file['size'] ?? 0);
        $realSize = @filesize($tmpPath);

        if ($fileSize > $maxBytes || ($realSize !== false && $realSize > $maxBytes)) {
            return ['success' => false, 'error' => __('upload_max_size_exceeded')];
        }

        // 3. Strict Server-Side MIME Validation via finfo
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $realMime = $finfo ? finfo_file($finfo, $tmpPath) : '';
        if ($finfo) {
            finfo_close($finfo);
        }

        // 4. Secondary Image Structure Verification via getimagesize (blocks polyglots and SVG)
        $imgInfo = @getimagesize($tmpPath);
        if (!$imgInfo || empty($imgInfo[0]) || empty($imgInfo[1])) {
            return ['success' => false, 'error' => __('upload_invalid_image_type')];
        }

        $allowedMimes = [
            'image/jpeg' => 'jpg',
            'image/png'  => 'png',
            'image/webp' => 'webp',
        ];

        if (!isset($allowedMimes[$realMime])) {
            return ['success' => false, 'error' => __('upload_invalid_image_type')];
        }

        // 5. Generate Cryptographically Unpredictable Filename (Exclusively random_bytes)
        $ext = $allowedMimes[$realMime];
        $safeName = 'profile_' . bin2hex(random_bytes(16)) . '.' . $ext;

        // 6. Define Fixed Storage Destination Root
        $fixedUploadDir = uploads_path('profiles');
        if (!is_dir($fixedUploadDir)) {
            @mkdir($fixedUploadDir, 0755, true);
        }

        $canonicalUploadDir = realpath($fixedUploadDir);
        if (!$canonicalUploadDir) {
            return ['success' => false, 'error' => __('upload_failed_save')];
        }

        $destination = $canonicalUploadDir . DIRECTORY_SEPARATOR . $safeName;

        // 7. Secure Move of Uploaded File
        if (!move_uploaded_file($tmpPath, $destination)) {
            return ['success' => false, 'error' => __('upload_failed_save')];
        }

        $relativePath = 'uploads/profiles/' . $safeName;

        // 8. Fetch Old Image Path from Trusted Database Record
        $currentUser = $this->userRepo->findById($userId);
        $oldPath = $currentUser['profile_image_path'] ?? null;

        // 9. Atomic Database Persistence
        $updated = $this->userRepo->updateProfileImage($userId, $relativePath);
        if (!$updated) {
            // Rollback: Delete newly uploaded unused file
            @unlink($destination);
            return ['success' => false, 'error' => __('profile_image_update_failed')];
        }

        // 10. ONLY After DB Success: Delete Old Photo with Strict Directory Containment
        $this->safelyDeleteProfileImage($oldPath);

        // 11. Synchronize caches
        Session::start();
        Session::remove('auth_user_photo');
        Auth::clearUserCache();

        return ['success' => true, 'path' => $relativePath, 'error' => null];
    }

    /**
     * Safely remove profile photo for the authenticated user and restore initials avatar.
     * Enforces path containment to prevent path traversal on unlink.
     *
     * @param int $userId
     * @return array ['success' => bool, 'error' => ?string]
     */
    public function removeProfilePhoto(int $userId): array
    {
        $currentUser = $this->userRepo->findById($userId);
        if (!$currentUser) {
            return ['success' => false, 'error' => __('auth_user_not_found')];
        }

        $oldPath = $currentUser['profile_image_path'] ?? null;

        // Clear path in database first
        $updated = $this->userRepo->updateProfileImage($userId, null);
        if (!$updated) {
            return ['success' => false, 'error' => __('profile_image_remove_failed')];
        }

        // Safely unlink physical file with path containment
        $this->safelyDeleteProfileImage($oldPath);

        Session::start();
        Session::remove('auth_user_photo');
        Auth::clearUserCache();

        return ['success' => true, 'error' => null];
    }

    /**
     * Safely delete a profile photo file ensuring strict directory containment.
     * Guarantees that only trusted files within website/uploads/profiles can ever be unlinked.
     *
     * @param string|null $storedRelativePath Trusted relative path from DB
     * @return bool
     */
    private function safelyDeleteProfileImage(?string $storedRelativePath): bool
    {
        if (empty($storedRelativePath)) {
            return false;
        }

        // Must be a single safe filename
        $baseName = basename($storedRelativePath);
        if (empty($baseName) || $baseName === '.' || $baseName === '..') {
            return false;
        }

        $profilesDir = realpath(uploads_path('profiles'));
        if (!$profilesDir || !is_dir($profilesDir)) {
            return false;
        }

        $targetFile = $profilesDir . DIRECTORY_SEPARATOR . $baseName;
        $realTarget = realpath($targetFile);

        // Strict verification: target must exist, be a regular file, and belong to profilesDir
        if ($realTarget && is_file($realTarget)) {
            $parentDir = realpath(dirname($realTarget));
            if ($parentDir === $profilesDir) {
                return @unlink($realTarget);
            }
        }

        return false;
    }
}

