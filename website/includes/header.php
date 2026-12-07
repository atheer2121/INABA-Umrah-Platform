<?php
/**
 * INABA (إنابة) — Shared Dynamic Header Component
 * Approved UX/UI: Logo right, navigation center, left controls (Globe, Moon, Login).
 * Supports dynamic locale (ar/en), direction (rtl/ltr), theme toggle, and mobile drawer.
 */

// Optional page title override
$pageTitle = isset($customTitle) ? $customTitle . ' — ' . __('app_name') : __('app_title');

// Authenticated User Avatar & Routing Resolution
$userName      = '';
$dashboardUrl  = url('account.php');

if (auth_check()) {
    $userName     = Auth::name() ?? __('app_name', 'مستخدم إنابة');
    $userInitials = mb_substr(trim($userName), 0, 1, 'UTF-8');

    if (auth_has_role('admin') || auth_has_role('supervisor')) {
        $dashboardUrl = url('admin/index.php');
    } elseif (class_exists('RequirePerformer') && RequirePerformer::isApprovedPerformer(Auth::id())) {
        $dashboardUrl = url('performer/index.php');
    } elseif (auth_has_role('requester')) {
        $dashboardUrl = url('requester/index.php');
    }
}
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
  <?php if (!empty($extraCss) && is_array($extraCss)): ?>
    <?php foreach ($extraCss as $cssFile): ?>
      <link rel="stylesheet" href="<?= asset_url($cssFile) ?>">
    <?php endforeach; ?>
  <?php endif; ?>
</head>

<body>
  <!-- Accessibility Skip Link -->
  <a href="#mainContent" class="skip-link"><?= e(__('skip_to_content')) ?></a>

  <!-- Site Header -->
  <header class="site-header">
    <div class="container">
      <div class="nav-wrapper">

        <!-- RIGHT: Brand Logo (Official Logo + Single Localized Name) -->
        <a href="<?= url('index.php') ?>" class="brand-link" aria-label="<?= e(__('brand_name', __('app_name'))) ?>">
          <span class="brand-emblem" aria-hidden="true">
            <img src="<?= asset_url('images/inaba-logo-official.webp') ?>" alt="<?= e(__('brand_name', __('app_name'))) ?>" class="brand-official-logo" loading="eager" decoding="async">
          </span>
          <span class="brand-text">
            <span class="brand-name"><?= e(__('brand_name', __('app_name'))) ?></span>
          </span>
        </a>

        <!-- CENTER: Desktop Navigation -->
        <nav class="main-nav" aria-label="<?= e(__('app_name')) ?>">
          <ul class="nav-list">
            <li><a href="<?= url('index.php') ?>" class="nav-link <?= (!isset($activeNav) || $activeNav === 'home') ? 'active' : '' ?>"><?= e(__('nav_home')) ?></a></li>
            <li><a href="<?= url('about.php') ?>" class="nav-link <?= (isset($activeNav) && $activeNav === 'about') ? 'active' : '' ?>"><?= e(__('nav_about')) ?></a></li>
            <li><a href="<?= url('how-it-works.php') ?>" class="nav-link <?= (isset($activeNav) && $activeNav === 'how-it-works') ? 'active' : '' ?>"><?= e(__('nav_how_it_works')) ?></a></li>
            <li><a href="<?= url('faq.php') ?>" class="nav-link <?= (isset($activeNav) && $activeNav === 'faq') ? 'active' : '' ?>"><?= e(__('nav_faq')) ?></a></li>
            <li><a href="<?= url('contact.php') ?>" class="nav-link <?= (isset($activeNav) && $activeNav === 'contact') ? 'active' : '' ?>"><?= e(__('nav_contact')) ?></a></li>
          </ul>
        </nav>

        <!-- LEFT: Controls (Globe, Moon, Login) -->
        <div class="header-actions">
          
          <!-- 1. Language Control: Globe Icon ONLY with elegant dropdown -->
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

          <!-- 2. Dark Mode Control: Moon Icon in Light Mode -->
          <button type="button" class="icon-btn theme-toggle-btn" id="themeToggleBtn" aria-label="تبديل الوضع الليلي" title="تبديل الوضع الليلي / Switch Theme">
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

          <!-- 3. Authenticated Notification Bell & Profile Dropdown or Guest Login -->
          <?php if (auth_check()): ?>
            <!-- Notification Bell Dropdown -->
            <?php require __DIR__ . '/notification-bell.php'; ?>

            <div class="d-desktop-only">
              <?php $isPublicSiteContext = true; require __DIR__ . '/account-menu.php'; ?>
            </div>
          <?php else: ?>
            <a href="<?= url('auth/login.php') ?>" class="btn btn-primary btn-sm btn-header-login d-desktop-only">
              <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path>
                <circle cx="12" cy="7" r="4"></circle>
              </svg>
              <span><?= e(__('nav_login')) ?></span>
            </a>
          <?php endif; ?>

          <!-- Mobile Hamburger Toggle -->
          <button type="button" class="mobile-toggle-btn" id="mobileToggleBtn" aria-label="<?= e(__('nav_open_menu')) ?>">
            <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
              <line x1="3" y1="12" x2="21" y2="12"></line>
              <line x1="3" y1="6" x2="21" y2="6"></line>
              <line x1="3" y1="18" x2="21" y2="18"></line>
            </svg>
          </button>

        </div>

      </div>
    </div>
  </header>

  <!-- Mobile Drawer Navigation -->
  <div class="mobile-nav-drawer" id="mobileNavDrawer" aria-hidden="true">
    <div class="drawer-panel">
      <div class="drawer-header">
        <a href="<?= url('index.php') ?>" class="brand-link" aria-label="<?= e(__('brand_name', __('app_name'))) ?>">
          <span class="brand-emblem" aria-hidden="true">
            <img src="<?= asset_url('images/inaba-logo-official.webp') ?>" alt="<?= e(__('brand_name', __('app_name'))) ?>" class="brand-official-logo" loading="eager" decoding="async">
          </span>
          <span class="brand-text">
            <span class="brand-name"><?= e(__('brand_name', __('app_name'))) ?></span>
          </span>
        </a>
        <button type="button" class="drawer-close-btn" id="drawerCloseBtn" aria-label="<?= e(__('nav_close_menu')) ?>">✕</button>
      </div>

      <ul class="drawer-nav-list">
        <li><a href="<?= url('index.php') ?>" class="drawer-nav-link <?= (!isset($activeNav) || $activeNav === 'home') ? 'active' : '' ?>"><?= e(__('nav_home')) ?></a></li>
        <li><a href="<?= url('about.php') ?>" class="drawer-nav-link <?= (isset($activeNav) && $activeNav === 'about') ? 'active' : '' ?>"><?= e(__('nav_about')) ?></a></li>
        <li><a href="<?= url('how-it-works.php') ?>" class="drawer-nav-link <?= (isset($activeNav) && $activeNav === 'how-it-works') ? 'active' : '' ?>"><?= e(__('nav_how_it_works')) ?></a></li>
        <li><a href="<?= url('faq.php') ?>" class="drawer-nav-link <?= (isset($activeNav) && $activeNav === 'faq') ? 'active' : '' ?>"><?= e(__('nav_faq')) ?></a></li>
        <li><a href="<?= url('contact.php') ?>" class="drawer-nav-link <?= (isset($activeNav) && $activeNav === 'contact') ? 'active' : '' ?>"><?= e(__('nav_contact')) ?></a></li>
      </ul>

      <div class="drawer-actions">
        <?php if (auth_check()): ?>
          <a href="<?= e(current_user_dashboard_url()) ?>" class="btn btn-gold btn-full" style="font-weight:600; display:flex; align-items:center; justify-content:center; gap:0.5rem;">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
              <path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"></path>
              <polyline points="9 22 9 12 15 12 15 22"></polyline>
            </svg>
            <span><?= e(__('account_menu_dashboard', 'لوحة التحكم')) ?></span>
          </a>
          <a href="<?= e(current_user_profile_url()) ?>" class="btn btn-outline btn-full" style="display:flex; align-items:center; justify-content:center; gap:0.5rem;">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
              <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path>
              <circle cx="12" cy="7" r="4"></circle>
            </svg>
            <span><?= e(__('account_menu_profile', 'الملف الشخصي')) ?></span>
          </a>
          <form action="<?= url('auth/logout.php') ?>" method="POST" style="margin:0;">
            <?= csrf_field() ?>
            <button type="submit" class="btn btn-secondary btn-full" style="cursor:pointer; width:100%; display:flex; align-items:center; justify-content:center; gap:0.5rem;">
              <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"></path>
                <polyline points="16 17 21 12 16 7"></polyline>
                <line x1="21" y1="12" x2="9" y2="12"></line>
              </svg>
              <span><?= e(__('auth_btn_logout', 'تسجيل الخروج')) ?></span>
            </button>
          </form>
        <?php else: ?>
          <a href="<?= url('auth/login.php') ?>" class="btn btn-primary btn-full">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" style="margin-inline-end:6px;">
              <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path>
              <circle cx="12" cy="7" r="4"></circle>
            </svg>
            <?= e(__('nav_login')) ?>
          </a>
        <?php endif; ?>
      </div>
    </div>
  </div>
