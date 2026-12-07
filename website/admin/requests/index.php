<?php
/**
 * INABA (إنابة) — Admin Umrah Requests Management
 * Phase A4: Real Request Lifecycle + Filters + Search + Pagination + Details Workspace
 * Authoritative Visual Reference: Approved Umrah Requests Image
 */

require_once __DIR__ . '/../../bootstrap.php';

// Enforce Admin or Supervisor access to Umrah Requests Review
RequireRole::handle(['admin', 'supervisor']);

$requestService = new AdminRequestService();

// Extract Sanitized Filter Parameters
$filters = [
    'q'         => trim((string)($_GET['q'] ?? '')),
    'status'    => trim((string)($_GET['status'] ?? '')),
    'performer' => trim((string)($_GET['performer'] ?? '')),
    'date'      => trim((string)($_GET['date'] ?? '')),
    'sort'      => trim((string)($_GET['sort'] ?? 'newest')),
];
$currentPageNum = max(1, (int)($_GET['page'] ?? 1));
$perPage = 20;

$overview   = $requestService->getRequestsOverview($filters, $currentPageNum, $perPage);
$metrics    = $overview['metrics'];
$performers = $overview['performers'];
$paged      = $overview['pagination'];
$items      = $paged['items'];
$total      = $paged['total'];
$page       = $paged['page'];
$totalPages = $paged['total_pages'];

$adminName   = Auth::name() ?? __('admin_role_administrator');
$pageTitle   = __('admin_requests_title');
$topbarTitle = __('admin_requests_title');
$locale      = current_locale();
$dir         = current_direction();

// Helper to preserve active query parameters in pagination and resets
function build_req_filter_url(array $overrides = []): string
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
    return url('admin/requests/index.php') . ($query ? '?' . $query : '');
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
  <!-- Shared Admin Sidebar (Active: طلبات العمرة) -->
  <?php require dirname(__DIR__) . '/includes/sidebar.php'; ?>

  <!-- Main Viewport -->
  <div class="admin-main-viewport">
    <!-- Shared Admin Topbar -->
    <?php require dirname(__DIR__) . '/includes/topbar.php'; ?>

    <!-- Main Content Canvas -->
    <main class="admin-content-canvas" id="mainContent">

      <!-- 1. Summary Metrics Cards (5 Cards matching Approved Image Hierarchy) -->
      <section class="admin-metrics-grid admin-req-metrics-grid" aria-label="<?= e(__('admin_requests_title')) ?>">
        <!-- Card 1: Total Requests -->
        <div class="admin-metric-card metric-req-total">
          <div class="admin-metric-header">
            <span class="admin-metric-label"><?= e(__('admin_req_metric_total')) ?></span>
            <div class="admin-metric-icon-wrap" aria-hidden="true">
              <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path>
                <circle cx="9" cy="7" r="4"></circle>
                <path d="M23 21v-2a4 4 0 0 0-3-3.87"></path>
                <path d="M16 3.13a4 4 0 0 1 0 7.75"></path>
              </svg>
            </div>
          </div>
          <div class="admin-metric-body">
            <div class="admin-metric-value"><?= number_format($metrics['total']) ?></div>
            <div class="admin-metric-note"><?= e(__('admin_req_metric_total_sub')) ?></div>
          </div>
        </div>

        <!-- Card 2: In Progress / Execution -->
        <div class="admin-metric-card metric-req-progress">
          <div class="admin-metric-header">
            <span class="admin-metric-label"><?= e(__('admin_req_metric_in_progress')) ?></span>
            <div class="admin-metric-icon-wrap" aria-hidden="true">
              <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <circle cx="12" cy="12" r="10"></circle>
                <polyline points="12 6 12 12 16 14"></polyline>
              </svg>
            </div>
          </div>
          <div class="admin-metric-body">
            <div class="admin-metric-value"><?= number_format($metrics['in_progress']) ?></div>
            <div class="admin-metric-note"><?= e(__('admin_req_metric_in_progress_sub')) ?></div>
          </div>
        </div>

        <!-- Card 3: Completed -->
        <div class="admin-metric-card metric-req-completed">
          <div class="admin-metric-header">
            <span class="admin-metric-label"><?= e(__('admin_req_metric_completed')) ?></span>
            <div class="admin-metric-icon-wrap" aria-hidden="true">
              <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <polyline points="20 6 9 17 4 12"></polyline>
              </svg>
            </div>
          </div>
          <div class="admin-metric-body">
            <div class="admin-metric-value"><?= number_format($metrics['completed']) ?></div>
            <div class="admin-metric-note"><?= e(__('admin_req_metric_completed_sub')) ?></div>
          </div>
        </div>

        <!-- Card 4: Pending Review -->
        <div class="admin-metric-card metric-req-pending">
          <div class="admin-metric-header">
            <span class="admin-metric-label"><?= e(__('admin_req_metric_pending')) ?></span>
            <div class="admin-metric-icon-wrap" aria-hidden="true">
              <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <path d="M5 22h14"></path>
                <path d="M5 2h14"></path>
                <path d="M17 22v-4.172a2 2 0 0 0-.586-1.414L12 12l-4.414 4.414A2 2 0 0 0 7 17.828V22"></path>
                <path d="M7 2v4.172a2 2 0 0 0 .586 1.414L12 12l4.414-4.414A2 2 0 0 0 17 6.172V2"></path>
              </svg>
            </div>
          </div>
          <div class="admin-metric-body">
            <div class="admin-metric-value"><?= number_format($metrics['pending']) ?></div>
            <div class="admin-metric-note"><?= e(__('admin_req_metric_pending_sub')) ?></div>
          </div>
        </div>

        <!-- Card 5: Cancelled / Rejected -->
        <div class="admin-metric-card metric-req-cancelled">
          <div class="admin-metric-header">
            <span class="admin-metric-label"><?= e(__('admin_req_metric_cancelled')) ?></span>
            <div class="admin-metric-icon-wrap" aria-hidden="true">
              <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <line x1="18" y1="6" x2="6" y2="18"></line>
                <line x1="6" y1="6" x2="18" y2="18"></line>
              </svg>
            </div>
          </div>
          <div class="admin-metric-body">
            <div class="admin-metric-value"><?= number_format($metrics['cancelled']) ?></div>
            <div class="admin-metric-note"><?= e(__('admin_req_metric_cancelled_sub')) ?></div>
          </div>
        </div>
      </section>

      <!-- 3. Filter & Search Toolbar (Matches Approved Visual Reference Exactly) -->
      <section class="admin-filter-card" aria-label="Filters">
        <form method="GET" action="<?= url('admin/requests/index.php') ?>" class="admin-filter-form">
          <!-- Search Input -->
          <div class="admin-filter-field admin-filter-search">
            <label for="filterSearch" class="admin-filter-label"><?= e(__('admin_req_filter_search_label')) ?></label>
            <div class="admin-search-input-wrap">
              <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="admin-search-icon" aria-hidden="true">
                <circle cx="11" cy="11" r="8"></circle>
                <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
              </svg>
              <input type="text" id="filterSearch" name="q" value="<?= e($filters['q']) ?>" class="admin-input-control" placeholder="<?= e(__('admin_req_search_placeholder')) ?>">
            </div>
          </div>

          <!-- Performer Filter -->
          <div class="admin-filter-field">
            <label for="filterPerformer" class="admin-filter-label"><?= e(__('admin_req_filter_performer_label')) ?></label>
            <select id="filterPerformer" name="performer" class="admin-select-control">
              <option value=""><?= e(__('admin_req_filter_performer_all')) ?></option>
              <option value="assigned" <?= $filters['performer'] === 'assigned' ? 'selected' : '' ?>><?= e(__('admin_req_filter_performer_assigned')) ?></option>
              <option value="unassigned" <?= $filters['performer'] === 'unassigned' ? 'selected' : '' ?>><?= e(__('admin_req_filter_performer_unassigned')) ?></option>
              <?php foreach ($performers as $perf): ?>
                <option value="<?= (int)$perf['id'] ?>" <?= $filters['performer'] === (string)$perf['id'] ? 'selected' : '' ?>>
                  <?= e($perf['full_name']) ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>

          <!-- Status Filter -->
          <div class="admin-filter-field">
            <label for="filterStatus" class="admin-filter-label"><?= e(__('admin_req_filter_status_label')) ?></label>
            <select id="filterStatus" name="status" class="admin-select-control">
              <option value=""><?= e(__('admin_req_filter_status_all')) ?></option>
              <option value="new" <?= $filters['status'] === 'new' ? 'selected' : '' ?>><?= e(request_status_name('new')) ?></option>
              <option value="under_review" <?= $filters['status'] === 'under_review' ? 'selected' : '' ?>><?= e(request_status_name('under_review')) ?></option>
              <option value="needs_update" <?= $filters['status'] === 'needs_update' ? 'selected' : '' ?>><?= e(request_status_name('needs_update')) ?></option>
              <option value="approved" <?= $filters['status'] === 'approved' ? 'selected' : '' ?>><?= e(request_status_name('approved')) ?></option>
              <option value="performer_assigned" <?= $filters['status'] === 'performer_assigned' ? 'selected' : '' ?>><?= e(request_status_name('performer_assigned')) ?></option>
              <option value="in_progress" <?= $filters['status'] === 'in_progress' ? 'selected' : '' ?>><?= e(request_status_name('in_progress')) ?></option>
              <option value="documentation_review" <?= $filters['status'] === 'documentation_review' ? 'selected' : '' ?>><?= e(request_status_name('documentation_review')) ?></option>
              <option value="completed" <?= $filters['status'] === 'completed' ? 'selected' : '' ?>><?= e(request_status_name('completed')) ?></option>
              <option value="rejected" <?= $filters['status'] === 'rejected' ? 'selected' : '' ?>><?= e(request_status_name('rejected')) ?></option>
              <option value="cancelled" <?= $filters['status'] === 'cancelled' ? 'selected' : '' ?>><?= e(request_status_name('cancelled')) ?></option>
            </select>
          </div>

          <!-- Date Filter -->
          <div class="admin-filter-field">
            <label for="filterDate" class="admin-filter-label"><?= e(__('admin_req_filter_date_label')) ?></label>
            <select id="filterDate" name="date" class="admin-select-control">
              <option value=""><?= e(__('admin_req_filter_date_all')) ?></option>
              <option value="today" <?= $filters['date'] === 'today' ? 'selected' : '' ?>><?= e(__('admin_req_filter_date_today')) ?></option>
              <option value="last_7_days" <?= $filters['date'] === 'last_7_days' ? 'selected' : '' ?>><?= e(__('admin_req_filter_date_7days')) ?></option>
              <option value="last_30_days" <?= $filters['date'] === 'last_30_days' ? 'selected' : '' ?>><?= e(__('admin_req_filter_date_30days')) ?></option>
            </select>
          </div>

          <!-- Sort Filter -->
          <div class="admin-filter-field">
            <label for="filterSort" class="admin-filter-label"><?= e(__('admin_req_filter_sort_label')) ?></label>
            <select id="filterSort" name="sort" class="admin-select-control">
              <option value="newest" <?= $filters['sort'] === 'newest' ? 'selected' : '' ?>><?= e(__('admin_req_filter_sort_newest')) ?></option>
              <option value="oldest" <?= $filters['sort'] === 'oldest' ? 'selected' : '' ?>><?= e(__('admin_req_filter_sort_oldest')) ?></option>
              <option value="request_number_asc" <?= $filters['sort'] === 'request_number_asc' ? 'selected' : '' ?>><?= e(__('admin_req_filter_sort_num_asc')) ?></option>
              <option value="request_number_desc" <?= $filters['sort'] === 'request_number_desc' ? 'selected' : '' ?>><?= e(__('admin_req_filter_sort_num_desc')) ?></option>
            </select>
          </div>

          <!-- Action Buttons -->
          <div class="admin-filter-actions">
            <button type="submit" class="btn btn-gold admin-btn-filter">
              <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <circle cx="11" cy="11" r="8"></circle>
                <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
              </svg>
              <span><?= e(__('admin_req_btn_search')) ?></span>
            </button>
            <a href="<?= url('admin/requests/index.php') ?>" class="btn btn-outline admin-btn-reset">
              <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M23 4v6h-6"></path>
                <path d="M1 20v-6h6"></path>
                <path d="M3.51 9a9 9 0 0 1 14.85-3.36L23 10M1 14l4.64 4.36A9 9 0 0 0 20.49 15"></path>
              </svg>
              <span><?= e(__('admin_req_btn_reset')) ?></span>
            </a>
          </div>
        </form>
      </section>

      <!-- 4. Table Header Title & Live Counter -->
      <div class="admin-table-section-title">
        <div style="display:flex; align-items:center; gap:0.5rem;">
          <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="color:var(--admin-emerald-primary);" aria-hidden="true">
            <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
            <polyline points="14 2 14 8 20 8"></polyline>
            <line x1="16" y1="13" x2="8" y2="13"></line>
            <line x1="16" y1="17" x2="8" y2="17"></line>
            <polyline points="10 9 9 9 8 9"></polyline>
          </svg>
          <h3 class="admin-table-title" style="margin:0; font-size:1.15rem; font-weight:800;">
            <?= e(str_replace(':count', number_format($total), __('admin_req_table_count'))) ?>
          </h3>
        </div>
      </div>

      <!-- 5. Requests Table Card -->
      <div class="admin-table-card">
        <?php if (empty($items)): ?>
          <!-- Clean Empty State -->
          <div class="admin-empty-state">
            <div class="admin-empty-icon" aria-hidden="true">
              <svg width="40" height="40" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round">
                <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
                <circle cx="12" cy="14" r="3"></circle>
              </svg>
            </div>
            <h4 class="admin-empty-title">
              <?= (!empty($filters['q']) || !empty($filters['status']) || !empty($filters['performer']) || !empty($filters['date']))
                ? e(__('admin_req_empty_filter'))
                : e(__('admin_req_empty_title')) ?>
            </h4>
            <?php if (!empty($filters['q']) || !empty($filters['status']) || !empty($filters['performer']) || !empty($filters['date'])): ?>
              <a href="<?= url('admin/requests/index.php') ?>" class="btn btn-outline btn-sm" style="margin-top:0.75rem;">
                <?= e(__('admin_req_btn_reset')) ?>
              </a>
            <?php endif; ?>
          </div>
        <?php else: ?>
          <!-- Desktop Table (Hidden on Mobile) -->
          <div class="admin-table-responsive">
            <table class="admin-data-table admin-requests-table">
              <thead>
                <tr>
                  <th class="col-index"><?= e(__('admin_req_th_index')) ?></th>
                  <th class="col-request-num"><?= e(__('admin_req_th_number')) ?></th>
                  <th class="col-beneficiary"><?= e(__('admin_req_th_beneficiary')) ?></th>
                  <th class="col-requester"><?= e(__('admin_req_th_requester')) ?></th>
                  <th class="col-performer"><?= e(__('admin_req_th_performer')) ?></th>
                  <th class="col-status"><?= e(__('admin_req_th_status')) ?></th>
                  <th class="col-date"><?= e(__('admin_req_th_date')) ?></th>
                  <th class="col-actions"><?= e(__('admin_req_th_actions')) ?></th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($items as $idx => $row): ?>
                  <?php
                    $rowNum = ($page - 1) * $perPage + $idx + 1;
                    $statusBadge = request_status_badge_class($row['current_status']);
                    $statusLabel = request_status_name($row['current_status']);
                    $perfInitials = $row['performer_name'] ? mb_substr(trim($row['performer_name']), 0, 1, 'UTF-8') : '-';
                  ?>
                  <tr>
                    <!-- Row Index -->
                    <td class="col-index"><?= $rowNum ?></td>

                    <!-- Request Number -->
                    <td class="col-request-num">
                      <span class="admin-request-code" dir="ltr">
                        <?= e($row['request_number']) ?>
                      </span>
                    </td>

                    <!-- Beneficiary -->
                    <td class="col-beneficiary">
                      <div class="admin-beneficiary-cell">
                        <strong class="admin-beneficiary-name"><?= e($row['beneficiary_name']) ?></strong>
                        <?php if (!empty($row['beneficiary_condition'])): ?>
                          <span class="admin-beneficiary-cond">
                            (<?= e(beneficiary_condition_name($row['beneficiary_condition'])) ?>)
                          </span>
                        <?php endif; ?>
                      </div>
                    </td>

                    <!-- Requester Email / Name -->
                    <td class="col-requester">
                      <div class="admin-req-requester-cell">
                        <span class="admin-req-email-text" dir="ltr" title="<?= e($row['requester_email']) ?>">
                          <?= e($row['requester_email']) ?>
                        </span>
                        <span class="admin-req-name-sub">
                          <?= e($row['requester_name']) ?>
                        </span>
                      </div>
                    </td>

                    <!-- Assigned Performer -->
                    <td class="col-performer">
                      <?php if (!empty($row['performer_name'])): ?>
                        <div class="admin-user-cell">
                          <div class="admin-user-avatar sm" aria-hidden="true">
                            <span class="admin-avatar-initials"><?= e($perfInitials) ?></span>
                          </div>
                          <span class="admin-performer-name">
                            <?= e($row['performer_name']) ?>
                          </span>
                        </div>
                      <?php else: ?>
                        <span class="admin-unassigned-text">
                          <?= e(__('admin_req_unassigned')) ?>
                        </span>
                      <?php endif; ?>
                    </td>

                    <!-- Status -->
                    <td class="col-status">
                      <span class="badge <?= e($statusBadge) ?>">
                        <span class="admin-status-dot" aria-hidden="true"></span>
                        <?= e($statusLabel) ?>
                      </span>
                    </td>

                    <!-- Request Date -->
                    <td class="col-date">
                      <span class="admin-date-text" dir="ltr">
                        <?= e(format_datetime($row['created_at'])) ?>
                      </span>
                    </td>

                    <!-- Action: View Details -->
                    <td class="col-actions">
                      <a href="<?= url('admin/requests/show.php?id=' . $row['id']) ?>" class="admin-action-btn" title="<?= e(__('admin_req_view_details')) ?>" aria-label="<?= e(__('admin_req_view_details')) ?>">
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
          <div class="admin-mobile-cards-list">
            <?php foreach ($items as $idx => $row): ?>
              <?php
                $statusBadge = request_status_badge_class($row['current_status']);
                $statusLabel = request_status_name($row['current_status']);
                $perfInitials = $row['performer_name'] ? mb_substr(trim($row['performer_name']), 0, 1, 'UTF-8') : '-';
              ?>
              <div class="admin-mobile-app-card">
                <div class="admin-mobile-card-top">
                  <div>
                    <span class="admin-masked-pill" style="font-weight:700; color:var(--admin-emerald-primary);">
                      <?= e($row['request_number']) ?>
                    </span>
                    <h4 style="margin:0.4rem 0 0 0; font-size:1rem; font-weight:700; color:var(--admin-text-main);">
                      <?= e($row['beneficiary_name']) ?>
                    </h4>
                  </div>
                  <span class="badge <?= e($statusBadge) ?>">
                    <span class="admin-status-dot" aria-hidden="true"></span>
                    <?= e($statusLabel) ?>
                  </span>
                </div>

                <div style="font-size:0.84rem; color:var(--admin-text-muted); display:flex; flex-direction:column; gap:0.25rem;">
                  <div><strong><?= e(__('admin_req_th_requester')) ?>:</strong> <?= e($row['requester_name']) ?> (<?= e($row['requester_email']) ?>)</div>
                  <div>
                    <strong><?= e(__('admin_req_th_performer')) ?>:</strong>
                    <?= $row['performer_name'] ? e($row['performer_name']) : e(__('admin_req_unassigned')) ?>
                  </div>
                  <div><strong><?= e(__('admin_req_th_date')) ?>:</strong> <?= e(format_datetime($row['created_at'])) ?></div>
                </div>

                <div class="admin-mobile-card-bottom">
                  <a href="<?= url('admin/requests/show.php?id=' . $row['id']) ?>" class="btn btn-outline btn-sm" style="width:100%; justify-content:center;">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                      <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path>
                      <circle cx="12" cy="12" r="3"></circle>
                    </svg>
                    <span><?= e(__('admin_req_view_details')) ?></span>
                  </a>
                </div>
              </div>
            <?php endforeach; ?>
          </div>

          <!-- 6. Pagination Bar -->
          <div class="admin-pagination-bar">
            <div class="admin-pagination-info">
              <?= e(str_replace(
                [':from', ':to', ':total'],
                [number_format(($page - 1) * $perPage + 1), number_format(min($total, $page * $perPage)), number_format($total)],
                __('admin_pagination_info', 'عرض :from إلى :to من :total طلباً')
              )) ?>
            </div>

            <?php if ($totalPages > 1): ?>
              <div class="admin-pagination-controls" aria-label="Pagination">
                <!-- Previous Button -->
                <a href="<?= build_req_filter_url(['page' => $page - 1]) ?>"
                   class="admin-page-btn <?= ($page <= 1) ? 'disabled' : '' ?>"
                   aria-label="Previous Page"
                   <?= ($page <= 1) ? 'tabindex="-1" aria-disabled="true"' : '' ?>>
                  <span style="<?= current_direction() === 'rtl' ? 'transform:scaleX(-1); display:inline-block;' : '' ?>">‹</span>
                </a>

                <!-- Page Number Links -->
                <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                  <?php if ($i === 1 || $i === $totalPages || ($i >= $page - 2 && $i <= $page + 2)): ?>
                    <a href="<?= build_req_filter_url(['page' => $i]) ?>"
                       class="admin-page-btn <?= ($i === $page) ? 'active' : '' ?>"
                       aria-current="<?= ($i === $page) ? 'page' : 'false' ?>">
                      <?= $i ?>
                    </a>
                  <?php elseif ($i === $page - 3 || $i === $page + 3): ?>
                    <span class="admin-page-btn disabled" aria-hidden="true">…</span>
                  <?php endif; ?>
                <?php endfor; ?>

                <!-- Next Button -->
                <a href="<?= build_req_filter_url(['page' => $page + 1]) ?>"
                   class="admin-page-btn <?= ($page >= $totalPages) ? 'disabled' : '' ?>"
                   aria-label="Next Page"
                   <?= ($page >= $totalPages) ? 'tabindex="-1" aria-disabled="true"' : '' ?>>
                  <span style="<?= current_direction() === 'rtl' ? 'transform:scaleX(-1); display:inline-block;' : '' ?>">›</span>
                </a>
              </div>
            <?php endif; ?>
          </div>
        <?php endif; ?>
      </div>

    </main>
  </div>
</div>

<script src="<?= asset_url('js/admin.js') ?>"></script>
</body>
</html>
