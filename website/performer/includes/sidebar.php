<?php
/**
 * INABA (إنابة) — Performer Portal Dedicated Sidebar
 * Dedicated Shell Navigation matching Approved Performer Visual Reference.
 * Strictly avoids Requester and Admin portal items.
 * Performer profile access is strictly via Topbar/Avatar menu.
 */

$currentScript = $_SERVER['PHP_SELF'] ?? '';
$isDashboardActive   = str_ends_with($currentScript, 'performer/index.php');
$isAssignmentsActive = str_ends_with($currentScript, 'performer/assignments.php');
$isExecutionActive   = str_ends_with($currentScript, 'performer/assignment-details.php');
$isEvidenceActive    = str_ends_with($currentScript, 'performer/evidence-center.php');
$isAchievementsActive = str_ends_with($currentScript, 'performer/achievements.php');
$isSettingsActive     = str_ends_with($currentScript, 'performer/settings.php');

// Execution target URL: only link to assignment-details.php if in a real current assignment context
$executionUrl = null;
if (!empty($assignment['assignment_id'])) {
    $executionUrl = url('performer/assignment-details.php?id=' . (int)$assignment['assignment_id']);
} elseif (!empty($assignmentId) && is_numeric($assignmentId) && (int)$assignmentId > 0) {
    $executionUrl = url('performer/assignment-details.php?id=' . (int)$assignmentId);
} else {
    // Graceful fallback to assignments list if no active assignment context is loaded
    $executionUrl = url('performer/assignments.php');
}
?>
<!-- Mobile Drawer Backdrop -->
<div id="perfDrawerBackdrop" class="perf-drawer-backdrop" aria-hidden="true"></div>

<aside class="perf-sidebar" id="perfSidebar" aria-label="<?= e(__('perf_nav_dashboard', 'لوحة التحكم')) ?>">
  <!-- 1. Brand Header -->
  <div class="perf-sidebar-header">
    <a href="<?= url('performer/index.php') ?>" class="perf-sidebar-brand" aria-label="<?= e(__('brand_name', __('app_name', 'إنابة'))) ?>">
      <span class="perf-sidebar-brand-emblem" aria-hidden="true">
        <img src="<?= asset_url('images/inaba-logo-official.webp') ?>" alt="<?= e(__('brand_name', __('app_name', 'إنابة'))) ?>" class="brand-official-logo perf-sidebar-logo" loading="eager" decoding="async">
      </span>
      <div class="perf-sidebar-brand-text">
        <span class="perf-brand-title"><?= e(__('brand_name', __('app_name', 'إنابة'))) ?></span>
      </div>
    </a>

    <!-- Mobile Drawer Close Button -->
    <button type="button" class="perf-drawer-close-btn" id="perfDrawerCloseBtn" aria-label="Close menu">
      <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
        <line x1="18" y1="6" x2="6" y2="18"></line>
        <line x1="6" y1="6" x2="18" y2="18"></line>
      </svg>
    </button>
  </div>

  <!-- 2. Primary Navigation -->
  <nav class="perf-nav-wrapper">
    <ul class="perf-nav-list">
      <!-- Dashboard -->
      <li class="perf-nav-item">
        <a href="<?= url('performer/index.php') ?>" class="perf-nav-link <?= $isDashboardActive ? 'active' : '' ?>">
          <span class="perf-nav-icon" aria-hidden="true">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
              <path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"></path>
              <polyline points="9 22 9 12 15 12 15 22"></polyline>
            </svg>
          </span>
          <span class="perf-nav-text"><?= e(__('perf_nav_dashboard', 'لوحة التحكم')) ?></span>
        </a>
      </li>

      <!-- My Assignments -->
      <li class="perf-nav-item">
        <a href="<?= url('performer/assignments.php') ?>" class="perf-nav-link <?= $isAssignmentsActive ? 'active' : '' ?>">
          <span class="perf-nav-icon" aria-hidden="true">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
              <line x1="8" y1="6" x2="21" y2="6"></line>
              <line x1="8" y1="12" x2="21" y2="12"></line>
              <line x1="8" y1="18" x2="21" y2="18"></line>
              <line x1="3" y1="6" x2="3.01" y2="6"></line>
              <line x1="3" y1="12" x2="3.01" y2="12"></line>
              <line x1="3" y1="18" x2="3.01" y2="18"></line>
            </svg>
          </span>
          <span class="perf-nav-text"><?= e(__('perf_nav_assignments', 'إسناداتي')) ?></span>
        </a>
      </li>

      <!-- Execution & Umrah Steps -->
      <li class="perf-nav-item">
        <a href="<?= e($executionUrl) ?>" class="perf-nav-link <?= $isExecutionActive ? 'active' : '' ?>">
          <span class="perf-nav-icon" aria-hidden="true">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
              <circle cx="12" cy="12" r="3"></circle>
              <path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 0 1 0 2.83 2 2 0 0 1-2.83 0l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-2 2 2 2 0 0 1-2-2v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 0 1-2.83 0 2 2 0 0 1 0-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1-2-2 2 2 0 0 1 2-2h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 0 1 0-2.83 2 2 0 0 1 2.83 0l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 2-2 2 2 0 0 1 2 2v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 0 1 2.83 0 2 2 0 0 1 0 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 2 2 2 2 0 0 1-2 2h-.09a1.65 1.65 0 0 0-1.51 1z"></path>
            </svg>
          </span>
          <span class="perf-nav-text"><?= e(__('perf_nav_execution', 'التنفيذ ومراحل العمرة')) ?></span>
        </a>
      </li>

      <!-- Evidence Center -->
      <li class="perf-nav-item">
        <a href="<?= url('performer/evidence-center.php') ?>" class="perf-nav-link <?= $isEvidenceActive ? 'active' : '' ?>">
          <span class="perf-nav-icon" aria-hidden="true">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
              <rect x="3" y="3" width="18" height="18" rx="2" ry="2"></rect>
              <circle cx="8.5" cy="8.5" r="1.5"></circle>
              <polyline points="21 15 16 10 5 21"></polyline>
            </svg>
          </span>
          <span class="perf-nav-text"><?= e(__('perf_nav_evidence', 'رفع أدلة التوثيق')) ?></span>
        </a>
      </li>

      <!-- Achievements / Completed Tasks -->
      <li class="perf-nav-item">
        <a href="<?= url('performer/achievements.php') ?>" class="perf-nav-link <?= $isAchievementsActive ? 'active' : '' ?>">
          <span class="perf-nav-icon" aria-hidden="true">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
              <line x1="18" y1="20" x2="18" y2="10"></line>
              <line x1="12" y1="20" x2="12" y2="4"></line>
              <line x1="6" y1="20" x2="6" y2="14"></line>
            </svg>
          </span>
          <span class="perf-nav-text"><?= e(__('perf_nav_achievements', 'سجل الإنجازات')) ?></span>
        </a>
      </li>
    </ul>

    <div class="perf-sidebar-divider" role="separator"></div>

    <!-- 3. Secondary Navigation -->
    <ul class="perf-nav-list">
      <!-- Settings -->
      <li class="perf-nav-item">
        <a href="<?= url('performer/settings.php') ?>" class="perf-nav-link <?= $isSettingsActive ? 'active' : '' ?>" <?= $isSettingsActive ? 'aria-current="page"' : '' ?>>
          <span class="perf-nav-icon" aria-hidden="true">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
              <line x1="4" y1="21" x2="4" y2="14"></line>
              <line x1="4" y1="10" x2="4" y2="3"></line>
              <line x1="12" y1="21" x2="12" y2="12"></line>
              <line x1="12" y1="8" x2="12" y2="3"></line>
              <line x1="20" y1="21" x2="20" y2="16"></line>
              <line x1="20" y1="12" x2="20" y2="3"></line>
              <line x1="1" y1="14" x2="7" y2="14"></line>
              <line x1="9" y1="8" x2="15" y2="8"></line>
              <line x1="17" y1="16" x2="23" y2="16"></line>
            </svg>
          </span>
          <span class="perf-nav-text"><?= e(__('perf_nav_settings', 'الإعدادات')) ?></span>
        </a>
      </li>
    </ul>
  </nav>
</aside>

