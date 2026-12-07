<?php
/**
 * INABA (إنابة) — Requester Portal Topbar Component
 * Authentic UX/UI matching approved visual reference.
 * Provides mobile drawer toggle, real user identity, dark/light theme switch, and language switch.
 */
$topbarTitle = $pageTitle ?? __('req_dash_title');

$userName = Auth::name() ?? 'مستخدم إنابة';
$userInitials = mb_substr(trim($userName), 0, 1, 'UTF-8');

?>
<header class="req-topbar">
  <div class="req-topbar-start">
    <button type="button" class="req-menu-toggle" id="reqMenuToggle" aria-label="Toggle navigation" title="القائمة">
      <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
        <line x1="3" y1="12" x2="21" y2="12"></line>
        <line x1="3" y1="6" x2="21" y2="6"></line>
        <line x1="3" y1="18" x2="21" y2="18"></line>
      </svg>
    </button>
    <div class="req-page-title-wrap">
      <h1><?= e($topbarTitle) ?></h1>
    </div>
  </div>

  <div class="req-topbar-actions">
    <!-- 1. Language Dropdown (Globe Icon Trigger + Dual Language Menu) -->
    <div class="req-dropdown-wrapper req-lang-dropdown-wrapper" id="reqLangDropdownWrapper">
      <button type="button" class="req-icon-btn req-lang-globe-btn" id="reqLangDropdownTrigger" aria-label="<?= e(__('lang_switch_label', 'تبديل اللغة')) ?>" aria-haspopup="menu" aria-expanded="false" title="<?= e(__('lang_switch_label', 'تبديل اللغة')) ?>">
        <svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
          <circle cx="12" cy="12" r="10"></circle>
          <line x1="2" y1="12" x2="22" y2="12"></line>
          <path d="M12 2a15.3 15.3 0 0 1 4 10 15.3 15.3 0 0 1-4 10 15.3 15.3 0 0 1-4-10 15.3 15.3 0 0 1-4-10 15.3 15.3 0 0 1 4-10z"></path>
        </svg>
      </button>
      <div class="req-dropdown-menu req-lang-dropdown-menu" id="reqLangDropdownMenu" role="menu">
        <a href="<?= switch_lang_url('ar') ?>" class="req-menu-item req-lang-menu-item <?= (current_locale() === 'ar') ? 'active' : '' ?>" role="menuitem">
          <span class="req-lang-title">العربية</span>
          <?php if (current_locale() === 'ar'): ?>
            <span class="req-menu-check" aria-hidden="true">✓</span>
          <?php endif; ?>
        </a>
        <a href="<?= switch_lang_url('en') ?>" class="req-menu-item req-lang-menu-item <?= (current_locale() === 'en') ? 'active' : '' ?>" role="menuitem">
          <span class="req-lang-title">English</span>
          <?php if (current_locale() === 'en'): ?>
            <span class="req-menu-check" aria-hidden="true">✓</span>
          <?php endif; ?>
        </a>
        <a href="<?= switch_lang_url('ur') ?>" class="req-menu-item req-lang-menu-item <?= (current_locale() === 'ur') ? 'active' : '' ?>" role="menuitem">
          <span class="req-lang-title">اردو</span>
          <?php if (current_locale() === 'ur'): ?>
            <span class="req-menu-check" aria-hidden="true">✓</span>
          <?php endif; ?>
        </a>
        <a href="<?= switch_lang_url('id') ?>" class="req-menu-item req-lang-menu-item <?= (current_locale() === 'id') ? 'active' : '' ?>" role="menuitem">
          <span class="req-lang-title">Bahasa Indonesia</span>
          <?php if (current_locale() === 'id'): ?>
            <span class="req-menu-check" aria-hidden="true">✓</span>
          <?php endif; ?>
        </a>
      </div>
    </div>

    <!-- 2. Dark / Light Theme Toggle -->
    <button type="button" class="req-icon-btn theme-toggle-btn" id="themeToggleBtn" aria-label="تبديل الوضع الليلي / Toggle Theme" title="تبديل الوضع الليلي / Toggle Theme">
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

    <!-- 4. Universal Requester Account Menu (Avatar Only) -->
    <?php 
    $portalProfileUrl = url('requester/profile.php');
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
  <div class="req-alert req-alert-success" role="alert">
    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
      <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path>
      <polyline points="22 4 12 14.01 9 11.01"></polyline>
    </svg>
    <div><?= e($flashSuccess) ?></div>
  </div>
<?php endif; ?>

<?php if (!empty($flashError)): ?>
  <div class="req-alert req-alert-danger" role="alert">
    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
      <circle cx="12" cy="12" r="10"></circle>
      <line x1="12" y1="8" x2="12" y2="12"></line>
      <line x1="12" y1="16" x2="12.01" y2="16"></line>
    </svg>
    <div><?= e($flashError) ?></div>
  </div>
<?php endif; ?>

<?php if (!empty($flashWarning)): ?>
  <div class="req-alert req-alert-warning" role="alert">
    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
      <path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"></path>
      <line x1="12" y1="9" x2="12" y2="13"></line>
      <line x1="12" y1="17" x2="12.01" y2="17"></line>
    </svg>
    <div><?= e($flashWarning) ?></div>
  </div>
<?php endif; ?>

<?php if (!empty($flashInfo)): ?>
  <div class="req-alert req-alert-info" role="alert">
    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
      <circle cx="12" cy="12" r="10"></circle>
      <line x1="12" y1="16" x2="12" y2="12"></line>
      <line x1="12" y1="8" x2="12.01" y2="8"></line>
    </svg>
    <div><?= e($flashInfo) ?></div>
  </div>
<?php endif; ?>
