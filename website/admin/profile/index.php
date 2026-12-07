<?php
/**
 * INABA (إنابة) — Dedicated Admin Personal Profile Workspace
 * Dedicated role-isolated Admin Profile page within the authentic Admin Portal Shell.
 *
 * CRITICAL ARCHITECTURE:
 * - Requires authenticated session & Admin authorization.
 * - Strictly scoped to the authenticated user (Auth::id()).
 * - Dedicated Admin Portal Shell (Admin sidebar, topbar, admin.css).
 * - Shares the backend domain (UserProfileService).
 * - Never includes or renders any Requester or Performer components.
 */

require_once __DIR__ . '/../../bootstrap.php';

// Enforce authenticated session
RequireAuth::handle();

$userId = Auth::id();

// Restrict strictly to Admin and Supervisor (Administrative Review Shell)
if (!Auth::hasAnyRole(['admin', 'supervisor'])) {
    if (class_exists('RequirePerformer') && RequirePerformer::isApprovedPerformer($userId)) {
        header('Location: ' . url('performer/profile.php'));
        exit;
    }
    header('Location: ' . url('requester/profile.php'));
    exit;
}

$profileService = new UserProfileService();

// Handle Form Submissions (POST Actions)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        Session::flash('error', __('auth_csrf_invalid', 'انتهت صلاحية الجلسة، يرجى إعادة المحاولة.'));
        header('Location: ' . url('admin/profile/index.php'));
        exit;
    }

    $action = trim((string)($_POST['action'] ?? ''));

    switch ($action) {
        case 'update_profile':
            $result = $profileService->updateProfile($userId, [
                'full_name'    => $_POST['full_name'] ?? '',
                'email'        => $_POST['email'] ?? '',
                'phone_number' => $_POST['phone_number'] ?? '',
            ]);

            if ($result['success']) {
                Session::flash('success', __('profile_update_success', 'تم تحديث البيانات الشخصية بنجاح.'));
            } else {
                $errorMsg = '';
                foreach ($result['errors'] as $fieldErrors) {
                    $errorMsg .= implode(' ', (array)$fieldErrors) . ' ';
                }
                Session::flash('error', trim($errorMsg) ?: __('profile_update_failed_db', 'تعذر تحديث البيانات.'));
            }
            break;

        case 'change_password':
            $currentPassword = (string)($_POST['current_password'] ?? '');
            $newPassword     = (string)($_POST['new_password'] ?? '');
            $newPasswordConf = (string)($_POST['new_password_confirmation'] ?? '');

            $result = $profileService->changePassword($userId, $currentPassword, $newPassword, $newPasswordConf);

            if ($result['success']) {
                Session::flash('success', __('password_change_success', 'تم تغيير كلمة المرور بنجاح.'));
            } else {
                $errorMsg = '';
                foreach ($result['errors'] as $fieldErrors) {
                    $errorMsg .= implode(' ', (array)$fieldErrors) . ' ';
                }
                Session::flash('error', trim($errorMsg) ?: __('password_change_failed', 'تعذر تغيير كلمة المرور.'));
            }
            break;

        case 'upload_photo':
            if (isset($_FILES['profile_photo']) && $_FILES['profile_photo']['error'] === UPLOAD_ERR_OK) {
                $uploadResult = $profileService->updateProfilePhoto($userId, $_FILES['profile_photo']);
                if ($uploadResult['success']) {
                    Session::flash('success', __('profile_photo_upload_success', 'تم تحديث الصورة الشخصية بنجاح.'));
                } else {
                    Session::flash('error', $uploadResult['error'] ?? __('profile_photo_upload_failed', 'تعذر رفع الصورة الشخصية.'));
                }
            } else {
                Session::flash('error', __('profile_photo_upload_failed', 'تعذر رفع الصورة الشخصية.'));
            }
            break;

        case 'remove_photo':
            $removeResult = $profileService->removeProfilePhoto($userId);
            if ($removeResult['success']) {
                Session::flash('success', __('profile_photo_removed', 'تم حذف الصورة الشخصية بنجاح.'));
            } else {
                Session::flash('error', $removeResult['error'] ?? __('profile_photo_remove_failed', 'تعذر حذف الصورة الشخصية.'));
            }
            break;
    }

    header('Location: ' . url('admin/profile/index.php'));
    exit;
}

// Load authenticated profile data via canonical UserProfileService
$profileContext = $profileService->getProfileContext($userId);
if (!$profileContext || empty($profileContext['user'])) {
    Auth::destroySessionAuth();
    Session::flash('error', __('auth_login_required', 'يرجى تسجيل الدخول للمتابعة.'));
    header('Location: ' . url('auth/login.php'));
    exit;
}

$userData  = $profileContext['user'];
$roles     = $profileContext['roles'];
$roleNames = $profileContext['role_names'];

$avatarData = auth_user_avatar();
$pageTitle = __('account_menu_profile', 'الملف الشخصي');
$locale = current_locale();
$direction = current_direction();
$flashSuccess = Session::getFlash('success');
$flashError = Session::getFlash('error');
?>
<!DOCTYPE html>
<html lang="<?= e($locale) ?>" dir="<?= e($direction) ?>" data-theme="light">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= e($pageTitle) ?> — <?= e(__('admin_portal_title', 'لوحة الإدارة')) ?></title>
  <link rel="icon" type="image/x-icon" href="<?= asset_url('images/favicon/favicon.ico') ?>">
  <link rel="icon" type="image/png" sizes="32x32" href="<?= asset_url('images/favicon/favicon-32x32.png') ?>">
  <link rel="apple-touch-icon" href="<?= asset_url('images/favicon/apple-touch-icon.png') ?>">
  
  <script>
    (function() {
      try {
        var savedTheme = localStorage.getItem('inaba_theme');
        if (savedTheme === 'dark' || (!savedTheme && window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches)) {
          document.documentElement.setAttribute('data-theme', 'dark');
        } else {
          document.documentElement.setAttribute('data-theme', 'light');
        }
      } catch (e) {}
    })();
  </script>

  <link rel="stylesheet" href="<?= asset_url('css/style.css') ?>">
  <link rel="stylesheet" href="<?= asset_url('css/components.css') ?>">
  <link rel="stylesheet" href="<?= asset_url('css/admin.css') ?>">
</head>
<body class="admin-body">

<div class="admin-shell">
  <!-- Authoritative Admin Sidebar -->
  <?php require dirname(__DIR__) . '/includes/sidebar.php'; ?>

  <div class="admin-main-viewport">
    <!-- Authoritative Admin Topbar -->
    <?php require dirname(__DIR__) . '/includes/topbar.php'; ?>

    <main class="admin-content-canvas" id="mainContent">

      <!-- 1. Header Row -->
      <section class="admin-header-row" aria-label="<?= e(__('account_menu_profile', 'الملف الشخصي')) ?>">
        <div class="admin-greeting-block">
          <h1 class="admin-greeting-heading"><?= e(__('account_menu_profile', 'الملف الشخصي')) ?></h1>
          <p class="admin-greeting-sub"><?= e(__('admin_profile_sub', 'إدارة البيانات الشخصية وإعدادات الأمان للحساب الإداري')) ?></p>
        </div>
      </section>

      <!-- Flash Notifications -->
      <?php if (!empty($flashSuccess)): ?>
        <div class="admin-alert admin-alert-success" role="alert" style="margin-bottom: 1.5rem;">
          <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path>
            <polyline points="22 4 12 14.01 9 11.01"></polyline>
          </svg>
          <span><?= e($flashSuccess) ?></span>
        </div>
      <?php endif; ?>

      <?php if (!empty($flashError)): ?>
        <div class="admin-alert admin-alert-danger" role="alert" style="margin-bottom: 1.5rem;">
          <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <circle cx="12" cy="12" r="10"></circle>
            <line x1="12" y1="8" x2="12" y2="12"></line>
            <line x1="12" y1="16" x2="12.01" y2="16"></line>
          </svg>
          <span><?= e($flashError) ?></span>
        </div>
      <?php endif; ?>

      <!-- 2. Profile Overview Hero Card -->
      <section class="admin-profile-hero" aria-label="<?= e(__('admin_profile_overview', 'نظرة عامة على الملف الشخصي')) ?>">
        <div class="admin-profile-hero-main">
          <!-- Large Avatar with Ring Accent -->
          <div class="admin-profile-avatar-container">
            <div class="admin-profile-avatar" aria-hidden="true">
              <?php if ($avatarData['has_photo']): ?>
                <img src="<?= e($avatarData['photo_url']) ?>" alt="<?= e($userData['full_name']) ?>">
              <?php else: ?>
                <span><?= e($avatarData['initials']) ?></span>
              <?php endif; ?>
            </div>
          </div>

          <div class="admin-profile-user-info">
            <div class="admin-profile-name-row">
              <h2 class="admin-profile-name"><?= e($userData['full_name']) ?></h2>
              <?php if (!empty($roles)): ?>
                <?php foreach ($roles as $r): ?>
                  <span class="admin-status-badge badge-active" style="font-size: 0.78rem; padding: 0.25rem 0.7rem; font-weight: 700;">
                    <?= e(role_display_name($r['role_name'])) ?>
                  </span>
                <?php endforeach; ?>
              <?php else: ?>
                <span class="admin-status-badge badge-active" style="font-size: 0.78rem; padding: 0.25rem 0.7rem; font-weight: 700;">
                  <?= e(__('admin_role_administrator', 'مدير النظام')) ?>
                </span>
              <?php endif; ?>
            </div>

            <!-- Meta Details Pills with Icons -->
            <div class="admin-profile-meta-pills">
              <div class="admin-profile-meta-pill" title="<?= e(__('form_email', 'البريد الإلكتروني')) ?>">
                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                  <path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"></path>
                  <polyline points="22,6 12,13 2,6"></polyline>
                </svg>
                <span dir="ltr"><?= e($userData['email']) ?></span>
              </div>

              <?php if (!empty($userData['phone_number'])): ?>
                <div class="admin-profile-meta-pill" title="<?= e(__('form_phone', 'رقم الهاتف')) ?>">
                  <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z"></path>
                  </svg>
                  <span dir="ltr"><?= e($userData['phone_number']) ?></span>
                </div>
              <?php endif; ?>

              <?php if (!empty($userData['identity_number'])): ?>
                <div class="admin-profile-meta-pill" title="<?= e(__('identity_number', 'رقم الهوية')) ?>">
                  <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <rect x="3" y="4" width="18" height="16" rx="2"></rect>
                    <line x1="7" y1="8" x2="17" y2="8"></line>
                    <line x1="7" y1="12" x2="13" y2="12"></line>
                    <line x1="7" y1="16" x2="10" y2="16"></line>
                  </svg>
                  <span><?= e(__('identity_number', 'رقم الهوية')) ?>: <?= e($userData['identity_number']) ?></span>
                </div>
              <?php endif; ?>

              <div class="admin-profile-meta-pill" title="<?= e(__('created_at', 'تاريخ الإنشاء')) ?>">
                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                  <rect x="3" y="4" width="18" height="18" rx="2" ry="2"></rect>
                  <line x1="16" y1="2" x2="16" y2="6"></line>
                  <line x1="8" y1="2" x2="8" y2="6"></line>
                  <line x1="3" y1="10" x2="21" y2="10"></line>
                </svg>
                <span><?= e(__('created_at', 'تاريخ الإنشاء')) ?>: <?= e(format_date($userData['created_at'])) ?></span>
              </div>
            </div>
          </div>
        </div>

        <!-- Photo Actions Bar -->
        <div class="admin-profile-actions-bar">
          <button type="button" class="btn btn-outline" onclick="document.getElementById('profilePhotoInput').click();" style="display: inline-flex; align-items: center; gap: 0.5rem; padding: 0.55rem 1.15rem; font-size: 0.88rem; font-weight: 600;">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
              <path d="M23 19a2 2 0 0 1-2 2H3a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h4l2-3h6l2 3h4a2 2 0 0 1 2 2z"></path>
              <circle cx="12" cy="13" r="4"></circle>
            </svg>
            <span><?= e(__('profile_btn_change_photo', 'تغيير الصورة')) ?></span>
          </button>

          <?php if ($avatarData['has_photo']): ?>
            <form method="POST" action="<?= url('admin/profile/index.php') ?>" style="margin: 0;" onsubmit="return confirm('<?= e(__('profile_confirm_remove_photo', 'هل أنت متأكد من حذف الصورة الشخصية؟')) ?>');">
              <?= csrf_field() ?>
              <input type="hidden" name="action" value="remove_photo">
              <button type="submit" class="btn btn-outline" style="display: inline-flex; align-items: center; gap: 0.5rem; padding: 0.55rem 1.15rem; font-size: 0.88rem; font-weight: 600; color: #EF4444; border-color: rgba(239, 68, 68, 0.35);">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                  <polyline points="3 6 5 6 21 6"></polyline>
                  <path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path>
                </svg>
                <span><?= e(__('profile_btn_remove_photo', 'حذف الصورة')) ?></span>
              </button>
            </form>
          <?php endif; ?>

          <form method="POST" action="<?= url('admin/profile/index.php') ?>" enctype="multipart/form-data" id="photoUploadForm" style="display: none;">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="upload_photo">
            <input type="file" name="profile_photo" id="profilePhotoInput" accept="image/jpeg,image/png,image/webp" onchange="document.getElementById('photoUploadForm').submit();">
          </form>
        </div>
      </section>

      <!-- 3. Enterprise Two-Column Settings Grid -->
      <div class="admin-profile-grid">
        
        <!-- Personal Information Card -->
        <div class="admin-details-card">
          <div class="admin-details-card-header">
            <div class="admin-card-icon" aria-hidden="true">
              <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path>
                <circle cx="12" cy="7" r="4"></circle>
              </svg>
            </div>
            <div>
              <h2 class="admin-details-card-title"><?= e(__('profile_section_personal', 'البيانات الشخصية')) ?></h2>
              <div class="admin-profile-card-sub"><?= e(__('admin_profile_personal_sub', 'تحديث الاسم الكامل ومعلومات الاتصال الرسمية')) ?></div>
            </div>
          </div>

          <form method="POST" action="<?= url('admin/profile/index.php') ?>" class="admin-profile-form">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="update_profile">

            <div class="admin-profile-field-group">
              <label for="fullNameInput">
                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                  <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path>
                  <circle cx="12" cy="7" r="4"></circle>
                </svg>
                <?= e(__('form_fullname', 'الاسم الكامل')) ?> <span style="color: #ef4444;">*</span>
              </label>
              <input type="text" name="full_name" id="fullNameInput" class="admin-input-control" value="<?= e($userData['full_name']) ?>" required>
            </div>

            <div class="admin-profile-field-group">
              <label for="emailInput">
                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                  <path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"></path>
                  <polyline points="22,6 12,13 2,6"></polyline>
                </svg>
                <?= e(__('form_email', 'البريد الإلكتروني')) ?> <span style="color: #ef4444;">*</span>
              </label>
              <input type="email" name="email" id="emailInput" class="admin-input-control" value="<?= e($userData['email']) ?>" required dir="ltr">
            </div>

            <div class="admin-profile-field-group">
              <label for="phoneInput">
                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                  <path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z"></path>
                </svg>
                <?= e(__('form_phone', 'رقم الهاتف')) ?>
              </label>
              <input type="tel" name="phone_number" id="phoneInput" class="admin-input-control" value="<?= e($userData['phone_number'] ?? '') ?>" placeholder="+966xxxxxxxxx" dir="ltr">
            </div>

            <div class="admin-profile-form-footer">
              <button type="submit" class="btn btn-gold" style="display: inline-flex; align-items: center; gap: 0.5rem; padding: 0.65rem 1.6rem; font-size: 0.92rem; font-weight: 700;">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                  <polyline points="20 6 9 17 4 12"></polyline>
                </svg>
                <span><?= e(__('btn_save_changes', 'حفظ التغييرات')) ?></span>
              </button>
            </div>
          </form>
        </div>

        <!-- Security / Password Card -->
        <div class="admin-details-card">
          <div class="admin-details-card-header">
            <div class="admin-card-icon" aria-hidden="true">
              <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <rect x="3" y="11" width="18" height="11" rx="2" ry="2"></rect>
                <path d="M7 11V7a5 5 0 0 1 10 0v4"></path>
              </svg>
            </div>
            <div>
              <h2 class="admin-details-card-title"><?= e(__('profile_section_security', 'أمان الحساب وكلمة المرور')) ?></h2>
              <div class="admin-profile-card-sub"><?= e(__('admin_profile_security_sub', 'تغيير كلمة المرور وتأمين صلاحيات الدخول الإدارية')) ?></div>
            </div>
          </div>

          <form method="POST" action="<?= url('admin/profile/index.php') ?>" class="admin-profile-form">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="change_password">

            <div class="admin-profile-field-group">
              <label for="currentPasswordInput">
                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                  <rect x="3" y="11" width="18" height="11" rx="2" ry="2"></rect>
                  <path d="M7 11V7a5 5 0 0 1 10 0v4"></path>
                </svg>
                <?= e(__('form_current_password', 'كلمة المرور الحالية')) ?> <span style="color: #ef4444;">*</span>
              </label>
              <input type="password" name="current_password" id="currentPasswordInput" class="admin-input-control" required autocomplete="current-password">
            </div>

            <div class="admin-profile-field-group">
              <label for="newPasswordInput">
                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                  <path d="M21 2l-2 2m-7.61 7.61a5.5 5.5 0 1 1-7.778 7.778 5.5 5.5 0 0 1 7.777-7.777zm0 0L15.5 7.5m0 0l3 3L22 7l-3-3m-3.5 3.5L19 4"></path>
                </svg>
                <?= e(__('form_new_password', 'كلمة المرور الجديدة')) ?> <span style="color: #ef4444;">*</span>
              </label>
              <input type="password" name="new_password" id="newPasswordInput" class="admin-input-control" required autocomplete="new-password">
            </div>

            <div class="admin-profile-field-group">
              <label for="newPasswordConfirmInput">
                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                  <polyline points="20 6 9 17 4 12"></polyline>
                </svg>
                <?= e(__('form_confirm_password', 'تأكيد كلمة المرور الجديدة')) ?> <span style="color: #ef4444;">*</span>
              </label>
              <input type="password" name="new_password_confirmation" id="newPasswordConfirmInput" class="admin-input-control" required autocomplete="new-password">
            </div>

            <div class="admin-profile-form-footer">
              <button type="submit" class="btn btn-gold" style="display: inline-flex; align-items: center; gap: 0.5rem; padding: 0.65rem 1.6rem; font-size: 0.92rem; font-weight: 700;">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                  <polyline points="20 6 9 17 4 12"></polyline>
                </svg>
                <span><?= e(__('btn_update_password', 'تحديث كلمة المرور')) ?></span>
              </button>
            </div>
          </form>
        </div>

      </div>

    </main>
  </div>
</div>

</body>
</html>
