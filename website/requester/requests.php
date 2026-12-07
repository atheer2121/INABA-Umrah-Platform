<?php
/**
 * INABA (إنابة) — Requester My Requests History Page
 * Strictly scoped to authenticated requester records (Auth::id()).
 * Implements server-side pagination (20/page), full 10-status canonical filters,
 * quick filter groups (active, needs_attention, closed), search, sorting,
 * contextual stage explanations, next stage previews, and accessible desktop/mobile views.
 */

require_once __DIR__ . '/../bootstrap.php';

// Enforce requester authorization
RequireRole::handle('requester');

$requesterId = Auth::id();
$requesterService = new RequesterService();

// Fetch canonical dashboard statistics for summary metrics (real database counts only)
$dashboardData = $requesterService->getDashboardData($requesterId);
$counts = $dashboardData['counts'] ?? [
    'total'        => 0,
    'active'       => 0,
    'completed'    => 0,
    'needs_update' => 0,
];

// Query parameters validation & sanitization
$statusFilter = isset($_GET['status']) && $_GET['status'] !== '' ? trim($_GET['status']) : null;
$allowedStatuses = [
    'active',
    'needs_attention',
    'closed',
    'new',
    'under_review',
    'approved',
    'performer_assigned',
    'in_progress',
    'documentation_review',
    'completed',
    'needs_update',
    'rejected',
    'cancelled',
];
if ($statusFilter !== null && !in_array($statusFilter, $allowedStatuses, true)) {
    $statusFilter = null;
}

$searchQuery = isset($_GET['q']) ? trim($_GET['q']) : '';
$sortOrder = (isset($_GET['sort']) && $_GET['sort'] === 'oldest') ? 'oldest' : 'newest';
$page = max(1, (int)($_GET['page'] ?? 1));
$perPage = 20;

// Fetch paginated requester-owned requests (strictly scoped to Auth::id())
$paginatedData = $requesterService->getMyRequestsPaginated(
    $requesterId,
    [
        'status' => $statusFilter,
        'q'      => $searchQuery,
        'sort'   => $sortOrder,
    ],
    $page,
    $perPage
);

$requests = $paginatedData['items'];
$pagination = $paginatedData['pagination'];
$totalRecords = $pagination['total_records'];

// Helper to build safe pagination & filter URLs
function req_build_query_url(int $targetPage, ?string $status, string $q, string $sort): string {
    $params = [];
    if (!empty($status)) {
        $params['status'] = $status;
    }
    if (!empty($q)) {
        $params['q'] = $q;
    }
    if ($sort === 'oldest') {
        $params['sort'] = 'oldest';
    }
    if ($targetPage > 1) {
        $params['page'] = $targetPage;
    }
    return url('requester/requests.php' . (!empty($params) ? '?' . http_build_query($params) : ''));
}

// Page metadata & localization
$pageTitle = __('req_list_title');
$dir = current_direction();
$lang = current_locale();
?>
<!DOCTYPE html>
<html lang="<?= e($lang) ?>" dir="<?= e($dir) ?>" data-theme="light">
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
  <link rel="stylesheet" href="<?= asset_url('css/requester.css') ?>">
</head>
<body>

<div class="req-app-layout">
  <!-- Reusable Sidebar Component -->
  <?php require __DIR__ . '/includes/sidebar.php'; ?>

  <!-- Main Viewport -->
  <div class="req-main-viewport">
    <!-- Reusable Topbar Component -->
    <?php require __DIR__ . '/includes/topbar.php'; ?>

    <!-- Content Canvas -->
    <main class="req-content-canvas req-requests-page" id="mainContent">

      <!-- 1. Architectural Page Banner -->
      <header class="req-requests-banner" aria-label="<?= e(__('req_list_heading')) ?>">
        <div class="req-requests-banner-content">
          <div class="req-requests-banner-icon" aria-hidden="true">
            <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
              <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
              <polyline points="14 2 14 8 20 8"></polyline>
              <line x1="16" y1="13" x2="8" y2="13"></line>
              <line x1="16" y1="17" x2="8" y2="17"></line>
              <polyline points="10 9 9 9 8 9"></polyline>
            </svg>
          </div>
          <div class="req-requests-banner-text">
            <h1 class="req-requests-banner-title"><?= e(__('req_list_heading')) ?></h1>
            <p class="req-requests-banner-subtitle"><?= e(__('req_list_subtitle')) ?></p>
          </div>
        </div>
        <div class="req-requests-banner-visual" aria-hidden="true">
          <img src="<?= asset_url('images/kaaba-mecca.svg') ?>" alt="" class="req-requests-banner-img" loading="eager" />
        </div>
      </header>      <!-- 2. Real Database Summary Metrics (Canonical Dashboard Contract) -->
      <section class="req-metrics-grid req-requests-metrics" aria-label="إحصائيات الطلبات">
        <!-- Metric 1: Total Requests -->
        <div class="req-metric-card metric-total">
          <div class="req-metric-icon-wrap" aria-hidden="true">
            <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
              <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
              <polyline points="14 2 14 8 20 8"></polyline>
              <line x1="16" y1="13" x2="8" y2="13"></line>
              <line x1="16" y1="17" x2="8" y2="17"></line>
              <polyline points="10 9 9 9 8 9"></polyline>
            </svg>
          </div>
          <div class="req-metric-label"><?= e(__('req_stat_total')) ?></div>
          <div class="req-metric-value-row">
            <span class="req-metric-value"><?= (int)($counts['total'] ?? 0) ?></span>
            <span class="req-metric-unit"><?= (int)($counts['total'] ?? 0) === 1 ? e(__('req_count_unit')) : e(__('req_counts_unit')) ?></span>
          </div>
          <div class="req-metric-subtext"><?= e(__('req_stat_sub_total')) ?></div>
        </div>

        <!-- Metric 2: Completed Requests -->
        <div class="req-metric-card metric-completed">
          <div class="req-metric-icon-wrap" aria-hidden="true">
            <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
              <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path>
              <polyline points="22 4 12 14.01 9 11.01"></polyline>
            </svg>
          </div>
          <div class="req-metric-label"><?= e(__('req_stat_completed')) ?></div>
          <div class="req-metric-value-row">
            <span class="req-metric-value"><?= (int)($counts['completed'] ?? 0) ?></span>
            <span class="req-metric-unit"><?= (int)($counts['completed'] ?? 0) === 1 ? e(__('req_count_unit')) : e(__('req_counts_unit')) ?></span>
          </div>
          <div class="req-metric-subtext"><?= e(__('req_stat_sub_completed')) ?></div>
        </div>

        <!-- Metric 3: Active Requests -->
        <div class="req-metric-card metric-active">
          <div class="req-metric-icon-wrap" aria-hidden="true">
            <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
              <polyline points="23 4 23 10 17 10"></polyline>
              <polyline points="1 20 1 14 7 14"></polyline>
              <path d="M3.51 9a9 9 0 0 1 14.85-3.36L23 10M1 14l4.64 4.36A9 9 0 0 0 20.49 15"></path>
            </svg>
          </div>
          <div class="req-metric-label"><?= e(__('req_stat_active')) ?></div>
          <div class="req-metric-value-row">
            <span class="req-metric-value"><?= (int)($counts['active'] ?? 0) ?></span>
            <span class="req-metric-unit"><?= (int)($counts['active'] ?? 0) === 1 ? e(__('req_count_unit')) : e(__('req_counts_unit')) ?></span>
          </div>
          <div class="req-metric-subtext"><?= e(__('req_stat_sub_active')) ?></div>
        </div>

        <!-- Metric 4: Needs Update Requests -->
        <div class="req-metric-card metric-needs-update">
          <div class="req-metric-icon-wrap" aria-hidden="true">
            <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
              <circle cx="12" cy="12" r="10"></circle>
              <polyline points="12 6 12 12 16 14"></polyline>
            </svg>
          </div>
          <div class="req-metric-label"><?= e(__('req_stat_needs_update')) ?></div>
          <div class="req-metric-value-row">
            <span class="req-metric-value"><?= (int)($counts['needs_update'] ?? 0) ?></span>
            <span class="req-metric-unit"><?= (int)($counts['needs_update'] ?? 0) === 1 ? e(__('req_count_unit')) : e(__('req_counts_unit')) ?></span>
          </div>
          <div class="req-metric-subtext"><?= e(__('req_stat_sub_needs_update')) ?></div>
        </div>
      </section>

      <!-- 3. Quick Filter Groups (Active / Needs Attention / Closed / All) -->
      <nav class="req-quick-filters" aria-label="تصفية سريعة">
        <?php
          $isAllActive = empty($statusFilter);
          $isActiveGroup = $statusFilter === 'active';
          $isAttentionGroup = $statusFilter === 'needs_attention' || $statusFilter === 'needs_update';
          $isClosedGroup = $statusFilter === 'closed' || in_array($statusFilter, ['completed', 'rejected', 'cancelled'], true);
        ?>
        <a href="<?= e(req_build_query_url(1, null, $searchQuery, $sortOrder)) ?>"
           class="req-filter-pill <?= $isAllActive ? 'active' : '' ?>">
          <span><?= e(__('req_filter_group_all')) ?></span>
          <span class="req-filter-pill-badge"><?= (int)($counts['total'] ?? 0) ?></span>
        </a>
        <a href="<?= e(req_build_query_url(1, 'active', $searchQuery, $sortOrder)) ?>"
           class="req-filter-pill <?= $isActiveGroup ? 'active' : '' ?>">
          <span><?= e(__('req_filter_group_active')) ?></span>
          <span class="req-filter-pill-badge"><?= (int)($counts['active'] ?? 0) ?></span>
        </a>
        <a href="<?= e(req_build_query_url(1, 'needs_attention', $searchQuery, $sortOrder)) ?>"
           class="req-filter-pill <?= $isAttentionGroup ? 'active' : '' ?>">
          <span><?= e(__('req_filter_group_needs_attention')) ?></span>
          <span class="req-filter-pill-badge"><?= (int)($counts['needs_update'] ?? 0) ?></span>
        </a>
        <a href="<?= e(req_build_query_url(1, 'closed', $searchQuery, $sortOrder)) ?>"
           class="req-filter-pill <?= $isClosedGroup ? 'active' : '' ?>">
          <span><?= e(__('req_filter_group_closed')) ?></span>
          <span class="req-filter-pill-badge"><?= (int)($counts['completed'] ?? 0) ?></span>
        </a>
      </nav>

      <!-- 4. Search & Filter Controls Surface -->
      <section class="req-filter-bar-card" aria-label="البحث والتصفية">
        <form method="GET" action="<?= url('requester/requests.php') ?>" class="req-filter-grid">
          <!-- Control A: Large Search Input -->
          <div class="req-filter-group req-filter-group-search">
            <label for="reqSearchInput" class="req-filter-label"><?= e(__('req_filter_search_title')) ?></label>
            <div class="req-search-input-wrap">
              <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="req-search-icon" aria-hidden="true">
                <circle cx="11" cy="11" r="8"></circle>
                <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
              </svg>
              <input type="text"
                     name="q"
                     id="reqSearchInput"
                     class="req-filter-input"
                     placeholder="<?= e(__('req_filter_search_placeholder')) ?>"
                     value="<?= e($searchQuery) ?>"
                     autocomplete="off"
                     aria-label="<?= e(__('req_filter_search_title')) ?>">
              <?php if (!empty($searchQuery)): ?>
                <button type="button" id="reqSearchClearBtn" class="req-search-clear-btn" aria-label="مسح البحث">&times;</button>
              <?php endif; ?>
            </div>
          </div>

          <!-- Control B: Status Dropdown Filter (All 10 Canonical + Quick Groups) -->
          <div class="req-filter-group req-filter-group-status">
            <label for="reqStatusSelect" class="req-filter-label"><?= e(__('req_filter_status_title')) ?></label>
            <div class="req-select-wrap">
              <select name="status" id="reqStatusSelect" class="req-filter-select" aria-label="<?= e(__('req_filter_status_title')) ?>">
                <option value=""><?= e(__('req_filter_status_all')) ?></option>
                <optgroup label="المجموعات">
                  <option value="active" <?= $statusFilter === 'active' ? 'selected' : '' ?>><?= e(__('req_filter_group_active')) ?></option>
                  <option value="needs_attention" <?= $statusFilter === 'needs_attention' ? 'selected' : '' ?>><?= e(__('req_filter_group_needs_attention')) ?></option>
                  <option value="closed" <?= $statusFilter === 'closed' ? 'selected' : '' ?>><?= e(__('req_filter_group_closed')) ?></option>
                </optgroup>
                <optgroup label="الحالات التفصيلية">
                  <option value="new" <?= $statusFilter === 'new' ? 'selected' : '' ?>><?= e(request_status_name('new')) ?></option>
                  <option value="under_review" <?= $statusFilter === 'under_review' ? 'selected' : '' ?>><?= e(request_status_name('under_review')) ?></option>
                  <option value="approved" <?= $statusFilter === 'approved' ? 'selected' : '' ?>><?= e(request_status_name('approved')) ?></option>
                  <option value="performer_assigned" <?= $statusFilter === 'performer_assigned' ? 'selected' : '' ?>><?= e(request_status_name('performer_assigned')) ?></option>
                  <option value="in_progress" <?= $statusFilter === 'in_progress' ? 'selected' : '' ?>><?= e(request_status_name('in_progress')) ?></option>
                  <option value="documentation_review" <?= $statusFilter === 'documentation_review' ? 'selected' : '' ?>><?= e(request_status_name('documentation_review')) ?></option>
                  <option value="completed" <?= $statusFilter === 'completed' ? 'selected' : '' ?>><?= e(request_status_name('completed')) ?></option>
                  <option value="needs_update" <?= $statusFilter === 'needs_update' ? 'selected' : '' ?>><?= e(request_status_name('needs_update')) ?></option>
                  <option value="rejected" <?= $statusFilter === 'rejected' ? 'selected' : '' ?>><?= e(request_status_name('rejected')) ?></option>
                  <option value="cancelled" <?= $statusFilter === 'cancelled' ? 'selected' : '' ?>><?= e(request_status_name('cancelled')) ?></option>
                </optgroup>
              </select>
              <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="req-select-chevron" aria-hidden="true">
                <polyline points="6 9 12 15 18 9"></polyline>
              </svg>
            </div>
          </div>

          <!-- Control C: Sort Dropdown -->
          <div class="req-filter-group req-filter-group-sort">
            <label for="reqSortSelect" class="req-filter-label"><?= e(__('req_filter_sort_title')) ?></label>
            <div class="req-select-wrap">
              <select name="sort" id="reqSortSelect" class="req-filter-select" aria-label="<?= e(__('req_filter_sort_title')) ?>">
                <option value="newest" <?= $sortOrder === 'newest' ? 'selected' : '' ?>><?= e(__('req_filter_sort_newest')) ?></option>
                <option value="oldest" <?= $sortOrder === 'oldest' ? 'selected' : '' ?>><?= e(__('req_filter_sort_oldest')) ?></option>
              </select>
              <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="req-select-chevron" aria-hidden="true">
                <polyline points="6 9 12 15 18 9"></polyline>
              </svg>
            </div>
          </div>
        </form>
      </section>

      <!-- 5. Request List Section -->
      <div class="req-card req-requests-table-card">
        <!-- Card Header with Real Count Indicator -->
        <div class="req-card-header" style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:0.75rem;">
          <div class="req-card-title-wrap">
            <span class="req-card-icon" aria-hidden="true">
              <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
                <polyline points="14 2 14 8 20 8"></polyline>
                <line x1="16" y1="13" x2="8" y2="13"></line>
                <line x1="16" y1="17" x2="8" y2="17"></line>
              </svg>
            </span>
            <h2 class="req-card-title"><?= e(__('req_list_card_title')) ?></h2>
          </div>
          <div style="display:flex; align-items:center; gap:0.85rem; flex-wrap:wrap;">
            <a href="<?= url('requester/help.php#statuses') ?>" style="display:inline-flex; align-items:center; gap:0.35rem; font-size:0.84rem; color:var(--primary, #0E4D34); text-decoration:none; font-weight:600;">
              <span aria-hidden="true">💡</span>
              <span><?= e(__('req_help_status_guide_link')) ?></span>
            </a>
            <span id="reqCountBadge" class="req-count-badge" data-total="<?= (int)$totalRecords ?>">
              <?= (int)$totalRecords ?> <?= (int)$totalRecords === 1 ? e(__('req_count_unit')) : e(__('req_counts_unit')) ?>
            </span>
          </div>
        </div>

        <?php if ($totalRecords === 0): ?>
          <?php if (empty($statusFilter) && empty($searchQuery)): ?>
            <!-- A: Database Empty State (No requests registered yet) -->
            <div class="req-empty-state">
              <div class="req-empty-icon" aria-hidden="true">
                <svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                  <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
                  <polyline points="14 2 14 8 20 8"></polyline>
                  <line x1="12" y1="18" x2="12" y2="12"></line>
                  <line x1="9" y1="15" x2="15" y2="15"></line>
                </svg>
              </div>
              <h3 class="req-empty-title"><?= e(__('req_empty_title')) ?></h3>
              <p class="req-empty-desc"><?= e(__('req_empty_desc')) ?></p>
              <a href="<?= url('requester/new-request.php') ?>" class="btn btn-gold btn-md req-empty-cta">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                  <circle cx="12" cy="12" r="10"></circle>
                  <line x1="12" y1="8" x2="12" y2="16"></line>
                  <line x1="8" y1="12" x2="16" y2="12"></line>
                </svg>
                <span><?= e(__('req_btn_create_first')) ?></span>
              </a>
            </div>
          <?php else: ?>
            <!-- B: Zero Results State for Current Search / Filter -->
            <div class="req-empty-state req-no-results-state">
              <div class="req-empty-icon" aria-hidden="true">
                <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                  <circle cx="11" cy="11" r="8"></circle>
                  <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
                </svg>
              </div>
              <h3 class="req-empty-title"><?= e(__('req_no_matching_requests')) ?></h3>
              <p class="req-empty-desc"><?= e(__('req_list_subtitle')) ?></p>
              <a href="<?= url('requester/requests.php') ?>" class="btn btn-outline btn-sm" style="text-decoration:none;">
                <?= e(__('req_reset_filters')) ?>
              </a>
            </div>
          <?php endif; ?>
        <?php else: ?>
          <!-- Desktop Table Container (Hidden on screens <= 768px) -->
          <div class="table-responsive req-desktop-table-wrap">
            <table class="req-table req-requests-table" id="reqDesktopTable">
              <thead>
                <tr>
                  <th class="col-index">#</th>
                  <th><?= e(__('req_col_number')) ?></th>
                  <th><?= e(__('req_col_beneficiary')) ?></th>
                  <th><?= e(__('req_col_status')) ?></th>
                  <th><?= e(__('req_col_stage_status')) ?></th>
                  <th><?= e(__('req_col_date')) ?></th>
                  <th><?= e(__('req_col_updated_at')) ?></th>
                  <th class="col-actions"><?= e(__('req_col_actions')) ?></th>
                </tr>
              </thead>
              <tbody id="reqTableBody">
                <?php $seq = ($page - 1) * $perPage + 1; foreach ($requests as $req): ?>
                  <?php
                    $actUrl = url('requester/request-details.php?id=' . (int)$req['id']);
                    $actLabel = __('req_action_details');
                    if ($req['current_status'] === 'needs_update') {
                        $actUrl = url('requester/request-correction.php?id=' . (int)$req['id']);
                        $actLabel = __('req_action_update');
                    } elseif ($req['current_status'] === 'approved') {
                        $actUrl = url('requester/payment.php?id=' . (int)$req['id']);
                        $actLabel = __('req_action_pay');
                    } elseif ($req['current_status'] === 'completed') {
                        $actUrl = url('requester/certificate.php?request_id=' . (int)$req['id']);
                        $actLabel = __('req_action_certificate');
                    }
                  ?>
                  <tr class="req-table-row" data-id="<?= (int)$req['id'] ?>">
                    <td class="col-index"><?= $seq++ ?></td>
                    <td>
                      <a href="<?= url('requester/request-details.php?id=' . (int)$req['id']) ?>" class="req-table-number-link">
                        <?= e($req['request_number']) ?>
                      </a>
                    </td>
                    <td>
                      <div class="req-beneficiary-cell">
                        <span class="req-beneficiary-name"><?= e($req['beneficiary_name']) ?></span>
                        <?php if (!empty($req['relationship_to_beneficiary'])): ?>
                          <span class="req-beneficiary-sub"><?= e(relationship_name($req['relationship_to_beneficiary'])) ?></span>
                        <?php elseif (!empty($req['beneficiary_condition'])): ?>
                          <span class="req-beneficiary-sub"><?= e(beneficiary_condition_name($req['beneficiary_condition'])) ?></span>
                        <?php endif; ?>
                      </div>
                    </td>
                    <td>
                      <span class="req-status-chip req-status-chip--<?= e($req['current_status']) ?>">
                        <?php if ($req['current_status'] === 'completed'): ?>
                          <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="20 6 9 17 4 12"></polyline></svg>
                        <?php elseif (in_array($req['current_status'], ['in_progress', 'performer_assigned'], true)): ?>
                          <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="23 4 23 10 17 10"></polyline><polyline points="1 20 1 14 7 14"></polyline><path d="M3.51 9a9 9 0 0 1 14.85-3.36L23 10M1 14l4.64 4.36A9 9 0 0 0 20.49 15"></path></svg>
                        <?php elseif (in_array($req['current_status'], ['under_review', 'documentation_review', 'needs_update'], true)): ?>
                          <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"></circle><polyline points="12 6 12 12 16 14"></polyline></svg>
                        <?php elseif (in_array($req['current_status'], ['rejected', 'cancelled'], true)): ?>
                          <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"></circle><line x1="15" y1="9" x2="9" y2="15"></line><line x1="9" y1="9" x2="15" y2="15"></line></svg>
                        <?php else: ?>
                          <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"></circle><line x1="12" y1="8" x2="12" y2="12"></line><line x1="12" y1="16" x2="12.01" y2="16"></line></svg>
                        <?php endif; ?>
                        <span><?= e(request_status_name($req['current_status'])) ?></span>
                      </span>
                    </td>
                    <td>
                      <div class="req-stage-info">
                        <span class="req-stage-expl"><?= e(request_status_explanation($req['current_status'])) ?></span>
                        <span class="req-next-stage-badge">← <?= e(request_next_stage_label($req['current_status'])) ?></span>
                      </div>
                    </td>
                    <td>
                      <span class="req-date-text"><?= e(format_date($req['created_at'], 'Y/m/d')) ?></span>
                    </td>
                    <td>
                      <span class="req-date-text">
                        <?= e(!empty($req['updated_at']) ? format_date($req['updated_at'], 'Y/m/d') : format_date($req['created_at'], 'Y/m/d')) ?>
                      </span>
                    </td>
                    <td class="col-actions">
                      <a href="<?= $actUrl ?>" class="btn-table-action req-details-action" title="<?= e($actLabel) ?>">
                        <span><?= e($actLabel) ?></span>
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" class="req-action-arrow" aria-hidden="true">
                          <polyline points="<?= $dir === 'rtl' ? '15 18 9 12 15 6' : '9 18 15 12 9 6' ?>"></polyline>
                        </svg>
                      </a>
                    </td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>

          <!-- Mobile Request Cards View (Visible on screens <= 768px) -->
          <div class="req-mobile-cards" id="reqMobileCards">
            <?php foreach ($requests as $req): ?>
              <?php
                $actUrl = url('requester/request-details.php?id=' . (int)$req['id']);
                $actLabel = __('req_action_details');
                if ($req['current_status'] === 'needs_update') {
                    $actUrl = url('requester/request-correction.php?id=' . (int)$req['id']);
                    $actLabel = __('req_action_update');
                } elseif ($req['current_status'] === 'approved') {
                    $actUrl = url('requester/payment.php?id=' . (int)$req['id']);
                    $actLabel = __('req_action_pay');
                } elseif ($req['current_status'] === 'completed') {
                    $actUrl = url('requester/certificate.php?request_id=' . (int)$req['id']);
                    $actLabel = __('req_action_certificate');
                }
              ?>
              <div class="req-request-card" data-id="<?= (int)$req['id'] ?>">
                <div class="req-request-card-header">
                  <a href="<?= url('requester/request-details.php?id=' . (int)$req['id']) ?>" class="req-table-number-link">
                    <?= e($req['request_number']) ?>
                  </a>
                  <span class="req-status-chip req-status-chip--<?= e($req['current_status']) ?>">
                    <span><?= e(request_status_name($req['current_status'])) ?></span>
                  </span>
                </div>

                <div class="req-request-card-body">
                  <div class="req-card-field">
                    <span class="req-card-field-label"><?= e(__('req_col_beneficiary')) ?></span>
                    <div class="req-beneficiary-cell">
                      <span class="req-beneficiary-name"><?= e($req['beneficiary_name']) ?></span>
                      <?php if (!empty($req['relationship_to_beneficiary'])): ?>
                        <span class="req-beneficiary-sub"><?= e(relationship_name($req['relationship_to_beneficiary'])) ?></span>
                      <?php elseif (!empty($req['beneficiary_condition'])): ?>
                        <span class="req-beneficiary-sub"><?= e(beneficiary_condition_name($req['beneficiary_condition'])) ?></span>
                      <?php endif; ?>
                    </div>
                  </div>

                  <div class="req-card-field" style="margin-top:0.5rem;">
                    <span class="req-card-field-label"><?= e(__('req_col_stage_status')) ?></span>
                    <div class="req-stage-info">
                      <span class="req-stage-expl"><?= e(request_status_explanation($req['current_status'])) ?></span>
                      <span class="req-next-stage-badge">← <?= e(request_next_stage_label($req['current_status'])) ?></span>
                    </div>
                  </div>

                  <div class="req-card-meta-row" style="margin-top:0.65rem;">
                    <div class="req-card-meta-item">
                      <span class="req-card-field-label"><?= e(__('req_col_date')) ?></span>
                      <span class="req-date-text"><?= e(format_date($req['created_at'], 'Y/m/d')) ?></span>
                    </div>
                    <div class="req-card-meta-item">
                      <span class="req-card-field-label"><?= e(__('req_col_updated_at')) ?></span>
                      <span class="req-date-text">
                        <?= e(!empty($req['updated_at']) ? format_date($req['updated_at'], 'Y/m/d') : format_date($req['created_at'], 'Y/m/d')) ?>
                      </span>
                    </div>
                  </div>
                </div>

                <div class="req-request-card-footer">
                  <a href="<?= $actUrl ?>" class="btn-table-action req-details-action-mobile" title="<?= e($actLabel) ?>">
                    <span><?= e($actLabel) ?></span>
                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" class="req-action-arrow" aria-hidden="true">
                      <polyline points="<?= $dir === 'rtl' ? '15 18 9 12 15 6' : '9 18 15 12 9 6' ?>"></polyline>
                    </svg>
                  </a>
                </div>
              </div>
            <?php endforeach; ?>
          </div>

          <!-- 6. Server-Side Pagination Bar -->
          <?php if ($pagination['total_pages'] > 1): ?>
            <div class="req-pagination-bar" aria-label="تنقل الصفحات">
              <div class="req-pagination-info">
                <?= str_replace(
                    [':from', ':to', ':total'],
                    [$pagination['from'], $pagination['to'], $pagination['total_records']],
                    __('req_pagination_showing')
                ) ?>
              </div>

              <div class="req-pagination-controls">
                <!-- Previous Button -->
                <?php if ($pagination['page'] > 1): ?>
                  <a href="<?= e(req_build_query_url($pagination['page'] - 1, $statusFilter, $searchQuery, $sortOrder)) ?>" class="req-page-btn" aria-label="<?= e(__('req_pagination_prev')) ?>">
                    <?= $dir === 'rtl' ? '→' : '←' ?>
                  </a>
                <?php else: ?>
                  <span class="req-page-btn disabled" aria-disabled="true"><?= $dir === 'rtl' ? '→' : '←' ?></span>
                <?php endif; ?>

                <!-- Page Number Links -->
                <?php for ($p = 1; $p <= $pagination['total_pages']; $p++): ?>
                  <?php if ($p === $pagination['page']): ?>
                    <span class="req-page-btn active" aria-current="page"><?= $p ?></span>
                  <?php elseif ($p <= 3 || $p >= $pagination['total_pages'] - 1 || abs($p - $pagination['page']) <= 1): ?>
                    <a href="<?= e(req_build_query_url($p, $statusFilter, $searchQuery, $sortOrder)) ?>" class="req-page-btn"><?= $p ?></a>
                  <?php elseif ($p === 4 || $p === $pagination['total_pages'] - 2): ?>
                    <span class="req-page-btn disabled">…</span>
                  <?php endif; ?>
                <?php endfor; ?>

                <!-- Next Button -->
                <?php if ($pagination['page'] < $pagination['total_pages']): ?>
                  <a href="<?= e(req_build_query_url($pagination['page'] + 1, $statusFilter, $searchQuery, $sortOrder)) ?>" class="req-page-btn" aria-label="<?= e(__('req_pagination_next')) ?>">
                    <?= $dir === 'rtl' ? '←' : '→' ?>
                  </a>
                <?php else: ?>
                  <span class="req-page-btn disabled" aria-disabled="true"><?= $dir === 'rtl' ? '←' : '→' ?></span>
                <?php endif; ?>
              </div>
            </div>
          <?php endif; ?>

        <?php endif; ?>
      </div>
    </main>
  </div>
</div>

<script src="<?= asset_url('js/requester.js') ?>"></script>
</body>
</html>
