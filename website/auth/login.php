<?php
/**
 * INABA (إنابة) — Login Page (تسجيل الدخول)
 * Approved Minimal Centered Auth Card UX/UI.
 * Preserves authentication logic, CSRF protection, accepted identifiers, session handling, and redirects.
 */

require_once __DIR__ . '/../bootstrap.php';

// Guest-only middleware: redirect authenticated users to account landing
RequireGuest::handle();

$authService  = new AuthService();
$identifier   = '';
$errorMessage = null;

// Handle Form Submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        $errorMessage = __('auth_csrf_failed');
    } else {
        $identifier = trim((string)($_POST['login_identifier'] ?? ''));
        $password   = (string)($_POST['password'] ?? '');

        $result = $authService->attemptLogin($identifier, $password);

        if ($result['success']) {
            if (Auth::hasRole('admin') || Auth::hasRole('supervisor')) {
                header('Location: ' . url('admin/index.php'));
            } elseif (RequirePerformer::isApprovedPerformer(Auth::id())) {
                header('Location: ' . url('performer/index.php'));
            } elseif (Auth::hasRole('requester')) {
                header('Location: ' . url('requester/index.php'));
            } else {
                header('Location: ' . url('account.php'));
            }
            exit;
        } else {
            $errorMessage = __($result['error'] ?? 'auth_invalid_credentials');
        }
    }
}

// Flash messages
$flashError   = Session::getFlash('error');
$flashSuccess = Session::getFlash('success');
$flashInfo    = Session::getFlash('info');

// Suppress any logout-success notification while preserving all other system messages
$logoutMessages = [
    'auth_logged_out_success',
    __('auth_logged_out_success'),
    'تم تسجيل الخروج بنجاح.',
    'You have been signed out successfully.',
    'Anda telah berhasil keluar.',
    'آپ کامیابی کے ساتھ لاگ آؤٹ ہو چکے ہیں۔',
];
if ($flashInfo !== null && in_array($flashInfo, $logoutMessages, true)) {
    $flashInfo = null;
}
if ($flashSuccess !== null && in_array($flashSuccess, $logoutMessages, true)) {
    $flashSuccess = null;
}

if ($flashError && !$errorMessage) {
    $errorMessage = $flashError;
}

$pageTitle = __('auth_login_title') . ' — ' . __('app_name');
?>
<!DOCTYPE html>
<html lang="<?= e(current_locale()) ?>" dir="<?= e(current_direction()) ?>" data-theme="light">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="description" content="<?= e(__('meta_description')) ?>">
  <title><?= e($pageTitle) ?></title>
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
  <link rel="stylesheet" href="<?= asset_url('css/pages.css') ?>">
  <link rel="stylesheet" href="<?= asset_url('css/auth.css') ?>">
</head>

<body class="auth-page-body">
  <!-- Accessibility Skip Link -->
  <a href="#mainContent" class="skip-link"><?= e(__('skip_to_content')) ?></a>

  <!-- Top Utility Bar: 4-Language Selector + Theme Toggle -->
  <header class="auth-top-nav">
    <div class="lang-dropdown-wrapper" id="langDropdownWrapper">
      <button type="button" class="icon-btn lang-globe-btn" id="langDropdownTrigger" aria-label="<?= e(__('lang_switch_label')) ?>" aria-haspopup="true" aria-expanded="false" title="<?= e(__('lang_switch_label')) ?>">
        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
          <circle cx="12" cy="12" r="10"></circle>
          <line x1="2" y1="12" x2="22" y2="12"></line>
          <path d="M12 2a15.3 15.3 0 0 1 4 10 15.3 15.3 0 0 1-4 10 15.3 15.3 0 0 1-4-10 15.3 15.3 0 0 1 4-10z"></path>
        </svg>
      </button>
      <div class="lang-dropdown-menu" id="langDropdownMenu" role="menu">
        <a href="<?= switch_lang_url('ar') ?>" class="lang-menu-item <?= (current_locale() === 'ar') ? 'active' : '' ?>" role="menuitem">
          <span class="lang-code-tag">AR</span>
          <span class="lang-title">العربية</span>
          <?php if (current_locale() === 'ar'): ?>
            <span class="lang-check" aria-hidden="true">✓</span>
          <?php endif; ?>
        </a>
        <a href="<?= switch_lang_url('en') ?>" class="lang-menu-item <?= (current_locale() === 'en') ? 'active' : '' ?>" role="menuitem">
          <span class="lang-code-tag">EN</span>
          <span class="lang-title">English</span>
          <?php if (current_locale() === 'en'): ?>
            <span class="lang-check" aria-hidden="true">✓</span>
          <?php endif; ?>
        </a>
        <a href="<?= switch_lang_url('ur') ?>" class="lang-menu-item <?= (current_locale() === 'ur') ? 'active' : '' ?>" role="menuitem">
          <span class="lang-code-tag">UR</span>
          <span class="lang-title">اردو</span>
          <?php if (current_locale() === 'ur'): ?>
            <span class="lang-check" aria-hidden="true">✓</span>
          <?php endif; ?>
        </a>
        <a href="<?= switch_lang_url('id') ?>" class="lang-menu-item <?= (current_locale() === 'id') ? 'active' : '' ?>" role="menuitem">
          <span class="lang-code-tag">ID</span>
          <span class="lang-title">Bahasa Indonesia</span>
          <?php if (current_locale() === 'id'): ?>
            <span class="lang-check" aria-hidden="true">✓</span>
          <?php endif; ?>
        </a>
      </div>
    </div>
    <button type="button" class="icon-btn theme-toggle-btn" id="themeToggleBtn" aria-label="تبديل الوضع الليلي / Switch Theme" title="تبديل الوضع الليلي / Switch Theme">
      <svg class="theme-icon-moon" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
        <path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z"></path>
      </svg>
      <svg class="theme-icon-sun" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
        <circle cx="12" cy="12" r="5"></circle>
        <line x1="12" y1="1" x2="12" y2="3"></line>
        <line x1="12" y1="21" x2="12" y2="23"></line>
        <line x1="4.22" y1="4.22" x2="5.64" y2="5.64"></line>
        <line x1="18.36" y1="18.36" x2="19.78" y2="19.78"></line>
        <line x1="1" y1="12" x2="3" y2="12"></line>
        <line x1="21" y1="12" x2="23" y2="12"></line>
        <line x1="4.22" y1="19.78" x2="5.64" y2="18.36"></line>
        <line x1="18.36" y1="5.64" x2="19.78" y2="4.22"></line>
      </svg>
    </button>
  </header>

  <main class="auth-minimal-page" id="mainContent">
    <div class="auth-card auth-card-login">

      <!-- Top Restrained Brand Emblem & Wordmark (Official Logo + Single Localized Name) -->
      <div class="auth-card-brand">
        <a href="<?= url('index.php') ?>" class="auth-brand-logo" aria-label="<?= e(__('brand_name', __('app_name'))) ?>">
          <span class="brand-emblem" aria-hidden="true">
            <img src="<?= asset_url('images/inaba-logo-official.webp') ?>" alt="<?= e(__('brand_name', __('app_name'))) ?>" class="brand-official-logo" loading="eager" decoding="async">
          </span>
          <span class="brand-text">
            <span class="brand-name"><?= e(__('brand_name', __('app_name'))) ?></span>
          </span>
        </a>
      </div>

      <!-- Heading & Subtitle -->
      <div class="auth-header">
        <h1 class="auth-title"><?= e(__('auth_login_title')) ?></h1>
        <p class="auth-subtitle"><?= e(__('auth_login_subtitle')) ?></p>
      </div>

      <!-- Feedback Alerts -->
      <?php if (!empty($errorMessage)): ?>
        <div class="alert alert-danger" role="alert">
          <svg class="auth-alert-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <circle cx="12" cy="12" r="10"></circle>
            <line x1="12" y1="8" x2="12" y2="12"></line>
            <line x1="12" y1="16" x2="12.01" y2="16"></line>
          </svg>
          <div><?= e(__($errorMessage, $errorMessage)) ?></div>
        </div>
      <?php endif; ?>

      <?php if (!empty($flashSuccess)): ?>
        <div class="alert alert-success" role="alert">
          <svg class="auth-alert-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <circle cx="12" cy="12" r="10"></circle>
            <polyline points="9 12 11 14 15 10"></polyline>
          </svg>
          <div><?= e(__($flashSuccess, $flashSuccess)) ?></div>
        </div>
      <?php endif; ?>

      <?php if (!empty($flashInfo)): ?>
        <div class="alert alert-info" role="alert">
          <svg class="auth-alert-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <circle cx="12" cy="12" r="10"></circle>
            <line x1="12" y1="16" x2="12" y2="12"></line>
            <line x1="12" y1="8" x2="12.01" y2="8"></line>
          </svg>
          <div><?= e(__($flashInfo, $flashInfo)) ?></div>
        </div>
      <?php endif; ?>

      <!-- Login Form -->
      <form action="<?= url('auth/login.php') ?>" method="POST" novalidate class="auth-form">
        <?= csrf_field() ?>

        <!-- Login Identifier (Email, National ID, Iqama, Passport) -->
        <div class="form-group">
          <label for="login_identifier" class="form-label">
            <?= e(__('auth_identifier_label')) ?> <span class="required-star">*</span>
          </label>
          <div class="auth-input-group">
            <span class="auth-input-icon" aria-hidden="true">
              <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <path d="M19 21v-2a4 4 0 0 0-4-4H9a4 4 0 0 0-4 4v2"></path>
                <circle cx="12" cy="7" r="4"></circle>
              </svg>
            </span>
            <input 
              type="text" 
              id="login_identifier" 
              name="login_identifier" 
              class="auth-input-control" 
              placeholder="<?= e(__('auth_identifier_placeholder')) ?>" 
              value="<?= e($identifier) ?>"
              autocomplete="username" 
              required>
          </div>
        </div>

        <!-- Password with Show/Hide Toggle -->
        <div class="form-group">
          <label for="password" class="form-label">
            <?= e(__('auth_password_label')) ?> <span class="required-star">*</span>
          </label>
          <div class="auth-input-group">
            <span class="auth-input-icon" aria-hidden="true">
              <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <rect width="18" height="11" x="3" y="11" rx="2" ry="2"></rect>
                <path d="M7 11V7a5 5 0 0 1 10 0v4"></path>
              </svg>
            </span>
            <input 
              type="password" 
              id="password" 
              name="password" 
              class="auth-input-control auth-input-password" 
              placeholder="<?= e(__('auth_password_placeholder')) ?>" 
              autocomplete="current-password" 
              required>
            <button 
              type="button" 
              class="password-toggle-btn" 
              onclick="togglePasswordVisibility('password', this)"
              aria-label="<?= e(__('auth_password_label')) ?>">
              <svg class="icon-eye" viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M2 12s3-7 10-7 10 7 10 7-3 7-10 7-10-7-10-7Z"></path>
                <circle cx="12" cy="12" r="3"></circle>
              </svg>
              <svg class="icon-eye-off" style="display:none;" viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M9.88 9.88a3 3 0 1 0 4.24 4.24"></path>
                <path d="M10.73 5.08A10.43 10.43 0 0 1 12 5c7 0 10 7 10 7a13.16 13.16 0 0 1-1.67 2.68"></path>
                <path d="M6.61 6.61A13.526 13.526 0 0 0 2 12s3 7 10 7a9.74 9.74 0 0 0 5.39-1.61"></path>
                <line x1="2" x2="22" y1="2" y2="22"></line>
              </svg>
            </button>
          </div>
        </div>

        <!-- Remember Me & Forgot Password Row -->
        <div class="auth-remember-row">
          <label class="form-check">
            <input type="checkbox" id="remember_me" name="remember_me">
            <span class="form-check-label"><?= e(__('auth_remember_me')) ?></span>
          </label>
          <a href="<?= url('auth/forgot-password.php') ?>" class="auth-forgot-link">
            <?= e(__('auth_forgot_password')) ?>
          </a>
        </div>

        <!-- Submit CTA -->
        <button type="submit" class="auth-submit-btn">
          <span><?= e(__('auth_btn_login')) ?></span>
          <svg class="auth-submit-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <path d="M15 3h4a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-4"></path>
            <polyline points="10 17 15 12 10 7"></polyline>
            <line x1="15" y1="12" x2="3" y2="12"></line>
          </svg>
        </button>

      </form>

      <!-- Bottom Prompt: Create Account Link -->
      <div class="auth-footer-prompt">
        <span><?= e(__('auth_no_account')) ?></span>
        <a href="<?= url('auth/register.php') ?>"><?= e(__('auth_register_here')) ?></a>
      </div>

    </div>
  </main>

  <script>
    function togglePasswordVisibility(fieldId, btnEl) {
      var field = document.getElementById(fieldId);
      if (!field) return;
      var isPassword = field.type === 'password';
      field.type = isPassword ? 'text' : 'password';
      if (btnEl) {
        var eyeSvg = btnEl.querySelector('.icon-eye');
        var eyeOffSvg = btnEl.querySelector('.icon-eye-off');
        if (eyeSvg && eyeOffSvg) {
          eyeSvg.style.display = isPassword ? 'none' : 'block';
          eyeOffSvg.style.display = isPassword ? 'block' : 'none';
        }
      }
    }
  </script>
  <script src="<?= asset_url('js/app.js') ?>"></script>
</body>
</html>
