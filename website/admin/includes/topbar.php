<?php
/**
 * INABA (إنابة) — Admin Portal Topbar Component
 * Authentic enterprise UX/UI matching Approved Image #1 visual reference.
 * Provides mobile menu toggle, page title, language globe dropdown,
 * dark/light mode toggle, and administrator profile dropdown.
 */

$topbarTitle = $pageTitle ?? __('admin_portal_title');
$adminName = Auth::name() ?? __('admin_role_administrator');
$adminInitials = mb_substr(trim($adminName), 0, 1, 'UTF-8');

// Safe profile image resolution
$topbarAvatar = auth_user_avatar();
?>
<header class="admin-topbar">
  <div class="admin-topbar-start">
    <!-- Mobile Drawer Menu Toggle -->
    <button type="button" class="admin-menu-toggle" id="adminMenuToggle" aria-label="Toggle navigation" title="<?= e(__('nav_open_menu', 'فتح القائمة')) ?>">
      <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
        <line x1="3" y1="12" x2="21" y2="12"></line>
        <line x1="3" y1="6" x2="21" y2="6"></line>
        <line x1="3" y1="18" x2="21" y2="18"></line>
      </svg>
    </button>
    
    <!-- Contextual Title -->
    <div class="admin-topbar-title-wrap">
      <h1 class="admin-topbar-title"><?= e($topbarTitle) ?></h1>
    </div>
  </div>

  <div class="admin-topbar-actions">
    <!-- 1. Language Dropdown (Globe Trigger) -->
    <div class="admin-dropdown-wrapper" id="adminLangDropdownWrapper">
      <button type="button" class="admin-icon-btn" id="adminLangDropdownTrigger" aria-label="<?= e(__('lang_switch_label', 'تبديل اللغة')) ?>" aria-haspopup="menu" aria-expanded="false" title="<?= e(__('lang_switch_label', 'تبديل اللغة')) ?>">
        <svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
          <circle cx="12" cy="12" r="10"></circle>
          <line x1="2" y1="12" x2="22" y2="12"></line>
          <path d="M12 2a15.3 15.3 0 0 1 4 10 15.3 15.3 0 0 1-4 10 15.3 15.3 0 0 1-4-10 15.3 15.3 0 0 1 4-10z"></path>
        </svg>
      </button>
      <div class="admin-dropdown-menu admin-lang-menu" id="adminLangDropdownMenu" role="menu">
        <a href="<?= switch_lang_url('ar') ?>" class="admin-menu-item <?= (current_locale() === 'ar') ? 'active' : '' ?>" role="menuitem">
          <span>العربية</span>
          <?php if (current_locale() === 'ar'): ?>
            <span class="admin-menu-check" aria-hidden="true">✓</span>
          <?php endif; ?>
        </a>
        <a href="<?= switch_lang_url('en') ?>" class="admin-menu-item <?= (current_locale() === 'en') ? 'active' : '' ?>" role="menuitem">
          <span>English</span>
          <?php if (current_locale() === 'en'): ?>
            <span class="admin-menu-check" aria-hidden="true">✓</span>
          <?php endif; ?>
        </a>
        <a href="<?= switch_lang_url('ur') ?>" class="admin-menu-item <?= (current_locale() === 'ur') ? 'active' : '' ?>" role="menuitem">
          <span>اردو</span>
          <?php if (current_locale() === 'ur'): ?>
            <span class="admin-menu-check" aria-hidden="true">✓</span>
          <?php endif; ?>
        </a>
        <a href="<?= switch_lang_url('id') ?>" class="admin-menu-item <?= (current_locale() === 'id') ? 'active' : '' ?>" role="menuitem">
          <span>Bahasa Indonesia</span>
          <?php if (current_locale() === 'id'): ?>
            <span class="admin-menu-check" aria-hidden="true">✓</span>
          <?php endif; ?>
        </a>
      </div>
    </div>

    <!-- 2. Dark / Light Theme Toggle -->
    <button type="button" class="admin-icon-btn admin-theme-toggle-btn" id="adminThemeToggleBtn" aria-label="تبديل الوضع الليلي / Toggle Theme" title="تبديل الوضع الليلي / Toggle Theme">
      <svg class="theme-icon-moon" width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
        <path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z"></path>
      </svg>
      <svg class="theme-icon-sun" width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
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

    <!-- 3. Notification Bell Dropdown -->
    <?php require dirname(__DIR__, 2) . '/includes/notification-bell.php'; ?>

    <!-- 4. Universal Administrator Account Menu (Avatar Only, Far-Left in RTL) -->
    <?php 
    $portalProfileUrl = url('admin/profile/index.php');
    require dirname(__DIR__, 2) . '/includes/account-menu.php'; 
    ?>
  </div>
</header>

<!-- Semantic Flash Messages Container -->
<?php
$flashSuccess = Session::getFlash('success');
$flashError   = Session::getFlash('error');
$flashWarning = Session::getFlash('warning');
$flashInfo    = Session::getFlash('info');
?>

<?php if (!empty($flashSuccess)): ?>
  <div class="admin-alert admin-alert-success" role="alert">
    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
      <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path>
      <polyline points="22 4 12 14.01 9 11.01"></polyline>
    </svg>
    <div><?= e($flashSuccess) ?></div>
  </div>
<?php endif; ?>

<?php if (!empty($flashError)): ?>
  <div class="admin-alert admin-alert-danger" role="alert">
    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
      <circle cx="12" cy="12" r="10"></circle>
      <line x1="12" y1="8" x2="12" y2="12"></line>
      <line x1="12" y1="16" x2="12.01" y2="16"></line>
    </svg>
    <div><?= e($flashError) ?></div>
  </div>
<?php endif; ?>

<?php if (!empty($flashWarning)): ?>
  <div class="admin-alert admin-alert-warning" role="alert">
    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
      <path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"></path>
      <line x1="12" y1="9" x2="12" y2="13"></line>
      <line x1="12" y1="17" x2="12.01" y2="17"></line>
    </svg>
    <div><?= e($flashWarning) ?></div>
  </div>
<?php endif; ?>

<?php if (!empty($flashInfo)): ?>
  <div class="admin-alert admin-alert-info" role="alert">
    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
      <circle cx="12" cy="12" r="10"></circle>
      <line x1="12" y1="16" x2="12" y2="12"></line>
      <line x1="12" y1="8" x2="12.01" y2="8"></line>
    </svg>
    <div><?= e($flashInfo) ?></div>
  </div>
<?php endif; ?>
