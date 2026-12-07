<?php
/**
 * INABA (إنابة) — Requester Profile & Account Management
 * Enterprise SaaS UI/UX Redesign — Preserving full functionality, CSRF, security, and identity locks.
 * Provides secure profile photo management, personal details editing, immutable identity display,
 * authenticated password change, roles inspection, performer application tracking, and Sharia charter.
 */

require_once __DIR__ . '/bootstrap.php';

// Enforce authenticated requester access
RequireAuth::handle();

$userId = Auth::id();
$authService = new AuthService();
$userRepo = new UserRepository();

// Role Isolation: Prevent Admin, Performer, or Supervisor from entering Requester-specific account UI
if (function_exists('auth_has_role') && auth_has_role('admin')) {
    header('Location: ' . url('admin/profile/index.php'));
    exit;
}
if (class_exists('RequirePerformer') && RequirePerformer::isApprovedPerformer($userId)) {
    header('Location: ' . url('performer/profile.php'));
    exit;
}
if (function_exists('auth_has_role') && auth_has_role('supervisor')) {
    header('Location: ' . url('admin/profile/index.php'));
    exit;
}

// Handle Form Submissions (POST Actions)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        Session::flash('error', __('auth_csrf_invalid', 'انتهت صلاحية الجلسة، يرجى إعادة المحاولة.'));
        header('Location: ' . url('account.php'));
        exit;
    }

    $action = trim((string)($_POST['action'] ?? ''));

    switch ($action) {
        case 'update_profile':
            // Whitelisted editable fields only (identity fields are ignored)
            $result = $authService->updateProfile($userId, [
                'full_name'    => $_POST['full_name'] ?? '',
                'email'        => $_POST['email'] ?? '',
                'phone_number' => $_POST['phone_number'] ?? '',
            ]);

            if ($result['success']) {
                Session::flash('success', __('profile_update_success'));
            } else {
                $errorMsg = '';
                foreach ($result['errors'] as $fieldErrors) {
                    $errorMsg .= implode(' ', (array)$fieldErrors) . ' ';
                }
                Session::flash('error', trim($errorMsg) ?: __('profile_update_failed_db'));
            }
            break;

        case 'change_password':
            $currentPassword = (string)($_POST['current_password'] ?? '');
            $newPassword     = (string)($_POST['new_password'] ?? '');
            $newPasswordConf = (string)($_POST['new_password_confirmation'] ?? '');

            $result = $authService->changePassword($userId, $currentPassword, $newPassword, $newPasswordConf);

            if ($result['success']) {
                Session::flash('success', __('password_change_success'));
            } else {
                $errorMsg = '';
                foreach ($result['errors'] as $fieldErrors) {
                    $errorMsg .= implode(' ', (array)$fieldErrors) . ' ';
                }
                Session::flash('error', trim($errorMsg) ?: __('password_change_failed_db'));
            }
            break;

        case 'update_photo':
            if (!isset($_FILES['profile_photo']) || empty($_FILES['profile_photo']['tmp_name'])) {
                Session::flash('error', __('upload_failed_generic'));
            } else {
                $result = $authService->updateProfilePhoto($userId, $_FILES['profile_photo']);
                if ($result['success']) {
                    Session::flash('success', __('profile_photo_update_success'));
                } else {
                    Session::flash('error', $result['error'] ?? __('upload_failed_generic'));
                }
            }
            break;

        case 'remove_photo':
            $result = $authService->removeProfilePhoto($userId);
            if ($result['success']) {
                Session::flash('success', __('profile_photo_remove_success'));
            } else {
                Session::flash('error', $result['error'] ?? __('profile_image_remove_failed'));
            }
            break;
    }

    header('Location: ' . url('account.php'));
    exit;
}

// Fresh User Record from Database
$user = $authService->getCurrentUser();
if (!$user) {
    header('Location: ' . url('auth/login.php'));
    exit;
}

$roles = auth_roles();
$performerProfile = $userRepo->findPerformerProfileByUserId($user['id']);

$userName = $user['full_name'] ?? 'مستخدم إنابة';
$userInitials = mb_substr(trim($userName), 0, 1, 'UTF-8');
$userPhoto = $user['profile_image_path'] ?? null;
$userAvatar = resolve_user_avatar($userPhoto, $userName);
$hasValidPhoto = $userAvatar['has_photo'];

$pageTitle = __('account_profile_title');
$dir = current_direction();
$lang = current_locale();

// Map identity type to localized label via centralized helper (no raw technical code)
$idTypeLabel = identity_type_name($user['identity_type'] ?? 'national_id');

// Map identity issuing country code to friendly localized name
$rawCountryCode = strtoupper(trim((string)($user['identity_issuing_country_code'] ?? 'SAU')));
$countryDisplay = country_name_by_code($rawCountryCode);

// Map account status to localized label
$rawStatus = $user['account_status'] ?? 'active';
$statusLabel = match ($rawStatus) {
    'active'    => __('account_status_active', 'نشط'),
    'suspended' => __('account_status_suspended', 'معلق'),
    default     => __('account_status_pending', 'قيد المراجعة'),
};
$statusBadgeClass = ($rawStatus === 'active') ? 'badge-success' : 'badge-warning';

// Map performer application status if present
$performerStatusLabel = null;
$performerBadgeClass = 'badge-warning';
if ($performerProfile) {
    $rawAppStatus = $performerProfile['application_status'] ?? 'pending_review';
    $performerStatusLabel = match ($rawAppStatus) {
        'approved' => __('performer_status_approved', 'معتمد'),
        'rejected' => __('performer_status_rejected', 'مرفوض'),
        default    => __('performer_status_pending_review', 'قيد المراجعة'),
    };
    $performerBadgeClass = match ($rawAppStatus) {
        'approved' => 'badge-success',
        'rejected' => 'badge-danger',
        default    => 'badge-warning',
    };
}
?>
<!DOCTYPE html>
<html lang="<?= e($lang) ?>" dir="<?= e($dir) ?>" data-theme="light">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= e($pageTitle) ?> — <?= e(__('app_name')) ?></title>
  <link rel="icon" type="image/x-icon" href="<?= asset_url('images/favicon/favicon.ico') ?>">
  <link rel="icon" type="image/png" sizes="32x32" href="<?= asset_url('images/favicon/favicon-32x32.png') ?>">
  <link rel="apple-touch-icon" href="<?= asset_url('images/favicon/apple-touch-icon.png') ?>">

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
  <link rel="stylesheet" href="<?= asset_url('css/requester.css') ?>">

  <style>
    /* ==========================================================================
       ENTERPRISE SAAS ACCOUNT PROFILE REDESIGN (INABA GREEN + GOLD)
       ========================================================================== */
    .saas-account-canvas {
      max-width: 1200px;
      margin: 0 auto;
      padding-bottom: 3.5rem;
    }

    /* 1. Profile Hero Summary Header */
    .saas-profile-hero {
      position: relative;
      background: linear-gradient(135deg, #0B3D2A 0%, #072C1E 100%);
      border-radius: 18px;
      padding: 2.25rem 2.5rem;
      margin-bottom: 2rem;
      color: #FFFFFF;
      border: 1px solid rgba(197, 168, 105, 0.4);
      box-shadow: 0 10px 30px rgba(7, 44, 30, 0.15);
      overflow: hidden;
      display: flex;
      flex-wrap: wrap;
      align-items: center;
      justify-content: space-between;
      gap: 1.75rem;
    }

    .saas-profile-hero-bg {
      position: absolute;
      inset-inline-end: -25px;
      bottom: -35px;
      width: 240px;
      height: 240px;
      opacity: 0.12;
      pointer-events: none;
    }

    .saas-hero-user-flex {
      display: flex;
      align-items: center;
      gap: 1.5rem;
      z-index: 2;
      flex: 1;
      min-width: 290px;
    }

    .saas-avatar-box {
      position: relative;
      flex-shrink: 0;
    }

    .saas-avatar {
      width: 92px;
      height: 92px;
      border-radius: 50%;
      background: #0E4D34;
      border: 3px solid #C5A869;
      color: #FFFFFF;
      display: flex;
      align-items: center;
      justify-content: center;
      font-size: 2.3rem;
      font-weight: 700;
      overflow: hidden;
      box-shadow: 0 6px 18px rgba(0, 0, 0, 0.35);
    }

    .saas-avatar img {
      width: 100%;
      height: 100%;
      object-fit: cover;
    }

    .saas-avatar-btn {
      position: absolute;
      bottom: 0;
      inset-inline-end: 0;
      width: 32px;
      height: 32px;
      border-radius: 50%;
      background: #C5A869;
      color: #072C1E;
      border: 2px solid #FFFFFF;
      display: flex;
      align-items: center;
      justify-content: center;
      cursor: pointer;
      box-shadow: 0 2px 8px rgba(0,0,0,0.3);
      transition: all 0.2s ease;
    }
    .saas-avatar-btn:hover {
      background: #D8BD7E;
      transform: scale(1.08);
    }

    .saas-user-meta {
      display: flex;
      flex-direction: column;
      gap: 0.35rem;
    }

    .saas-user-name {
      font-size: 1.65rem;
      font-weight: 800;
      color: #FFFFFF;
      margin: 0;
      line-height: 1.25;
    }

    .saas-badges-row {
      display: flex;
      flex-wrap: wrap;
      align-items: center;
      gap: 0.6rem;
      margin-top: 0.25rem;
    }

    .saas-role-badge {
      display: inline-flex;
      align-items: center;
      gap: 0.35rem;
      padding: 0.25rem 0.75rem;
      border-radius: 999px;
      background: rgba(197, 168, 105, 0.22);
      border: 1px solid rgba(197, 168, 105, 0.5);
      color: #E6C875;
      font-size: 0.8rem;
      font-weight: 700;
    }

    .saas-status-badge {
      display: inline-flex;
      align-items: center;
      gap: 0.4rem;
      padding: 0.25rem 0.75rem;
      border-radius: 999px;
      background: rgba(34, 197, 94, 0.18);
      border: 1px solid rgba(34, 197, 94, 0.45);
      color: #86EFAC;
      font-size: 0.8rem;
      font-weight: 700;
    }

    .saas-status-dot {
      width: 7px;
      height: 7px;
      border-radius: 50%;
      background: #4ADE80;
      box-shadow: 0 0 6px #4ADE80;
    }

    .saas-join-pill {
      display: inline-flex;
      align-items: center;
      gap: 0.4rem;
      color: rgba(255, 255, 255, 0.75);
      font-size: 0.82rem;
      margin-top: 0.2rem;
    }

    .saas-hero-actions {
      display: flex;
      flex-wrap: wrap;
      align-items: center;
      gap: 0.75rem;
      z-index: 2;
    }

    .saas-hero-btn {
      display: inline-flex;
      align-items: center;
      gap: 0.5rem;
      padding: 0.65rem 1.15rem;
      border-radius: 10px;
      font-size: 0.88rem;
      font-weight: 700;
      cursor: pointer;
      transition: all 0.2s ease;
      text-decoration: none;
      border: none;
    }

    .saas-hero-btn-primary {
      background: #C5A869;
      color: #072C1E;
    }
    .saas-hero-btn-primary:hover {
      background: #D8BD7E;
      transform: translateY(-1px);
    }

    .saas-hero-btn-secondary {
      background: rgba(255, 255, 255, 0.12);
      color: #FFFFFF;
      border: 1px solid rgba(255, 255, 255, 0.25);
    }
    .saas-hero-btn-secondary:hover {
      background: rgba(255, 255, 255, 0.2);
      transform: translateY(-1px);
    }

    /* 2. Structured Two-Column SaaS Grid */
    .saas-two-col-grid {
      display: grid;
      grid-template-columns: 1.6fr 1fr;
      gap: 1.75rem;
      align-items: start;
    }

    @media (max-width: 991px) {
      .saas-two-col-grid {
        grid-template-columns: 1fr;
      }
    }

    .saas-col-stack {
      display: flex;
      flex-direction: column;
      gap: 1.75rem;
    }

    /* 3. Modern Card Design */
    .saas-card {
      background: var(--bg-surface, #FFFFFF);
      border: 1px solid var(--border-color, #E2EAE6);
      border-radius: 14px;
      padding: 1.75rem;
      box-shadow: 0 3px 12px rgba(0, 0, 0, 0.025);
      transition: border-color 0.2s ease, box-shadow 0.2s ease;
    }
    .saas-card:hover {
      border-color: rgba(197, 168, 105, 0.45);
      box-shadow: 0 6px 20px rgba(0, 0, 0, 0.04);
    }

    .saas-card-header {
      display: flex;
      align-items: center;
      justify-content: space-between;
      gap: 1rem;
      margin-bottom: 1.25rem;
      padding-bottom: 0.85rem;
      border-bottom: 1px solid var(--border-color, #E2EAE6);
    }

    .saas-card-title-group {
      display: flex;
      align-items: center;
      gap: 0.65rem;
    }

    .saas-card-icon {
      width: 36px;
      height: 36px;
      border-radius: 9px;
      background: rgba(14, 77, 52, 0.08);
      color: var(--primary, #0E4D34);
      display: flex;
      align-items: center;
      justify-content: center;
      flex-shrink: 0;
    }

    .saas-card-title {
      font-size: 1.12rem;
      font-weight: 800;
      color: var(--text-main, #14201B);
      margin: 0;
    }

    .saas-card-subtitle {
      font-size: 0.82rem;
      color: var(--text-secondary, #64748B);
      margin: 0.15rem 0 0 0;
    }

    /* 4. Key-Value Row Presentations */
    .saas-kv-list {
      display: flex;
      flex-direction: column;
      gap: 0.85rem;
    }

    .saas-kv-row {
      display: flex;
      justify-content: space-between;
      align-items: center;
      padding: 0.85rem 1rem;
      border-radius: 9px;
      background: var(--bg-body, #F8FAF9);
      border: 1px solid var(--border-color, #E2EAE6);
      gap: 1rem;
    }

    .saas-kv-label {
      display: flex;
      align-items: center;
      gap: 0.5rem;
      font-size: 0.86rem;
      font-weight: 600;
      color: var(--text-secondary, #64748B);
    }

    .saas-kv-value {
      font-size: 0.95rem;
      font-weight: 700;
      color: var(--text-main, #14201B);
      text-align: end;
    }

    /* 5. Forms & Inputs */
    .saas-form-stack {
      display: flex;
      flex-direction: column;
      gap: 1rem;
    }

    .saas-form-group {
      display: flex;
      flex-direction: column;
      gap: 0.35rem;
    }

    .saas-form-label {
      font-size: 0.86rem;
      font-weight: 700;
      color: var(--text-main, #14201B);
    }

    .saas-actions-bar {
      display: flex;
      align-items: center;
      gap: 0.75rem;
      margin-top: 0.5rem;
    }

    /* 6. Locked Identity Notice Banner */
    .saas-lock-banner {
      display: flex;
      align-items: flex-start;
      gap: 0.75rem;
      padding: 0.9rem 1rem;
      border-radius: 9px;
      background: rgba(197, 168, 105, 0.1);
      border: 1px dashed #C5A869;
      color: var(--text-main, #14201B);
      font-size: 0.84rem;
      line-height: 1.55;
      margin-top: 1rem;
    }

    /* 7. Institutional Charter / Security Box */
    .saas-charter-box {
      background: linear-gradient(135deg, rgba(14, 77, 52, 0.05) 0%, rgba(197, 168, 105, 0.08) 100%);
      border: 1px solid rgba(14, 77, 52, 0.15);
      border-radius: 12px;
      padding: 1.25rem 1.35rem;
    }

    .saas-charter-header {
      display: flex;
      align-items: center;
      gap: 0.6rem;
      font-weight: 800;
      color: var(--primary, #0E4D34);
      margin-bottom: 0.5rem;
      font-size: 0.95rem;
    }

    .saas-charter-text {
      font-size: 0.85rem;
      color: var(--text-secondary, #475569);
      line-height: 1.6;
      margin: 0;
    }

    /* Dark Mode Adjustments */
    [data-theme="dark"] .saas-card {
      background: #14231E;
      border-color: rgba(255, 255, 255, 0.08);
    }
    [data-theme="dark"] .saas-card-header {
      border-color: rgba(255, 255, 255, 0.08);
    }
    [data-theme="dark"] .saas-card-title {
      color: #FFFFFF;
    }
    [data-theme="dark"] .saas-kv-row {
      background: #0B1914;
      border-color: rgba(255, 255, 255, 0.06);
    }
    [data-theme="dark"] .saas-kv-value {
      color: #E2E8F0;
    }
    [data-theme="dark"] .saas-charter-box {
      background: rgba(14, 77, 52, 0.2);
      border-color: rgba(197, 168, 105, 0.3);
    }
    [data-theme="dark"] .saas-charter-header {
      color: #E6C875;
    }
    [data-theme="dark"] .saas-charter-text {
      color: #CBD5E1;
    }
    [data-theme="dark"] .saas-lock-banner {
      background: rgba(197, 168, 105, 0.15);
      color: #F1F5F9;
    }
  </style>
</head>
<body>

<div class="req-app-layout">
  <!-- Authenticated Sidebar -->
  <?php require __DIR__ . '/requester/includes/sidebar.php'; ?>

  <!-- Main Viewport -->
  <div class="req-main-viewport">
    <!-- Authenticated Topbar -->
    <?php require __DIR__ . '/requester/includes/topbar.php'; ?>

    <!-- Main Content Canvas -->
    <main class="req-content-canvas saas-account-canvas" id="mainContent">

      <!-- Flash Notifications -->
      <?php if ($flashSuccess = Session::getFlash('success')): ?>
        <div class="req-alert req-alert-success" role="alert" style="margin-bottom:1.5rem;">
          <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path>
            <polyline points="22 4 12 14.01 9 11.01"></polyline>
          </svg>
          <div><?= e($flashSuccess) ?></div>
        </div>
      <?php endif; ?>

      <?php if ($flashError = Session::getFlash('error')): ?>
        <div class="req-alert req-alert-danger" role="alert" style="margin-bottom:1.5rem;">
          <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <circle cx="12" cy="12" r="10"></circle>
            <line x1="12" y1="8" x2="12" y2="12"></line>
            <line x1="12" y1="16" x2="12.01" y2="16"></line>
          </svg>
          <div><?= e($flashError) ?></div>
        </div>
      <?php endif; ?>

      <!-- ======================================================================
           1. HERO / PROFILE SUMMARY CARD (Enterprise SaaS Header)
           ====================================================================== -->
      <section class="saas-profile-hero" aria-label="<?= e(__('account_summary_heading')) ?>">
        <img src="<?= asset_url('images/kaaba-mecca.svg') ?>" class="saas-profile-hero-bg" alt="" aria-hidden="true" />
        
        <div class="saas-hero-user-flex">
          <div class="saas-avatar-box">
            <div class="saas-avatar" id="currentProfileAvatar">
              <?php if ($hasValidPhoto): ?>
                <img src="<?= asset_url($userPhoto) ?>" alt="<?= e($userName) ?>" class="req-account-avatar-img">
              <?php else: ?>
                <span class="req-account-avatar-initials"><?= e($userInitials) ?></span>
              <?php endif; ?>
            </div>
            <!-- Photo Edit Button -->
            <button type="button" class="saas-avatar-btn" id="openPhotoModalBtn" title="<?= e(__('account_btn_change_photo')) ?>" aria-label="<?= e(__('account_btn_change_photo')) ?>">
              <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.3" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M23 19a2 2 0 0 1-2 2H3a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h4l2-3h6l2 3h4a2 2 0 0 1 2 2z"></path>
                <circle cx="12" cy="13" r="4"></circle>
              </svg>
            </button>
          </div>

          <div class="saas-user-meta">
            <h1 class="saas-user-name"><?= e($userName) ?></h1>
            <div class="saas-badges-row">
              <span class="saas-role-badge">
                <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path><circle cx="12" cy="7" r="4"></circle></svg>
                <span><?= e(role_display_name('requester')) ?></span>
              </span>

              <span class="saas-status-badge">
                <span class="saas-status-dot"></span>
                <span><?= e($statusLabel) ?></span>
              </span>
            </div>

            <div class="saas-join-pill">
              <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <rect x="3" y="4" width="18" height="18" rx="2" ry="2"></rect>
                <line x1="16" y1="2" x2="16" y2="6"></line>
                <line x1="8" y1="2" x2="8" y2="6"></line>
                <line x1="3" y1="10" x2="21" y2="10"></line>
              </svg>
              <span><?= e(__('account_created_at_label')) ?>: <?= e(format_date($user['created_at'], 'Y/m/d')) ?></span>
            </div>
          </div>
        </div>

        <div class="saas-hero-actions">
          <button type="button" class="saas-hero-btn saas-hero-btn-primary" id="editProfileBtn">
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
              <path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"></path>
              <path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"></path>
            </svg>
            <span><?= e(__('account_btn_edit')) ?></span>
          </button>

          <button type="button" class="saas-hero-btn saas-hero-btn-secondary" id="togglePasswordBtn">
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
              <rect x="3" y="11" width="18" height="11" rx="2" ry="2"></rect>
              <path d="M7 11V7a5 5 0 0 1 10 0v4"></path>
            </svg>
            <span><?= e(__('account_change_password')) ?></span>
          </button>
        </div>
      </section>

      <!-- ======================================================================
           2. STRUCTURED ASYMMETRIC SAAS GRID (Primary vs Secondary)
           ====================================================================== -->
      <div class="saas-two-col-grid">

        <!-- PRIMARY COLUMN (Left / Main Stack) -->
        <div class="saas-col-stack">

          <!-- Card 1: Personal & Contact Information -->
          <div class="saas-card" id="personalInfoCard">
            <div class="saas-card-header">
              <div class="saas-card-title-group">
                <div class="saas-card-icon" aria-hidden="true">
                  <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path>
                    <circle cx="12" cy="7" r="4"></circle>
                  </svg>
                </div>
                <div>
                  <h2 class="saas-card-title"><?= e(__('account_personal_info_heading')) ?></h2>
                  <p class="saas-card-subtitle">بيانات الاتصال الأساسية للإشعارات وتنسيق النسك</p>
                </div>
              </div>
            </div>

            <!-- View Mode -->
            <div class="saas-kv-list" id="profileDisplayView">
              <div class="saas-kv-row">
                <span class="saas-kv-label">
                  <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path><circle cx="12" cy="7" r="4"></circle></svg>
                  <span><?= e(__('auth_full_name_label')) ?></span>
                </span>
                <span class="saas-kv-value"><?= e($user['full_name']) ?></span>
              </div>

              <div class="saas-kv-row">
                <span class="saas-kv-label">
                  <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"></path><polyline points="22,6 12,13 2,6"></polyline></svg>
                  <span><?= e(__('auth_email_label')) ?></span>
                </span>
                <span class="saas-kv-value" dir="ltr"><?= e($user['email']) ?></span>
              </div>

              <div class="saas-kv-row">
                <span class="saas-kv-label">
                  <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z"></path></svg>
                  <span><?= e(__('auth_phone_label')) ?></span>
                </span>
                <span class="saas-kv-value" dir="ltr"><?= e($user['phone_number']) ?></span>
              </div>
            </div>

            <!-- Edit Form (Toggled via JS) -->
            <form method="POST" action="<?= url('account.php') ?>" class="saas-form-stack" id="profileEditForm" style="display:none; flex-direction:column;">
              <?= csrf_field() ?>
              <input type="hidden" name="action" value="update_profile">

              <div class="saas-form-group">
                <label for="fullNameInput" class="saas-form-label"><?= e(__('auth_full_name_label')) ?> <span style="color:#DC2626;">*</span></label>
                <input type="text" id="fullNameInput" name="full_name" class="form-control" value="<?= e($user['full_name']) ?>" required maxlength="120">
              </div>

              <div class="saas-form-group">
                <label for="emailInput" class="saas-form-label"><?= e(__('auth_email_label')) ?> <span style="color:#DC2626;">*</span></label>
                <input type="email" id="emailInput" name="email" class="form-control" value="<?= e($user['email']) ?>" required maxlength="120" dir="ltr">
              </div>

              <div class="saas-form-group">
                <label for="phoneInput" class="saas-form-label"><?= e(__('auth_phone_label')) ?> <span style="color:#DC2626;">*</span></label>
                <input type="tel" id="phoneInput" name="phone_number" class="form-control" value="<?= e($user['phone_number']) ?>" required maxlength="30" dir="ltr">
              </div>

              <div class="saas-actions-bar">
                <button type="submit" class="btn btn-gold btn-md" style="font-weight:700;"><?= e(__('account_btn_save')) ?></button>
                <button type="button" class="btn btn-outline btn-md" id="cancelProfileBtn"><?= e(__('account_btn_cancel')) ?></button>
              </div>
            </form>
          </div>

          <!-- Card 2: Security & Password Management -->
          <div class="saas-card" id="securityCard">
            <div class="saas-card-header">
              <div class="saas-card-title-group">
                <div class="saas-card-icon" aria-hidden="true">
                  <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <rect x="3" y="11" width="18" height="11" rx="2" ry="2"></rect>
                    <path d="M7 11V7a5 5 0 0 1 10 0v4"></path>
                  </svg>
                </div>
                <div>
                  <h2 class="saas-card-title"><?= e(__('account_security_heading')) ?></h2>
                  <p class="saas-card-subtitle"><?= e(__('account_security_desc')) ?></p>
                </div>
              </div>
            </div>

            <div id="passwordStaticInfo" style="margin-bottom:1rem;">
              <p style="font-size:0.9rem; color:var(--text-secondary, #64748B); margin:0 0 1rem 0; line-height:1.6;">
                لحماية حسابك ومستنداتك الشرعية، يُنصح باستخدام كلمة مرور قوية وفريدة لا تقل عن 8 خانات وتحتوي على مزيج من الأحرف والأرقام.
              </p>
            </div>

            <!-- Password Change Form (Toggled via JS) -->
            <form method="POST" action="<?= url('account.php') ?>" class="saas-form-stack" id="passwordChangeForm" style="display:none; flex-direction:column;">
              <?= csrf_field() ?>
              <input type="hidden" name="action" value="change_password">

              <div class="saas-form-group">
                <label for="currentPasswordInput" class="saas-form-label"><?= e(__('account_current_password')) ?> <span style="color:#DC2626;">*</span></label>
                <input type="password" id="currentPasswordInput" name="current_password" class="form-control" autocomplete="current-password" required>
              </div>

              <div class="saas-form-group">
                <label for="newPasswordInput" class="saas-form-label"><?= e(__('account_new_password')) ?> <span style="color:#DC2626;">*</span></label>
                <input type="password" id="newPasswordInput" name="new_password" class="form-control" autocomplete="new-password" required minlength="8">
              </div>

              <div class="saas-form-group">
                <label for="confirmPasswordInput" class="saas-form-label"><?= e(__('account_confirm_password')) ?> <span style="color:#DC2626;">*</span></label>
                <input type="password" id="confirmPasswordInput" name="new_password_confirmation" class="form-control" autocomplete="new-password" required minlength="8">
              </div>

              <div class="saas-actions-bar">
                <button type="submit" class="btn btn-gold btn-md" style="font-weight:700;"><?= e(__('account_btn_save')) ?></button>
                <button type="button" class="btn btn-outline btn-md" id="cancelPasswordBtn"><?= e(__('account_btn_cancel')) ?></button>
              </div>
            </form>
          </div>

          <!-- Card 3: Platform Trust & Sharia Charter -->
          <div class="saas-charter-box">
            <div class="saas-charter-header">
              <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"></path></svg>
              <span>ميثاق الأمانة والرقابة الشرعية لمنصة إنابة</span>
            </div>
            <p class="saas-charter-text">
              تخضع جميع طلبات العمرة بالإنابة والتوثيقات المرفوعة لرقابة شرعية متخصصة بإشراف مؤدين معتمدين بمكة المكرمة. أموالك محفوظة في حساب ضمان وسيط (Escrow) حتى إتمام كامل الأركان والمناسك بنجاح ومصادقة الشهادة رسمياً.
            </p>
          </div>

        </div>

        <!-- SECONDARY COLUMN (Right / Metadata Stack) -->
        <div class="saas-col-stack">

          <!-- Card 4: Government Identity (LOCKED / VERIFIED) -->
          <div class="saas-card" id="identityCard">
            <div class="saas-card-header">
              <div class="saas-card-title-group">
                <div class="saas-card-icon" style="background:rgba(197, 168, 105, 0.12); color:#C5A869;" aria-hidden="true">
                  <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <rect x="3" y="4" width="18" height="16" rx="2"></rect>
                    <line x1="7" y1="8" x2="17" y2="8"></line>
                    <line x1="7" y1="12" x2="17" y2="12"></line>
                    <line x1="7" y1="16" x2="11" y2="16"></line>
                  </svg>
                </div>
                <div>
                  <h2 class="saas-card-title"><?= e(__('account_identity_info_heading')) ?></h2>
                  <p class="saas-card-subtitle">سجل الهوية المعتمد رسمياً بالنظام</p>
                </div>
              </div>
              <span class="badge badge-success" style="font-size:0.75rem; padding:0.25rem 0.65rem;">
                🛡️ موثق
              </span>
            </div>

            <div class="saas-kv-list">
              <div class="saas-kv-row">
                <span class="saas-kv-label">
                  <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path><polyline points="14 2 14 8 20 8"></polyline></svg>
                  <span><?= e(__('auth_identity_type_label')) ?></span>
                </span>
                <span class="saas-kv-value"><?= e($idTypeLabel) ?></span>
              </div>

              <div class="saas-kv-row">
                <span class="saas-kv-label">
                  <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="16" rx="2"></rect><line x1="7" y1="8" x2="17" y2="8"></line></svg>
                  <span><?= e(__('auth_identity_number_label')) ?></span>
                </span>
                <span class="saas-kv-value" style="font-family:monospace; direction:ltr;"><?= e($user['identity_number']) ?></span>
              </div>

              <div class="saas-kv-row">
                <span class="saas-kv-label">
                  <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"></circle><line x1="2" y1="12" x2="22" y2="12"></line><path d="M12 2a15.3 15.3 0 0 1 4 10 15.3 15.3 0 0 1-4 10 15.3 15.3 0 0 1-4-10 15.3 15.3 0 0 1 4-10z"></path></svg>
                  <span><?= e(__('account_identity_country')) ?></span>
                </span>
                <span class="saas-kv-value"><?= e($countryDisplay) ?></span>
              </div>
            </div>

            <!-- Immutability Security Lock Notice -->
            <div class="saas-lock-banner">
              <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="#C5A869" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" style="flex-shrink:0; margin-top:0.1rem;" aria-hidden="true">
                <rect x="3" y="11" width="18" height="11" rx="2" ry="2"></rect>
                <path d="M7 11V7a5 5 0 0 1 10 0v4"></path>
              </svg>
              <span><?= e(__('account_identity_locked_notice')) ?></span>
            </div>
          </div>

          <!-- Card: Guidelines & Tips -->
          <div class="saas-card" id="guidelinesCard">
            <div class="saas-card-header">
              <div class="saas-card-title-group">
                <div class="saas-card-icon" aria-hidden="true">
                  <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <circle cx="12" cy="12" r="10"></circle>
                    <line x1="12" y1="16" x2="12" y2="12"></line>
                    <line x1="12" y1="8" x2="12.01" y2="8"></line>
                  </svg>
                </div>
                <div>
                  <h2 class="saas-card-title"><?= e(__('account_guidelines_heading')) ?></h2>
                  <p class="saas-card-subtitle">إرشادات هامة لإدارة حسابك بأمان</p>
                </div>
              </div>
            </div>

            <ul style="list-style:none; padding:0; margin:0; display:flex; flex-direction:column; gap:0.75rem; font-size:0.86rem; color:var(--text-secondary, #475569); line-height:1.55;">
              <li style="display:flex; align-items:flex-start; gap:0.5rem;">
                <span style="color:#0E4D34; font-weight:bold;">✓</span>
                <span><?= e(__('account_guide_1')) ?></span>
              </li>
              <li style="display:flex; align-items:flex-start; gap:0.5rem;">
                <span style="color:#0E4D34; font-weight:bold;">✓</span>
                <span><?= e(__('account_guide_2')) ?></span>
              </li>
              <li style="display:flex; align-items:flex-start; gap:0.5rem;">
                <span style="color:#0E4D34; font-weight:bold;">✓</span>
                <span><?= e(__('account_guide_3')) ?></span>
              </li>
              <li style="display:flex; align-items:flex-start; gap:0.5rem;">
                <span style="color:#0E4D34; font-weight:bold;">✓</span>
                <span><?= e(__('account_guide_4')) ?></span>
              </li>
            </ul>
          </div>

        </div>

      </div>

    </main>
  </div>
</div>

<!-- ==========================================================================
     3. PROFILE PHOTO MANAGEMENT MODAL (Upload, Live Preview, Remove)
     ========================================================================== -->
<div class="req-modal-backdrop" id="photoModalBackdrop" style="display:none;" aria-hidden="true">
  <div class="req-modal-dialog" role="dialog" aria-modal="true" aria-labelledby="photoModalTitle">
    <div class="req-modal-header">
      <h3 class="req-modal-title" id="photoModalTitle"><?= e(__('account_photo_upload_dialog_title')) ?></h3>
      <button type="button" class="req-modal-close-btn" id="closePhotoModalBtn" aria-label="Close">&times;</button>
    </div>

    <div class="req-modal-body">
      <!-- Live Client-Side Image Preview -->
      <div class="req-photo-preview-wrap">
        <div class="req-photo-preview-circle" id="modalPreviewCircle">
          <?php if ($hasValidPhoto): ?>
            <img src="<?= asset_url($userPhoto) ?>" alt="" id="photoPreviewImg" class="req-photo-preview-img">
          <?php else: ?>
            <span class="req-photo-preview-initials" id="photoPreviewInitials"><?= e($userInitials) ?></span>
            <img src="" alt="" id="photoPreviewImg" class="req-photo-preview-img" style="display:none;">
          <?php endif; ?>
        </div>
        <p class="req-photo-preview-note" id="photoPreviewNote" style="display:none;">معاينة فقط — اضغط حفظ لاعتماد الصورة</p>
      </div>

      <!-- Upload / Replace Form -->
      <form method="POST" action="<?= url('account.php') ?>" enctype="multipart/form-data" id="photoUploadForm">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="update_photo">

        <div class="form-group">
          <label for="profilePhotoInput" class="form-label"><?= e(__('account_btn_change_photo')) ?></label>
          <input type="file" id="profilePhotoInput" name="profile_photo" class="form-control" accept="image/jpeg,image/png,image/webp" required>
          <small class="form-text req-photo-hint"><?= e(__('account_photo_hint')) ?></small>
        </div>

        <div class="req-modal-footer">
          <button type="submit" class="btn btn-gold btn-md" id="savePhotoBtn" disabled><?= e(__('account_btn_save')) ?></button>
          <button type="button" class="btn btn-outline btn-md" id="cancelPhotoModalBtn"><?= e(__('account_btn_cancel')) ?></button>
        </div>
      </form>

      <!-- Separate Photo Removal Form -->
      <?php if ($hasValidPhoto): ?>
        <div class="req-photo-remove-divider" style="margin:1.25rem 0; border-top:1px dashed #E2EAE6;"></div>
        <form method="POST" action="<?= url('account.php') ?>" id="photoRemoveForm" onsubmit="return confirm('هل أنت متأكد من رغبتك في حذف الصورة الشخصية؟');">
          <?= csrf_field() ?>
          <input type="hidden" name="action" value="remove_photo">
          <button type="submit" class="btn btn-danger-outline btn-sm req-btn-remove-photo" style="width:100%; justify-content:center;">
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
              <polyline points="3 6 5 6 21 6"></polyline>
              <path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path>
            </svg>
            <span><?= e(__('account_btn_remove_photo')) ?></span>
          </button>
        </form>
      <?php endif; ?>
    </div>
  </div>
</div>

<script src="<?= asset_url('js/requester.js') ?>"></script>
</body>
</html>
