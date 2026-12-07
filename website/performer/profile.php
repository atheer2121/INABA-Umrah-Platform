<?php
/**
 * INABA (إنابة) — Performer Portal Profile View
 * Dedicated Performer Profile within the authentic Performer Portal Shell.
 *
 * CRITICAL ARCHITECTURE:
 * - Requires authenticated session & Approved Performer authorization.
 * - Strictly scoped to the authenticated performer (Auth::id()).
 * - Dedicated Performer Shell (performer sidebar, performer topbar, performer.css).
 * - Shares the backend domain (UserProfileService).
 * - Displays both editable personal profile and immutable professional credentials/application data.
 * - Zero cross-role UI leakage.
 */

require_once __DIR__ . '/../bootstrap.php';

// Strict Performer Authorization
$performerProfile = RequirePerformer::handle();

$userId = Auth::id();
$profileService = new UserProfileService();
$dashboardService = new PerformerDashboardService();

// Handle Form Submissions (POST Actions)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        Session::flash('error', __('auth_csrf_invalid', 'انتهت صلاحية الجلسة، يرجى إعادة المحاولة.'));
        header('Location: ' . url('performer/profile.php'));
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

    header('Location: ' . url('performer/profile.php'));
    exit;
}

$dashboardData = $dashboardService->getDashboardData($userId);
$user = $dashboardData['profile'];

$avatarData = auth_user_avatar();
$pageTitle = __('perf_nav_profile', 'الملف الشخصي') . ' — ' . __('perf_portal_title', 'بوابة مؤدي العمرة');
$topbarTitle = __('perf_nav_profile', 'الملف الشخصي');

$locale = current_locale();
$dir = current_direction();

$flashSuccess = Session::getFlash('success');
$flashError   = Session::getFlash('error');

// Performer & Account status presentation
$appStatus = $performerProfile['application_status'] ?? 'approved';
$appStatusLabel = match ($appStatus) {
    'approved'       => __('perf_settings_status_approved', 'معتمد ومؤهل ميدانياً'),
    'pending_review' => __('perf_settings_status_pending', 'قيد المراجعة والتدقيق'),
    'rejected'       => __('perf_settings_status_rejected', 'غير معتمد'),
    'suspended'      => __('perf_settings_status_suspended', 'معلق مؤقتاً'),
    default          => e($appStatus),
};

$userAccountStatus = $user['account_status'] ?? 'active';
$userAccountStatusLabel = match ($userAccountStatus) {
    'active'    => __('account_status_active', 'نشط ومفعل'),
    'pending'   => __('account_status_pending', 'قيد التدقيق والتحقق'),
    'suspended' => __('account_status_suspended', 'معلق وموقوف مؤقتاً'),
    default     => e($userAccountStatus),
};

// Canonical Profile Image Resolution from users.profile_image_path
$rawPhotoPath = trim((string)($user['profile_image_path'] ?? ''));
$hasProfileImage = false;
$profileImageUrl = '';

if ($rawPhotoPath !== '') {
    // 1. Verify via canonical helper if available
    if (!empty($avatarData['has_photo']) && !empty($avatarData['photo_url'])) {
        $hasProfileImage = true;
        $profileImageUrl = $avatarData['photo_url'];
    } else {
        // 2. Canonical resolution relative to public asset root
        $cleanRel = ltrim($rawPhotoPath, '/\\');
        $diskPath = public_path($cleanRel);

        if (is_file($diskPath) || str_starts_with($cleanRel, 'uploads/')) {
            $hasProfileImage = true;
            $profileImageUrl = asset_url($cleanRel);
        }
    }
}
?>
<!DOCTYPE html>
<html lang="<?= e($locale) ?>" dir="<?= e($dir) ?>" data-theme="light">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= e($pageTitle) ?></title>
  <link rel="icon" type="image/x-icon" href="<?= asset_url('images/favicon/favicon.ico') ?>">
  <link rel="icon" type="image/png" sizes="32x32" href="<?= asset_url('images/favicon/favicon-32x32.png') ?>">
  <link rel="apple-touch-icon" href="<?= asset_url('images/favicon/apple-touch-icon.png') ?>">
  <meta name="description" content="<?= e(__('perf_profile_subtitle', 'إدارة بياناتك الشخصية وأمان الحساب ومعلومات الاعتماد')) ?>">
  <meta name="robots" content="noindex, nofollow">

  <!-- Google Fonts: Cairo (Arabic) & Inter (English) -->
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;600;700;800&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">

  <!-- Prevent Theme Flash -->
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
  <link rel="stylesheet" href="<?= asset_url('css/performer.css') ?>">
</head>

<body class="perf-body">
  <div class="perf-layout">
    <!-- Performer Dedicated Sidebar -->
    <?php require __DIR__ . '/includes/sidebar.php'; ?>

    <div class="perf-main">
      <!-- Performer Dedicated Topbar -->
      <?php require __DIR__ . '/includes/topbar.php'; ?>

      <main class="perf-content" id="mainContent">

        <!-- Flash Messages -->
        <?php if (!empty($flashSuccess)): ?>
          <div style="background: rgba(16, 185, 129, 0.1); border: 1px solid #10B981; color: #065F46; padding: 0.85rem 1.25rem; border-radius: 8px; margin-bottom: 1.5rem; display: flex; align-items: center; gap: 0.6rem;">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
              <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path>
              <polyline points="22 4 12 14.01 9 11.01"></polyline>
            </svg>
            <div><?= e($flashSuccess) ?></div>
          </div>
        <?php endif; ?>

        <?php if (!empty($flashError)): ?>
          <div style="background: rgba(239, 68, 68, 0.1); border: 1px solid #EF4444; color: #991B1B; padding: 0.85rem 1.25rem; border-radius: 8px; margin-bottom: 1.5rem; display: flex; align-items: center; gap: 0.6rem;">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
              <circle cx="12" cy="12" r="10"></circle>
              <line x1="12" y1="8" x2="12" y2="12"></line>
              <line x1="12" y1="16" x2="12.01" y2="16"></line>
            </svg>
            <div><?= e($flashError) ?></div>
          </div>
        <?php endif; ?>

        <!-- Profile Page Hero Header -->
        <div class="perf-hero-card" style="margin-bottom: 2rem;">
          <div class="perf-hero-content">
            <div class="perf-hero-badge">
              <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path>
                <circle cx="12" cy="7" r="4"></circle>
              </svg>
              <span><?= e(__('perf_portal_badge', 'بوابة مؤدي العمرة')) ?></span>
            </div>
            <h1 class="perf-hero-title"><?= e(__('perf_nav_profile', 'الملف الشخصي')) ?></h1>
            <p class="perf-hero-subtitle"><?= e(__('perf_profile_subtitle', 'إدارة بياناتك الشخصية وأمان الحساب ومعلومات الاعتماد')) ?></p>
          </div>
        </div>

        <div class="perf-profile-container">
          <div class="perf-profile-grid">

            <!-- Profile Summary Card (Column: right in RTL, left in LTR) -->
            <div class="perf-profile-summary-col">
              <div class="perf-profile-card">
                
                <!-- Avatar & Identity Presentation -->
                <div class="perf-profile-avatar-box">
                  <div class="perf-profile-avatar-ring">
                    <div class="perf-profile-avatar-inner">
                      <?php if ($hasProfileImage && !empty($profileImageUrl)): ?>
                        <img src="<?= e($profileImageUrl) ?>" 
                             alt="<?= e($user['full_name'] ?? '') ?>" 
                             onerror="this.style.display='none'; if(this.nextElementSibling){this.nextElementSibling.style.display='flex';}">
                        <span style="display: none;"><?= e(mb_substr($user['full_name'] ?? '—', 0, 1, 'UTF-8')) ?></span>
                      <?php else: ?>
                        <span><?= e(mb_substr($user['full_name'] ?? '—', 0, 1, 'UTF-8')) ?></span>
                      <?php endif; ?>
                    </div>
                  </div>

                  <h2 class="perf-profile-person-name"><?= e($user['full_name']) ?></h2>

                  <div class="perf-profile-role-badge">
                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                      <polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"></polygon>
                    </svg>
                    <span><?= e(__('perf_approved_badge', 'مؤدي عمرة معتمد ومؤهل')) ?></span>
                  </div>

                  <!-- Photo Actions -->
                  <div class="perf-profile-photo-actions">
                    <button type="button" 
                            class="perf-btn-secondary" 
                            onclick="document.getElementById('perfPhotoInput').click();" 
                            style="padding: 0.45rem 0.9rem; font-size: 0.82rem;">
                      <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M23 19a2 2 0 0 1-2 2H3a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h4l2-3h6l2 3h4a2 2 0 0 1 2 2z"></path>
                        <circle cx="12" cy="13" r="4"></circle>
                      </svg>
                      <span><?= e(__('profile_btn_change_photo', 'تغيير الصورة')) ?></span>
                    </button>

                    <?php if ($hasProfileImage || !empty($rawPhotoPath)): ?>
                      <form method="POST" action="<?= url('performer/profile.php') ?>" style="margin: 0;" onsubmit="return confirm('<?= e(__('profile_confirm_remove_photo', 'هل أنت متأكد من حذف الصورة الشخصية؟')) ?>');">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="remove_photo">
                        <button type="submit" class="perf-btn-danger-outline" style="padding: 0.45rem 0.85rem; font-size: 0.82rem;">
                          <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <polyline points="3 6 5 6 21 6"></polyline>
                            <path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path>
                          </svg>
                          <span><?= e(__('profile_btn_remove_photo', 'حذف')) ?></span>
                        </button>
                      </form>
                    <?php endif; ?>

                    <form method="POST" action="<?= url('performer/profile.php') ?>" enctype="multipart/form-data" id="perfPhotoForm" style="display: none;">
                      <?= csrf_field() ?>
                      <input type="hidden" name="action" value="upload_photo">
                      <input type="file" name="profile_photo" id="perfPhotoInput" accept="image/jpeg,image/png,image/webp" onchange="document.getElementById('perfPhotoForm').submit();" aria-label="<?= e(__('profile_btn_change_photo', 'تغيير الصورة')) ?>">
                    </form>
                  </div>

                  <div class="perf-photo-hint-text">
                    <?= e(__('perf_profile_photo_hint', 'الحد الأقصى للحجم 2 ميجابايت (JPG، PNG، WebP)')) ?>
                  </div>
                </div>

                <!-- Structured Contact & Account States -->
                <div class="perf-profile-quick-details">
                  
                  <!-- Email -->
                  <div class="perf-quick-detail-item">
                    <div class="perf-quick-detail-icon" aria-hidden="true">
                      <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"></path>
                        <polyline points="22,6 12,13 2,6"></polyline>
                      </svg>
                    </div>
                    <div class="perf-quick-detail-info">
                      <span class="perf-quick-detail-lbl"><?= e(__('perf_profile_email', 'البريد الإلكتروني')) ?></span>
                      <span class="perf-quick-detail-val" dir="ltr"><?= e($user['email'] ?? '—') ?></span>
                    </div>
                  </div>

                  <!-- Phone Number -->
                  <div class="perf-quick-detail-item">
                    <div class="perf-quick-detail-icon" aria-hidden="true">
                      <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z"></path>
                      </svg>
                    </div>
                    <div class="perf-quick-detail-info">
                      <span class="perf-quick-detail-lbl"><?= e(__('perf_profile_phone', 'رقم الجوال')) ?></span>
                      <span class="perf-quick-detail-val" dir="ltr"><?= e(!empty($user['phone_number']) ? $user['phone_number'] : __('not_available', 'غير متوفر')) ?></span>
                    </div>
                  </div>

                  <!-- Account Status -->
                  <div class="perf-quick-detail-item">
                    <div class="perf-quick-detail-icon" aria-hidden="true">
                      <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"></path>
                      </svg>
                    </div>
                    <div class="perf-quick-detail-info">
                      <span class="perf-quick-detail-lbl"><?= e(__('account_status_label', 'حالة الحساب')) ?></span>
                      <div>
                        <span class="perf-settings-status-badge <?= e($userAccountStatus) ?>">
                          <span class="perf-active-dot" aria-hidden="true"></span>
                          <?= e($userAccountStatusLabel) ?>
                        </span>
                      </div>
                    </div>
                  </div>

                  <!-- Accreditation Status -->
                  <div class="perf-quick-detail-item">
                    <div class="perf-quick-detail-icon" aria-hidden="true">
                      <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <circle cx="12" cy="8" r="7"></circle>
                        <polyline points="8.21 13.89 7 23 12 20 17 23 15.79 13.88"></polyline>
                      </svg>
                    </div>
                    <div class="perf-quick-detail-info">
                      <span class="perf-quick-detail-lbl"><?= e(__('perf_profile_app_status', 'حالة طلب الاعتماد')) ?></span>
                      <div>
                        <span class="perf-settings-status-badge <?= e($appStatus) ?>">
                          <span class="perf-active-dot" aria-hidden="true"></span>
                          <?= e($appStatusLabel) ?>
                        </span>
                      </div>
                    </div>
                  </div>

                </div>

              </div>
            </div>

            <!-- Main Content Area: Personal Details, Security, and Professional Credentials -->
            <div class="perf-profile-main-col">

              <!-- 1. Personal Information Card -->
              <div class="perf-profile-card">
                <div class="perf-section-header">
                  <div class="perf-section-icon" aria-hidden="true">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                      <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path>
                      <circle cx="12" cy="7" r="4"></circle>
                    </svg>
                  </div>
                  <div class="perf-section-title-group">
                    <h2 class="perf-section-title"><?= e(__('profile_section_personal', 'البيانات الشخصية')) ?></h2>
                    <p class="perf-section-subtitle"><?= e(__('perf_profile_personal_subtitle', 'تحديث الاسم الكامل ومعلومات التواصل المعتمدة')) ?></p>
                  </div>
                </div>

                <form method="POST" action="<?= url('performer/profile.php') ?>">
                  <?= csrf_field() ?>
                  <input type="hidden" name="action" value="update_profile">

                  <div class="perf-form-grid">
                    <!-- Full Name -->
                    <div class="perf-form-field">
                      <label for="perfFullNameInput" class="perf-field-label"><?= e(__('form_fullname', 'الاسم الكامل')) ?></label>
                      <input type="text" 
                             id="perfFullNameInput"
                             name="full_name" 
                             value="<?= e($user['full_name']) ?>" 
                             required 
                             class="perf-input-control"
                             placeholder="<?= e(__('form_fullname', 'الاسم الكامل')) ?>">
                    </div>

                    <!-- Email & Phone (2-column on desktop) -->
                    <div class="perf-form-row-2col">
                      <div class="perf-form-field">
                        <label for="perfEmailInput" class="perf-field-label"><?= e(__('form_email', 'البريد الإلكتروني')) ?></label>
                        <input type="email" 
                               id="perfEmailInput"
                               name="email" 
                               value="<?= e($user['email']) ?>" 
                               required 
                               dir="ltr"
                               class="perf-input-control"
                               placeholder="name@example.com">
                      </div>

                      <div class="perf-form-field">
                        <label for="perfPhoneInput" class="perf-field-label"><?= e(__('form_phone', 'رقم الهاتف')) ?></label>
                        <input type="tel" 
                               id="perfPhoneInput"
                               name="phone_number" 
                               value="<?= e($user['phone_number'] ?? '') ?>" 
                               dir="ltr"
                               placeholder="+9665xxxxxxxx" 
                               class="perf-input-control">
                      </div>
                    </div>

                    <!-- Save Action -->
                    <div class="perf-form-actions">
                      <button type="submit" class="perf-btn-gold" style="padding: 0.65rem 1.4rem; font-size: 0.88rem;">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                          <path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"></path>
                          <polyline points="17 21 17 13 7 13 7 21"></polyline>
                          <polyline points="7 3 7 8 15 8"></polyline>
                        </svg>
                        <span><?= e(__('btn_save_changes', 'حفظ التغييرات')) ?></span>
                      </button>
                    </div>
                  </div>
                </form>
              </div>

              <!-- 2. Account Security & Password Card -->
              <div class="perf-profile-card" id="security">
                <div class="perf-section-header">
                  <div class="perf-section-icon gold-icon" aria-hidden="true">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                      <rect x="3" y="11" width="18" height="11" rx="2" ry="2"></rect>
                      <path d="M7 11V7a5 5 0 0 1 10 0v4"></path>
                    </svg>
                  </div>
                  <div class="perf-section-title-group">
                    <h2 class="perf-section-title"><?= e(__('profile_section_security', 'أمان الحساب وكلمة المرور')) ?></h2>
                    <p class="perf-section-subtitle"><?= e(__('perf_profile_security_subtitle', 'تحديث كلمة المرور لحماية وتأمين وصولك للبوابة')) ?></p>
                  </div>
                </div>

                <form method="POST" action="<?= url('performer/profile.php#security') ?>">
                  <?= csrf_field() ?>
                  <input type="hidden" name="action" value="change_password">

                  <div class="perf-form-grid">
                    <!-- Current Password -->
                    <div class="perf-form-field">
                      <label for="perfCurrPassInput" class="perf-field-label"><?= e(__('form_current_password', 'كلمة المرور الحالية')) ?></label>
                      <input type="password" 
                             id="perfCurrPassInput"
                             name="current_password" 
                             required 
                             autocomplete="current-password" 
                             class="perf-input-control"
                             placeholder="••••••••">
                    </div>

                    <!-- New Password & Confirm Password (2-column on desktop) -->
                    <div class="perf-form-row-2col">
                      <div class="perf-form-field">
                        <label for="perfNewPassInput" class="perf-field-label"><?= e(__('form_new_password', 'كلمة المرور الجديدة')) ?></label>
                        <input type="password" 
                               id="perfNewPassInput"
                               name="new_password" 
                               required 
                               autocomplete="new-password" 
                               class="perf-input-control"
                               placeholder="••••••••">
                      </div>

                      <div class="perf-form-field">
                        <label for="perfConfPassInput" class="perf-field-label"><?= e(__('form_confirm_password', 'تأكيد كلمة المرور الجديدة')) ?></label>
                        <input type="password" 
                               id="perfConfPassInput"
                               name="new_password_confirmation" 
                               required 
                               autocomplete="new-password" 
                               class="perf-input-control"
                               placeholder="••••••••">
                      </div>
                    </div>

                    <!-- Update Action -->
                    <div class="perf-form-actions">
                      <button type="submit" class="perf-btn-secondary" style="padding: 0.65rem 1.4rem; font-size: 0.88rem;">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                          <rect x="3" y="11" width="18" height="11" rx="2" ry="2"></rect>
                          <path d="M7 11V7a5 5 0 0 1 10 0v4"></path>
                        </svg>
                        <span><?= e(__('btn_update_password', 'تحديث كلمة المرور')) ?></span>
                      </button>
                    </div>
                  </div>
                </form>
              </div>

              <!-- 3. Professional Accreditation & Experience Card -->
              <div class="perf-profile-card">
                <div class="perf-section-header">
                  <div class="perf-section-icon" aria-hidden="true">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                      <circle cx="12" cy="8" r="7"></circle>
                      <polyline points="8.21 13.89 7 23 12 20 17 23 15.79 13.88"></polyline>
                    </svg>
                  </div>
                  <div class="perf-section-title-group">
                    <h2 class="perf-section-title"><?= e(__('admin_perf_sec_profile', 'بيانات الاعتماد الميداني والخبرة')) ?></h2>
                    <p class="perf-section-subtitle"><?= e(__('perf_profile_credentials_subtitle', 'بيانات الاعتماد والتوثيق المعتمدة من إدارة المنصة')) ?></p>
                  </div>
                </div>

                <div class="perf-accreditation-grid">
                  
                  <!-- Field Experience -->
                  <div class="perf-accreditation-card">
                    <div class="perf-accreditation-icon" aria-hidden="true">
                      <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <rect x="3" y="4" width="18" height="18" rx="2" ry="2"></rect>
                        <line x1="16" y1="2" x2="16" y2="6"></line>
                        <line x1="8" y1="2" x2="8" y2="6"></line>
                        <line x1="3" y1="10" x2="21" y2="10"></line>
                      </svg>
                    </div>
                    <div class="perf-accreditation-details">
                      <span class="perf-accreditation-lbl"><?= e(__('perf_profile_experience', 'سنوات الخبرة الميدانية')) ?></span>
                      <span class="perf-accreditation-val"><?= (int)($user['experience_years'] ?? 0) ?> <?= e(__('years', 'سنوات')) ?></span>
                    </div>
                  </div>

                  <!-- Emergency Phone -->
                  <div class="perf-accreditation-card">
                    <div class="perf-accreditation-icon" aria-hidden="true">
                      <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z"></path>
                      </svg>
                    </div>
                    <div class="perf-accreditation-details">
                      <span class="perf-accreditation-lbl"><?= e(__('perf_profile_emergency_phone', 'رقم هاتف الطوارئ')) ?></span>
                      <span class="perf-accreditation-val" dir="ltr"><?= e(!empty($user['emergency_phone']) ? $user['emergency_phone'] : __('not_available', 'غير متوفر')) ?></span>
                    </div>
                  </div>

                  <!-- Identity Type -->
                  <div class="perf-accreditation-card">
                    <div class="perf-accreditation-icon" aria-hidden="true">
                      <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <rect x="1" y="4" width="22" height="16" rx="2" ry="2"></rect>
                        <line x1="1" y1="10" x2="23" y2="10"></line>
                      </svg>
                    </div>
                    <div class="perf-accreditation-details">
                      <span class="perf-accreditation-lbl"><?= e(__('admin_user_th_identity_type', 'نوع الهوية')) ?></span>
                      <span class="perf-accreditation-val"><?= e(__('id_type_' . ($user['identity_type'] ?? 'national_id'), $user['identity_type'] ?? 'national_id')) ?></span>
                    </div>
                  </div>

                  <!-- Issuing Country -->
                  <div class="perf-accreditation-card">
                    <div class="perf-accreditation-icon" aria-hidden="true">
                      <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <circle cx="12" cy="12" r="10"></circle>
                        <line x1="2" y1="12" x2="22" y2="12"></line>
                        <path d="M12 2a15.3 15.3 0 0 1 4 10 15.3 15.3 0 0 1-4 10 15.3 15.3 0 0 1-4-10 15.3 15.3 0 0 1 4-10z"></path>
                      </svg>
                    </div>
                    <div class="perf-accreditation-details">
                      <span class="perf-accreditation-lbl"><?= e(__('admin_user_th_country', 'بلد الإصدار')) ?></span>
                      <span class="perf-accreditation-val"><?= e(!empty($user['identity_issuing_country_code']) ? $user['identity_issuing_country_code'] : 'SAU') ?></span>
                    </div>
                  </div>

                  <!-- Application Submission Date -->
                  <div class="perf-accreditation-card">
                    <div class="perf-accreditation-icon" aria-hidden="true">
                      <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <circle cx="12" cy="12" r="10"></circle>
                        <polyline points="12 6 12 12 16 14"></polyline>
                      </svg>
                    </div>
                    <div class="perf-accreditation-details">
                      <span class="perf-accreditation-lbl"><?= e(__('admin_perf_lbl_created_at', 'تاريخ تقديم الطلب')) ?></span>
                      <span class="perf-accreditation-val" dir="ltr"><?= e(!empty($user['profile_created_at']) ? format_datetime($user['profile_created_at']) : __('not_available', 'غير متوفر')) ?></span>
                    </div>
                  </div>

                  <!-- Administrative Approval Date -->
                  <div class="perf-accreditation-card">
                    <div class="perf-accreditation-icon" aria-hidden="true">
                      <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path>
                        <polyline points="22 4 12 14.01 9 11.01"></polyline>
                      </svg>
                    </div>
                    <div class="perf-accreditation-details">
                      <span class="perf-accreditation-lbl"><?= e(__('admin_perf_lbl_reviewed_at', 'تاريخ الاعتماد الإداري')) ?></span>
                      <span class="perf-accreditation-val" dir="ltr"><?= e(!empty($user['reviewed_at']) ? format_datetime($user['reviewed_at']) : __('not_available', 'غير متوفر')) ?></span>
                    </div>
                  </div>

                </div>
              </div>

            </div>
          </div>
        </div>
      </main>
    </div>
  </div>

  <script src="<?= asset_url('js/performer.js') ?>"></script>
</body>
</html>
