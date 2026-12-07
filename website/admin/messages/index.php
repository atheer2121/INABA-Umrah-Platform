<?php
/**
 * INABA (إنابة) — Admin Messages Inbox (صندوق الرسائل)
 * General Administration Dashboard - Contact Messages & Inquiries Center
 */

require_once __DIR__ . '/../../bootstrap.php';

// Strict Admin Authorization Guard
RequireRole::handle('admin');

$messageService = new AdminContactMessageService();

// Extract & Sanitize Filter Parameters
$rawFilters = [
    'q'       => trim((string)($_GET['q'] ?? '')),
    'status'  => trim((string)($_GET['status'] ?? '')),
    'subject' => trim((string)($_GET['subject'] ?? '')),
    'sort'    => trim((string)($_GET['sort'] ?? 'newest')),
];
$currentPageNum = max(1, (int)($_GET['page'] ?? 1));
$perPage = 15;

$overview   = $messageService->getInboxOverview($rawFilters, $currentPageNum, $perPage);
$metrics    = $overview['metrics'];
$paged      = $overview['pagination'];
$items      = $paged['items'];
$total      = $paged['total'];
$page       = $paged['page'];
$totalPages = $paged['total_pages'];

// Flash Notifications
$flashSuccess = Session::getFlash('success');
$flashError   = Session::getFlash('error');

$adminName   = Auth::name() ?? __('admin_role_administrator');
$pageTitle   = __('admin_messages_title', 'صندوق الرسائل');
$topbarTitle = __('admin_messages_title', 'صندوق الرسائل');
$locale      = current_locale();
$dir         = current_direction();

/**
 * Helper to preserve filter query parameters during pagination & resets
 */
function build_messages_filter_url(array $overrides = []): string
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
    return url('admin/messages/index.php') . ($query ? '?' . $query : '');
}

/**
 * Helper for status badge styling classes
 */
function contact_msg_badge_class(string $status): string
{
    return match ($status) {
        'new'       => 'badge-info',
        'pending'   => 'badge-warning',
        'processed' => 'badge-success',
        default     => 'badge-secondary',
    };
}

/**
 * Helper for localized subject title
 */
function contact_msg_subject_name(string $subj): string
{
    $key1 = 'contact_subj_' . $subj;
    $translated1 = __($key1);
    if ($translated1 !== $key1) {
        return $translated1;
    }
    $key2 = 'contact_subject_' . $subj;
    $translated2 = __($key2);
    return ($translated2 !== $key2) ? $translated2 : $subj;
}

/**
 * Helper for localized status name
 */
function contact_msg_status_name(string $status): string
{
    $key1 = 'admin_msg_status_' . $status;
    $translated1 = __($key1);
    if ($translated1 !== $key1) {
        return $translated1;
    }
    $key2 = 'messages_status_' . $status;
    $translated2 = __($key2);
    return ($translated2 !== $key2) ? $translated2 : $status;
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

  <!-- Responsive 4-card single-row KPI layout for Messages Inbox -->
  <style>
    .admin-messages-metrics-grid {
      display: grid;
      grid-template-columns: repeat(4, minmax(0, 1fr));
      gap: 1.25rem;
      align-items: stretch;
    }
    .admin-messages-metrics-grid .admin-metric-card {
      height: 100%;
      margin: 0;
      min-width: 0;
    }
    @media (max-width: 1100px) {
      .admin-messages-metrics-grid {
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 1rem;
      }
    }
    @media (max-width: 540px) {
      .admin-messages-metrics-grid {
        grid-template-columns: 1fr;
        gap: 0.85rem;
      }
    }
  </style>
</head>
<body class="admin-body">

<div class="admin-shell">
  <!-- Shared Admin Sidebar -->
  <?php require dirname(__DIR__) . '/includes/sidebar.php'; ?>

  <!-- Main Viewport -->
  <div class="admin-main-viewport">
    <!-- Shared Admin Topbar -->
    <?php require dirname(__DIR__) . '/includes/topbar.php'; ?>

    <!-- Main Content Canvas -->
    <main class="admin-content-canvas" id="mainContent">


      <!-- Flash Notifications -->
      <?php if (!empty($flashSuccess)): ?>
        <div class="alert alert-success" style="margin-bottom:1.5rem;" role="alert">
          <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path>
            <polyline points="22 4 12 14.01 9 11.01"></polyline>
          </svg>
          <span><?= e($flashSuccess) ?></span>
        </div>
      <?php endif; ?>

      <?php if (!empty($flashError)): ?>
        <div class="alert alert-danger" style="margin-bottom:1.5rem;" role="alert">
          <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <circle cx="12" cy="12" r="10"></circle>
            <line x1="12" y1="8" x2="12" y2="12"></line>
            <line x1="12" y1="16" x2="12.01" y2="16"></line>
          </svg>
          <span><?= e($flashError) ?></span>
        </div>
      <?php endif; ?>

      <!-- 2. KPI Summary Metrics (4 Cards) -->
      <section class="admin-metrics-grid admin-messages-metrics-grid" aria-label="<?= e(__('admin_msg_kpi_total', 'إجمالي الرسائل')) ?>">
        <!-- Card 1: Total Received -->
        <div class="admin-metric-card">
          <div class="admin-metric-header">
            <span class="admin-metric-label"><?= e(__('admin_msg_kpi_total', 'إجمالي الرسائل')) ?></span>
            <div class="admin-metric-icon-wrap" aria-hidden="true">
              <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <rect width="20" height="16" x="2" y="4" rx="2"></rect>
                <path d="m22 7-8.97 5.7a1.94 1.94 0 0 1-2.06 0L2 7"></path>
              </svg>
            </div>
          </div>
          <div class="admin-metric-body">
            <div class="admin-metric-value"><?= number_format((int)($metrics['total'] ?? 0)) ?></div>
          </div>
        </div>

        <!-- Card 2: New / Unread -->
        <div class="admin-metric-card" style="border-top:3px solid #0284c7;">
          <div class="admin-metric-header">
            <span class="admin-metric-label"><?= e(__('admin_msg_kpi_unread', 'رسائل جديدة')) ?></span>
            <div class="admin-metric-icon-wrap" style="color:#0284c7; background:rgba(2, 132, 199, 0.1);" aria-hidden="true">
              <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"></path>
                <polyline points="22,6 12,13 2,6"></polyline>
              </svg>
            </div>
          </div>
          <div class="admin-metric-body">
            <div class="admin-metric-value" style="color:#0284c7;"><?= number_format((int)($metrics['unread'] ?? $metrics['new'] ?? 0)) ?></div>
          </div>
        </div>

        <!-- Card 3: Awaiting Action / Pending -->
        <div class="admin-metric-card" style="border-top:3px solid #d97706;">
          <div class="admin-metric-header">
            <span class="admin-metric-label"><?= e(__('admin_msg_kpi_pending', 'بانتظار المتابعة')) ?></span>
            <div class="admin-metric-icon-wrap" style="color:#d97706; background:rgba(217, 119, 6, 0.1);" aria-hidden="true">
              <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <circle cx="12" cy="12" r="10"></circle>
                <polyline points="12 6 12 12 16 14"></polyline>
              </svg>
            </div>
          </div>
          <div class="admin-metric-body">
            <div class="admin-metric-value" style="color:#d97706;"><?= number_format((int)($metrics['pending'] ?? 0)) ?></div>
          </div>
        </div>

        <!-- Card 4: Processed -->
        <div class="admin-metric-card" style="border-top:3px solid #059669;">
          <div class="admin-metric-header">
            <span class="admin-metric-label"><?= e(__('admin_msg_kpi_processed', 'تمت المعالجة')) ?></span>
            <div class="admin-metric-icon-wrap" style="color:#059669; background:rgba(5, 150, 105, 0.1);" aria-hidden="true">
              <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path>
                <polyline points="22 4 12 14.01 9 11.01"></polyline>
              </svg>
            </div>
          </div>
          <div class="admin-metric-body">
            <div class="admin-metric-value" style="color:#059669;"><?= number_format((int)($metrics['processed'] ?? 0)) ?></div>
          </div>
        </div>
      </section>

      <!-- 3. Filter & Search Card -->
      <section class="admin-filter-card" aria-label="<?= e(__('messages_filter_status')) ?>">
        <form method="GET" action="<?= url('admin/messages/index.php') ?>" class="admin-filter-form">
          <!-- Search Input -->
          <div class="admin-filter-field admin-filter-search" style="min-width:260px;">
            <label for="filterSearch" class="admin-filter-label"><?= e(__('messages_search_label', 'بحث في الرسائل')) ?></label>
            <div class="admin-search-input-wrap">
              <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="admin-search-icon" aria-hidden="true">
                <circle cx="11" cy="11" r="8"></circle>
                <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
              </svg>
              <input type="text" id="filterSearch" name="q" value="<?= e($rawFilters['q']) ?>" class="admin-input-control" placeholder="<?= e(__('messages_search_placeholder', 'الاسم، البريد، الموضوع، أو رقم الرسالة...')) ?>">
            </div>
          </div>

          <!-- Status Filter -->
          <div class="admin-filter-field">
            <label for="filterStatus" class="admin-filter-label"><?= e(__('messages_filter_status', 'الحالة')) ?></label>
            <select id="filterStatus" name="status" class="admin-select-control">
              <option value=""><?= e(__('messages_filter_all_statuses', 'جميع الحالات')) ?></option>
              <option value="new" <?= $rawFilters['status'] === 'new' ? 'selected' : '' ?>><?= e(__('messages_status_new', 'جديدة')) ?></option>
              <option value="read" <?= $rawFilters['status'] === 'read' ? 'selected' : '' ?>><?= e(__('messages_status_read', 'مقروءة')) ?></option>
              <option value="pending" <?= $rawFilters['status'] === 'pending' ? 'selected' : '' ?>><?= e(__('messages_status_pending', 'قيد المتابعة')) ?></option>
              <option value="processed" <?= $rawFilters['status'] === 'processed' ? 'selected' : '' ?>><?= e(__('messages_status_processed', 'تمت المعالجة')) ?></option>
            </select>
          </div>

          <!-- Subject Filter -->
          <div class="admin-filter-field">
            <label for="filterSubject" class="admin-filter-label"><?= e(__('messages_filter_subject', 'الموضوع')) ?></label>
            <select id="filterSubject" name="subject" class="admin-select-control">
              <option value=""><?= e(__('admin_msg_filter_all_subjects', 'جميع المواضيع')) ?></option>
              <option value="general" <?= $rawFilters['subject'] === 'general' ? 'selected' : '' ?>><?= e(__('contact_subj_general', 'استفسار عام')) ?></option>
              <option value="how_to_use" <?= $rawFilters['subject'] === 'how_to_use' ? 'selected' : '' ?>><?= e(__('contact_subj_how_to_use', 'كيفية استخدام المنصة')) ?></option>
              <option value="lifecycle" <?= $rawFilters['subject'] === 'lifecycle' ? 'selected' : '' ?>><?= e(__('contact_subj_lifecycle', 'مراحل ومسار طلب العمرة')) ?></option>
              <option value="privacy" <?= $rawFilters['subject'] === 'privacy' ? 'selected' : '' ?>><?= e(__('contact_subj_privacy', 'الخصوصية والشروط والأحكام')) ?></option>
              <option value="support" <?= $rawFilters['subject'] === 'support' ? 'selected' : '' ?>><?= e(__('contact_subj_support', 'الدعم والمساعدة التقنية')) ?></option>
            </select>
          </div>

          <!-- Sort Filter -->
          <div class="admin-filter-field">
            <label for="filterSort" class="admin-filter-label"><?= e(__('messages_sort_label', 'الترتيب')) ?></label>
            <select id="filterSort" name="sort" class="admin-select-control">
              <option value="newest" <?= $rawFilters['sort'] === 'newest' ? 'selected' : '' ?>><?= e(__('messages_sort_newest', 'الأحدث أولاً')) ?></option>
              <option value="oldest" <?= $rawFilters['sort'] === 'oldest' ? 'selected' : '' ?>><?= e(__('messages_sort_oldest', 'الأقدم أولاً')) ?></option>
            </select>
          </div>

          <!-- Action Buttons -->
          <div class="admin-filter-actions">
            <button type="submit" class="btn btn-gold admin-btn-filter">
              <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <circle cx="11" cy="11" r="8"></circle>
                <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
              </svg>
              <span><?= e(__('btn_search', 'بحث')) ?></span>
            </button>
            <a href="<?= url('admin/messages/index.php') ?>" class="btn btn-outline admin-btn-reset">
              <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M23 4v6h-6"></path>
                <path d="M1 20v-6h6"></path>
                <path d="M3.51 9a9 9 0 0 1 14.85-3.36L23 10M1 14l4.64 4.36A9 9 0 0 0 20.49 15"></path>
              </svg>
              <span><?= e(__('btn_reset', 'إعادة ضبط')) ?></span>
            </a>
          </div>
        </form>
      </section>

      <!-- 4. Table Header Title -->
      <div class="admin-table-section-title">
        <div style="display:flex; align-items:center; gap:0.5rem;">
          <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="color:var(--admin-emerald-primary);" aria-hidden="true">
            <rect width="20" height="16" x="2" y="4" rx="2"></rect>
            <path d="m22 7-8.97 5.7a1.94 1.94 0 0 1-2.06 0L2 7"></path>
          </svg>
          <h3 class="admin-table-title" style="margin:0; font-size:1.15rem; font-weight:800;">
            <?= e(sprintf(__('messages_table_count', 'قائمة الرسائل (%d)'), $total)) ?>
          </h3>
        </div>
      </div>

      <!-- 5. Messages Table Card -->
      <div class="admin-table-card">
        <?php if (empty($items)): ?>
          <!-- Empty State -->
          <div class="admin-empty-state">
            <div class="admin-empty-icon" aria-hidden="true">
              <svg width="42" height="42" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round">
                <rect width="20" height="16" x="2" y="4" rx="2"></rect>
                <path d="m22 7-8.97 5.7a1.94 1.94 0 0 1-2.06 0L2 7"></path>
              </svg>
            </div>
            <h4 class="admin-empty-title">
              <?= (!empty($rawFilters['q']) || !empty($rawFilters['status']) || !empty($rawFilters['subject']))
                ? e(__('admin_msg_empty_desc', 'لا توجد رسائل مطابقة لمعايير البحث الحالية.'))
                : e(__('admin_msg_empty_title', 'لا توجد رسائل واردة حتى الآن.')) ?>
            </h4>
            <?php if (!empty($rawFilters['q']) || !empty($rawFilters['status']) || !empty($rawFilters['subject'])): ?>
              <a href="<?= url('admin/messages/index.php') ?>" class="btn btn-outline btn-sm" style="margin-top:0.75rem;">
                <?= e(__('btn_reset', 'إعادة ضبط الفلاتر')) ?>
              </a>
            <?php endif; ?>
          </div>
        <?php else: ?>
          <!-- Desktop Table -->
          <div class="admin-table-responsive">
            <table class="admin-data-table">
              <thead>
                <tr>
                  <th style="width:60px;"><?= e(__('messages_th_index', '#')) ?></th>
                  <th style="width:140px;"><?= e(__('admin_msg_th_id', 'رقم الرسالة')) ?></th>
                  <th style="min-width:180px;"><?= e(__('admin_msg_th_sender', 'المرسل')) ?></th>
                  <th style="min-width:240px;"><?= e(__('admin_msg_th_subject', 'الموضوع والمعاينة')) ?></th>
                  <th style="width:130px;"><?= e(__('admin_msg_th_status', 'الحالة')) ?></th>
                  <th style="width:140px;"><?= e(__('admin_msg_th_date', 'تاريخ الإرسال')) ?></th>
                  <th style="width:100px; text-align:center;"><?= e(__('admin_msg_th_actions', 'الإجراءات')) ?></th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($items as $idx => $row): ?>
                  <?php
                    $rowNum = ($page - 1) * $perPage + $idx + 1;
                    $badgeCls = contact_msg_badge_class($row['status']);
                    $statusName = contact_msg_status_name($row['status']);
                    $subjectName = contact_msg_subject_name($row['subject_category']);
                    $previewText = mb_substr(strip_tags((string)$row['message']), 0, 75, 'UTF-8');
                    if (mb_strlen((string)$row['message']) > 75) {
                        $previewText .= '...';
                    }
                    $isNew = ($row['status'] === 'new');
                  ?>
                  <tr style="<?= $isNew ? 'background-color: rgba(2, 132, 199, 0.03);' : '' ?>">
                    <!-- Index -->
                    <td><?= $rowNum ?></td>

                    <!-- Message Number -->
                    <td>
                      <a href="<?= url('admin/messages/show.php?id=' . (int)$row['id']) ?>" class="badge badge-request-num" dir="ltr" style="font-weight:700;">
                        <?= e($row['message_number']) ?>
                      </a>
                    </td>

                    <!-- Sender Info -->
                    <td>
                      <div style="display:flex; flex-direction:column; gap:0.2rem;">
                        <strong style="color:var(--admin-text-main); font-size:0.95rem; font-weight:<?= $isNew ? '800' : '600' ?>;">
                          <?= e($row['full_name']) ?>
                        </strong>
                        <span dir="ltr" style="font-size:0.82rem; color:var(--admin-text-muted);">
                          <?= e($row['email']) ?>
                        </span>
                        <?php if (!empty($row['user_id'])): ?>
                          <span style="display:inline-flex; align-items:center; gap:0.25rem; font-size:0.75rem; color:var(--admin-emerald-primary); margin-top:0.15rem;">
                            <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                              <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path>
                              <circle cx="12" cy="7" r="4"></circle>
                            </svg>
                            <?= e(__('messages_sender_registered', 'مستخدم مسجل')) ?>
                          </span>
                        <?php endif; ?>
                      </div>
                    </td>

                    <!-- Subject & Preview -->
                    <td>
                      <div style="display:flex; flex-direction:column; gap:0.25rem;">
                        <span style="font-weight:<?= $isNew ? '800' : '700' ?>; color:var(--admin-text-main); font-size:0.92rem;">
                          <?= e($subjectName) ?>
                        </span>
                        <span style="font-size:0.83rem; color:var(--admin-text-muted); line-height:1.4;">
                          <?= e($previewText) ?>
                        </span>
                      </div>
                    </td>

                    <!-- Status -->
                    <td>
                      <span class="badge <?= e($badgeCls) ?>">
                        <span class="admin-status-dot" aria-hidden="true"></span>
                        <?= e($statusName) ?>
                      </span>
                    </td>

                    <!-- Date -->
                    <td>
                      <span class="admin-date-text" dir="ltr">
                        <?= e(format_datetime($row['created_at'])) ?>
                      </span>
                    </td>

                    <!-- Actions -->
                    <td style="text-align:center;">
                      <a href="<?= url('admin/messages/show.php?id=' . (int)$row['id']) ?>" class="btn btn-outline btn-sm" title="<?= e(__('admin_msg_action_view', 'عرض التفاصيل')) ?>" style="padding:0.35rem 0.65rem; font-size:0.82rem; white-space:nowrap;">
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" style="margin-inline-end:0.25rem;">
                          <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path>
                          <circle cx="12" cy="12" r="3"></circle>
                        </svg>
                        <span><?= e(__('admin_msg_action_view', 'عرض التفاصيل')) ?></span>
                      </a>
                    </td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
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
                  <a href="<?= build_messages_filter_url(['page' => $page - 1]) ?>" class="admin-page-btn" aria-label="<?= e(__('admin_pagination_prev', 'السابق')) ?>">
                    <?= $dir === 'rtl' ? '→' : '←' ?>
                  </a>
                <?php endif; ?>

                <?php
                  $startP = max(1, $page - 2);
                  $endP = min($totalPages, $page + 2);
                  for ($p = $startP; $p <= $endP; $p++):
                ?>
                  <a href="<?= build_messages_filter_url(['page' => $p]) ?>" class="admin-page-btn <?= $p === $page ? 'active' : '' ?>">
                    <?= $p ?>
                  </a>
                <?php endfor; ?>

                <?php if ($page < $totalPages): ?>
                  <a href="<?= build_messages_filter_url(['page' => $page + 1]) ?>" class="admin-page-btn" aria-label="<?= e(__('admin_pagination_next', 'التالي')) ?>">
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
