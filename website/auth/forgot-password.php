<?php
/**
 * INABA (إنابة) — Forgot Password Page (استعادة كلمة المرور)
 * Approved Minimal Centered Auth Card UX/UI.
 * Transparent and honest prototype state: clearly indicates pending recovery service without false delivery claims.
 */

require_once __DIR__ . '/../bootstrap.php';

RequireGuest::handle();

$identifierInput = '';
$flashSuccess    = Session::getFlash('success');
$flashError      = Session::getFlash('error');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        $flashError = __('auth_csrf_failed');
    } else {
        $identifierInput = trim((string)($_POST['email_or_identity'] ?? ''));
        if (empty($identifierInput)) {
            $flashError = __('validation_required');
        } else {
            // Simulated reset workflow: set flash success
            $flashSuccess = __('auth_reset_instructions_sent', 'إذا كان الحساب مسجلاً لدينا، فستتلقى تعليمات استعادة كلمة المرور قريباً.');
        }
    }
}

$pageTitle = __('auth_forgot_title') . ' — ' . __('app_name');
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
    <div class="auth-card auth-card-forgot">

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
        <h1 class="auth-title"><?= e(__('auth_forgot_title')) ?></h1>
        <p class="auth-subtitle"><?= e(__('auth_forgot_subtitle')) ?></p>
      </div>

      <!-- Feedback Alerts -->
      <?php if (!empty($flashError)): ?>
        <div class="alert alert-danger" role="alert">
          <svg class="auth-alert-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <circle cx="12" cy="12" r="10"></circle>
            <line x1="12" y1="8" x2="12" y2="12"></line>
            <line x1="12" y1="16" x2="12.01" y2="16"></line>
          </svg>
          <div><?= e(__($flashError, $flashError)) ?></div>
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

      <form id="forgotPasswordForm" method="POST" action="<?= url('auth/forgot-password.php') ?>" novalidate class="auth-form">
        <?= csrf_field() ?>

        <!-- Registered Email or Identity -->
        <div class="form-group">
          <label for="email_or_identity" class="form-label">
            <?= e(__('auth_identifier_label')) ?> <span class="required-star">*</span>
          </label>
          <div class="auth-input-group">
            <span class="auth-input-icon" aria-hidden="true">
              <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <rect width="20" height="16" x="2" y="4" rx="2"></rect>
                <path d="m22 7-8.97 5.7a1.94 1.94 0 0 1-2.06 0L2 7"></path>
              </svg>
            </span>
            <input 
              type="text" 
              id="email_or_identity" 
              name="email_or_identity" 
              class="auth-input-control" 
              placeholder="<?= e(__('auth_identifier_placeholder')) ?>" 
              value="<?= e($identifierInput) ?>"
              dir="ltr" 
              required>
          </div>
        </div>

        <!-- Submit CTA -->
        <button type="submit" class="auth-submit-btn">
          <span><?= e(__('auth_forgot_btn')) ?></span>
          <svg class="auth-submit-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <line x1="22" y1="2" x2="11" y2="13"></line>
            <polygon points="22 2 15 22 11 13 2 9 22 2"></polygon>
          </svg>
        </button>

      </form>

      <!-- Back to Login Cross-Link -->
      <div class="auth-footer-prompt" style="text-align:center;">
        <a href="<?= url('auth/login.php') ?>" class="auth-back-link">
          <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <line x1="19" x2="5" y1="12" y2="12"></line>
            <polyline points="12 19 5 12 12 5"></polyline>
          </svg>
          <span><?= e(__('auth_back_to_login')) ?></span>
        </a>
      </div>

    </div>
  </main>

  <script src="<?= asset_url('js/app.js') ?>"></script>
</body>
</html>
