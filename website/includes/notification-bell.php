<?php
/**
 * INABA (إنابة) — Header Notifications Bell & Dropdown Component
 * Reusable component for authenticated topbars across Admin, Requester, Performer, and Public Portals.
 * Strictly scoped to the current authenticated user (Auth::id()).
 *
 * CRITICAL SEMANTICS:
 * - Opening or previewing NEVER mutates notifications.is_read.
 * - Displays latest 5 personal notifications belonging strictly to Auth::id().
 * - Coexists cleanly with the avatar account menu (mutually exclusive open state).
 */

if (!function_exists('auth_check') || !auth_check()) {
    return;
}

$currentAuthUserId = Auth::id();
if (!$currentAuthUserId || $currentAuthUserId <= 0) {
    return;
}

$userNotifService = new UserNotificationService();
$notifData = $userNotifService->getDropdownData($currentAuthUserId, 5);

$notifUnreadCount = $notifData['unread_count'];
$notifBadgeDisplay = $notifData['badge_display'];
$notifHasUnread = $notifData['has_unread'];
$notifItems = $notifData['items'];
$notifViewAllUrl = $notifData['view_all_url'];
?>

<div class="header-notif-wrapper" id="headerNotifWrapper">
  <!-- 1. Notification Bell Button Trigger -->
  <button type="button" 
          class="header-notif-bell-btn" 
          id="headerNotifTrigger" 
          aria-label="<?= e(__('header_notifications')) ?>" 
          aria-haspopup="menu" 
          aria-expanded="false" 
          title="<?= e(__('header_notifications')) ?>">
    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
      <path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"></path>
      <path d="M13.73 21a2 2 0 0 1-3.46 0"></path>
    </svg>
    <?php if ($notifHasUnread): ?>
      <span class="header-notif-badge" id="headerNotifBadge" aria-label="<?= e(str_replace(':count', (string)$notifUnreadCount, __('header_notifications_unread'))) ?>">
        <?= e($notifBadgeDisplay) ?>
      </span>
    <?php endif; ?>
  </button>

  <!-- 2. Compact Notification Dropdown Menu -->
  <div class="header-notif-dropdown" id="headerNotifMenu" role="menu" aria-label="<?= e(__('header_notifications')) ?>">
    <!-- Header: Title + Unread Count Pill -->
    <div class="header-notif-header">
      <h3 class="header-notif-title"><?= e(__('header_notifications')) ?></h3>
      <?php if ($notifHasUnread): ?>
        <span class="header-notif-unread-count">
          <?= e(str_replace(':count', (string)$notifUnreadCount, __('header_notifications_unread'))) ?>
        </span>
      <?php endif; ?>
    </div>

    <!-- Body: List of Latest 5 Notifications or Empty State -->
    <?php if (empty($notifItems)): ?>
      <div class="header-notif-empty">
        <svg class="header-notif-empty-icon" width="36" height="36" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
          <path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"></path>
          <path d="M13.73 21a2 2 0 0 1-3.46 0"></path>
        </svg>
        <p class="header-notif-empty-title"><?= e(__('header_notifications_empty')) ?></p>
        <p class="header-notif-empty-desc"><?= e(__('header_notifications_empty_desc')) ?></p>
      </div>
    <?php else: ?>
      <ul class="header-notif-list" role="list">
        <?php foreach ($notifItems as $item): ?>
          <?php
            $isUnread = ((int)$item['is_read'] === 0);
            $type = (string)($item['notification_type'] ?? 'system');
          ?>
          <li class="header-notif-item <?= $isUnread ? 'is-unread' : '' ?>" role="listitem">
            <!-- Type Icon Wrap -->
            <div class="header-notif-icon-wrap type-<?= e($type) ?>" aria-hidden="true">
              <?php if ($type === 'status_update'): ?>
                <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                  <polyline points="23 4 23 10 17 10"></polyline>
                  <path d="M20.49 15a9 9 0 1 1-2.12-9.36L23 10"></path>
                </svg>
              <?php elseif ($type === 'assignment'): ?>
                <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                  <path d="M16 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path>
                  <circle cx="8.5" cy="7" r="4"></circle>
                  <polyline points="17 11 19 13 23 9"></polyline>
                </svg>
              <?php elseif ($type === 'document_review'): ?>
                <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                  <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
                  <polyline points="14 2 14 8 20 8"></polyline>
                  <line x1="9" y1="15" x2="15" y2="15"></line>
                </svg>
              <?php else: ?>
                <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                  <circle cx="12" cy="12" r="10"></circle>
                  <line x1="12" y1="8" x2="12" y2="12"></line>
                  <line x1="12" y1="16" x2="12.01" y2="16"></line>
                </svg>
              <?php endif; ?>
            </div>

            <!-- Content -->
            <div class="header-notif-content">
              <div class="header-notif-item-top">
                <h4 class="header-notif-item-title"><?= e($item['title']) ?></h4>
                <?php if ($isUnread): ?>
                  <span class="header-notif-dot" aria-hidden="true" title="<?= e(__('notification_read_status_unread', 'غير مقروء')) ?>"></span>
                <?php endif; ?>
              </div>
              <p class="header-notif-message"><?= e($item['message']) ?></p>
              <div class="header-notif-meta">
                <span class="header-notif-time"><?= e(format_relative_time($item['created_at'])) ?></span>
                <?php if (!empty($item['request_url'])): ?>
                  <a href="<?= e($item['request_url']) ?>" class="header-notif-req-link" title="<?= e(__('umrah_request', 'طلب العمرة')) ?>">
                    #<?= e($item['request_number'] ?? $item['related_request_id']) ?>
                  </a>
                <?php elseif (!empty($item['action_url'])): ?>
                  <a href="<?= e($item['action_url']) ?>" class="header-notif-req-link" title="<?= e(__('admin_btn_view_details', 'عرض التفاصيل')) ?>">
                    <?= e(__('admin_btn_view_details', 'عرض التفاصيل')) ?>
                  </a>
                <?php endif; ?>
              </div>
            </div>
          </li>
        <?php endforeach; ?>
      </ul>
    <?php endif; ?>

    <!-- Footer Action -->
    <div class="header-notif-footer">
      <a href="<?= e($notifViewAllUrl) ?>" class="header-notif-footer-btn" role="menuitem">
        <?= e(__('header_notifications_view_all')) ?>
        <span aria-hidden="true"><?= current_direction() === 'rtl' ? '←' : '→' ?></span>
      </a>
    </div>
  </div>
</div>

<script>
(function() {
  var trigger = document.getElementById('headerNotifTrigger');
  var menu = document.getElementById('headerNotifMenu');
  var wrapper = document.getElementById('headerNotifWrapper');
  if (!trigger || !menu || !wrapper) return;

  function closeNotifMenu() {
    menu.classList.remove('show');
    trigger.setAttribute('aria-expanded', 'false');
  }

  function openNotifMenu() {
    // Coexistence: close any open account avatar dropdown
    var otherMenus = [
      document.getElementById('inabaAccountDropdownMenu'),
      document.getElementById('adminProfileDropdownMenu'),
      document.getElementById('headerProfileDropdownMenu'),
      document.getElementById('reqProfileDropdownMenu'),
      document.getElementById('perfProfileDropdown'),
      document.getElementById('adminLangDropdownMenu'),
      document.getElementById('langDropdownMenu'),
      document.getElementById('reqLangDropdownMenu'),
      document.getElementById('perfLangDropdownMenu')
    ];
    otherMenus.forEach(function(m) {
      if (m && m.classList.contains('show')) {
        m.classList.remove('show');
      }
    });

    var otherTriggers = [
      document.getElementById('inabaAccountMenuTrigger'),
      document.getElementById('adminProfileDropdownTrigger'),
      document.getElementById('headerProfileDropdownTrigger'),
      document.getElementById('reqProfileDropdownTrigger'),
      document.getElementById('perfProfileTrigger')
    ];
    otherTriggers.forEach(function(t) {
      if (t) t.setAttribute('aria-expanded', 'false');
    });

    menu.classList.add('show');
    trigger.setAttribute('aria-expanded', 'true');
  }

  trigger.addEventListener('click', function(e) {
    e.stopPropagation();
    var isOpen = menu.classList.contains('show');
    if (isOpen) {
      closeNotifMenu();
    } else {
      openNotifMenu();
    }
  });

  // Close when clicking outside
  document.addEventListener('click', function(e) {
    if (!wrapper.contains(e.target)) {
      closeNotifMenu();
    }
  });

  // Close on Escape key
  document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape' || e.key === 'Esc') {
      closeNotifMenu();
    }
  });

  // When avatar account trigger is clicked, close notification menu
  var accountTriggers = [
    document.getElementById('adminProfileDropdownTrigger'),
    document.getElementById('headerProfileDropdownTrigger'),
    document.getElementById('reqProfileDropdownTrigger'),
    document.getElementById('perfProfileTrigger'),
    document.getElementById('adminLangDropdownTrigger'),
    document.getElementById('langDropdownTrigger'),
    document.getElementById('reqLangDropdownTrigger'),
    document.getElementById('perfLangDropdownTrigger')
  ];
  accountTriggers.forEach(function(at) {
    if (at) {
      at.addEventListener('click', function() {
        closeNotifMenu();
      });
    }
  });
})();
</script>
