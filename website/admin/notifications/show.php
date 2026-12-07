<?php
/**
 * INABA (إنابة) — Admin Notification Details
 * Phase A8: Platform Notification Record Inspection, Recipient Context & Linked Request
 *
 * CRITICAL SEMANTICS:
 * - Read-only management and observability center.
 * - Viewing this record does NOT mutate or update recipient is_read status.
 * - Stored notification title and message are authentic database content and are NOT auto-translated.
 */

require_once __DIR__ . '/../../bootstrap.php';

// Strict Admin-only Access Guard
RequireRole::handle('admin');

$notifId = (int)($_GET['id'] ?? 0);
$notifService = new AdminNotificationService();
$notif = $notifService->getNotificationDetails($notifId);

$pageTitle = $notif ? ('#' . $notif['id'] . ' — ' . __('admin_notif_details_title')) : __('admin_notif_not_found');
$topbarTitle = __('admin_notif_details_title');
$locale = current_locale();
$dir = current_direction();
?>
<!DOCTYPE html>
<html lang="<?= e($locale) ?>" dir="<?= e($dir) ?>" data-theme="light">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= e($pageTitle) ?> — <?= e(__('app_name')) ?></title>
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
  <link rel="stylesheet" href="<?= asset_url('css/admin.css') ?>">
</head>
<body class="admin-body">

<div class="admin-shell">
  <!-- Sidebar Include -->
  <?php require __DIR__ . '/../includes/sidebar.php'; ?>

  <!-- Main Viewport -->
  <div class="admin-main-viewport">
    <!-- Topbar Include -->
    <?php require __DIR__ . '/../includes/topbar.php'; ?>

    <main class="admin-content-canvas" id="mainContent">

      <?php if (!$notif): ?>
        <!-- Notification Not Found State -->
        <div class="admin-table-card">
          <div class="admin-empty-state">
            <div class="admin-empty-icon" aria-hidden="true">
              <svg width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round">
                <circle cx="12" cy="12" r="10"></circle>
                <line x1="12" y1="8" x2="12" y2="12"></line>
                <line x1="12" y1="16" x2="12.01" y2="16"></line>
              </svg>
            </div>
            <h3 class="admin-empty-title"><?= e(__('admin_notif_not_found')) ?></h3>
            <p class="admin-empty-desc"><?= e(__('admin_notif_not_found_desc')) ?></p>
            <a href="<?= url('admin/notifications/index.php') ?>" class="btn btn-gold" style="margin-top:1.25rem;">
              <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <line x1="19" y1="12" x2="5" y2="12"></line>
                <polyline points="<?= $dir === 'rtl' ? '12 19 19 12 12 5' : '12 5 5 12 12 19' ?>"></polyline>
              </svg>
              <?= e(__('admin_notif_back_to_list')) ?>
            </a>
          </div>
        </div>

      <?php else: ?>
        <?php
          $typeBadgeClass = notification_type_badge_class($notif['notification_type']);
          $typeLabel = notification_type_name($notif['notification_type']);
          $readBadgeClass = notification_read_status_badge_class($notif['is_read']);
          $readLabel = notification_read_status_name($notif['is_read']);
        ?>

        <!-- Header Action Bar -->
        <div style="display:flex; align-items:center; justify-content:space-between; flex-wrap:wrap; gap:1rem; margin-bottom:1.5rem;">
          <div style="display:flex; align-items:center; gap:0.75rem;">
            <a href="<?= url('admin/notifications/index.php') ?>" class="btn btn-outline" title="<?= e(__('admin_notif_back_to_list')) ?>">
              <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <line x1="19" y1="12" x2="5" y2="12"></line>
                <polyline points="<?= $dir === 'rtl' ? '12 19 19 12 12 5' : '12 5 5 12 12 19' ?>"></polyline>
              </svg>
              <?= e(__('admin_notif_back_to_list')) ?>
            </a>
            <span class="badge-cert-num" dir="ltr" style="font-size:0.95rem; padding:0.35rem 0.85rem;">
              #<?= (int)$notif['id'] ?>
            </span>
            <span class="<?= e($typeBadgeClass) ?>">
              <?= e($typeLabel) ?>
            </span>
            <span class="<?= e($readBadgeClass) ?>">
              <?= e($readLabel) ?>
            </span>
          </div>

          <div style="display:flex; align-items:center; gap:0.65rem;">
            <?php if (!empty($notif['related_request_id'])): ?>
              <a href="<?= url('admin/requests/show.php?id=' . (int)$notif['related_request_id']) ?>" class="btn btn-outline">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                  <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
                  <polyline points="14 2 14 8 20 8"></polyline>
                </svg>
                <?= e(__('admin_notif_back_to_request')) ?>
              </a>
            <?php endif; ?>
          </div>
        </div>

        <!-- Observational Read-Only Banner -->
        <div class="alert alert-info" style="margin-bottom:1.5rem; display:flex; align-items:flex-start; gap:0.75rem; border-radius:10px;">
          <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="flex-shrink:0; margin-top:0.15rem;" aria-hidden="true">
            <rect x="3" y="11" width="18" height="11" rx="2" ry="2"></rect>
            <path d="M7 11V7a5 5 0 0 1 10 0v4"></path>
          </svg>
          <div style="font-size:0.86rem; line-height:1.5;">
            <?= e(__('admin_notif_readonly_notice')) ?>
          </div>
        </div>

        <!-- Section 1 & 2: Overview and Recipient Grid -->
        <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(340px, 1fr)); gap:1.5rem; margin-bottom:1.5rem;">

          <!-- Section 1: Overview -->
          <div class="admin-table-card">
            <div class="admin-table-header">
              <h2 class="admin-table-title" style="display:flex; align-items:center; gap:0.5rem;">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="color:var(--admin-gold-primary);" aria-hidden="true">
                  <path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"></path>
                  <path d="M13.73 21a2 2 0 0 1-3.46 0"></path>
                </svg>
                <?= e(__('admin_notif_sec_overview')) ?>
              </h2>
            </div>

            <div style="display:flex; flex-direction:column; gap:0.85rem; font-size:0.9rem;">
              <div>
                <span class="admin-text-muted" style="display:block; font-size:0.8rem; margin-bottom:0.25rem;"><?= e(__('admin_notif_id_label')) ?></span>
                <span dir="ltr" style="font-weight:700; color:var(--admin-text-main); font-size:0.95rem;">
                  #<?= (int)$notif['id'] ?>
                </span>
              </div>

              <div>
                <span class="admin-text-muted" style="display:block; font-size:0.8rem; margin-bottom:0.25rem;"><?= e(__('admin_notif_type')) ?></span>
                <span class="<?= e($typeBadgeClass) ?>">
                  <?= e($typeLabel) ?>
                </span>
              </div>

              <div>
                <span class="admin-text-muted" style="display:block; font-size:0.8rem; margin-bottom:0.25rem;"><?= e(__('admin_notif_read_status')) ?></span>
                <span class="<?= e($readBadgeClass) ?>">
                  <?= e($readLabel) ?>
                </span>
              </div>

              <div>
                <span class="admin-text-muted" style="display:block; font-size:0.8rem; margin-bottom:0.25rem;"><?= e(__('admin_notif_created_at')) ?></span>
                <span class="admin-date-text" dir="ltr" style="font-size:0.92rem; font-weight:600; color:var(--admin-text-main);">
                  <?= e(format_datetime($notif['created_at'], 'Y-m-d H:i:s')) ?>
                </span>
              </div>
            </div>
          </div>

          <!-- Section 2: Recipient Details -->
          <div class="admin-table-card">
            <div class="admin-table-header">
              <h2 class="admin-table-title" style="display:flex; align-items:center; gap:0.5rem;">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="color:var(--admin-emerald-primary);" aria-hidden="true">
                  <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path>
                  <circle cx="12" cy="7" r="4"></circle>
                </svg>
                <?= e(__('admin_notif_sec_recipient')) ?>
              </h2>
              <a href="<?= url('admin/users/show.php?id=' . (int)$notif['user_id']) ?>" class="btn btn-outline btn-sm">
                <?= e(__('admin_users_view_details', 'الملف الشخصي')) ?>
              </a>
            </div>

            <div style="display:flex; flex-direction:column; gap:0.85rem; font-size:0.9rem;">
              <div>
                <span class="admin-text-muted" style="display:block; font-size:0.8rem; margin-bottom:0.25rem;"><?= e(__('admin_notif_recipient')) ?></span>
                <strong style="font-size:1.05rem; color:var(--admin-text-main); display:block;">
                  <?= e($notif['recipient_name']) ?>
                </strong>
              </div>

              <div>
                <span class="admin-text-muted" style="display:block; font-size:0.8rem; margin-bottom:0.25rem;"><?= e(__('auth_email_label', 'البريد الإلكتروني')) ?></span>
                <span dir="ltr" style="font-weight:600; color:var(--admin-text-main); display:block;">
                  <?= e($notif['recipient_email']) ?>
                </span>
              </div>

              <?php if (!empty($notif['recipient_phone'])): ?>
                <div>
                  <span class="admin-text-muted" style="display:block; font-size:0.8rem; margin-bottom:0.25rem;"><?= e(__('auth_phone_label', 'رقم الهاتف')) ?></span>
                  <span dir="ltr" style="font-weight:600; color:var(--admin-text-main); display:block;">
                    <?= e($notif['recipient_phone']) ?>
                  </span>
                </div>
              <?php endif; ?>

              <div>
                <span class="admin-text-muted" style="display:block; font-size:0.8rem; margin-bottom:0.25rem;"><?= e(__('admin_notif_account_status')) ?></span>
                <span class="badge <?= $notif['recipient_account_status'] === 'active' ? 'badge-success' : 'badge-warning' ?>">
                  <?= e($notif['recipient_account_status']) ?>
                </span>
              </div>
            </div>
          </div>

        </div>

        <!-- Section 3: Notification Message Content -->
        <div class="admin-table-card" style="margin-bottom:1.5rem;">
          <div class="admin-table-header">
            <h2 class="admin-table-title" style="display:flex; align-items:center; gap:0.5rem;">
              <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"></path>
              </svg>
              <?= e(__('admin_notif_sec_message')) ?>
            </h2>
          </div>

          <div style="display:flex; flex-direction:column; gap:1rem;">
            <div>
              <span class="admin-text-muted" style="display:block; font-size:0.82rem; margin-bottom:0.4rem;"><?= e(__('admin_notif_title')) ?></span>
              <strong style="font-size:1.15rem; color:var(--admin-text-main); display:block; line-height:1.4;">
                <?= e($notif['title']) ?>
              </strong>
            </div>

            <div>
              <span class="admin-text-muted" style="display:block; font-size:0.82rem; margin-bottom:0.4rem;"><?= e(__('admin_notif_title')) ?> — <?= e(__('admin_notif_sec_message')) ?></span>
              <div class="admin-notif-message-box">
                <?= nl2br(e($notif['message'])) ?>
              </div>
            </div>
          </div>
        </div>

        <!-- Section 4 & 5: Linked Request and Delivery State Grid -->
        <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(340px, 1fr)); gap:1.5rem; margin-bottom:1.5rem;">

          <!-- Section 4: Linked Umrah Request -->
          <div class="admin-table-card">
            <div class="admin-table-header">
              <h2 class="admin-table-title" style="display:flex; align-items:center; gap:0.5rem;">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                  <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
                  <polyline points="14 2 14 8 20 8"></polyline>
                </svg>
                <?= e(__('admin_notif_sec_request')) ?>
              </h2>
              <?php if (!empty($notif['related_request_id'])): ?>
                <a href="<?= url('admin/requests/show.php?id=' . (int)$notif['related_request_id']) ?>" class="badge-request-num" dir="ltr">
                  <?= e($notif['request_number']) ?>
                </a>
              <?php endif; ?>
            </div>

            <div style="display:flex; flex-direction:column; gap:0.85rem; font-size:0.9rem;">
              <?php if (!empty($notif['related_request_id'])): ?>
                <div>
                  <span class="admin-text-muted" style="display:block; font-size:0.8rem; margin-bottom:0.25rem;"><?= e(__('admin_req_th_number', 'رقم الطلب')) ?></span>
                  <span dir="ltr" style="font-weight:700; color:var(--admin-text-main);">
                    <?= e($notif['request_number']) ?>
                  </span>
                </div>

                <?php if (!empty($notif['request_status'])): ?>
                  <div>
                    <span class="admin-text-muted" style="display:block; font-size:0.8rem; margin-bottom:0.25rem;"><?= e(__('admin_req_th_status', 'حالة الطلب')) ?></span>
                    <span class="badge <?= e(request_status_badge_class($notif['request_status'])) ?>">
                      <span class="admin-status-dot" aria-hidden="true"></span>
                      <?= e(request_status_name($notif['request_status'])) ?>
                    </span>
                  </div>
                <?php endif; ?>

                <?php if (!empty($notif['beneficiary_name'])): ?>
                  <div>
                    <span class="admin-text-muted" style="display:block; font-size:0.8rem; margin-bottom:0.25rem;"><?= e(__('admin_req_th_beneficiary', 'المستفيد')) ?></span>
                    <strong style="color:var(--admin-text-main);">
                      <?= e($notif['beneficiary_name']) ?>
                    </strong>
                  </div>
                <?php endif; ?>

                <div style="margin-top:0.5rem;">
                  <a href="<?= url('admin/requests/show.php?id=' . (int)$notif['related_request_id']) ?>" class="btn btn-outline btn-sm">
                    <?= e(__('admin_notif_back_to_request')) ?>
                  </a>
                </div>
              <?php else: ?>
                <div style="padding:1rem 0; color:var(--admin-text-muted); font-size:0.88rem;">
                  <?= e(__('admin_notif_not_linked')) ?>
                </div>
              <?php endif; ?>
            </div>
          </div>

          <!-- Section 5: Delivery & Read State -->
          <div class="admin-table-card">
            <div class="admin-table-header">
              <h2 class="admin-table-title" style="display:flex; align-items:center; gap:0.5rem;">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                  <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path>
                  <polyline points="22 4 12 14.01 9 11.01"></polyline>
                </svg>
                <?= e(__('admin_notif_sec_delivery')) ?>
              </h2>
            </div>

            <div style="display:flex; flex-direction:column; gap:0.85rem; font-size:0.9rem;">
              <div>
                <span class="admin-text-muted" style="display:block; font-size:0.8rem; margin-bottom:0.25rem;"><?= e(__('admin_notif_read_status')) ?></span>
                <span class="<?= e($readBadgeClass) ?>">
                  <?= e($readLabel) ?>
                </span>
              </div>

              <div>
                <span class="admin-text-muted" style="display:block; font-size:0.8rem; margin-bottom:0.25rem;"><?= e(__('admin_notif_created_at')) ?></span>
                <span class="admin-date-text" dir="ltr" style="font-weight:600;">
                  <?= e(format_datetime($notif['created_at'], 'Y-m-d H:i:s')) ?>
                </span>
              </div>

              <div>
                <span class="admin-text-muted" style="display:block; font-size:0.8rem; margin-bottom:0.25rem;"><?= e(__('admin_notif_sec_metadata')) ?></span>
                <span style="font-size:0.82rem; color:var(--admin-text-subtle);">
                  Table: <code>notifications</code> | PK: <code><?= (int)$notif['id'] ?></code> | User FK: <code><?= (int)$notif['user_id'] ?></code>
                </span>
              </div>
            </div>
          </div>

        </div>

      <?php endif; ?>

    </main>
  </div>
</div>

<script src="<?= asset_url('js/admin.js') ?>"></script>
</body>
</html>
