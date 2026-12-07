<?php
/**
 * INABA (إنابة) — Admin Notifications Center
 * Phase A8: Platform Notifications Observability, Recipient Read State & Relational Context
 * Authoritative Visual Reference: Approved Umrah Requests & Certificates System
 *
 * CRITICAL SEMANTICS:
 * - Read-only management and observability center.
 * - notifications.is_read reflects whether the recipient user has read the message.
 * - Admin browsing or viewing NEVER mutates is_read.
 */

require_once __DIR__ . '/../../bootstrap.php';

// Strict Admin-only Access Guard
RequireRole::handle('admin');

$notifService = new AdminNotificationService();

// Extract Sanitized Filter Parameters
$filters = [
    'q'          => trim((string)($_GET['q'] ?? '')),
    'type'       => trim((string)($_GET['type'] ?? '')),
    'read_state' => trim((string)($_GET['read_state'] ?? '')),
    'date'       => trim((string)($_GET['date'] ?? '')),
    'sort'       => trim((string)($_GET['sort'] ?? 'newest')),
];
$currentPageNum = max(1, (int)($_GET['page'] ?? 1));
$perPage = 20;

$overview   = $notifService->getNotificationsOverview($filters, $currentPageNum, $perPage);
$metrics    = $overview['metrics'];
$paged      = $overview['pagination'];
$items      = $paged['items'];
$total      = $paged['total'];
$page       = $paged['page'];
$totalPages = $paged['total_pages'];

$adminName   = Auth::name() ?? __('admin_role_administrator');
$pageTitle   = __('admin_notif_page_title');
$topbarTitle = __('admin_notif_page_title');
$locale      = current_locale();
$dir         = current_direction();

/**
 * Helper to preserve active query parameters in pagination and resets
 */
function build_notif_filter_url(array $overrides = []): string
{
    $current = $_GET;
    foreach ($overrides as $k => $v) {
        if ($v === null || $v === '') {
            unset($current[$k]);
        } else {
            $current[$k] = $v;
        }
    }
    $query = http_build_query($current);
    return url('admin/notifications/index.php') . ($query ? '?' . $query : '');
}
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
  <!-- Shared Admin Sidebar (Active: الإشعارات) -->
  <?php require dirname(__DIR__) . '/includes/sidebar.php'; ?>

  <!-- Main Viewport -->
  <div class="admin-main-viewport">
    <!-- Shared Admin Topbar -->
    <?php require dirname(__DIR__) . '/includes/topbar.php'; ?>

    <!-- Main Content Canvas -->
    <main class="admin-content-canvas" id="mainContent">

      <!-- 1. Summary Metrics Cards (4 Balanced Cards in One Responsive Row) -->
      <section class="admin-metrics-grid admin-notif-metrics-grid" aria-label="<?= e(__('admin_notif_page_title')) ?>">
        <!-- Card 1: Total Notifications -->
        <div class="admin-metric-card metric-notif-total">
          <div class="admin-metric-header">
            <span class="admin-metric-label"><?= e(__('admin_notif_metric_total')) ?></span>
            <div class="admin-metric-icon-wrap" aria-hidden="true">
              <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"></path>
                <path d="M13.73 21a2 2 0 0 1-3.46 0"></path>
              </svg>
            </div>
          </div>
          <div class="admin-metric-body">
            <div class="admin-metric-value"><?= number_format($metrics['total']) ?></div>
          </div>
        </div>

        <!-- Card 2: Unread by Recipients -->
        <div class="admin-metric-card metric-notif-unread">
          <div class="admin-metric-header">
            <span class="admin-metric-label"><?= e(__('admin_notif_metric_unread')) ?></span>
            <div class="admin-metric-icon-wrap" aria-hidden="true">
              <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"></path>
                <polyline points="22,6 12,13 2,6"></polyline>
              </svg>
            </div>
          </div>
          <div class="admin-metric-body">
            <div class="admin-metric-value"><?= number_format($metrics['unread']) ?></div>
          </div>
        </div>

        <!-- Card 3: Read by Recipients -->
        <div class="admin-metric-card metric-notif-read">
          <div class="admin-metric-header">
            <span class="admin-metric-label"><?= e(__('admin_notif_metric_read')) ?></span>
            <div class="admin-metric-icon-wrap" aria-hidden="true">
              <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path>
                <polyline points="22 4 12 14.01 9 11.01"></polyline>
              </svg>
            </div>
          </div>
          <div class="admin-metric-body">
            <div class="admin-metric-value"><?= number_format($metrics['read']) ?></div>
          </div>
        </div>

        <!-- Card 4: Notifications Today -->
        <div class="admin-metric-card metric-notif-today">
          <div class="admin-metric-header">
            <span class="admin-metric-label"><?= e(__('admin_notif_metric_today')) ?></span>
            <div class="admin-metric-icon-wrap" aria-hidden="true">
              <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <rect x="3" y="4" width="18" height="18" rx="2" ry="2"></rect>
                <line x1="16" y1="2" x2="16" y2="6"></line>
                <line x1="8" y1="2" x2="8" y2="6"></line>
                <line x1="3" y1="10" x2="21" y2="10"></line>
              </svg>
            </div>
          </div>
          <div class="admin-metric-body">
            <div class="admin-metric-value"><?= number_format($metrics['today']) ?></div>
          </div>
        </div>
      </section>

      <!-- 3. Filter & Search Toolbar (Matches Approved Admin System) -->
      <section class="admin-filter-card" aria-label="<?= e(__('admin_notif_btn_filter')) ?>">
        <form method="GET" action="<?= url('admin/notifications/index.php') ?>" class="admin-filter-form">
          <!-- Search Input -->
          <div class="admin-filter-field admin-filter-search">
            <label for="filterSearch" class="admin-filter-label"><?= e(__('admin_notif_search_label')) ?></label>
            <div class="admin-search-input-wrap">
              <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="admin-search-icon" aria-hidden="true">
                <circle cx="11" cy="11" r="8"></circle>
                <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
              </svg>
              <input type="text" id="filterSearch" name="q" value="<?= e($filters['q']) ?>" class="admin-input-control" placeholder="<?= e(__('admin_notif_search_placeholder')) ?>">
            </div>
          </div>

          <!-- Notification Type Filter -->
          <div class="admin-filter-field">
            <label for="filterType" class="admin-filter-label"><?= e(__('admin_notif_filter_type')) ?></label>
            <select id="filterType" name="type" class="admin-select-control">
              <option value=""><?= e(__('admin_notif_all_types')) ?></option>
              <option value="status_update" <?= $filters['type'] === 'status_update' ? 'selected' : '' ?>><?= e(notification_type_name('status_update')) ?></option>
              <option value="assignment" <?= $filters['type'] === 'assignment' ? 'selected' : '' ?>><?= e(notification_type_name('assignment')) ?></option>
              <option value="document_review" <?= $filters['type'] === 'document_review' ? 'selected' : '' ?>><?= e(notification_type_name('document_review')) ?></option>
              <option value="system" <?= $filters['type'] === 'system' ? 'selected' : '' ?>><?= e(notification_type_name('system')) ?></option>
            </select>
          </div>

          <!-- Read State Filter -->
          <div class="admin-filter-field">
            <label for="filterRead" class="admin-filter-label"><?= e(__('admin_notif_filter_read')) ?></label>
            <select id="filterRead" name="read_state" class="admin-select-control">
              <option value=""><?= e(__('admin_notif_all_read_states')) ?></option>
              <option value="unread" <?= $filters['read_state'] === 'unread' ? 'selected' : '' ?>><?= e(__('admin_notif_unread')) ?></option>
              <option value="read" <?= $filters['read_state'] === 'read' ? 'selected' : '' ?>><?= e(__('admin_notif_read')) ?></option>
            </select>
          </div>

          <!-- Creation Date Filter -->
          <div class="admin-filter-field">
            <label for="filterDate" class="admin-filter-label"><?= e(__('admin_notif_filter_date')) ?></label>
            <select id="filterDate" name="date" class="admin-select-control">
              <option value=""><?= e(__('admin_notif_filter_date_all')) ?></option>
              <option value="today" <?= $filters['date'] === 'today' ? 'selected' : '' ?>><?= e(__('admin_notif_filter_date_today')) ?></option>
              <option value="last_7_days" <?= $filters['date'] === 'last_7_days' ? 'selected' : '' ?>><?= e(__('admin_notif_filter_date_7days')) ?></option>
              <option value="last_30_days" <?= $filters['date'] === 'last_30_days' ? 'selected' : '' ?>><?= e(__('admin_notif_filter_date_30days')) ?></option>
            </select>
          </div>

          <!-- Sort Filter -->
          <div class="admin-filter-field">
            <label for="filterSort" class="admin-filter-label"><?= e(__('admin_notif_sort')) ?></label>
            <select id="filterSort" name="sort" class="admin-select-control">
              <option value="newest" <?= $filters['sort'] === 'newest' ? 'selected' : '' ?>><?= e(__('admin_notif_sort_newest')) ?></option>
              <option value="oldest" <?= $filters['sort'] === 'oldest' ? 'selected' : '' ?>><?= e(__('admin_notif_sort_oldest')) ?></option>
              <option value="recipient" <?= $filters['sort'] === 'recipient' ? 'selected' : '' ?>><?= e(__('admin_notif_sort_recipient')) ?></option>
            </select>
          </div>

          <!-- Action Buttons -->
          <div class="admin-filter-actions">
            <button type="submit" class="btn btn-gold admin-btn-filter">
              <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <circle cx="11" cy="11" r="8"></circle>
                <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
              </svg>
              <span><?= e(__('admin_notif_btn_filter')) ?></span>
            </button>
            <a href="<?= url('admin/notifications/index.php') ?>" class="btn btn-outline admin-btn-reset" title="<?= e(__('admin_notif_btn_reset')) ?>">
              <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M23 4v6h-6"></path>
                <path d="M1 20v-6h6"></path>
                <path d="M3.51 9a9 9 0 0 1 14.85-3.36L23 10M1 14l4.64 4.36A9 9 0 0 0 20.49 15"></path>
              </svg>
              <span><?= e(__('admin_notif_btn_reset')) ?></span>
            </a>
          </div>
        </form>
      </section>

      <!-- 4. Table Header Title & Live Counter -->
      <div class="admin-table-section-title">
        <div style="display:flex; align-items:center; gap:0.5rem;">
          <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="color:var(--admin-emerald-primary);" aria-hidden="true">
            <path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"></path>
            <path d="M13.73 21a2 2 0 0 1-3.46 0"></path>
          </svg>
          <h3 class="admin-table-title" style="margin:0; font-size:1.15rem; font-weight:800;">
            <?= e(str_replace(':count', number_format($total), __('admin_notif_page_title') . ' (:count)')) ?>
          </h3>
        </div>
      </div>

      <!-- 5. Notifications Table Card -->
      <div class="admin-table-card">
        <?php if (empty($items)): ?>
          <!-- Clean Polished Empty State -->
          <div class="admin-empty-state">
            <div class="admin-empty-icon" aria-hidden="true">
              <svg width="40" height="40" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round">
                <path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"></path>
                <path d="M13.73 21a2 2 0 0 1-3.46 0"></path>
              </svg>
            </div>
            <h4 class="admin-empty-title">
              <?= (!empty($filters['q']) || !empty($filters['type']) || !empty($filters['read_state']) || !empty($filters['date']))
                ? e(__('admin_notif_no_results'))
                : e(__('admin_notif_empty')) ?>
            </h4>
            <p class="admin-empty-desc">
              <?= (!empty($filters['q']) || !empty($filters['type']) || !empty($filters['read_state']) || !empty($filters['date']))
                ? e(__('admin_notif_no_results_desc'))
                : e(__('admin_notif_empty_desc')) ?>
            </p>
            <?php if (!empty($filters['q']) || !empty($filters['type']) || !empty($filters['read_state']) || !empty($filters['date'])): ?>
              <a href="<?= url('admin/notifications/index.php') ?>" class="btn btn-outline btn-sm" style="margin-top:0.75rem;">
                <?= e(__('admin_notif_btn_reset')) ?>
              </a>
            <?php endif; ?>
          </div>
        <?php else: ?>

          <!-- Desktop Table (Hidden on Mobile) -->
          <div class="admin-table-responsive admin-desktop-only">
            <table class="admin-data-table admin-notifications-table">
              <thead>
                <tr>
                  <th class="col-notif-index"><?= e(__('admin_notif_th_index')) ?></th>
                  <th class="col-notif-recipient"><?= e(__('admin_notif_recipient')) ?></th>
                  <th class="col-notif-content"><?= e(__('admin_notif_title')) ?></th>
                  <th class="col-notif-type"><?= e(__('admin_notif_type')) ?></th>
                  <th class="col-notif-read"><?= e(__('admin_notif_read_status')) ?></th>
                  <th class="col-notif-request"><?= e(__('admin_notif_related_request')) ?></th>
                  <th class="col-notif-date"><?= e(__('admin_notif_created_at')) ?></th>
                  <th class="col-notif-actions"><?= e(__('admin_notif_actions')) ?></th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($items as $idx => $row): ?>
                  <?php
                    $rowNum = ($page - 1) * $perPage + $idx + 1;
                    $typeBadgeClass = notification_type_badge_class($row['notification_type']);
                    $typeLabel = notification_type_name($row['notification_type']);
                    $readBadgeClass = notification_read_status_badge_class($row['is_read']);
                    $readLabel = notification_read_status_name($row['is_read']);
                  ?>
                  <tr>
                    <!-- 1. Row Index -->
                    <td class="col-notif-index"><?= $rowNum ?></td>

                    <!-- 2. Recipient Name & Email -->
                    <td class="col-notif-recipient">
                      <div class="admin-req-requester-cell">
                        <strong style="color:var(--admin-text-main); font-size:0.92rem; font-weight:700;">
                          <?= e($row['recipient_name']) ?>
                        </strong>
                        <span class="admin-req-email-text" dir="ltr" title="<?= e($row['recipient_email']) ?>">
                          <?= e($row['recipient_email']) ?>
                        </span>
                      </div>
                    </td>

                    <!-- 3. Notification Title & Short Message Preview -->
                    <td class="col-notif-content">
                      <div style="max-width:380px;">
                        <a href="<?= url('admin/notifications/show.php?id=' . (int)$row['id']) ?>" class="admin-notif-title-text" style="text-decoration:none; color:var(--admin-text-main);">
                          <?= e($row['title']) ?>
                        </a>
                        <p class="admin-notif-preview-text"><?= e($row['message']) ?></p>
                      </div>
                    </td>

                    <!-- 4. Notification Type -->
                    <td class="col-notif-type">
                      <span class="<?= e($typeBadgeClass) ?>">
                        <?= e($typeLabel) ?>
                      </span>
                    </td>

                    <!-- 5. Read Status (Recipient Perspective) -->
                    <td class="col-notif-read">
                      <span class="<?= e($readBadgeClass) ?>">
                        <?= e($readLabel) ?>
                      </span>
                    </td>

                    <!-- 6. Related Request -->
                    <td class="col-notif-request">
                      <?php if (!empty($row['related_request_id']) && !empty($row['request_number'])): ?>
                        <a href="<?= url('admin/requests/show.php?id=' . (int)$row['related_request_id']) ?>" class="badge-request-num" dir="ltr" title="<?= e(__('admin_notif_back_to_request')) ?>">
                          <?= e($row['request_number']) ?>
                        </a>
                      <?php else: ?>
                        <span class="admin-text-subtle" style="font-size:0.82rem;">
                          <?= e(__('admin_notif_not_linked')) ?>
                        </span>
                      <?php endif; ?>
                    </td>

                    <!-- 7. Created Date -->
                    <td class="col-notif-date">
                      <span class="admin-date-text" dir="ltr">
                        <?= e(format_datetime($row['created_at'])) ?>
                      </span>
                    </td>

                    <!-- 8. Actions -->
                    <td class="col-notif-actions">
                      <a href="<?= url('admin/notifications/show.php?id=' . (int)$row['id']) ?>" class="admin-action-btn" title="<?= e(__('admin_notif_view_details')) ?>" aria-label="<?= e(__('admin_notif_view_details')) ?>">
                        <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                          <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path>
                          <circle cx="12" cy="12" r="3"></circle>
                        </svg>
                      </a>
                    </td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>

          <!-- Mobile Cards (< 768px) -->
          <div class="admin-mobile-only" style="flex-direction:column; gap:1rem; padding:1rem;">
            <?php foreach ($items as $idx => $row): ?>
              <?php
                $typeBadgeClass = notification_type_badge_class($row['notification_type']);
                $typeLabel = notification_type_name($row['notification_type']);
                $readBadgeClass = notification_read_status_badge_class($row['is_read']);
                $readLabel = notification_read_status_name($row['is_read']);
              ?>
              <div style="background:var(--admin-surface-card); border:1px solid var(--admin-border-card); border-radius:10px; padding:1.15rem; display:flex; flex-direction:column; gap:0.75rem;">
                <div style="display:flex; justify-content:space-between; align-items:flex-start; gap:0.5rem;">
                  <strong style="color:var(--admin-text-main); font-size:0.95rem;">
                    <?= e($row['recipient_name']) ?>
                  </strong>
                  <span class="<?= e($readBadgeClass) ?>">
                    <?= e($readLabel) ?>
                  </span>
                </div>

                <div style="font-size:0.84rem; color:var(--admin-text-muted);" dir="ltr">
                  <?= e($row['recipient_email']) ?>
                </div>

                <div style="border-top:1px solid var(--admin-border-subtle); padding-top:0.6rem;">
                  <strong style="color:var(--admin-text-main); font-size:0.92rem; display:block;">
                    <?= e($row['title']) ?>
                  </strong>
                  <p style="margin:0.25rem 0 0 0; font-size:0.83rem; color:var(--admin-text-subtle); line-height:1.4;">
                    <?= e($row['message']) ?>
                  </p>
                </div>

                <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:0.5rem; font-size:0.83rem; border-top:1px solid var(--admin-border-subtle); padding-top:0.6rem;">
                  <span class="<?= e($typeBadgeClass) ?>">
                    <?= e($typeLabel) ?>
                  </span>
                  <?php if (!empty($row['related_request_id']) && !empty($row['request_number'])): ?>
                    <a href="<?= url('admin/requests/show.php?id=' . (int)$row['related_request_id']) ?>" class="badge-request-num" dir="ltr">
                      <?= e($row['request_number']) ?>
                    </a>
                  <?php endif; ?>
                  <span class="admin-date-text" dir="ltr">
                    <?= e(format_datetime($row['created_at'])) ?>
                  </span>
                </div>

                <div style="margin-top:0.25rem;">
                  <a href="<?= url('admin/notifications/show.php?id=' . (int)$row['id']) ?>" class="btn btn-outline" style="width:100%; justify-content:center; font-size:0.86rem; padding:0.45rem;">
                    <?= e(__('admin_notif_view_details')) ?>
                  </a>
                </div>
              </div>
            <?php endforeach; ?>
          </div>

          <!-- Pagination Bar -->
          <?php if ($totalPages > 1): ?>
            <div class="admin-pagination-card">
              <div class="admin-pagination-info">
                <?= e(sprintf(
                  __('admin_pagination_showing', 'عرض %d إلى %d من إجمالي %d'),
                  ($page - 1) * $perPage + 1,
                  min($page * $perPage, $total),
                  $total
                )) ?>
              </div>
              <div class="admin-pagination-controls">
                <?php if ($page > 1): ?>
                  <a href="<?= build_notif_filter_url(['page' => $page - 1]) ?>" class="admin-page-btn" aria-label="<?= e(__('admin_pagination_prev', 'السابق')) ?>">
                    <?= $dir === 'rtl' ? '→' : '←' ?>
                  </a>
                <?php endif; ?>

                <?php
                  $startP = max(1, $page - 2);
                  $endP = min($totalPages, $page + 2);
                  for ($p = $startP; $p <= $endP; $p++):
                ?>
                  <a href="<?= build_notif_filter_url(['page' => $p]) ?>" class="admin-page-btn <?= $p === $page ? 'active' : '' ?>">
                    <?= $p ?>
                  </a>
                <?php endfor; ?>

                <?php if ($page < $totalPages): ?>
                  <a href="<?= build_notif_filter_url(['page' => $page + 1]) ?>" class="admin-page-btn" aria-label="<?= e(__('admin_pagination_next', 'التالي')) ?>">
                    <?= $dir === 'rtl' ? '←' : '→' ?>
                  </a>
                <?php endif; ?>
              </div>
            </div>
          <?php endif; ?>

        <?php endif; ?>
      </div>

    </main>
  </div>
</div>

<script src="<?= asset_url('js/admin.js') ?>"></script>
</body>
</html>
