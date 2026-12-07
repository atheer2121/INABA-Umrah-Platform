<?php
/**
 * INABA (إنابة) — Admin Portal Sidebar Component
 * Authentic enterprise UX/UI matching Approved Image #1 visual reference.
 * Deep emerald surface with gold active indicators, restrained SVG icons,
 * server-validated destinations, and upcoming module states.
 */

$currentScript = $_SERVER['PHP_SELF'] ?? '';
$isDashboardActive = str_ends_with($currentScript, 'admin/index.php');
$isUsersActive = str_contains($currentScript, 'admin/users/');
$isPerformersActive = str_contains($currentScript, 'admin/performers/');
$isRequestsActive = str_contains($currentScript, 'admin/requests/');
$isAssignmentsActive = str_contains($currentScript, 'admin/assignments/');
$isPaymentsActive = str_contains($currentScript, 'admin/payments/');
$isCertificatesActive = str_contains($currentScript, 'admin/certificates/');
$isNotificationsActive = str_contains($currentScript, 'admin/notifications/');
$isMessagesActive = str_contains($currentScript, 'admin/messages/');
$isAuditLogsActive = str_contains($currentScript, 'admin/audit-logs/');

$isAdmin = function_exists('auth_has_role') ? auth_has_role('admin') : false;
$isSupervisor = function_exists('auth_has_role') ? auth_has_role('supervisor') : false;

$unreadMessagesCount = 0;
if ($isAdmin) {
    try {
        $msgRepo = new AdminContactMessageRepository();
        $unreadMessagesCount = $msgRepo->getUnreadCount();
    } catch (Throwable $e) {
        $unreadMessagesCount = 0;
    }
}
?>
<!-- Mobile Drawer Backdrop -->
<div id="adminDrawerBackdrop" class="admin-drawer-backdrop" aria-hidden="true"></div>

<aside class="admin-sidebar" id="adminSidebar" aria-label="<?= e(__('admin_nav_dashboard')) ?>">
  <!-- Brand Header -->
  <div class="admin-sidebar-header">
    <a href="<?= url('admin/index.php') ?>" class="admin-sidebar-brand" aria-label="<?= e(__('brand_name', __('app_name'))) ?>">
      <span class="admin-sidebar-brand-emblem" aria-hidden="true">
        <img src="<?= asset_url('images/inaba-logo-official.webp') ?>" alt="<?= e(__('brand_name', __('app_name'))) ?>" class="brand-official-logo admin-sidebar-logo" loading="eager" decoding="async">
      </span>
      <div class="admin-sidebar-brand-text">
        <span class="admin-brand-title"><?= e(__('brand_name', __('app_name'))) ?></span>
      </div>
    </a>

    <!-- Mobile Drawer Close Button -->
    <button type="button" class="admin-drawer-close-btn" id="adminDrawerCloseBtn" aria-label="Close navigation">
      <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
        <line x1="18" y1="6" x2="6" y2="18"></line>
        <line x1="6" y1="6" x2="18" y2="18"></line>
      </svg>
    </button>
  </div>

  <!-- Navigation Menu List -->
  <nav class="admin-nav-wrapper">
    <ul class="admin-nav-list">
      <!-- 1. Dashboard (Active Route - Shared Admin & Supervisor) -->
      <li class="admin-nav-item">
        <a href="<?= url('admin/index.php') ?>" class="admin-nav-link <?= $isDashboardActive ? 'active' : '' ?>">
          <span class="admin-nav-icon" aria-hidden="true">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
              <path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"></path>
              <polyline points="9 22 9 12 15 12 15 22"></polyline>
            </svg>
          </span>
          <span class="admin-nav-text"><?= e(__('admin_nav_dashboard')) ?></span>
        </a>
      </li>

      <?php if ($isAdmin): ?>
      <!-- 2. Users Management (Admin Only) -->
      <li class="admin-nav-item">
        <a href="<?= url('admin/users/index.php') ?>" class="admin-nav-link <?= $isUsersActive ? 'active' : '' ?>">
          <span class="admin-nav-icon" aria-hidden="true">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
              <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path>
              <circle cx="9" cy="7" r="4"></circle>
              <path d="M23 21v-2a4 4 0 0 0-3-3.87"></path>
              <path d="M16 3.13a4 4 0 0 1 0 7.75"></path>
            </svg>
          </span>
          <span class="admin-nav-text"><?= e(__('admin_nav_users')) ?></span>
        </a>
      </li>
      <?php endif; ?>

      <!-- 3. Performer Applications (Review Module - Shared Admin & Supervisor) -->
      <li class="admin-nav-item">
        <a href="<?= url('admin/performers/index.php') ?>" class="admin-nav-link <?= $isPerformersActive ? 'active' : '' ?>">
          <span class="admin-nav-icon" aria-hidden="true">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
              <path d="M16 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path>
              <circle cx="8.5" cy="7" r="4"></circle>
              <polyline points="17 11 19 13 23 9"></polyline>
            </svg>
          </span>
          <span class="admin-nav-text"><?= e(__('admin_nav_performer_apps')) ?></span>
        </a>
      </li>

      <!-- 4. Umrah Requests (Review Module - Shared Admin & Supervisor) -->
      <li class="admin-nav-item">
        <a href="<?= url('admin/requests/index.php') ?>" class="admin-nav-link <?= $isRequestsActive ? 'active' : '' ?>">
          <span class="admin-nav-icon" aria-hidden="true">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
              <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
              <polyline points="14 2 14 8 20 8"></polyline>
              <line x1="16" y1="13" x2="8" y2="13"></line>
              <line x1="16" y1="17" x2="8" y2="17"></line>
              <polyline points="10 9 9 9 8 9"></polyline>
            </svg>
          </span>
          <span class="admin-nav-text"><?= e(__('admin_nav_requests')) ?></span>
        </a>
      </li>

      <!-- 5. Assignments (Review Module - Shared Admin & Supervisor) -->
      <li class="admin-nav-item">
        <a href="<?= url('admin/assignments/index.php') ?>" class="admin-nav-link <?= $isAssignmentsActive ? 'active' : '' ?>">
          <span class="admin-nav-icon" aria-hidden="true">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
              <path d="M10 13a5 5 0 0 0 7.54.54l3-3a5 5 0 0 0-7.07-7.07l-1.72 1.71"></path>
              <path d="M14 11a5 5 0 0 0-7.54-.54l-3 3a5 5 0 0 0 7.07 7.07l1.71-1.71"></path>
            </svg>
          </span>
          <span class="admin-nav-text"><?= e(__('admin_nav_assignments')) ?></span>
        </a>
      </li>

      <?php if ($isAdmin): ?>
      <!-- 6. Payments (Admin Only) -->
      <li class="admin-nav-item">
        <a href="<?= url('admin/payments/index.php') ?>" class="admin-nav-link <?= $isPaymentsActive ? 'active' : '' ?>">
          <span class="admin-nav-icon" aria-hidden="true">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
              <rect x="2" y="5" width="20" height="14" rx="2"></rect>
              <line x1="2" y1="10" x2="22" y2="10"></line>
            </svg>
          </span>
          <span class="admin-nav-text"><?= e(__('admin_nav_payments')) ?></span>
        </a>
      </li>
      <?php endif; ?>

      <!-- 7. Completion Certificates (Review Module - Shared Admin & Supervisor) -->
      <li class="admin-nav-item">
        <a href="<?= url('admin/certificates/index.php') ?>" class="admin-nav-link <?= $isCertificatesActive ? 'active' : '' ?>">
          <span class="admin-nav-icon" aria-hidden="true">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
              <circle cx="12" cy="8" r="7"></circle>
              <polyline points="8.21 13.89 7 23 12 20 17 23 15.79 13.88"></polyline>
            </svg>
          </span>
          <span class="admin-nav-text"><?= e(__('admin_nav_certificates')) ?></span>
        </a>
      </li>

      <?php if ($isAdmin): ?>
      <!-- 8. Notifications (Admin Broadcast Center - Admin Only) -->
      <li class="admin-nav-item">
        <a href="<?= url('admin/notifications/index.php') ?>" class="admin-nav-link <?= $isNotificationsActive ? 'active' : '' ?>">
          <span class="admin-nav-icon" aria-hidden="true">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
              <path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"></path>
              <path d="M13.73 21a2 2 0 0 1-3.46 0"></path>
            </svg>
          </span>
          <span class="admin-nav-text"><?= e(__('admin_nav_notifications')) ?></span>
        </a>
      </li>

      <!-- 9. Messages Inbox (صندوق الرسائل - Admin Only) -->
      <li class="admin-nav-item">
        <a href="<?= url('admin/messages/index.php') ?>" class="admin-nav-link <?= $isMessagesActive ? 'active' : '' ?>">
          <span class="admin-nav-icon" aria-hidden="true">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
              <rect width="20" height="16" x="2" y="4" rx="2"></rect>
              <path d="m22 7-8.97 5.7a1.94 1.94 0 0 1-2.06 0L2 7"></path>
            </svg>
          </span>
          <span class="admin-nav-text"><?= e(__('admin_nav_messages')) ?></span>
          <?php if ($unreadMessagesCount > 0): ?>
            <span class="admin-nav-badge" aria-label="<?= (int)$unreadMessagesCount ?> <?= e(__('messages_badge_unread')) ?>"><?= (int)$unreadMessagesCount ?></span>
          <?php endif; ?>
        </a>
      </li>

      <!-- 9. Audit Logs (Admin Only) -->
      <li class="admin-nav-item">
        <a href="<?= url('admin/audit-logs/index.php') ?>" class="admin-nav-link <?= $isAuditLogsActive ? 'active' : '' ?>">
          <span class="admin-nav-icon" aria-hidden="true">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
              <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
              <polyline points="14 2 14 8 20 8"></polyline>
              <line x1="16" y1="13" x2="8" y2="13"></line>
              <line x1="16" y1="17" x2="8" y2="17"></line>
              <polyline points="10 9 9 9 8 9"></polyline>
            </svg>
          </span>
          <span class="admin-nav-text"><?= e(__('admin_nav_audit_logs')) ?></span>
        </a>
      </li>
      <?php endif; ?>
    </ul>
  </nav>
</aside>

