<?php
/**
 * INABA (إنابة) — Reset Password Page (تعيين كلمة المرور الجديدة)
 * Approved Minimal Centered Auth Card UX/UI.
 * Transparent Prototype Safety: Informational prototype notice without misleading password-reset form.
 */

require_once __DIR__ . '/../bootstrap.php';

RequireGuest::handle();

$pageTitle = __('auth_reset_title') . ' — ' . __('app_name');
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
    <div class="auth-card auth-card-reset">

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
        <h1 class="auth-title"><?= e(__('auth_reset_title')) ?></h1>
        <p class="auth-subtitle"><?= e(__('auth_reset_subtitle')) ?></p>
      </div>

      <!-- Architectural Prototype Notice (Non-Deceptive Advisory) -->
      <div class="auth-notice-box" style="margin-bottom:2rem; padding:1.25rem;">
        <svg class="auth-notice-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" style="margin-top:3px;">
          <circle cx="12" cy="12" r="10"></circle>
          <line x1="12" y1="16" x2="12" y2="12"></line>
          <line x1="12" y1="8" x2="12.01" y2="8"></line>
        </svg>
        <div>
          <strong style="display:block; margin-bottom:0.35rem; color:var(--primary); font-size:0.95rem;">
            <?= e(__('contact_notice_title')) ?>
          </strong>
          <?= e(__('auth_reset_notice')) ?>
        </div>
      </div>

      <!-- Safe CTA to Login (No fake form submission) -->
      <a href="<?= url('auth/login.php') ?>" class="auth-submit-btn" style="text-decoration:none;">
        <span><?= e(__('auth_back_to_login')) ?></span>
        <svg class="auth-submit-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
          <path d="M15 3h4a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-4"></path>
          <polyline points="10 17 15 12 10 7"></polyline>
          <line x1="15" y1="12" x2="3" y2="12"></line>
        </svg>
      </a>

      <!-- Return to Public Homepage -->
      <div class="auth-footer-prompt" style="text-align:center;">
        <a href="<?= url('index.php') ?>" class="auth-back-link">
          <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <line x1="19" x2="5" y1="12" y2="12"></line>
            <polyline points="12 19 5 12 12 5"></polyline>
          </svg>
          <span><?= e(__('nav_home')) ?></span>
        </a>
      </div>

    </div>
  </main>
  <script src="<?= asset_url('js/app.js') ?>"></script>
</body>
</html>
