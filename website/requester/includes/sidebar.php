<?php
/**
 * INABA (إنابة) — Requester Portal Sidebar Component
 * Authentic UX/UI matching approved portal design.
 * Provides brand emblem, verified destinations, active indicators, and secure POST logout.
 */
$currentScript = $_SERVER['PHP_SELF'] ?? '';
$currentPage = basename($currentScript);
$isDashboardActive = str_ends_with($currentScript, 'requester/index.php');
?>
<!-- Mobile Backdrop Drawer -->
<div id="reqDrawerBackdrop" class="req-drawer-backdrop" aria-hidden="true"></div>

<aside class="req-sidebar" id="reqSidebar" aria-label="<?= e(__('req_nav_dashboard')) ?>">
  <!-- Brand Header -->
  <div class="req-sidebar-header">
    <a href="<?= url('requester/index.php') ?>" class="req-sidebar-brand" aria-label="<?= e(__('brand_name', __('app_name'))) ?>">
      <span class="req-sidebar-brand-emblem" aria-hidden="true">
        <img src="<?= asset_url('images/inaba-logo-official.webp') ?>" alt="<?= e(__('brand_name', __('app_name'))) ?>" class="brand-official-logo req-sidebar-logo" loading="eager" decoding="async">
      </span>
      <div class="req-sidebar-brand-text">
        <h2><?= e(__('brand_name', __('app_name'))) ?></h2>
      </div>
    </a>
  </div>

  <!-- Navigation Menu -->
  <nav class="req-nav-wrapper">
    <ul class="req-nav-list">
      <li class="req-nav-item">
        <a href="<?= url('requester/index.php') ?>" class="req-nav-link <?= $isDashboardActive ? 'active' : '' ?>">
          <span class="req-nav-icon" aria-hidden="true">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
              <path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"></path>
              <polyline points="9 22 9 12 15 12 15 22"></polyline>
            </svg>
          </span>
          <span class="req-nav-text"><?= e(__('req_nav_dashboard')) ?></span>
        </a>
      </li>

      <li class="req-nav-item">
        <a href="<?= url('requester/new-request.php') ?>" class="req-nav-link <?= ($currentPage === 'new-request.php') ? 'active' : '' ?>">
          <span class="req-nav-icon" aria-hidden="true">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
              <circle cx="12" cy="12" r="10"></circle>
              <line x1="12" y1="8" x2="12" y2="16"></line>
              <line x1="8" y1="12" x2="16" y2="12"></line>
            </svg>
          </span>
          <span class="req-nav-text"><?= e(__('req_nav_new_request')) ?></span>
        </a>
      </li>

      <li class="req-nav-item">
        <a href="<?= url('requester/requests.php') ?>" class="req-nav-link <?= (in_array($currentPage, ['requests.php', 'request-details.php', 'certificate.php', 'payment.php', 'request-correction.php', 'request-cancel.php'], true)) ? 'active' : '' ?>">
          <span class="req-nav-icon" aria-hidden="true">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
              <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
              <polyline points="14 2 14 8 20 8"></polyline>
              <line x1="16" y1="13" x2="8" y2="13"></line>
              <line x1="16" y1="17" x2="8" y2="17"></line>
              <polyline points="10 9 9 9 8 9"></polyline>
            </svg>
          </span>
          <span class="req-nav-text"><?= e(__('req_nav_my_requests')) ?></span>
        </a>
      </li>

      <li class="req-nav-item">
        <a href="<?= url('requester/beneficiaries.php') ?>" class="req-nav-link <?= (in_array($currentPage, ['beneficiaries.php', 'beneficiary-form.php'], true)) ? 'active' : '' ?>">
          <span class="req-nav-icon" aria-hidden="true">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
              <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path>
              <circle cx="9" cy="7" r="4"></circle>
              <path d="M23 21v-2a4 4 0 0 0-3-3.87"></path>
              <path d="M16 3.13a4 4 0 0 1 0 7.75"></path>
            </svg>
          </span>
          <span class="req-nav-text"><?= e(__('req_nav_beneficiaries')) ?></span>
        </a>
      </li>

      <li class="req-nav-item">
        <a href="<?= url('requester/help.php') ?>" class="req-nav-link <?= ($currentPage === 'help.php') ? 'active' : '' ?>">
          <span class="req-nav-icon" aria-hidden="true">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
              <circle cx="12" cy="12" r="10"></circle>
              <path d="M9.09 9a3 3 0 0 1 5.83 1c0 2-3 3-3 3"></path>
              <line x1="12" y1="17" x2="12.01" y2="17"></line>
            </svg>
          </span>
          <span class="req-nav-text"><?= e(__('req_nav_help')) ?></span>
        </a>
      </li>
    </ul>
  </nav>
</aside>
