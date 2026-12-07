<?php
/**
 * INABA (إنابة) — Performer Portal Dedicated Topbar
 * Phase P1: Dedicated Shell Header matching Approved Performer Visual Reference.
 * Provides Title, Language switch, Dark mode toggle, and Profile Dropdown.
 */

$userName = Auth::name() ?? __('perf_role_performer');
$userInitials = mb_substr(trim($userName), 0, 1, 'UTF-8');

?>
<header class="perf-topbar" aria-label="Portal Header">
  <!-- Start: Mobile Toggle & Page Title -->
  <div class="perf-topbar-start">
    <button type="button" class="perf-mobile-toggle-btn" id="perfMobileToggleBtn" aria-label="Open Navigation">
      <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
        <line x1="3" y1="12" x2="21" y2="12"></line>
        <line x1="3" y1="6" x2="21" y2="6"></line>
        <line x1="3" y1="18" x2="21" y2="18"></line>
      </svg>
    </button>
    <h1 class="perf-page-title"><?= e($topbarTitle ?? __('perf_nav_dashboard')) ?></h1>
  </div>

  <!-- End: Language, Theme Toggle, Profile Avatar -->
  <div class="perf-topbar-end">
    <!-- Language Dropdown (Globe Trigger) -->
    <div class="perf-dropdown-wrapper perf-lang-dropdown-wrapper" id="perfLangDropdownWrapper">
      <button type="button" class="perf-topbar-icon-btn" id="perfLangDropdownTrigger" aria-label="<?= e(__('lang_switch_label', 'تبديل اللغة')) ?>" aria-haspopup="menu" aria-expanded="false" title="<?= e(__('lang_switch_label', 'تبديل اللغة')) ?>">
        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
          <circle cx="12" cy="12" r="10"></circle>
          <line x1="2" y1="12" x2="22" y2="12"></line>
          <path d="M12 2a15.3 15.3 0 0 1 4 10 15.3 15.3 0 0 1-4 10 15.3 15.3 0 0 1-4-10 15.3 15.3 0 0 1 4-10z"></path>
        </svg>
      </button>
      <div class="perf-dropdown-menu perf-lang-menu" id="perfLangDropdownMenu" role="menu">
        <a href="<?= switch_lang_url('ar') ?>" class="perf-dropdown-item <?= (current_locale() === 'ar') ? 'active' : '' ?>" role="menuitem">
          <span>العربية</span>
          <?php if (current_locale() === 'ar'): ?>
            <span class="perf-menu-check" aria-hidden="true">✓</span>
          <?php endif; ?>
        </a>
        <a href="<?= switch_lang_url('en') ?>" class="perf-dropdown-item <?= (current_locale() === 'en') ? 'active' : '' ?>" role="menuitem">
          <span>English</span>
          <?php if (current_locale() === 'en'): ?>
            <span class="perf-menu-check" aria-hidden="true">✓</span>
          <?php endif; ?>
        </a>
        <a href="<?= switch_lang_url('ur') ?>" class="perf-dropdown-item <?= (current_locale() === 'ur') ? 'active' : '' ?>" role="menuitem">
          <span>اردو</span>
          <?php if (current_locale() === 'ur'): ?>
            <span class="perf-menu-check" aria-hidden="true">✓</span>
          <?php endif; ?>
        </a>
        <a href="<?= switch_lang_url('id') ?>" class="perf-dropdown-item <?= (current_locale() === 'id') ? 'active' : '' ?>" role="menuitem">
          <span>Bahasa Indonesia</span>
          <?php if (current_locale() === 'id'): ?>
            <span class="perf-menu-check" aria-hidden="true">✓</span>
          <?php endif; ?>
        </a>
      </div>
    </div>

    <!-- Theme Moon Toggle -->
    <button type="button" class="perf-topbar-icon-btn" id="perfThemeToggleBtn" title="Toggle Light/Dark Theme" aria-label="Toggle Theme">
      <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
        <path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z"></path>
      </svg>
    </button>

    <!-- Notification Bell Dropdown -->
    <?php require dirname(__DIR__, 2) . '/includes/notification-bell.php'; ?>

    <!-- Universal Performer Account Menu (Avatar Only) -->
    <?php 
    $portalProfileUrl = url('performer/profile.php');
    require dirname(__DIR__, 2) . '/includes/account-menu.php'; 
    ?>
  </div>
</header>
