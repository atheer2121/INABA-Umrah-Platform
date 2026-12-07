<?php
/**
 * INABA (إنابة) — Personal Notifications Center
 * Shared authenticated module providing personal in-app notifications history.
 * Strictly scoped to the authenticated user (Auth::id()).
 *
 * CRITICAL ARCHITECTURE:
 * - Completely separate from Admin Notifications Center (website/admin/notifications/).
 * - Available to all authenticated roles (Admin, Requester, Performer, Supervisor).
 * - Adapts to current portal shell without exposing Admin sidebar to non-admins.
 * - Server-side pagination and individual ownership-verified Mark as Read.
 */

require_once __DIR__ . '/../bootstrap.php';

// Enforce authenticated session
RequireAuth::handle();

$currentUserId = Auth::id();
$userNotifService = new UserNotificationService();

// Handle individual Mark as Read POST mutation
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        Session::flash('error', __('auth_csrf_invalid', 'انتهت صلاحية الجلسة، يرجى إعادة المحاولة.'));
        header('Location: ' . url('notifications/index.php'));
        exit;
    }

    $action = trim((string)($_POST['action'] ?? ''));
    $tabParam = trim((string)($_POST['tab'] ?? 'all'));
    $pageParam = max(1, (int)($_POST['page'] ?? 1));

    if ($action === 'mark_read') {
        $notifId = (int)($_POST['notification_id'] ?? 0);
        if ($notifId > 0) {
            $success = $userNotifService->markAsRead($notifId, $currentUserId);
            if ($success) {
                Session::flash('success', __('personal_notif_marked_read'));
            }
        }
    } elseif ($action === 'mark_all_read') {
        $success = $userNotifService->markAllAsRead($currentUserId);
        if ($success) {
            Session::flash('success', __('personal_notif_all_marked_read', 'تم تحديد جميع الإشعارات كمقروءة.'));
        }
    }

    $redirectUrl = url('notifications/index.php?tab=' . urlencode($tabParam) . '&page=' . $pageParam);
    header('Location: ' . $redirectUrl);
    exit;
}

// Filter and pagination parameters
$tab = trim((string)($_GET['tab'] ?? 'all'));
if (!in_array($tab, ['all', 'unread', 'read'], true)) {
    $tab = 'all';
}
$page = max(1, (int)($_GET['page'] ?? 1));
$perPage = 10;

$data = $userNotifService->getPaginatedData($currentUserId, $page, $perPage, $tab);
$notifications = $data['items'];
$total = $data['total'];
$totalPages = $data['totalPages'];
$unreadCount = $data['unread_count'];

// Resolve portal shell context with canonical role priority:
// 1. Admin
// 2. Supervisor (Review shell with supervisor-limited sidebar)
// 3. Performer (Approved performer shell)
// 4. Requester (Default fallback for requester and general authenticated users)
$isAdmin = function_exists('auth_has_role') && auth_has_role('admin');
$isSupervisor = !$isAdmin && function_exists('auth_has_role') && auth_has_role('supervisor');
$isPerformer = !$isAdmin && !$isSupervisor && class_exists('RequirePerformer') && RequirePerformer::isApprovedPerformer($currentUserId);
$isRequester = !$isAdmin && !$isSupervisor && !$isPerformer;

// Admin and Supervisor share the administrative review shell (supervisor-limited sidebar automatically enforced)
$useAdminShell = ($isAdmin || $isSupervisor);

$pageTitle = __('personal_notifications_title');
$topbarTitle = $pageTitle;
$locale = current_locale();
$direction = current_direction();
?>
<!DOCTYPE html>
<html lang="<?= e($locale) ?>" dir="<?= e($direction) ?>" data-theme="light">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= e($pageTitle) ?> — <?= e(__('app_name')) ?></title>
  <link rel="icon" type="image/x-icon" href="<?= asset_url('images/favicon/favicon.ico') ?>">
  <link rel="icon" type="image/png" sizes="32x32" href="<?= asset_url('images/favicon/favicon-32x32.png') ?>">
  <link rel="apple-touch-icon" href="<?= asset_url('images/favicon/apple-touch-icon.png') ?>">
  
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
  <?php if ($useAdminShell): ?>
    <link rel="stylesheet" href="<?= asset_url('css/admin.css') ?>">
  <?php elseif ($isPerformer): ?>
    <link rel="stylesheet" href="<?= asset_url('css/performer.css') ?>">
  <?php else: ?>
    <link rel="stylesheet" href="<?= asset_url('css/requester.css') ?>">
  <?php endif; ?>
</head>
<body class="<?= $useAdminShell ? 'admin-body' : ($isPerformer ? 'perf-body' : '') ?>">

<?php if ($useAdminShell): ?>
  <!-- Admin / Supervisor Review Shell -->
  <div class="admin-shell">
    <?php require dirname(__DIR__) . '/admin/includes/sidebar.php'; ?>
    <div class="admin-main-viewport">
      <?php require dirname(__DIR__) . '/admin/includes/topbar.php'; ?>
      <main class="admin-content-canvas" id="mainContent">

<?php elseif ($isPerformer): ?>
  <!-- Performer Portal Layout -->
  <div class="perf-layout">
    <?php require dirname(__DIR__) . '/performer/includes/sidebar.php'; ?>
    <div class="perf-main">
      <?php require dirname(__DIR__) . '/performer/includes/topbar.php'; ?>
      <main class="perf-content" id="mainContent">

<?php else: ?>
  <!-- Requester Portal Layout -->
  <div class="req-app-layout">
    <?php require dirname(__DIR__) . '/requester/includes/sidebar.php'; ?>
    <div class="req-main-viewport">
      <?php require dirname(__DIR__) . '/requester/includes/topbar.php'; ?>
      <main class="req-content-canvas" id="mainContent">
<?php endif; ?>

      <!-- Flash Messages -->
      <?php if ($flashSuccess = Session::getFlash('success')): ?>
        <div class="<?= $useAdminShell ? 'admin-alert admin-alert-success' : ($isPerformer ? 'perf-alert perf-alert-success' : 'req-alert req-alert-success') ?>" style="margin-bottom:1.5rem;" role="alert">
          <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path>
            <polyline points="22 4 12 14.01 9 11.01"></polyline>
          </svg>
          <div><?= e($flashSuccess) ?></div>
        </div>
      <?php endif; ?>

      <?php if ($flashError = Session::getFlash('error')): ?>
        <div class="<?= $useAdminShell ? 'admin-alert admin-alert-danger' : ($isPerformer ? 'perf-alert perf-alert-danger' : 'req-alert req-alert-danger') ?>" style="margin-bottom:1.5rem;" role="alert">
          <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <circle cx="12" cy="12" r="10"></circle>
            <line x1="12" y1="8" x2="12" y2="12"></line>
            <line x1="12" y1="16" x2="12.01" y2="16"></line>
          </svg>
          <div><?= e($flashError) ?></div>
        </div>
      <?php endif; ?>

      <!-- 1. Header Row -->
      <section class="personal-notif-header-row" aria-label="<?= e(__('personal_notifications_title')) ?>">
        <div class="personal-notif-title-wrap">
          <h1 class="personal-notif-heading"><?= e(__('personal_notifications_title')) ?></h1>
          <p class="personal-notif-sub"><?= e(__('personal_notifications_sub')) ?></p>
        </div>
        <div class="personal-notif-header-actions" style="display:flex; align-items:center; gap:0.75rem; flex-wrap:wrap;">
          <?php if ($unreadCount > 0): ?>
            <div class="personal-notif-unread-pill">
              <span class="header-notif-dot" aria-hidden="true"></span>
              <span><?= e(str_replace(':count', (string)$unreadCount, __('header_notifications_unread'))) ?></span>
            </div>
            <form method="POST" action="<?= url('notifications/index.php') ?>" class="personal-notif-mark-all-form">
              <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>">
              <input type="hidden" name="action" value="mark_all_read">
              <input type="hidden" name="tab" value="<?= e($tab) ?>">
              <input type="hidden" name="page" value="<?= (int)$page ?>">
              <button type="submit" class="btn btn-outline" style="font-size:0.85rem; padding:0.45rem 0.9rem; display:inline-flex; align-items:center; gap:0.4rem;">
                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                  <polyline points="20 6 9 17 4 12"></polyline>
                </svg>
                <span><?= e(__('personal_notif_mark_all_read', 'تحديد الكل كمقروء')) ?></span>
              </button>
            </form>
          <?php endif; ?>
        </div>
      </section>

      <!-- 2. Tabs Bar -->
      <nav class="personal-notif-tabs" aria-label="Notification filter tabs">
        <a href="<?= url('notifications/index.php?tab=all') ?>" class="personal-notif-tab <?= ($tab === 'all') ? 'active' : '' ?>">
          <?= e(__('personal_notif_tab_all')) ?>
        </a>
        <a href="<?= url('notifications/index.php?tab=unread') ?>" class="personal-notif-tab <?= ($tab === 'unread') ? 'active' : '' ?>">
          <?= e(__('personal_notif_tab_unread')) ?>
          <?php if ($unreadCount > 0): ?>
            <span class="personal-notif-tab-count"><?= (int)$unreadCount ?></span>
          <?php endif; ?>
        </a>
        <a href="<?= url('notifications/index.php?tab=read') ?>" class="personal-notif-tab <?= ($tab === 'read') ? 'active' : '' ?>">
          <?= e(__('personal_notif_tab_read')) ?>
        </a>
      </nav>

      <!-- 3. Notifications List Card -->
      <div class="personal-notif-card">
        <?php if (empty($notifications)): ?>
          <div class="header-notif-empty" style="padding:4rem 2rem;">
            <svg class="header-notif-empty-icon" width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
              <path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"></path>
              <path d="M13.73 21a2 2 0 0 1-3.46 0"></path>
            </svg>
            <p class="header-notif-empty-title" style="font-size:1.1rem; margin-top:0.5rem;">
              <?php if ($tab === 'unread'): ?>
                <?= e(__('personal_notif_empty_unread')) ?>
              <?php elseif ($tab === 'read'): ?>
                <?= e(__('personal_notif_empty_read')) ?>
              <?php else: ?>
                <?= e(__('personal_notif_empty_all')) ?>
              <?php endif; ?>
            </p>
            <p class="header-notif-empty-desc"><?= e(__('header_notifications_empty_desc')) ?></p>
          </div>
        <?php else: ?>
          <ul class="personal-notif-list" role="list">
            <?php foreach ($notifications as $item): ?>
              <?php
                $isUnread = ((int)$item['is_read'] === 0);
                $type = (string)($item['notification_type'] ?? 'system');
              ?>
              <li class="personal-notif-row <?= $isUnread ? 'is-unread' : '' ?>" role="listitem">
                <!-- Icon -->
                <div class="header-notif-icon-wrap type-<?= e($type) ?>" aria-hidden="true">
                  <?php if ($type === 'status_update'): ?>
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                      <polyline points="23 4 23 10 17 10"></polyline>
                      <path d="M20.49 15a9 9 0 1 1-2.12-9.36L23 10"></path>
                    </svg>
                  <?php elseif ($type === 'assignment'): ?>
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                      <path d="M16 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path>
                      <circle cx="8.5" cy="7" r="4"></circle>
                      <polyline points="17 11 19 13 23 9"></polyline>
                    </svg>
                  <?php elseif ($type === 'document_review'): ?>
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                      <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
                      <polyline points="14 2 14 8 20 8"></polyline>
                      <line x1="9" y1="15" x2="15" y2="15"></line>
                    </svg>
                  <?php else: ?>
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                      <circle cx="12" cy="12" r="10"></circle>
                      <line x1="12" y1="8" x2="12" y2="12"></line>
                      <line x1="12" y1="16" x2="12.01" y2="16"></line>
                    </svg>
                  <?php endif; ?>
                </div>

                <!-- Main Details -->
                <div class="personal-notif-body">
                  <div class="personal-notif-meta-top">
                    <div class="personal-notif-tags">
                      <span class="personal-notif-type-tag"><?= e(notification_type_name($type)) ?></span>
                      <?php if ($isUnread): ?>
                        <span class="personal-notif-status-badge badge-unread"><?= e(__('notification_read_status_unread', 'غير مقروء')) ?></span>
                      <?php else: ?>
                        <span class="personal-notif-status-badge badge-read"><?= e(__('notification_read_status_read', 'مقروء')) ?></span>
                      <?php endif; ?>
                    </div>
                    <time class="personal-notif-date" title="<?= e(format_datetime($item['created_at'], 'Y-m-d H:i:s')) ?>">
                      <?= e(format_relative_time($item['created_at'])) ?>
                    </time>
                  </div>

                  <h3 class="personal-notif-item-title"><?= e($item['title']) ?></h3>
                  <p class="personal-notif-item-text"><?= e($item['message']) ?></p>

                  <div class="personal-notif-footer-row">
                    <div class="personal-notif-context-wrap">
                      <?php if (!empty($item['request_url'])): ?>
                        <a href="<?= e($item['request_url']) ?>" class="header-notif-req-link">
                          <?= e(__('umrah_request', 'طلب العمرة')) ?> #<?= e($item['request_number'] ?? $item['related_request_id']) ?>
                        </a>
                      <?php endif; ?>
                      <span class="personal-notif-exact-time" style="font-size:0.75rem; color:var(--text-muted);">
                        <?= e(format_datetime($item['created_at'])) ?>
                      </span>
                    </div>

                    <?php if ($isUnread): ?>
                      <form method="POST" action="<?= url('notifications/index.php') ?>" class="personal-notif-mark-form">
                        <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>">
                        <input type="hidden" name="action" value="mark_read">
                        <input type="hidden" name="notification_id" value="<?= (int)$item['id'] ?>">
                        <input type="hidden" name="tab" value="<?= e($tab) ?>">
                        <input type="hidden" name="page" value="<?= (int)$page ?>">
                        <button type="submit" class="personal-notif-mark-btn">
                          <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <polyline points="20 6 9 17 4 12"></polyline>
                          </svg>
                          <span><?= e(__('personal_notif_mark_read')) ?></span>
                        </button>
                      </form>
                    <?php endif; ?>
                  </div>
                </div>
              </li>
            <?php endforeach; ?>
          </ul>
        <?php endif; ?>

        <!-- 4. Server-Side Pagination -->
        <?php if ($totalPages > 1): ?>
          <div class="admin-table-pagination" style="padding:1.25rem 1.5rem; border-top:1px solid var(--border-light, #E5E7EB); display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:1rem;">
            <div style="font-size:0.85rem; color:var(--text-secondary);">
              <?= e(__('pagination_showing', 'عرض')) ?> <?= (int)(($page - 1) * $perPage + 1) ?> - <?= (int)min($total, $page * $perPage) ?> <?= e(__('pagination_of', 'من')) ?> <?= (int)$total ?>
            </div>
            <div style="display:flex; gap:0.4rem; align-items:center;">
              <?php if ($page > 1): ?>
                <a href="<?= url('notifications/index.php?tab=' . urlencode($tab) . '&page=' . ($page - 1)) ?>" class="btn btn-outline" style="padding:0.4rem 0.8rem; font-size:0.85rem;">
                  <?= current_direction() === 'rtl' ? '→' : '←' ?>
                </a>
              <?php endif; ?>

              <?php for ($p = 1; $p <= $totalPages; $p++): ?>
                <?php if ($p === $page): ?>
                  <span class="btn btn-gold" style="padding:0.4rem 0.85rem; font-size:0.85rem; min-width:36px; text-align:center;"><?= $p ?></span>
                <?php elseif ($p === 1 || $p === $totalPages || abs($p - $page) <= 2): ?>
                  <a href="<?= url('notifications/index.php?tab=' . urlencode($tab) . '&page=' . $p) ?>" class="btn btn-outline" style="padding:0.4rem 0.85rem; font-size:0.85rem; min-width:36px; text-align:center;">
                    <?= $p ?>
                  </a>
                <?php elseif (abs($p - $page) === 3): ?>
                  <span style="padding:0.4rem; color:var(--text-muted);">…</span>
                <?php endif; ?>
              <?php endfor; ?>

              <?php if ($page < $totalPages): ?>
                <a href="<?= url('notifications/index.php?tab=' . urlencode($tab) . '&page=' . ($page + 1)) ?>" class="btn btn-outline" style="padding:0.4rem 0.8rem; font-size:0.85rem;">
                  <?= current_direction() === 'rtl' ? '←' : '→' ?>
                </a>
              <?php endif; ?>
            </div>
          </div>
        <?php endif; ?>
      </div>

<?php if ($useAdminShell): ?>
      </main>
    </div>
  </div>
<?php elseif ($isPerformer): ?>
      </main>
    </div>
  </div>
<?php else: ?>
      </main>
    </div>
  </div>
<?php endif; ?>

</body>
</html>
