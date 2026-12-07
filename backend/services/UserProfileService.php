<?php
/**
 * INABA (إنابة) — User Profile Service
 * Canonical service for loading and mutating personal user profile contexts.
 * Coordinates between UserProfileRepository and AuthService for security, validation, and session refresh.
 */

class UserProfileService
{
    protected UserProfileRepository $repository;
    protected AuthService $authService;

    public function __construct(?UserProfileRepository $repository = null, ?AuthService $authService = null)
    {
        $this->repository  = $repository ?? new UserProfileRepository();
        $this->authService = $authService ?? new AuthService();
    }

    /**
     * Retrieve complete profile context for the current user.
     * Bundles user details, assigned roles, role names, and profile photo metadata.
     *
     * @param int|string $userId
     * @return array|null
     */
    public function getProfileContext(int|string $userId): ?array
    {
        $user = $this->repository->getUserProfile($userId);
        if (!$user) {
            return null;
        }

        $roles = $this->repository->getUserRoles($userId);
        $roleNames = array_column($roles, 'role_name');

        return [
            'user'       => $user,
            'roles'      => $roles,
            'role_names' => $roleNames,
        ];
    }

    /**
     * Update editable personal details for the authenticated user.
     *
     * @param int|string $userId
     * @param array $data ['full_name' => ..., 'email' => ..., 'phone_number' => ...]
     * @return array ['success' => bool, 'errors' => array]
     */
    public function updateProfile(int|string $userId, array $data): array
    {
        return $this->authService->updateProfile((int)$userId, $data);
    }

    /**
     * Change password securely for the authenticated user.
     *
     * @param int|string $userId
     * @param string $currentPassword
     * @param string $newPassword
     * @param string $newPasswordConfirmation
     * @return array ['success' => bool, 'errors' => array]
     */
    public function changePassword(int|string $userId, string $currentPassword, string $newPassword, string $newPasswordConfirmation): array
    {
        return $this->authService->changePassword((int)$userId, $currentPassword, $newPassword, $newPasswordConfirmation);
    }

    /**
     * Safely upload and replace profile photo for the authenticated user.
     *
     * @param int|string $userId
     * @param array $file $_FILES['profile_photo']
     * @return array ['success' => bool, 'error' => ?string, 'path' => ?string]
     */
    public function updateProfilePhoto(int|string $userId, array $file): array
    {
        return $this->authService->updateProfilePhoto((int)$userId, $file);
    }

    /**
     * Safely remove profile photo for the authenticated user and restore fallback initials.
     *
     * @param int|string $userId
     * @return array ['success' => bool, 'error' => ?string]
     */
    public function removeProfilePhoto(int|string $userId): array
    {
        return $this->authService->removeProfilePhoto((int)$userId);
    }
}
