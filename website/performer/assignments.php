<?php
/**
 * INABA (إنابة) — Performer Portal My Assignments
 * Phase P2: Real server-side filtered, sorted, and paginated assignment listing.
 * Strictly scoped to the authenticated approved performer.
 * Authoritative Visual Reference: Approved "إسناداتي / My Assignments" UI.
 */

require_once __DIR__ . '/../bootstrap.php';

// Strict Performer Authorization
$performerProfile = RequirePerformer::handle();
$userId = Auth::id();

$assignmentService = new PerformerAssignmentService();
$data = $assignmentService->getAssignmentsList($userId, $_GET);

$filters    = $data['filters'];
$pagination = $data['pagination'];
$items      = $pagination['items'];
$total      = $pagination['total'];
$page       = $pagination['page'];
$perPage    = $pagination['per_page'];
$totalPages = $pagination['total_pages'];

$locale = current_locale();
$dir    = current_direction();

$pageTitle   = __('perf_nav_assignments') . ' — ' . __('perf_portal_title');
$topbarTitle = __('perf_nav_assignments');

$flashSuccess = Session::getFlash('success');
$flashError   = Session::getFlash('error');

// Calculate showing range
$fromRecord = $total > 0 ? (($page - 1) * $perPage) + 1 : 0;
$toRecord   = min($page * $perPage, $total);

// Helper for pagination query string preservation
function build_page_url(int $p, array $currentFilters, int $perPage): string
{
    $params = array_merge($currentFilters, ['page' => $p, 'per_page' => $perPage]);
    // Remove empty parameters for cleaner URLs
    $params = array_filter($params, fn($val) => $val !== '' && $val !== null && $val !== 'all');
    return url('performer/assignments.php') . '?' . http_build_query($params);
}
?>
<!DOCTYPE html>
<html lang="<?= e($locale) ?>" dir="<?= e($dir) ?>" data-theme="light">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= e($pageTitle) ?></title>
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
  <link rel="stylesheet" href="<?= asset_url('css/performer.css') ?>">
</head>

<body class="perf-body">
  <div class="perf-layout">
    <!-- Dedicated Performer Sidebar -->
    <?php require __DIR__ . '/includes/sidebar.php'; ?>

    <div class="perf-main">
      <!-- Dedicated Performer Topbar -->
      <?php require __DIR__ . '/includes/topbar.php'; ?>

      <main class="perf-content" id="mainContent">
        <!-- Flash Feedback Notifications -->
        <?php if ($flashSuccess): ?>
          <div class="perf-alert perf-alert-success" role="alert">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
              <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path>
              <polyline points="22 4 12 14.01 9 11.01"></polyline>
            </svg>
            <span><?= e(__($flashSuccess, $flashSuccess)) ?></span>
          </div>
        <?php endif; ?>

        <?php if ($flashError): ?>
          <div class="perf-alert perf-alert-error" role="alert">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
              <circle cx="12" cy="12" r="10"></circle>
              <line x1="12" y1="8" x2="12" y2="12"></line>
              <line x1="12" y1="16" x2="12.01" y2="16"></line>
            </svg>
            <span><?= e(__($flashError, $flashError)) ?></span>
          </div>
        <?php endif; ?>

        <!-- 1. Compact Kaaba Header Banner (Approved Reference) -->
        <section class="perf-banner-compact" aria-label="<?= e(__('perf_assign_title')) ?>">
          <div class="perf-banner-compact-content">
            <div class="perf-banner-title-line">
              <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M16 4h2a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2h2"></path>
                <rect x="8" y="2" width="8" height="4" rx="1" ry="1"></rect>
              </svg>
              <h2><?= e(__('perf_assign_title')) ?></h2>
            </div>
            <div class="perf-banner-subtitle"><?= e(__('perf_assign_banner_subtitle')) ?></div>
            <p class="perf-banner-desc"><?= e(__('perf_assign_banner_desc')) ?></p>
          </div>

          <div class="perf-banner-kaaba" aria-hidden="true">
            <img src="<?= asset_url('images/kaaba-mecca.svg') ?>" alt="Kaaba Architecture">
          </div>
        </section>

        <!-- 2. Filter Toolbar (Approved Reference) -->
        <section class="perf-filter-card" aria-label="<?= e(__('admin_payments_filter_title', 'البحث والتصفية')) ?>">
          <form method="GET" action="<?= url('performer/assignments.php') ?>">
            <div class="perf-filter-grid">
              <!-- Search: Request Number or Beneficiary -->
              <div class="perf-filter-group">
                <label for="filterQ" class="perf-filter-label"><?= e(__('perf_filter_search')) ?></label>
                <div class="perf-input-wrap">
                  <svg class="perf-input-icon" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <circle cx="11" cy="11" r="8"></circle>
                    <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
                  </svg>
                  <input type="text" id="filterQ" name="q" value="<?= e($filters['q']) ?>" class="perf-input perf-input-with-icon" placeholder="<?= e(__('perf_filter_search_ph')) ?>">
                </div>
              </div>

              <!-- Assignment Status -->
              <div class="perf-filter-group">
                <label for="filterAssignStatus" class="perf-filter-label"><?= e(__('perf_filter_assignment_status')) ?></label>
                <select id="filterAssignStatus" name="assignment_status" class="perf-select">
                  <option value=""><?= e(__('perf_filter_all_statuses')) ?></option>
                  <option value="assigned" <?= $filters['assignment_status'] === 'assigned' ? 'selected' : '' ?>><?= e(assignment_status_name('assigned')) ?></option>
                  <option value="accepted" <?= $filters['assignment_status'] === 'accepted' ? 'selected' : '' ?>><?= e(assignment_status_name('accepted')) ?></option>
                  <option value="in_progress" <?= $filters['assignment_status'] === 'in_progress' ? 'selected' : '' ?>><?= e(assignment_status_name('in_progress')) ?></option>
                  <option value="completed" <?= $filters['assignment_status'] === 'completed' ? 'selected' : '' ?>><?= e(assignment_status_name('completed')) ?></option>
                  <option value="declined" <?= $filters['assignment_status'] === 'declined' ? 'selected' : '' ?>><?= e(assignment_status_name('declined')) ?></option>
                  <option value="reassigned" <?= $filters['assignment_status'] === 'reassigned' ? 'selected' : '' ?>><?= e(assignment_status_name('reassigned')) ?></option>
                  <option value="cancelled" <?= $filters['assignment_status'] === 'cancelled' ? 'selected' : '' ?>><?= e(assignment_status_name('cancelled')) ?></option>
                </select>
              </div>

              <!-- Umrah Request Status -->
              <div class="perf-filter-group">
                <label for="filterReqStatus" class="perf-filter-label"><?= e(__('perf_filter_request_status')) ?></label>
                <select id="filterReqStatus" name="request_status" class="perf-select">
                  <option value=""><?= e(__('perf_filter_all_statuses')) ?></option>
                  <option value="approved" <?= $filters['request_status'] === 'approved' ? 'selected' : '' ?>><?= e(request_status_name('approved')) ?></option>
                  <option value="performer_assigned" <?= $filters['request_status'] === 'performer_assigned' ? 'selected' : '' ?>><?= e(request_status_name('performer_assigned')) ?></option>
                  <option value="in_progress" <?= $filters['request_status'] === 'in_progress' ? 'selected' : '' ?>><?= e(request_status_name('in_progress')) ?></option>
                  <option value="documentation_review" <?= $filters['request_status'] === 'documentation_review' ? 'selected' : '' ?>><?= e(request_status_name('documentation_review')) ?></option>
                  <option value="completed" <?= $filters['request_status'] === 'completed' ? 'selected' : '' ?>><?= e(request_status_name('completed')) ?></option>
                  <option value="cancelled" <?= $filters['request_status'] === 'cancelled' ? 'selected' : '' ?>><?= e(request_status_name('cancelled')) ?></option>
                </select>
              </div>

              <!-- Time Period Filter -->
              <div class="perf-filter-group">
                <label for="filterDate" class="perf-filter-label"><?= e(__('perf_filter_date')) ?></label>
                <select id="filterDate" name="date" class="perf-select">
                  <option value="all" <?= $filters['date'] === 'all' ? 'selected' : '' ?>><?= e(__('perf_filter_all_dates')) ?></option>
                  <option value="today" <?= $filters['date'] === 'today' ? 'selected' : '' ?>><?= e(__('perf_filter_today')) ?></option>
                  <option value="last_7_days" <?= $filters['date'] === 'last_7_days' ? 'selected' : '' ?>><?= e(__('perf_filter_last_7_days')) ?></option>
                  <option value="last_30_days" <?= $filters['date'] === 'last_30_days' ? 'selected' : '' ?>><?= e(__('perf_filter_last_30_days')) ?></option>
                </select>
              </div>

              <!-- Sort Order -->
              <div class="perf-filter-group">
                <label for="filterSort" class="perf-filter-label"><?= e(__('perf_filter_sort')) ?></label>
                <select id="filterSort" name="sort" class="perf-select">
                  <option value="newest" <?= $filters['sort'] === 'newest' ? 'selected' : '' ?>><?= e(__('perf_sort_newest')) ?></option>
                  <option value="oldest" <?= $filters['sort'] === 'oldest' ? 'selected' : '' ?>><?= e(__('perf_sort_oldest')) ?></option>
                </select>
              </div>
            </div>

            <!-- Filter Buttons: Search & Reset -->
            <div class="perf-filter-actions">
              <button type="submit" class="perf-btn-search">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                  <circle cx="11" cy="11" r="8"></circle>
                  <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
                </svg>
                <span><?= e(__('perf_btn_search')) ?></span>
              </button>

              <a href="<?= url('performer/assignments.php') ?>" class="perf-btn-reset">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                  <path d="M21.5 2v6h-6"></path>
                  <path d="M21.34 15.57a10 10 0 1 1-.57-8.38l5.67-5.67"></path>
                </svg>
                <span><?= e(__('perf_btn_reset')) ?></span>
              </a>
            </div>
          </form>
        </section>

        <!-- 3. Assignments Table Card (Approved Reference) -->
        <section class="perf-card" aria-label="<?= e(__('perf_assign_title')) ?>">
          <div class="perf-card-header">
            <div class="perf-card-title-group">
              <h3 class="perf-card-title">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                  <path d="M16 4h2a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2h2"></path>
                  <rect x="8" y="2" width="8" height="4" rx="1" ry="1"></rect>
                </svg>
                <span><?= e(strtr(__('perf_assign_card_title', 'الإسنادات المسندة إليك (:total)'), [':total' => number_format($total)])) ?></span>
              </h3>
              <p class="perf-card-subtitle"><?= e(__('perf_assign_card_subtitle')) ?></p>
            </div>
          </div>

          <?php if (empty($items)): ?>
            <!-- Clean Empty State -->
            <div class="perf-empty-state">
              <div class="perf-empty-icon-wrap" aria-hidden="true">
                <svg width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                  <rect x="2" y="5" width="20" height="14" rx="2"></rect>
                  <line x1="2" y1="10" x2="22" y2="10"></line>
                </svg>
              </div>
              <?php if (!empty($filters['q']) || !empty($filters['assignment_status']) || !empty($filters['request_status']) || $filters['date'] !== 'all'): ?>
                <h4 class="perf-empty-title"><?= e(__('perf_empty_filtered')) ?></h4>
                <p class="perf-empty-desc"><?= e(__('perf_empty_filtered_desc')) ?></p>
                <div style="margin-top: 1rem;">
                  <a href="<?= url('performer/assignments.php') ?>" class="perf-btn-reset">
                    <span><?= e(__('perf_btn_reset')) ?></span>
                  </a>
                </div>
              <?php else: ?>
                <h4 class="perf-empty-title"><?= e(__('perf_empty_assignments')) ?></h4>
                <p class="perf-empty-desc"><?= e(__('perf_empty_assignments_desc')) ?></p>
              <?php endif; ?>
            </div>
          <?php else: ?>
            <!-- Desktop Data Table (Polished Enterprise Layout) -->
            <div class="perf-table-wrap">
              <table class="perf-table perf-assignments-data-table">
                <thead>
                  <tr>
                    <th class="perf-col-th-idx"><?= e(__('perf_th_index', '#')) ?></th>
                    <th class="perf-col-th-req"><?= e(__('perf_th_req_number', 'رقم الطلب')) ?></th>
                    <th class="perf-col-th-beneficiary"><?= e(__('perf_th_beneficiary', 'اسم المستفيد')) ?></th>
                    <th class="perf-col-th-status"><?= e(__('perf_th_request_status', 'حالة الطلب')) ?></th>
                    <th class="perf-col-th-status"><?= e(__('perf_th_assignment_status', 'حالة التكليف')) ?></th>
                    <th class="perf-col-th-date"><?= e(__('perf_th_assigned_date', 'تاريخ الإسناد')) ?></th>
                    <th class="perf-col-th-action"><?= e(__('perf_th_actions', 'الإجراءات')) ?></th>
                  </tr>
                </thead>
                <tbody>
                  <?php foreach ($items as $idx => $item): ?>
                    <?php
                      $rowIndex = $fromRecord + $idx;
                      $assignStatusClass = 'perf-status-' . e($item['assignment_status']);
                      $assignStatusLabel = assignment_status_name($item['assignment_status']);
                      $reqStatusLabel    = request_status_name($item['request_status']);
                      $condLabel         = beneficiary_condition_name($item['beneficiary_condition'] ?? '');
                      $detailsUrl        = url('performer/assignment-details.php?id=' . (int)$item['assignment_id']);
                    ?>
                    <tr>
                      <td class="perf-col-td-idx"><?= $rowIndex ?></td>

                      <td class="perf-col-td-req">
                        <span class="perf-req-code" dir="ltr">
                          <span><?= e($item['request_number']) ?></span>
                        </span>
                      </td>

                      <td class="perf-col-td-beneficiary">
                        <div class="perf-beneficiary-cell">
                          <div class="perf-beneficiary-avatar" aria-hidden="true">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                              <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path>
                              <circle cx="12" cy="7" r="4"></circle>
                            </svg>
                          </div>
                          <div class="perf-beneficiary-meta">
                            <span class="perf-beneficiary-name"><?= e($item['beneficiary_name']) ?></span>
                            <?php if (!empty($condLabel)): ?>
                              <span class="perf-beneficiary-sub"><?= e($condLabel) ?></span>
                            <?php endif; ?>
                          </div>
                        </div>
                      </td>

                      <td class="perf-col-td-status">
                        <span class="perf-status-pill perf-status-accepted">
                          <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <polyline points="20 6 9 17 4 12"></polyline>
                          </svg>
                          <span><?= e($reqStatusLabel) ?></span>
                        </span>
                      </td>

                      <td class="perf-col-td-status">
                        <span class="perf-status-pill <?= $assignStatusClass ?>">
                          <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <circle cx="12" cy="12" r="10"></circle>
                            <polyline points="12 6 12 12 16 14"></polyline>
                          </svg>
                          <span><?= e($assignStatusLabel) ?></span>
                        </span>
                      </td>

                      <td class="perf-col-td-date">
                        <div class="perf-col-value perf-date-text">
                          <span dir="ltr"><?= e(format_datetime($item['assigned_at'])) ?></span>
                          <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="perf-col-icon-subtle" aria-hidden="true">
                            <rect x="3" y="4" width="18" height="18" rx="2" ry="2"></rect>
                            <line x1="16" y1="2" x2="16" y2="6"></line>
                            <line x1="8" y1="2" x2="8" y2="6"></line>
                            <line x1="3" y1="10" x2="21" y2="10"></line>
                          </svg>
                        </div>
                      </td>

                      <td class="perf-col-td-action">
                        <a href="<?= e($detailsUrl) ?>" class="perf-btn-table-details" title="<?= e(__('perf_btn_view_details', 'عرض تفاصيل التكليف والنسك')) ?>">
                          <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path>
                            <circle cx="12" cy="12" r="3"></circle>
                          </svg>
                          <span><?= ($locale === 'ar') ? 'عرض' : e(__('perf_btn_view', 'عرض')) ?></span>
                        </a>
                      </td>
                    </tr>
                  <?php endforeach; ?>
                </tbody>
              </table>
            </div>

            <!-- Mobile Cards View (Screen width <= 768px) -->
            <div class="perf-mobile-cards" aria-label="Mobile assignments list">
              <?php foreach ($items as $item): ?>
                <?php
                  $assignStatusClass = 'perf-status-' . e($item['assignment_status']);
                  $assignStatusLabel = assignment_status_name($item['assignment_status']);
                  $reqStatusLabel    = request_status_name($item['request_status']);
                  $condLabel         = beneficiary_condition_name($item['beneficiary_condition'] ?? '');
                  $detailsUrl        = url('performer/assignment-details.php?id=' . (int)$item['assignment_id']);
                ?>
                <article class="perf-mcard">
                  <div class="perf-mcard-header">
                    <span class="perf-req-code"><?= e($item['request_number']) ?></span>
                    <span class="perf-status-pill <?= $assignStatusClass ?>"><?= e($assignStatusLabel) ?></span>
                  </div>

                  <div class="perf-mcard-row">
                    <span class="perf-mcard-label"><?= e(__('perf_th_beneficiary')) ?></span>
                    <span class="perf-mcard-val"><?= e($item['beneficiary_name']) ?> <?= $condLabel ? '(' . e($condLabel) . ')' : '' ?></span>
                  </div>

                  <div class="perf-mcard-row">
                    <span class="perf-mcard-label"><?= e(__('perf_th_request_status')) ?></span>
                    <span class="perf-status-pill perf-status-accepted"><?= e($reqStatusLabel) ?></span>
                  </div>

                  <div class="perf-mcard-row">
                    <span class="perf-mcard-label"><?= e(__('perf_th_assigned_date')) ?></span>
                    <span class="perf-mcard-val"><?= e(format_datetime($item['assigned_at'])) ?></span>
                  </div>

                  <a href="<?= e($detailsUrl) ?>" class="perf-btn-gold" style="width: 100%; justify-content: center; margin-top: 0.5rem; text-decoration: none;">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                      <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path>
                      <circle cx="12" cy="12" r="3"></circle>
                    </svg>
                    <span><?= e(__('perf_btn_view_details')) ?></span>
                  </a>
                </article>
              <?php endforeach; ?>
            </div>

            <!-- Server-Side Pagination Bar (Approved Reference) -->
            <div class="perf-pagination-bar">
              <div class="perf-pagination-info">
                <!-- Per-Page Selector -->
                <form method="GET" action="<?= url('performer/assignments.php') ?>" style="display: flex; align-items: center; gap: 0.5rem; margin: 0;">
                  <?php foreach ($filters as $k => $v): ?>
                    <?php if ($v !== '' && $v !== 'all'): ?>
                      <input type="hidden" name="<?= e($k) ?>" value="<?= e($v) ?>">
                    <?php endif; ?>
                  <?php endforeach; ?>
                  <label for="perPageSelect" style="font-size: 0.85rem; font-weight: 600; color: var(--perf-text-muted);">
                    <?= e(__('perf_per_page')) ?>
                  </label>
                  <select id="perPageSelect" name="per_page" class="perf-select" style="width: auto; padding: 0.35rem 0.65rem; font-size: 0.82rem;" onchange="this.form.submit()">
                    <option value="10" <?= $perPage === 10 ? 'selected' : '' ?>>10</option>
                    <option value="20" <?= $perPage === 20 ? 'selected' : '' ?>>20</option>
                    <option value="50" <?= $perPage === 50 ? 'selected' : '' ?>>50</option>
                  </select>
                </form>

                <span>
                  <?= e(strtr(__('perf_showing_records', 'إظهار :from إلى :to من أصل :total إسناد'), [
                      ':from'  => (string)$fromRecord,
                      ':to'    => (string)$toRecord,
                      ':total' => (string)$total,
                  ])) ?>
                </span>
              </div>

              <!-- Page Number Links -->
              <?php if ($totalPages > 1): ?>
                <nav class="perf-pagination-links" aria-label="Pagination Navigation">
                  <!-- Previous Page -->
                  <?php if ($page > 1): ?>
                    <a href="<?= e(build_page_url($page - 1, $filters, $perPage)) ?>" class="perf-page-btn" aria-label="<?= e(__('perf_pagination_prev')) ?>">
                      <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <?php if ($dir === 'rtl'): ?>
                          <polyline points="9 18 15 12 9 6"></polyline>
                        <?php else: ?>
                          <polyline points="15 18 9 12 15 6"></polyline>
                        <?php endif; ?>
                      </svg>
                    </a>
                  <?php else: ?>
                    <span class="perf-page-btn disabled" aria-disabled="true">
                      <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <?php if ($dir === 'rtl'): ?>
                          <polyline points="9 18 15 12 9 6"></polyline>
                        <?php else: ?>
                          <polyline points="15 18 9 12 15 6"></polyline>
                        <?php endif; ?>
                      </svg>
                    </span>
                  <?php endif; ?>

                  <!-- Numeric Page Buttons -->
                  <?php for ($p = 1; $p <= $totalPages; $p++): ?>
                    <?php if ($p === $page): ?>
                      <span class="perf-page-btn active" aria-current="page"><?= $p ?></span>
                    <?php elseif ($p === 1 || $p === $totalPages || ($p >= $page - 2 && $p <= $page + 2)): ?>
                      <a href="<?= e(build_page_url($p, $filters, $perPage)) ?>" class="perf-page-btn"><?= $p ?></a>
                    <?php elseif ($p === $page - 3 || $p === $page + 3): ?>
                      <span class="perf-page-btn disabled">...</span>
                    <?php endif; ?>
                  <?php endfor; ?>

                  <!-- Next Page -->
                  <?php if ($page < $totalPages): ?>
                    <a href="<?= e(build_page_url($page + 1, $filters, $perPage)) ?>" class="perf-page-btn" aria-label="<?= e(__('perf_pagination_next')) ?>">
                      <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <?php if ($dir === 'rtl'): ?>
                          <polyline points="15 18 9 12 15 6"></polyline>
                        <?php else: ?>
                          <polyline points="9 18 15 12 9 6"></polyline>
                        <?php endif; ?>
                      </svg>
                    </a>
                  <?php else: ?>
                    <span class="perf-page-btn disabled" aria-disabled="true">
                      <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <?php if ($dir === 'rtl'): ?>
                          <polyline points="15 18 9 12 15 6"></polyline>
                        <?php else: ?>
                          <polyline points="9 18 15 12 9 6"></polyline>
                        <?php endif; ?>
                      </svg>
                    </span>
                  <?php endif; ?>
                </nav>
              <?php endif; ?>
            </div>
          <?php endif; ?>
        </section>
      </main>
    </div>
  </div>

  <script src="<?= asset_url('js/performer.js') ?>"></script>
</body>
</html>
