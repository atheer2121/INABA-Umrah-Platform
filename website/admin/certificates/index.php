<?php
/**
 * INABA (إنابة) — Admin Completion Certificates Management
 * Phase A7: Certified Completion Records, Summary Metrics & Multi-Field Filters
 * Authoritative Visual Reference: Approved Umrah Requests & Assignments System
 */

require_once __DIR__ . '/../../bootstrap.php';

// Enforce Admin or Supervisor access to Completion Certificates Center
RequireRole::handle(['admin', 'supervisor']);

$certService = new AdminCertificateService();

// Extract Sanitized Filter Parameters
$filters = [
    'q'              => trim((string)($_GET['q'] ?? '')),
    'date'           => trim((string)($_GET['date'] ?? '')),
    'issuer'         => trim((string)($_GET['issuer'] ?? '')),
    'request_status' => trim((string)($_GET['request_status'] ?? '')),
    'sort'           => trim((string)($_GET['sort'] ?? 'newest')),
];
$currentPageNum = max(1, (int)($_GET['page'] ?? 1));
$perPage = 20;

$overview   = $certService->getCertificatesOverview($filters, $currentPageNum, $perPage);
$metrics    = $overview['metrics'];
$issuers    = $overview['issuers'];
$paged      = $overview['pagination'];
$items      = $paged['items'];
$total      = $paged['total'];
$page       = $paged['page'];
$totalPages = $paged['total_pages'];

$adminName   = Auth::name() ?? __('admin_role_administrator');
$pageTitle   = __('admin_cert_page_title');
$topbarTitle = __('admin_cert_page_title');
$locale      = current_locale();
$dir         = current_direction();

/**
 * Helper to preserve active query parameters in pagination and resets
 */
function build_cert_filter_url(array $overrides = []): string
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
    return url('admin/certificates/index.php') . ($query ? '?' . $query : '');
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
  <!-- Shared Admin Sidebar (Active: شهادات الإنجاز) -->
  <?php require dirname(__DIR__) . '/includes/sidebar.php'; ?>

  <!-- Main Viewport -->
  <div class="admin-main-viewport">
    <!-- Shared Admin Topbar -->
    <?php require dirname(__DIR__) . '/includes/topbar.php'; ?>

    <!-- Main Content Canvas -->
    <main class="admin-content-canvas" id="mainContent">

      <!-- 1. Summary Metrics Cards (4 Balanced Cards in One Responsive Row) -->
      <section class="admin-metrics-grid admin-cert-metrics-grid" aria-label="<?= e(__('admin_metrics_summary')) ?>">
        <!-- Card 1: Total Certificates -->
        <div class="admin-metric-card metric-cert-total">
          <div class="admin-metric-header">
            <span class="admin-metric-label"><?= e(__('admin_cert_metric_total')) ?></span>
            <div class="admin-metric-icon-wrap" aria-hidden="true">
              <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <circle cx="12" cy="8" r="7"></circle>
                <polyline points="8.21 13.89 7 23 12 20 17 23 15.79 13.88"></polyline>
              </svg>
            </div>
          </div>
          <div class="admin-metric-body">
            <div class="admin-metric-value"><?= number_format($metrics['total']) ?></div>
          </div>
        </div>

        <!-- Card 2: Issued This Month -->
        <div class="admin-metric-card metric-cert-month">
          <div class="admin-metric-header">
            <span class="admin-metric-label"><?= e(__('admin_cert_metric_this_month')) ?></span>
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
            <div class="admin-metric-value"><?= number_format($metrics['issued_this_month']) ?></div>
          </div>
        </div>

        <!-- Card 3: Completed With Certificate -->
        <div class="admin-metric-card metric-cert-with">
          <div class="admin-metric-header">
            <span class="admin-metric-label"><?= e(__('admin_cert_metric_with_cert')) ?></span>
            <div class="admin-metric-icon-wrap" aria-hidden="true">
              <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path>
                <polyline points="22 4 12 14.01 9 11.01"></polyline>
              </svg>
            </div>
          </div>
          <div class="admin-metric-body">
            <div class="admin-metric-value"><?= number_format($metrics['completed_with_cert']) ?></div>
          </div>
        </div>

        <!-- Card 4: Completed Pending Certificate -->
        <div class="admin-metric-card metric-cert-without">
          <div class="admin-metric-header">
            <span class="admin-metric-label"><?= e(__('admin_cert_metric_without_cert')) ?></span>
            <div class="admin-metric-icon-wrap" aria-hidden="true">
              <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <circle cx="12" cy="12" r="10"></circle>
                <polyline points="12 6 12 12 16 14"></polyline>
              </svg>
            </div>
          </div>
          <div class="admin-metric-body">
            <div class="admin-metric-value"><?= number_format($metrics['completed_without_cert']) ?></div>
          </div>
        </div>
      </section>

      <!-- 3. Filter & Search Toolbar (Matches Approved Admin System) -->
      <section class="admin-filter-card" aria-label="<?= e(__('admin_cert_btn_filter')) ?>">
        <form method="GET" action="<?= url('admin/certificates/index.php') ?>" class="admin-filter-form">
          <!-- Search Input -->
          <div class="admin-filter-field admin-filter-search">
            <label for="filterSearch" class="admin-filter-label"><?= e(__('admin_cert_search_label')) ?></label>
            <div class="admin-search-input-wrap">
              <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="admin-search-icon" aria-hidden="true">
                <circle cx="11" cy="11" r="8"></circle>
                <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
              </svg>
              <input type="text" id="filterSearch" name="q" value="<?= e($filters['q']) ?>" class="admin-input-control" placeholder="<?= e(__('admin_cert_search_placeholder')) ?>">
            </div>
          </div>

          <!-- Date Filter -->
          <div class="admin-filter-field">
            <label for="filterDate" class="admin-filter-label"><?= e(__('admin_cert_filter_date')) ?></label>
            <select id="filterDate" name="date" class="admin-select-control">
              <option value=""><?= e(__('admin_cert_filter_date_all')) ?></option>
              <option value="today" <?= $filters['date'] === 'today' ? 'selected' : '' ?>><?= e(__('admin_cert_filter_date_today')) ?></option>
              <option value="last_7_days" <?= $filters['date'] === 'last_7_days' ? 'selected' : '' ?>><?= e(__('admin_cert_filter_date_7days')) ?></option>
              <option value="last_30_days" <?= $filters['date'] === 'last_30_days' ? 'selected' : '' ?>><?= e(__('admin_cert_filter_date_30days')) ?></option>
              <option value="this_month" <?= $filters['date'] === 'this_month' ? 'selected' : '' ?>><?= e(__('admin_cert_filter_date_this_month')) ?></option>
            </select>
          </div>

          <!-- Issuer Filter -->
          <div class="admin-filter-field">
            <label for="filterIssuer" class="admin-filter-label"><?= e(__('admin_cert_filter_issuer')) ?></label>
            <select id="filterIssuer" name="issuer" class="admin-select-control">
              <option value=""><?= e(__('admin_cert_filter_issuer_all')) ?></option>
              <?php foreach ($issuers as $iss): ?>
                <option value="<?= (int)$iss['id'] ?>" <?= (string)$filters['issuer'] === (string)$iss['id'] ? 'selected' : '' ?>>
                  <?= e($iss['full_name']) ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>

          <!-- Request Status Filter -->
          <div class="admin-filter-field">
            <label for="filterStatus" class="admin-filter-label"><?= e(__('admin_cert_filter_request_status')) ?></label>
            <select id="filterStatus" name="request_status" class="admin-select-control">
              <option value=""><?= e(__('admin_cert_filter_status_all')) ?></option>
              <option value="completed" <?= $filters['request_status'] === 'completed' ? 'selected' : '' ?>><?= e(request_status_name('completed')) ?></option>
              <option value="in_progress" <?= $filters['request_status'] === 'in_progress' ? 'selected' : '' ?>><?= e(request_status_name('in_progress')) ?></option>
              <option value="documentation_review" <?= $filters['request_status'] === 'documentation_review' ? 'selected' : '' ?>><?= e(request_status_name('documentation_review')) ?></option>
              <option value="approved" <?= $filters['request_status'] === 'approved' ? 'selected' : '' ?>><?= e(request_status_name('approved')) ?></option>
            </select>
          </div>

          <!-- Sort Filter -->
          <div class="admin-filter-field">
            <label for="filterSort" class="admin-filter-label"><?= e(__('admin_cert_sort_label')) ?></label>
            <select id="filterSort" name="sort" class="admin-select-control">
              <option value="newest" <?= $filters['sort'] === 'newest' ? 'selected' : '' ?>><?= e(__('admin_cert_sort_newest')) ?></option>
              <option value="oldest" <?= $filters['sort'] === 'oldest' ? 'selected' : '' ?>><?= e(__('admin_cert_sort_oldest')) ?></option>
              <option value="cert_num_asc" <?= $filters['sort'] === 'cert_num_asc' ? 'selected' : '' ?>><?= e(__('admin_cert_sort_num_asc')) ?></option>
              <option value="cert_num_desc" <?= $filters['sort'] === 'cert_num_desc' ? 'selected' : '' ?>><?= e(__('admin_cert_sort_num_desc')) ?></option>
            </select>
          </div>

          <!-- Action Buttons -->
          <div class="admin-filter-actions">
            <button type="submit" class="btn btn-gold admin-btn-filter">
              <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <circle cx="11" cy="11" r="8"></circle>
                <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
              </svg>
              <span><?= e(__('admin_cert_btn_filter')) ?></span>
            </button>
            <a href="<?= url('admin/certificates/index.php') ?>" class="btn btn-outline admin-btn-reset" title="<?= e(__('admin_cert_btn_reset')) ?>">
              <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M23 4v6h-6"></path>
                <path d="M1 20v-6h6"></path>
                <path d="M3.51 9a9 9 0 0 1 14.85-3.36L23 10M1 14l4.64 4.36A9 9 0 0 0 20.49 15"></path>
              </svg>
              <span><?= e(__('admin_cert_btn_reset')) ?></span>
            </a>
          </div>
        </form>
      </section>

      <!-- 4. Table Header Title & Live Counter -->
      <div class="admin-table-section-title">
        <div style="display:flex; align-items:center; gap:0.5rem;">
          <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="color:var(--admin-emerald-primary);" aria-hidden="true">
            <circle cx="12" cy="8" r="7"></circle>
            <polyline points="8.21 13.89 7 23 12 20 17 23 15.79 13.88"></polyline>
          </svg>
          <h3 class="admin-table-title" style="margin:0; font-size:1.15rem; font-weight:800;">
            <?= e(str_replace(':count', number_format($total), __('admin_cert_page_title') . ' (:count)')) ?>
          </h3>
        </div>
      </div>

      <!-- 5. Certificates Table Card -->
      <div class="admin-table-card">
        <?php if (empty($items)): ?>
          <!-- Clean Polished Empty State -->
          <div class="admin-empty-state">
            <div class="admin-empty-icon" aria-hidden="true">
              <svg width="40" height="40" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round">
                <circle cx="12" cy="8" r="7"></circle>
                <polyline points="8.21 13.89 7 23 12 20 17 23 15.79 13.88"></polyline>
              </svg>
            </div>
            <h4 class="admin-empty-title">
              <?= (!empty($filters['q']) || !empty($filters['date']) || !empty($filters['issuer']) || !empty($filters['request_status']))
                ? e(__('admin_cert_no_results'))
                : e(__('admin_cert_empty_state_title')) ?>
            </h4>
            <p class="admin-empty-desc">
              <?= (!empty($filters['q']) || !empty($filters['date']) || !empty($filters['issuer']) || !empty($filters['request_status']))
                ? e(__('admin_cert_no_results_desc'))
                : e(__('admin_cert_empty_state_desc')) ?>
            </p>
            <?php if (!empty($filters['q']) || !empty($filters['date']) || !empty($filters['issuer']) || !empty($filters['request_status'])): ?>
              <a href="<?= url('admin/certificates/index.php') ?>" class="btn btn-outline btn-sm" style="margin-top:0.75rem;">
                <?= e(__('admin_cert_btn_reset')) ?>
              </a>
            <?php endif; ?>
          </div>
        <?php else: ?>

          <!-- Desktop Table (Hidden on Mobile) -->
          <div class="admin-table-responsive admin-desktop-only">
            <table class="admin-data-table admin-certificates-table">
              <thead>
                <tr>
                  <th class="col-index"><?= e(__('admin_cert_th_index')) ?></th>
                  <th class="col-cert-num"><?= e(__('admin_cert_th_number')) ?></th>
                  <th class="col-request-num"><?= e(__('admin_cert_th_request_num')) ?></th>
                  <th class="col-beneficiary"><?= e(__('admin_cert_th_beneficiary')) ?></th>
                  <th class="col-requester"><?= e(__('admin_cert_th_requester')) ?></th>
                  <th class="col-issuer"><?= e(__('admin_cert_th_issuer')) ?></th>
                  <th class="col-issued-at"><?= e(__('admin_cert_th_issued_at')) ?></th>
                  <th class="col-verification"><?= e(__('admin_cert_th_verification')) ?></th>
                  <th class="col-actions"><?= e(__('admin_cert_th_actions')) ?></th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($items as $idx => $row): ?>
                  <?php
                    $rowNum = ($page - 1) * $perPage + $idx + 1;
                    $shortHash = mb_substr($row['verification_hash_qr'], 0, 12, 'UTF-8') . '...';
                  ?>
                  <tr>
                    <!-- 1. Row Index -->
                    <td class="col-index"><?= $rowNum ?></td>

                    <!-- 2. Certificate Number (Gold Pill Badge) -->
                    <td class="col-cert-num">
                      <a href="<?= url('admin/certificates/show.php?id=' . (int)$row['id']) ?>" class="badge-cert-num" dir="ltr" title="<?= e(__('admin_cert_view_details')) ?>">
                        <?= e($row['certificate_number']) ?>
                      </a>
                    </td>

                    <!-- 3. Linked Request Number (Green Link Badge) -->
                    <td class="col-request-num">
                      <a href="<?= url('admin/requests/show.php?id=' . (int)$row['request_id']) ?>" class="badge-request-num" dir="ltr" title="<?= e(__('admin_cert_back_to_request')) ?>">
                        <?= e($row['request_number']) ?>
                      </a>
                    </td>

                    <!-- 4. Beneficiary -->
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

                    <!-- 5. Requester Email / Name -->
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

                    <!-- 6. Issuing Authority -->
                    <td class="col-issuer">
                      <span style="font-weight:600; color:var(--admin-text-main); font-size:0.88rem;">
                        <?= e($row['issuer_name']) ?>
                      </span>
                    </td>

                    <!-- 7. Issued Date -->
                    <td class="col-issued-at">
                      <span class="admin-date-text" dir="ltr">
                        <?= e(format_datetime($row['issued_at'])) ?>
                      </span>
                    </td>

                    <!-- 8. Verification QR Hash -->
                    <td class="col-verification">
                      <span class="admin-hash-pill" dir="ltr" title="<?= e($row['verification_hash_qr']) ?>">
                        <?= e($shortHash) ?>
                      </span>
                    </td>

                    <!-- 9. Actions -->
                    <td class="col-actions">
                      <a href="<?= url('admin/certificates/show.php?id=' . (int)$row['id']) ?>" class="admin-action-btn" title="<?= e(__('admin_cert_view_details')) ?>" aria-label="<?= e(__('admin_cert_view_details')) ?>">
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
          <div class="admin-mobile-only" style="display:none; flex-direction:column; gap:1rem;">
            <?php foreach ($items as $idx => $row): ?>
              <?php
                $shortHash = mb_substr($row['verification_hash_qr'], 0, 16, 'UTF-8') . '...';
              ?>
              <article class="admin-mobile-item-card">
                <div class="admin-mobile-card-top">
                  <span class="badge-cert-num" dir="ltr">
                    <?= e($row['certificate_number']) ?>
                  </span>
                  <a href="<?= url('admin/requests/show.php?id=' . (int)$row['request_id']) ?>" class="badge-request-num" dir="ltr">
                    <?= e($row['request_number']) ?>
                  </a>
                </div>

                <div style="margin: 0.35rem 0;">
                  <strong style="font-size:1rem; color:var(--admin-text-main); display:block;">
                    <?= e($row['beneficiary_name']) ?>
                  </strong>
                  <?php if (!empty($row['beneficiary_condition'])): ?>
                    <span style="font-size:0.8rem; color:var(--admin-text-muted);">
                      (<?= e(beneficiary_condition_name($row['beneficiary_condition'])) ?>)
                    </span>
                  <?php endif; ?>
                </div>

                <div style="font-size:0.84rem; color:var(--admin-text-muted); display:flex; flex-direction:column; gap:0.25rem;">
                  <div>
                    <strong><?= e(__('admin_cert_th_requester')) ?>:</strong>
                    <?= e($row['requester_name']) ?> (<span dir="ltr"><?= e($row['requester_email']) ?></span>)
                  </div>
                  <div>
                    <strong><?= e(__('admin_cert_th_issuer')) ?>:</strong>
                    <?= e($row['issuer_name']) ?>
                  </div>
                  <div>
                    <strong><?= e(__('admin_cert_th_issued_at')) ?>:</strong>
                    <span dir="ltr"><?= e(format_datetime($row['issued_at'])) ?></span>
                  </div>
                  <div>
                    <strong><?= e(__('admin_cert_th_verification')) ?>:</strong>
                    <span class="admin-hash-pill" dir="ltr" title="<?= e($row['verification_hash_qr']) ?>"><?= e($shortHash) ?></span>
                  </div>
                </div>

                <div style="margin-top:0.5rem; text-align:start;">
                  <a href="<?= url('admin/certificates/show.php?id=' . (int)$row['id']) ?>" class="btn btn-outline btn-sm" style="width:100%; justify-content:center;">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                      <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path>
                      <circle cx="12" cy="12" r="3"></circle>
                    </svg>
                    <span><?= e(__('admin_cert_view_details')) ?></span>
                  </a>
                </div>
              </article>
            <?php endforeach; ?>
          </div>

          <!-- Pagination Footer -->
          <div class="admin-pagination-wrapper">
            <div class="admin-pagination-info">
              <?= e(strtr(
                __('admin_cert_pagination_info', 'عرض :from إلى :to من :total شهادة إنجاز'),
                [
                  ':from'  => number_format(($page - 1) * $perPage + 1),
                  ':to'    => number_format(min($total, $page * $perPage)),
                  ':total' => number_format($total),
                ]
              )) ?>
            </div>

            <?php if ($totalPages > 1): ?>
              <nav class="admin-pagination-nav" aria-label="Pagination">
                <!-- Previous Button -->
                <?php if ($page > 1): ?>
                  <a href="<?= build_cert_filter_url(['page' => $page - 1]) ?>" class="admin-page-btn" aria-label="Previous">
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
                    <a href="<?= build_cert_filter_url(['page' => $p]) ?>" class="admin-page-btn"><?= $p ?></a>
                  <?php endif; ?>
                <?php endfor; ?>

                <!-- Next Button -->
                <?php if ($page < $totalPages): ?>
                  <a href="<?= build_cert_filter_url(['page' => $page + 1]) ?>" class="admin-page-btn" aria-label="Next">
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
      </div>

    </main>
  </div>
</div>

<script src="<?= asset_url('js/admin.js') ?>"></script>
</body>
</html>
