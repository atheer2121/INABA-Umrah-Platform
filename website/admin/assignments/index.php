<?php
/**
 * INABA (إنابة) — Admin Assignments Management
 * Phase A5: Real Assignment Lifecycle + Metrics + Filters + Search + Pagination + Details
 * Authoritative Visual Reference: Approved Assignments Image
 */

require_once __DIR__ . '/../../bootstrap.php';

// Enforce Admin or Supervisor access to Assignments Review
RequireRole::handle(['admin', 'supervisor']);

$assignmentService = new AdminAssignmentService();

// Extract Sanitized Filter Parameters
$filters = [
    'q'          => trim((string)($_GET['q'] ?? '')),
    'request_id' => trim((string)($_GET['request_id'] ?? '')),
    'performer'  => trim((string)($_GET['performer'] ?? '')),
    'status'     => trim((string)($_GET['status'] ?? '')),
    'date'       => trim((string)($_GET['date'] ?? '')),
    'sort'       => trim((string)($_GET['sort'] ?? 'newest')),
];
$currentPageNum = max(1, (int)($_GET['page'] ?? 1));
$perPage = 20;

$overview   = $assignmentService->getAssignmentsOverview($filters, $currentPageNum, $perPage);
$metrics    = $overview['metrics'];
$performers = $overview['performers'];
$requests   = $overview['requests'];
$paged      = $overview['pagination'];
$items      = $paged['items'];
$total      = $paged['total'];
$page       = $paged['page'];
$totalPages = $paged['total_pages'];

$adminName   = Auth::name() ?? __('admin_role_administrator');
$pageTitle   = __('admin_assign_title');
$topbarTitle = __('admin_assign_title');
$locale      = current_locale();
$dir         = current_direction();

$flashSuccess = Session::getFlash('success');
$flashError   = Session::getFlash('error');

$isAdmin = function_exists('auth_has_role') && auth_has_role('admin');

// Helper to preserve active query parameters in pagination and resets
function build_assign_filter_url(array $overrides = []): string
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
    return url('admin/assignments/index.php') . ($query ? '?' . $query : '');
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
  <!-- Shared Admin Sidebar (Active: الإسنادات) -->
  <?php require dirname(__DIR__) . '/includes/sidebar.php'; ?>

  <!-- Main Viewport -->
  <div class="admin-main-viewport">
    <!-- Shared Admin Topbar -->
    <?php require dirname(__DIR__) . '/includes/topbar.php'; ?>

    <!-- Main Content Canvas -->
    <main class="admin-content-canvas" id="mainContent">

      <!-- Flash Messages Feedback -->
      <?php if ($flashSuccess): ?>
        <div class="admin-flash-alert admin-flash-success" role="alert" style="margin-bottom:1.25rem;">
          <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <polyline points="20 6 9 17 4 12"></polyline>
          </svg>
          <span><?= e(__($flashSuccess, $flashSuccess)) ?></span>
        </div>
      <?php endif; ?>

      <?php if ($flashError): ?>
        <div class="admin-flash-alert admin-flash-danger" role="alert" style="margin-bottom:1.25rem;">
          <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <circle cx="12" cy="12" r="10"></circle>
            <line x1="12" y1="8" x2="12" y2="12"></line>
            <line x1="12" y1="16" x2="12.01" y2="16"></line>
          </svg>
          <span><?= e(__($flashError, $flashError)) ?></span>
        </div>
      <?php endif; ?>

      <!-- 1. Summary Metrics Cards (5 Cards Matching Approved Visual Reference Hierarchy) -->
      <section class="admin-metrics-grid admin-assign-metrics-grid" aria-label="<?= e(__('admin_assign_title')) ?>">
        <!-- Card 1: Total Assignments -->
        <div class="admin-metric-card metric-assign-total">
          <div class="admin-metric-header">
            <span class="admin-metric-label"><?= e(__('admin_assign_metric_total')) ?></span>
            <div class="admin-metric-icon-wrap" aria-hidden="true">
              <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                <polyline points="20 6 9 17 4 12"></polyline>
              </svg>
            </div>
          </div>
          <div class="admin-metric-body">
            <div class="admin-metric-value"><?= number_format($metrics['total']) ?></div>
            <div class="admin-metric-note"><?= e(__('admin_assign_metric_total_sub')) ?></div>
          </div>
        </div>

        <!-- Card 2: Accepted Assignments -->
        <div class="admin-metric-card metric-assign-accepted">
          <div class="admin-metric-header">
            <span class="admin-metric-label"><?= e(__('admin_assign_metric_accepted')) ?></span>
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
            <div class="admin-metric-value"><?= number_format($metrics['accepted']) ?></div>
            <div class="admin-metric-note"><?= e(__('admin_assign_metric_accepted_sub')) ?></div>
          </div>
        </div>

        <!-- Card 3: In Progress Assignments -->
        <div class="admin-metric-card metric-assign-progress">
          <div class="admin-metric-header">
            <span class="admin-metric-label"><?= e(__('admin_assign_metric_in_progress')) ?></span>
            <div class="admin-metric-icon-wrap" aria-hidden="true">
              <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <circle cx="12" cy="12" r="10"></circle>
                <polyline points="12 6 12 12 16 14"></polyline>
              </svg>
            </div>
          </div>
          <div class="admin-metric-body">
            <div class="admin-metric-value"><?= number_format($metrics['in_progress']) ?></div>
            <div class="admin-metric-note"><?= e(__('admin_assign_metric_in_progress_sub')) ?></div>
          </div>
        </div>

        <!-- Card 4: Declined Assignments -->
        <div class="admin-metric-card metric-assign-declined">
          <div class="admin-metric-header">
            <span class="admin-metric-label"><?= e(__('admin_assign_metric_declined')) ?></span>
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
            <div class="admin-metric-value"><?= number_format($metrics['declined']) ?></div>
            <div class="admin-metric-note"><?= e(__('admin_assign_metric_declined_sub')) ?></div>
          </div>
        </div>

        <!-- Card 5: Cancelled Assignments -->
        <div class="admin-metric-card metric-assign-cancelled">
          <div class="admin-metric-header">
            <span class="admin-metric-label"><?= e(__('admin_assign_metric_cancelled')) ?></span>
            <div class="admin-metric-icon-wrap" aria-hidden="true">
              <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <circle cx="12" cy="12" r="10"></circle>
                <line x1="15" y1="9" x2="9" y2="15"></line>
                <line x1="9" y1="9" x2="15" y2="15"></line>
              </svg>
            </div>
          </div>
          <div class="admin-metric-body">
            <div class="admin-metric-value"><?= number_format($metrics['cancelled']) ?></div>
            <div class="admin-metric-note"><?= e(__('admin_assign_metric_cancelled_sub')) ?></div>
          </div>
        </div>
      </section>

      <!-- 3. Filter & Search Toolbar (Matches Approved Visual Reference Exactly) -->
      <section class="admin-filter-card" aria-label="Filters">
        <form method="GET" action="<?= url('admin/assignments/index.php') ?>" class="admin-filter-form">
          <!-- Search Input -->
          <div class="admin-filter-field admin-filter-search">
            <label for="filterSearch" class="admin-filter-label"><?= e(__('admin_assign_filter_search_label')) ?></label>
            <div class="admin-search-input-wrap">
              <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="admin-search-icon" aria-hidden="true">
                <circle cx="11" cy="11" r="8"></circle>
                <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
              </svg>
              <input type="text" id="filterSearch" name="q" value="<?= e($filters['q']) ?>" class="admin-input-control" placeholder="<?= e(__('admin_assign_search_placeholder')) ?>">
            </div>
          </div>

          <!-- Request Filter -->
          <div class="admin-filter-field">
            <label for="filterRequest" class="admin-filter-label"><?= e(__('admin_assign_filter_request_label')) ?></label>
            <select id="filterRequest" name="request_id" class="admin-select-control">
              <option value=""><?= e(__('admin_assign_filter_request_all')) ?></option>
              <?php foreach ($requests as $reqItem): ?>
                <option value="<?= (int)$reqItem['id'] ?>" <?= $filters['request_id'] === (string)$reqItem['id'] ? 'selected' : '' ?>>
                  <?= e($reqItem['request_number']) ?> - <?= e($reqItem['beneficiary_name']) ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>

          <!-- Performer Filter -->
          <div class="admin-filter-field">
            <label for="filterPerformer" class="admin-filter-label"><?= e(__('admin_assign_filter_performer_label')) ?></label>
            <select id="filterPerformer" name="performer" class="admin-select-control">
              <option value=""><?= e(__('admin_assign_filter_performer_all')) ?></option>
              <?php foreach ($performers as $perf): ?>
                <option value="<?= (int)$perf['id'] ?>" <?= $filters['performer'] === (string)$perf['id'] ? 'selected' : '' ?>>
                  <?= e($perf['full_name']) ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>

          <!-- Assignment Status Filter -->
          <div class="admin-filter-field">
            <label for="filterStatus" class="admin-filter-label"><?= e(__('admin_assign_filter_status_label')) ?></label>
            <select id="filterStatus" name="status" class="admin-select-control">
              <option value=""><?= e(__('admin_assign_filter_status_all')) ?></option>
              <option value="assigned" <?= $filters['status'] === 'assigned' ? 'selected' : '' ?>><?= e(assignment_status_name('assigned')) ?></option>
              <option value="accepted" <?= $filters['status'] === 'accepted' ? 'selected' : '' ?>><?= e(assignment_status_name('accepted')) ?></option>
              <option value="in_progress" <?= $filters['status'] === 'in_progress' ? 'selected' : '' ?>><?= e(assignment_status_name('in_progress')) ?></option>
              <option value="completed" <?= $filters['status'] === 'completed' ? 'selected' : '' ?>><?= e(assignment_status_name('completed')) ?></option>
              <option value="declined" <?= $filters['status'] === 'declined' ? 'selected' : '' ?>><?= e(assignment_status_name('declined')) ?></option>
              <option value="reassigned" <?= $filters['status'] === 'reassigned' ? 'selected' : '' ?>><?= e(assignment_status_name('reassigned')) ?></option>
              <option value="cancelled" <?= $filters['status'] === 'cancelled' ? 'selected' : '' ?>><?= e(assignment_status_name('cancelled')) ?></option>
            </select>
          </div>

          <!-- Date Filter -->
          <div class="admin-filter-field">
            <label for="filterDate" class="admin-filter-label"><?= e(__('admin_assign_filter_date_label')) ?></label>
            <select id="filterDate" name="date" class="admin-select-control">
              <option value=""><?= e(__('admin_assign_filter_date_all')) ?></option>
              <option value="today" <?= $filters['date'] === 'today' ? 'selected' : '' ?>><?= e(__('admin_assign_filter_date_today')) ?></option>
              <option value="last_7_days" <?= $filters['date'] === 'last_7_days' ? 'selected' : '' ?>><?= e(__('admin_assign_filter_date_last_7_days')) ?></option>
              <option value="last_30_days" <?= $filters['date'] === 'last_30_days' ? 'selected' : '' ?>><?= e(__('admin_assign_filter_date_last_30_days')) ?></option>
            </select>
          </div>

          <!-- Sort Filter -->
          <div class="admin-filter-field">
            <label for="filterSort" class="admin-filter-label"><?= e(__('admin_assign_filter_sort_label')) ?></label>
            <select id="filterSort" name="sort" class="admin-select-control">
              <option value="newest" <?= $filters['sort'] === 'newest' ? 'selected' : '' ?>><?= e(__('admin_assign_sort_newest')) ?></option>
              <option value="oldest" <?= $filters['sort'] === 'oldest' ? 'selected' : '' ?>><?= e(__('admin_assign_sort_oldest')) ?></option>
              <option value="request_number_asc" <?= $filters['sort'] === 'request_number_asc' ? 'selected' : '' ?>><?= e(__('admin_assign_sort_request_asc')) ?></option>
              <option value="request_number_desc" <?= $filters['sort'] === 'request_number_desc' ? 'selected' : '' ?>><?= e(__('admin_assign_sort_request_desc')) ?></option>
              <option value="performer_name_asc" <?= $filters['sort'] === 'performer_name_asc' ? 'selected' : '' ?>><?= e(__('admin_assign_sort_performer_asc')) ?></option>
            </select>
          </div>

          <!-- Actions -->
          <div class="admin-filter-actions">
            <button type="submit" class="btn btn-gold btn-md">
              <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <circle cx="11" cy="11" r="8"></circle>
                <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
              </svg>
              <span><?= e(__('admin_assign_filter_submit_btn')) ?></span>
            </button>
            <a href="<?= url('admin/assignments/index.php') ?>" class="btn btn-outline btn-md">
              <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <polyline points="23 4 23 10 17 10"></polyline>
                <path d="M20.49 15a9 9 0 1 1-2.12-9.36L23 10"></path>
              </svg>
              <span><?= e(__('admin_assign_filter_reset_btn')) ?></span>
            </a>
          </div>
        </form>
      </section>

      <!-- 4. Main Section Header -->
      <div class="admin-table-section-title" style="margin-top:1.5rem; margin-bottom:0.75rem; display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:0.75rem;">
        <h3 style="font-size:1.15rem; font-weight:700; color:var(--admin-text-main); display:flex; align-items:center; gap:0.5rem; margin:0;">
          <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <path d="M10 13a5 5 0 0 0 7.54.54l3-3a5 5 0 0 0-7.07-7.07l-1.72 1.71"></path>
            <path d="M14 11a5 5 0 0 0-7.54-.54l-3 3a5 5 0 0 0 7.07 7.07l1.71-1.71"></path>
          </svg>
          <span><?= e(__('admin_assign_table_title')) ?> (<?= number_format($total) ?>)</span>
        </h3>
        <a href="<?= url('admin/assignments/create.php') ?>" class="btn btn-gold btn-sm" style="display:inline-flex; align-items:center; gap:0.35rem;">
          <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <line x1="12" y1="5" x2="12" y2="19"></line>
            <line x1="5" y1="12" x2="19" y2="12"></line>
          </svg>
          <span><?= e(__('admin_assign_create_new_btn')) ?></span>
        </a>
      </div>

      <!-- 5. Data Display: Desktop Table + Mobile Cards -->
      <?php if (empty($items)): ?>
        <section class="admin-table-card">
          <div class="admin-empty-state">
            <div class="admin-empty-icon" aria-hidden="true">
              <svg width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round">
                <path d="M10 13a5 5 0 0 0 7.54.54l3-3a5 5 0 0 0-7.07-7.07l-1.72 1.71"></path>
                <path d="M14 11a5 5 0 0 0-7.54-.54l-3 3a5 5 0 0 0 7.07 7.07l1.71-1.71"></path>
              </svg>
            </div>
            <?php if (!empty($filters['q']) || !empty($filters['request_id']) || !empty($filters['performer']) || !empty($filters['status']) || !empty($filters['date'])): ?>
              <h3 class="admin-empty-title"><?= e(__('admin_assign_empty_filter_title')) ?></h3>
              <p class="admin-empty-desc"><?= e(__('admin_assign_empty_filter_sub')) ?></p>
              <a href="<?= url('admin/assignments/index.php') ?>" class="btn btn-outline btn-md" style="margin-top:0.75rem;">
                <?= e(__('admin_assign_filter_reset_btn')) ?>
              </a>
            <?php else: ?>
              <h3 class="admin-empty-title"><?= e(__('admin_assign_empty_title')) ?></h3>
              <p class="admin-empty-desc"><?= e(__('admin_assign_empty_sub')) ?></p>
              <a href="<?= url('admin/assignments/create.php') ?>" class="btn btn-gold btn-md" style="margin-top:0.75rem;">
                <?= e(__('admin_assign_create_new_btn')) ?>
              </a>
            <?php endif; ?>
          </div>
        </section>
      <?php else: ?>

        <!-- Desktop Table View (> 768px) -->
        <section class="admin-table-card admin-desktop-only" aria-label="<?= e(__('admin_assign_table_title')) ?>">
          <div class="admin-table-responsive">
            <table class="admin-data-table admin-assignments-table">
              <thead>
                <tr>
                  <th scope="col" class="col-index"><?= e(__('admin_assign_th_num')) ?></th>
                  <th scope="col" class="col-request-num"><?= e(__('admin_assign_th_request_num')) ?></th>
                  <th scope="col" class="col-beneficiary"><?= e(__('admin_assign_th_beneficiary')) ?></th>
                  <th scope="col" class="col-performer"><?= e(__('admin_assign_th_performer')) ?></th>
                  <th scope="col" class="col-status"><?= e(__('admin_assign_th_status')) ?></th>
                  <th scope="col" class="col-assigned-at"><?= e(__('admin_assign_th_assigned_at')) ?></th>
                  <th scope="col" class="col-responded-at"><?= e(__('admin_assign_th_responded_at')) ?></th>
                  <th scope="col" class="col-completed-at"><?= e(__('admin_assign_th_completed_at')) ?></th>
                  <th scope="col" class="col-actions"><?= e(__('admin_assign_th_actions')) ?></th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($items as $idx => $ra): ?>
                  <?php
                    $rowNum = ($page - 1) * $perPage + $idx + 1;
                    $statusName = assignment_status_name($ra['assignment_status']);
                    $statusClass = 'status-pill-' . $ra['assignment_status'];
                    $initialLetter = mb_substr($ra['beneficiary_name'] ?? '—', 0, 1);
                    $beneficiarySub = beneficiary_condition_name($ra['beneficiary_condition'] ?? '');
                  ?>
                  <tr>
                    <!-- 1. Row Index -->
                    <td class="col-index">
                      <?= $rowNum ?>
                    </td>

                    <!-- 2. Request Number (Green Monospace Pill Badge) -->
                    <td class="col-request-num">
                      <a href="<?= url('admin/requests/show.php?id=' . (int)$ra['request_id']) ?>" class="badge-request-num" dir="ltr" title="<?= e(__('admin_assign_back_to_request')) ?>">
                        <?= e($ra['request_number']) ?>
                      </a>
                    </td>

                    <!-- 3. Beneficiary (Avatar Circle + Name + Status) -->
                    <td class="col-beneficiary">
                      <div class="admin-user-cell">
                        <div class="admin-user-avatar" aria-hidden="true"><?= e($initialLetter) ?></div>
                        <div class="admin-user-info">
                          <span class="admin-user-name"><?= e($ra['beneficiary_name']) ?></span>
                          <?php if (!empty($beneficiarySub)): ?>
                            <span class="admin-user-sub"><?= e($beneficiarySub) ?></span>
                          <?php endif; ?>
                        </div>
                      </div>
                    </td>

                    <!-- 4. Assigned Performer (Name + Approved Badge) -->
                    <td class="col-performer">
                      <div class="admin-user-info">
                        <span class="admin-user-name"><?= e($ra['performer_name']) ?></span>
                        <span class="badge-performer-approved">
                          <span class="badge-dot" aria-hidden="true"></span>
                          <span><?= e(__('admin_assign_approved_badge')) ?></span>
                        </span>
                      </div>
                    </td>

                    <!-- 5. Assignment Status Pill -->
                    <td class="col-status">
                      <span class="badge <?= e($statusClass) ?>">
                        <span class="admin-status-dot" aria-hidden="true"></span>
                        <?= e($statusName) ?>
                      </span>
                    </td>

                    <!-- 6. Assigned Date -->
                    <td class="col-assigned-at">
                      <span class="admin-date-text" dir="ltr">
                        <?= e(format_datetime($ra['assigned_at'])) ?>
                      </span>
                    </td>

                    <!-- 7. Responded Date -->
                    <td class="col-responded-at">
                      <?php if (!empty($ra['responded_at'])): ?>
                        <span class="admin-date-text" dir="ltr"><?= e(format_datetime($ra['responded_at'], 'Y-m-d H:i', '—')) ?></span>
                      <?php else: ?>
                        <span class="admin-text-subtle">—</span>
                      <?php endif; ?>
                    </td>

                    <!-- 8. Completed Date -->
                    <td class="col-completed-at">
                      <?php if (!empty($ra['completed_at'])): ?>
                        <span class="admin-date-text" dir="ltr"><?= e(format_datetime($ra['completed_at'])) ?></span>
                      <?php else: ?>
                        <span class="admin-incomplete-badge"><?= e(__('admin_assign_not_completed')) ?></span>
                      <?php endif; ?>
                    </td>

                    <!-- 9. Actions -->
                    <td class="col-actions">
                      <a href="<?= url('admin/assignments/show.php?id=' . (int)$ra['id']) ?>" class="admin-action-btn" title="<?= e(__('admin_assign_action_view')) ?>" aria-label="<?= e(__('admin_assign_action_view')) ?>">
                        <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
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
        </section>

        <!-- Mobile Cards View (<= 768px) -->
        <section class="admin-mobile-only" aria-label="<?= e(__('admin_assign_table_title')) ?>">
          <?php foreach ($items as $idx => $ra): ?>
            <?php
              $statusName = assignment_status_name($ra['assignment_status']);
              $statusClass = 'status-pill-' . $ra['assignment_status'];
              $initialLetter = mb_substr($ra['beneficiary_name'] ?? '—', 0, 1);
              $beneficiarySub = beneficiary_condition_name($ra['beneficiary_condition'] ?? '');
            ?>
            <article class="admin-mobile-assign-card">
              <div class="admin-mobile-card-top">
                <a href="<?= url('admin/requests/show.php?id=' . (int)$ra['request_id']) ?>" class="badge-request-num">
                  <?= e($ra['request_number']) ?>
                </a>
                <span class="badge <?= e($statusClass) ?>">
                  <span class="admin-status-dot" aria-hidden="true"></span>
                  <?= e($statusName) ?>
                </span>
              </div>

              <div class="admin-user-cell" style="margin:0.25rem 0;">
                <div class="admin-user-avatar" aria-hidden="true"><?= e($initialLetter) ?></div>
                <div class="admin-user-info">
                  <span class="admin-user-name"><?= e($ra['beneficiary_name']) ?> (<?= e($beneficiarySub) ?>)</span>
                  <span class="admin-user-sub"><?= e($ra['requester_name']) ?></span>
                </div>
              </div>

              <div style="font-size:0.88rem; color:var(--admin-text-main); display:flex; justify-content:space-between; align-items:center; background:var(--admin-surface-subtle); padding:0.6rem 0.85rem; border-radius:8px;">
                <span><strong><?= e(__('admin_assign_th_performer')) ?>:</strong> <?= e($ra['performer_name']) ?></span>
                <span class="badge-performer-approved" style="margin:0;">
                  <span class="badge-dot" aria-hidden="true"></span>
                  <span><?= e(__('admin_assign_approved_badge')) ?></span>
                </span>
              </div>

              <div style="font-size:0.82rem; color:var(--admin-text-subtle); display:flex; flex-direction:column; gap:0.25rem;">
                <div><?= e(__('admin_assign_th_assigned_at')) ?>: <?= e(format_datetime($ra['assigned_at'])) ?></div>
                <?php if (!empty($ra['responded_at'])): ?>
                  <div><?= e(__('admin_assign_th_responded_at')) ?>: <?= e(format_datetime($ra['responded_at'], 'Y-m-d H:i', '—')) ?></div>
                <?php endif; ?>
                <div>
                  <?= e(__('admin_assign_th_completed_at')) ?>: 
                  <?= !empty($ra['completed_at']) ? e(format_datetime($ra['completed_at'])) : ('- ' . e(__('admin_assign_not_completed'))) ?>
                </div>
              </div>

              <div class="admin-mobile-card-bottom">
                <a href="<?= url('admin/assignments/show.php?id=' . (int)$ra['id']) ?>" class="btn btn-outline btn-sm" style="width:100%; justify-content:center;">
                  <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path>
                    <circle cx="12" cy="12" r="3"></circle>
                  </svg>
                  <span><?= e(__('admin_assign_action_view')) ?></span>
                </a>
              </div>
            </article>
          <?php endforeach; ?>
        </section>

        <!-- 6. Pagination Footer -->
        <?php if ($total > 0): ?>
          <?php
            $from = ($page - 1) * $perPage + 1;
            $to   = min($total, $page * $perPage);
            $paginationInfo = strtr(__('admin_assign_pagination_info', 'عرض :from إلى :to من :total إسناد'), [
                ':from'  => (string)$from,
                ':to'    => (string)$to,
                ':total' => (string)$total,
            ]);
          ?>
          <div class="admin-pagination-wrapper">
            <div class="admin-pagination-info">
              <?= e($paginationInfo) ?>
            </div>

            <?php if ($totalPages > 1): ?>
              <nav class="admin-pagination-nav" aria-label="Pagination">
                <!-- Previous Button -->
                <?php if ($page > 1): ?>
                  <a href="<?= build_assign_filter_url(['page' => $page - 1]) ?>" class="admin-page-btn" aria-label="Previous">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                      <polyline points="<?= $dir === 'rtl' ? '9 18 15 12 9 6' : '15 18 9 12 15 6' ?>"></polyline>
                    </svg>
                  </a>
                <?php else: ?>
                  <span class="admin-page-btn disabled" aria-disabled="true">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                      <polyline points="<?= $dir === 'rtl' ? '9 18 15 12 9 6' : '15 18 9 12 15 6' ?>"></polyline>
                    </svg>
                  </span>
                <?php endif; ?>

                <!-- Page Number Links -->
                <?php
                  $startP = max(1, $page - 2);
                  $endP   = min($totalPages, $page + 2);
                ?>
                <?php for ($p = $startP; $p <= $endP; $p++): ?>
                  <?php if ($p === $page): ?>
                    <span class="admin-page-btn active" aria-current="page"><?= $p ?></span>
                  <?php else: ?>
                    <a href="<?= build_assign_filter_url(['page' => $p]) ?>" class="admin-page-btn"><?= $p ?></a>
                  <?php endif; ?>
                <?php endfor; ?>

                <!-- Next Button -->
                <?php if ($page < $totalPages): ?>
                  <a href="<?= build_assign_filter_url(['page' => $page + 1]) ?>" class="admin-page-btn" aria-label="Next">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                      <polyline points="<?= $dir === 'rtl' ? '15 18 9 12 15 6' : '9 18 15 12 9 6' ?>"></polyline>
                    </svg>
                  </a>
                <?php else: ?>
                  <span class="admin-page-btn disabled" aria-disabled="true">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                      <polyline points="<?= $dir === 'rtl' ? '15 18 9 12 15 6' : '9 18 15 12 9 6' ?>"></polyline>
                    </svg>
                  </span>
                <?php endif; ?>
              </nav>
            <?php endif; ?>
          </div>
        <?php endif; ?>

      <?php endif; ?>

    </main>
  </div>
</div>

<script src="<?= asset_url('js/admin.js') ?>"></script>
</body>
</html>
