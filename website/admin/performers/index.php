<?php
/**
 * INABA (إنابة) — Admin Performer Applications Management
 * Phase A3: Real Application Review + Document Verification + Approval Workflow
 * Authoritative Visual Reference: Approved Image #1
 */

require_once __DIR__ . '/../../bootstrap.php';

// Enforce Admin or Supervisor access to Performer Review
RequireRole::handle(['admin', 'supervisor']);

$performerService = new AdminPerformerService();

// Extract Sanitized Filter Parameters
$filters = [
    'q'      => trim((string)($_GET['q'] ?? '')),
    'status' => trim((string)($_GET['status'] ?? '')),
    'date'   => trim((string)($_GET['date'] ?? '')),
    'sort'   => trim((string)($_GET['sort'] ?? 'newest')),
];
$currentPageNum = max(1, (int)($_GET['page'] ?? 1));
$perPage = 20;

$overview   = $performerService->getApplicationsOverview($filters, $currentPageNum, $perPage);
$metrics    = $overview['metrics'];
$paged      = $overview['pagination'];
$items      = $paged['items'];
$total      = $paged['total'];
$page       = $paged['page'];
$totalPages = $paged['total_pages'];

$adminName   = Auth::name() ?? __('admin_role_administrator');
$pageTitle   = __('admin_performers_title');
$topbarTitle = __('admin_performers_title');
$locale      = current_locale();
$dir         = current_direction();

// Helper to preserve active query parameters in pagination and resets
function build_perf_filter_url(array $overrides = []): string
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
    return url('admin/performers/index.php') . ($query ? '?' . $query : '');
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
  <!-- Shared Admin Sidebar (Active: طلبات اعتماد المؤدين) -->
  <?php require dirname(__DIR__) . '/includes/sidebar.php'; ?>

  <!-- Main Viewport -->
  <div class="admin-main-viewport">
    <!-- Shared Admin Topbar -->
    <?php require dirname(__DIR__) . '/includes/topbar.php'; ?>

    <!-- Main Content Canvas -->
    <main class="admin-content-canvas" id="mainContent">

      <!-- 1. Summary Metrics Cards (Approved Image #1 Visual Reference: 4 Primary Cards) -->
      <section class="admin-metrics-grid admin-perf-metrics-grid" aria-label="<?= e(__('admin_performers_title')) ?>">
        <!-- Card 1: Total Applications -->
        <div class="admin-metric-card metric-perf-total">
          <div class="admin-metric-header">
            <span class="admin-metric-label"><?= e(__('admin_perf_metric_total')) ?></span>
            <div class="admin-metric-icon-wrap" aria-hidden="true">
              <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <path d="M16 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path>
                <circle cx="8.5" cy="7" r="4"></circle>
                <polyline points="17 11 19 13 23 9"></polyline>
              </svg>
            </div>
          </div>
          <div class="admin-metric-body">
            <div class="admin-metric-value"><?= number_format($metrics['total']) ?></div>
            <div class="admin-metric-note"><?= e(__('admin_perf_metric_total_sub')) ?></div>
          </div>
        </div>

        <!-- Card 2: Approved -->
        <div class="admin-metric-card metric-perf-approved">
          <div class="admin-metric-header">
            <span class="admin-metric-label"><?= e(__('admin_perf_metric_approved')) ?></span>
            <div class="admin-metric-icon-wrap" aria-hidden="true">
              <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path>
                <polyline points="22 4 12 14.01 9 11.01"></polyline>
              </svg>
            </div>
          </div>
          <div class="admin-metric-body">
            <div class="admin-metric-value"><?= number_format($metrics['approved']) ?></div>
            <div class="admin-metric-note"><?= e(__('admin_perf_metric_approved_sub')) ?></div>
          </div>
        </div>

        <!-- Card 3: Pending Review -->
        <div class="admin-metric-card metric-perf-pending">
          <div class="admin-metric-header">
            <span class="admin-metric-label"><?= e(__('admin_perf_metric_pending')) ?></span>
            <div class="admin-metric-icon-wrap" aria-hidden="true">
              <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <circle cx="12" cy="12" r="10"></circle>
                <polyline points="12 6 12 12 16 14"></polyline>
              </svg>
            </div>
          </div>
          <div class="admin-metric-body">
            <div class="admin-metric-value"><?= number_format($metrics['pending_review']) ?></div>
            <div class="admin-metric-note"><?= e(__('admin_perf_metric_pending_sub')) ?></div>
          </div>
        </div>

        <!-- Card 4: Rejected -->
        <div class="admin-metric-card metric-perf-rejected">
          <div class="admin-metric-header">
            <span class="admin-metric-label"><?= e(__('admin_perf_metric_rejected')) ?></span>
            <div class="admin-metric-icon-wrap" aria-hidden="true">
              <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <circle cx="12" cy="12" r="10"></circle>
                <line x1="15" y1="9" x2="9" y2="15"></line>
                <line x1="9" y1="9" x2="15" y2="15"></line>
              </svg>
            </div>
          </div>
          <div class="admin-metric-body">
            <div class="admin-metric-value"><?= number_format($metrics['rejected']) ?></div>
            <div class="admin-metric-note"><?= e(__('admin_perf_metric_rejected_sub')) ?></div>
          </div>
        </div>
      </section>

      <!-- 3. Server-Side Filter Toolbar -->
      <section class="admin-filter-card" aria-label="Filter Controls">
        <form method="GET" action="<?= url('admin/performers/index.php') ?>" class="admin-filter-form">
          <!-- Search Field -->
          <div class="admin-filter-field admin-filter-search">
            <label for="filterQ" class="admin-filter-label"><?= e(__('admin_users_btn_search')) ?></label>
            <div class="admin-search-input-wrap">
              <svg class="admin-search-icon" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <circle cx="11" cy="11" r="8"></circle>
                <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
              </svg>
              <input 
                type="text" 
                id="filterQ" 
                name="q" 
                class="admin-input-control" 
                placeholder="<?= e(__('admin_users_search_placeholder')) ?>" 
                value="<?= e($filters['q']) ?>"
              >
            </div>
          </div>

          <!-- Status Filter Dropdown -->
          <div class="admin-filter-field">
            <label for="filterStatus" class="admin-filter-label"><?= e(__('admin_perf_th_status')) ?></label>
            <select id="filterStatus" name="status" class="admin-select-control">
              <option value=""><?= e(__('admin_perf_filter_all_statuses')) ?></option>
              <option value="pending_review" <?= ($filters['status'] === 'pending_review') ? 'selected' : '' ?>><?= e(performer_application_status_name('pending_review')) ?></option>
              <option value="approved" <?= ($filters['status'] === 'approved') ? 'selected' : '' ?>><?= e(performer_application_status_name('approved')) ?></option>
              <option value="suspended" <?= ($filters['status'] === 'suspended') ? 'selected' : '' ?>><?= e(performer_application_status_name('suspended')) ?></option>
              <option value="rejected" <?= ($filters['status'] === 'rejected') ? 'selected' : '' ?>><?= e(performer_application_status_name('rejected')) ?></option>
            </select>
          </div>

          <!-- Submission Date Filter Dropdown -->
          <div class="admin-filter-field">
            <label for="filterDate" class="admin-filter-label"><?= e(__('admin_perf_th_submitted')) ?></label>
            <select id="filterDate" name="date" class="admin-select-control">
              <option value=""><?= e(__('admin_perf_filter_all_dates')) ?></option>
              <option value="today" <?= ($filters['date'] === 'today') ? 'selected' : '' ?>><?= e(__('admin_perf_date_today')) ?></option>
              <option value="last_7_days" <?= ($filters['date'] === 'last_7_days') ? 'selected' : '' ?>><?= e(__('admin_perf_date_last_7_days')) ?></option>
              <option value="last_30_days" <?= ($filters['date'] === 'last_30_days') ? 'selected' : '' ?>><?= e(__('admin_perf_date_last_30_days')) ?></option>
            </select>
          </div>

          <!-- Sort Dropdown -->
          <div class="admin-filter-field">
            <label for="filterSort" class="admin-filter-label"><?= e(__('admin_th_created_at')) ?></label>
            <select id="filterSort" name="sort" class="admin-select-control">
              <option value="newest" <?= ($filters['sort'] === 'newest') ? 'selected' : '' ?>><?= e(__('admin_perf_sort_newest')) ?></option>
              <option value="oldest" <?= ($filters['sort'] === 'oldest') ? 'selected' : '' ?>><?= e(__('admin_perf_sort_oldest')) ?></option>
              <option value="name_asc" <?= ($filters['sort'] === 'name_asc') ? 'selected' : '' ?>><?= e(__('admin_perf_sort_name_asc')) ?></option>
              <option value="name_desc" <?= ($filters['sort'] === 'name_desc') ? 'selected' : '' ?>><?= e(__('admin_perf_sort_name_desc')) ?></option>
            </select>
          </div>

          <!-- Actions: Search & Reset -->
          <div class="admin-filter-actions">
            <button type="submit" class="btn btn-gold btn-md admin-btn-filter">
              <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <circle cx="11" cy="11" r="8"></circle>
                <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
              </svg>
              <span><?= e(__('admin_users_btn_search')) ?></span>
            </button>
            <a href="<?= url('admin/performers/index.php') ?>" class="btn btn-outline btn-md admin-btn-reset">
              <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <polyline points="1 4 1 10 7 10"></polyline>
                <path d="M3.51 15a9 9 0 1 0 2.13-9.36L1 10"></path>
              </svg>
              <span><?= e(__('admin_users_btn_reset')) ?></span>
            </a>
          </div>
        </form>
      </section>

      <!-- 4. Applications Data Card & Table -->
      <section class="admin-table-card">
        <div class="admin-table-header">
          <div class="admin-table-header-start">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
              <path d="M16 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path>
              <circle cx="8.5" cy="7" r="4"></circle>
              <polyline points="17 11 19 13 23 9"></polyline>
            </svg>
            <h3 class="admin-table-title"><?= e(str_replace(':count', number_format($total), __('admin_perf_table_count'))) ?></h3>
          </div>
        </div>

        <div class="admin-table-body">
          <?php if (!empty($items)): ?>
            <!-- Desktop Table View -->
            <div class="admin-table-responsive">
              <table class="admin-table">
                <thead>
                  <tr>
                    <th scope="col" style="width: 4%;"><?= e(__('admin_perf_th_num')) ?></th>
                    <th scope="col" style="width: 23%;"><?= e(__('admin_perf_th_applicant')) ?></th>
                    <th scope="col" style="width: 22%;"><?= e(__('admin_perf_th_email')) ?></th>
                    <th scope="col" style="width: 13%;"><?= e(__('admin_perf_th_identity')) ?></th>
                    <th scope="col" style="width: 12%;"><?= e(__('admin_perf_th_country')) ?></th>
                    <th scope="col" style="width: 11%;"><?= e(__('admin_perf_th_status')) ?></th>
                    <th scope="col" style="width: 10%;"><?= e(__('admin_perf_th_submitted')) ?></th>
                    <th scope="col" style="width: 5%; text-align: center;"><?= e(__('admin_perf_th_actions')) ?></th>
                  </tr>
                </thead>
                <tbody>
                  <?php 
                  $offset = ($page - 1) * $perPage;
                  foreach ($items as $idx => $app): 
                    $uAvatar = resolve_user_avatar($app['profile_image_path'], $app['full_name']);

                    $statusClass = performer_application_status_badge_class($app['application_status']);
                    $statusLabel = performer_application_status_name($app['application_status']);
                    $countryName = country_name_by_code($app['identity_issuing_country_code']);

                    // Masked identity number (Strict Privacy: e.g. ******1234)
                    $rawIdNum = trim((string)($app['identity_number'] ?? ''));
                    $maskedId = '';
                    if ($rawIdNum !== '') {
                        $idLen = strlen($rawIdNum);
                        if ($idLen <= 4) {
                            $maskedId = '****';
                        } else {
                            $maskedId = str_repeat('*', max(4, $idLen - 4)) . substr($rawIdNum, -4);
                        }
                    }
                  ?>
                    <tr>
                      <td class="admin-td-index"><?= $offset + $idx + 1 ?></td>
                      <td>
                        <div class="admin-user-cell">
                          <div class="admin-user-avatar" aria-hidden="true">
                            <?php if ($uAvatar['has_photo']): ?>
                              <img src="<?= e($uAvatar['photo_url']) ?>" alt="" class="admin-avatar-img">
                            <?php else: ?>
                              <span class="admin-avatar-initials"><?= e($uAvatar['initials']) ?></span>
                            <?php endif; ?>
                          </div>
                          <div class="admin-user-name-meta">
                            <strong class="admin-user-name"><?= e($app['full_name']) ?></strong>
                          </div>
                        </div>
                      </td>
                      <td class="admin-td-email">
                        <span dir="ltr"><?= e($app['email']) ?></span>
                      </td>
                      <td>
                        <span class="admin-masked-pill" dir="ltr"><?= e($maskedId) ?></span>
                      </td>
                      <td>
                        <span class="admin-text-main"><?= e($countryName) ?></span>
                      </td>
                      <td>
                        <span class="badge <?= e($statusClass) ?>">
                          <?= e($statusLabel) ?>
                        </span>
                      </td>
                      <td class="admin-td-date">
                        <?= e(format_datetime($app['created_at'])) ?>
                      </td>
                      <td style="text-align: center;">
                        <a href="<?= url('admin/performers/show.php?id=' . $app['profile_id']) ?>" class="admin-action-btn" title="<?= e(__('admin_perf_action_view')) ?>" aria-label="<?= e(__('admin_perf_action_view')) ?>">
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

            <!-- Mobile Stacked Application Cards View (<= 768px) -->
            <div class="admin-mobile-cards-list">
              <?php foreach ($items as $app): 
                $uAvatar = resolve_user_avatar($app['profile_image_path'], $app['full_name']);

                $statusClass = performer_application_status_badge_class($app['application_status']);
                $statusLabel = performer_application_status_name($app['application_status']);
                $countryName = country_name_by_code($app['identity_issuing_country_code']);

                $rawIdNum = trim((string)($app['identity_number'] ?? ''));
                $maskedId = '';
                if ($rawIdNum !== '') {
                    $idLen = strlen($rawIdNum);
                    if ($idLen <= 4) {
                        $maskedId = '****';
                    } else {
                        $maskedId = str_repeat('*', max(4, $idLen - 4)) . substr($rawIdNum, -4);
                    }
                }
              ?>
                <div class="admin-mobile-item-card">
                  <div class="admin-mobile-card-top">
                    <div class="admin-user-cell">
                      <div class="admin-user-avatar sm" aria-hidden="true">
                        <?php if ($uAvatar['has_photo']): ?>
                          <img src="<?= e($uAvatar['photo_url']) ?>" alt="" class="admin-avatar-img">
                        <?php else: ?>
                          <span class="admin-avatar-initials"><?= e($uAvatar['initials']) ?></span>
                        <?php endif; ?>
                      </div>
                      <strong class="admin-user-name"><?= e($app['full_name']) ?></strong>
                    </div>
                    <span class="badge <?= e($statusClass) ?>"><?= e($statusLabel) ?></span>
                  </div>

                  <div class="admin-mobile-card-row">
                    <span class="admin-mobile-label"><?= e(__('admin_perf_th_email')) ?>:</span>
                    <span class="admin-mobile-value" dir="ltr"><?= e($app['email']) ?></span>
                  </div>

                  <div class="admin-mobile-card-row">
                    <span class="admin-mobile-label"><?= e(__('admin_perf_th_identity')) ?>:</span>
                    <span class="admin-masked-pill" dir="ltr"><?= e($maskedId) ?></span>
                  </div>

                  <div class="admin-mobile-card-row">
                    <span class="admin-mobile-label"><?= e(__('admin_perf_th_country')) ?>:</span>
                    <span class="admin-mobile-value"><?= e($countryName) ?></span>
                  </div>

                  <div class="admin-mobile-card-row">
                    <span class="admin-mobile-label"><?= e(__('admin_perf_th_submitted')) ?>:</span>
                    <span class="admin-mobile-value"><?= e(format_datetime($app['created_at'])) ?></span>
                  </div>

                  <div class="admin-mobile-card-actions">
                    <a href="<?= url('admin/performers/show.php?id=' . $app['profile_id']) ?>" class="btn btn-outline btn-sm" style="width: 100%; justify-content: center;">
                      <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path>
                        <circle cx="12" cy="12" r="3"></circle>
                      </svg>
                      <span><?= e(__('admin_perf_action_view')) ?></span>
                    </a>
                  </div>
                </div>
              <?php endforeach; ?>
            </div>

            <!-- 5. Server-Side Pagination Bar -->
            <?php if ($totalPages > 1): ?>
              <div class="admin-pagination-bar">
                <div class="admin-pagination-info">
                  <?= e(str_replace(
                      [':from', ':to', ':total'],
                      [number_format($offset + 1), number_format(min($offset + $perPage, $total)), number_format($total)],
                      __('admin_perf_pagination_showing')
                  )) ?>
                </div>

                <div class="admin-pagination-controls">
                  <!-- Previous Button -->
                  <?php if ($page > 1): ?>
                    <a href="<?= build_perf_filter_url(['page' => $page - 1]) ?>" class="admin-page-btn" aria-label="<?= e(__('admin_users_prev_page')) ?>">
                      &laquo;
                    </a>
                  <?php else: ?>
                    <span class="admin-page-btn disabled" aria-disabled="true">&laquo;</span>
                  <?php endif; ?>

                  <!-- Page Number Buttons -->
                  <?php 
                  $startP = max(1, $page - 2);
                  $endP   = min($totalPages, $page + 2);
                  for ($p = $startP; $p <= $endP; $p++): 
                  ?>
                    <?php if ($p === $page): ?>
                      <span class="admin-page-btn active" aria-current="page"><?= $p ?></span>
                    <?php else: ?>
                      <a href="<?= build_perf_filter_url(['page' => $p]) ?>" class="admin-page-btn"><?= $p ?></a>
                    <?php endif; ?>
                  <?php endfor; ?>

                  <!-- Next Button -->
                  <?php if ($page < $totalPages): ?>
                    <a href="<?= build_perf_filter_url(['page' => $page + 1]) ?>" class="admin-page-btn" aria-label="<?= e(__('admin_users_next_page')) ?>">
                      &raquo;
                    </a>
                  <?php else: ?>
                    <span class="admin-page-btn disabled" aria-disabled="true">&raquo;</span>
                  <?php endif; ?>
                </div>
              </div>
            <?php endif; ?>

          <?php else: ?>
            <!-- Empty Results State -->
            <div class="admin-empty-table-state">
              <svg width="40" height="40" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <circle cx="11" cy="11" r="8"></circle>
                <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
              </svg>
              <h4><?= e($filters['q'] !== '' || $filters['status'] !== '' || $filters['date'] !== '' ? __('admin_perf_empty_title') : __('admin_perf_empty_none_title')) ?></h4>
              <p><?= e($filters['q'] !== '' || $filters['status'] !== '' || $filters['date'] !== '' ? __('admin_perf_empty_desc') : __('admin_perf_empty_none_desc')) ?></p>
              <?php if ($filters['q'] !== '' || $filters['status'] !== '' || $filters['date'] !== ''): ?>
                <a href="<?= url('admin/performers/index.php') ?>" class="btn btn-outline btn-sm">
                  <?= e(__('admin_users_btn_reset')) ?>
                </a>
              <?php endif; ?>
            </div>
          <?php endif; ?>
        </div>
      </section>

    </main>
  </div>
</div>

<script src="<?= asset_url('js/admin.js') ?>"></script>
</body>
</html>
