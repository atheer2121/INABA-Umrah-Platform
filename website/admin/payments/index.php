<?php
/**
 * INABA (إنابة) — Admin Payments Management
 * Phase A6: Real Payment Data + Multi-Currency Safety + Transaction Details
 * Strictly adheres to 3NF database schema (database/schema.sql).
 * Authoritative Visual Reference: Approved Payments Image
 */

require_once __DIR__ . '/../../bootstrap.php';

// Strict Admin-only Access Guard
RequireRole::handle('admin');

$paymentService = new AdminPaymentService();

// Extract Sanitized Filter Parameters
$filters = [
    'q'        => trim((string)($_GET['q'] ?? '')),
    'status'   => trim((string)($_GET['status'] ?? '')),
    'currency' => trim((string)($_GET['currency'] ?? '')),
    'date'     => trim((string)($_GET['date'] ?? '')),
    'sort'     => trim((string)($_GET['sort'] ?? 'newest')),
];
$currentPageNum = max(1, (int)($_GET['page'] ?? 1));

// Retrieve Data
$metrics    = $paymentService->getSummaryMetrics();
$currencies = $paymentService->getDistinctCurrencies();
$paged      = $paymentService->getPaymentsList(array_merge($filters, ['page' => $currentPageNum]));

$items      = $paged['data'];
$total      = $paged['total'];
$page       = $paged['page'];
$totalPages = $paged['total_pages'];
$from       = $paged['from'];
$to         = $paged['to'];

$adminName   = Auth::name() ?? __('admin_role_administrator');
$pageTitle   = __('admin_payments_title');
$topbarTitle = __('admin_payments_title');
$locale      = current_locale();
$dir         = current_direction();

$flashSuccess = Session::getFlash('success');
$flashError   = Session::getFlash('error');

// Helper to preserve active query parameters in pagination and resets
function build_payment_filter_url(array $overrides = []): string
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
    return url('admin/payments/index.php') . ($query ? '?' . $query : '');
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
  <!-- Shared Admin Sidebar (Active: المدفوعات) -->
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

      <!-- 1. Summary Metrics Cards (5 Cards Matching Approved Visual Reference) -->
      <section class="admin-metrics-grid-5" aria-label="<?= e(__('admin_payments_title')) ?>" style="margin-bottom: 1.5rem;">
        <!-- Card 1: Total Payments -->
        <div class="admin-metric-card metric-total">
          <div class="admin-metric-header">
            <span class="admin-metric-label"><?= e(__('admin_payments_metric_total')) ?></span>
            <div class="admin-metric-icon-wrap" aria-hidden="true">
              <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                <polyline points="20 6 9 17 4 12"></polyline>
              </svg>
            </div>
          </div>
          <div class="admin-metric-body">
            <div class="admin-metric-value"><?= number_format($metrics['total']['count']) ?></div>
            <div class="admin-metric-note">
              <?php if (!empty($metrics['total']['amount_display'])): ?>
                <?= e($metrics['total']['amount_display']) ?>
              <?php else: ?>
                <?= e(__('admin_payments_metric_total_desc')) ?>
              <?php endif; ?>
            </div>
          </div>
        </div>

        <!-- Card 2: Held in Escrow -->
        <div class="admin-metric-card metric-held">
          <div class="admin-metric-header">
            <span class="admin-metric-label"><?= e(__('admin_payments_metric_held')) ?></span>
            <div class="admin-metric-icon-wrap" aria-hidden="true">
              <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"></path>
              </svg>
            </div>
          </div>
          <div class="admin-metric-body">
            <div class="admin-metric-value"><?= number_format($metrics['held_in_escrow']['count']) ?></div>
            <div class="admin-metric-note">
              <?php if (!empty($metrics['held_in_escrow']['amount_display'])): ?>
                <?= e($metrics['held_in_escrow']['amount_display']) ?>
              <?php else: ?>
                <?= e(__('admin_payments_metric_held_desc')) ?>
              <?php endif; ?>
            </div>
          </div>
        </div>

        <!-- Card 3: Pending Payment -->
        <div class="admin-metric-card metric-pending">
          <div class="admin-metric-header">
            <span class="admin-metric-label"><?= e(__('admin_payments_metric_pending')) ?></span>
            <div class="admin-metric-icon-wrap" aria-hidden="true">
              <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <circle cx="12" cy="12" r="10"></circle>
                <polyline points="12 6 12 12 16 14"></polyline>
              </svg>
            </div>
          </div>
          <div class="admin-metric-body">
            <div class="admin-metric-value"><?= number_format($metrics['pending']['count']) ?></div>
            <div class="admin-metric-note">
              <?php if (!empty($metrics['pending']['amount_display'])): ?>
                <?= e($metrics['pending']['amount_display']) ?>
              <?php else: ?>
                <?= e(__('admin_payments_metric_pending_desc')) ?>
              <?php endif; ?>
            </div>
          </div>
        </div>

        <!-- Card 4: Released to Performer -->
        <div class="admin-metric-card metric-released">
          <div class="admin-metric-header">
            <span class="admin-metric-label"><?= e(__('admin_payments_metric_released')) ?></span>
            <div class="admin-metric-icon-wrap" aria-hidden="true">
              <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <circle cx="12" cy="8" r="7"></circle>
                <polyline points="8.21 13.89 7 23 12 20 17 23 15.79 13.88"></polyline>
              </svg>
            </div>
          </div>
          <div class="admin-metric-body">
            <div class="admin-metric-value"><?= number_format($metrics['released']['count']) ?></div>
            <div class="admin-metric-note">
              <?php if (!empty($metrics['released']['amount_display'])): ?>
                <?= e($metrics['released']['amount_display']) ?>
              <?php else: ?>
                <?= e(__('admin_payments_metric_released_desc')) ?>
              <?php endif; ?>
            </div>
          </div>
        </div>

        <!-- Card 5: Refunded -->
        <div class="admin-metric-card metric-refunded">
          <div class="admin-metric-header">
            <span class="admin-metric-label"><?= e(__('admin_payments_metric_refunded')) ?></span>
            <div class="admin-metric-icon-wrap" aria-hidden="true">
              <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <circle cx="12" cy="12" r="10"></circle>
                <line x1="15" y1="9" x2="9" y2="15"></line>
                <line x1="9" y1="9" x2="15" y2="15"></line>
              </svg>
            </div>
          </div>
          <div class="admin-metric-body">
            <div class="admin-metric-value"><?= number_format($metrics['refunded']['count']) ?></div>
            <div class="admin-metric-note">
              <?php if (!empty($metrics['refunded']['amount_display'])): ?>
                <?= e($metrics['refunded']['amount_display']) ?>
              <?php else: ?>
                <?= e(__('admin_payments_metric_refunded_desc')) ?>
              <?php endif; ?>
            </div>
          </div>
        </div>
      </section>

      <!-- 3. Server-side Filter Toolbar -->
      <section class="admin-filter-card admin-payments-filter-card" aria-label="Filters" style="margin-bottom:1.5rem;">
        <form method="GET" action="<?= url('admin/payments/index.php') ?>" class="admin-filter-form admin-payments-filter-form">

          <!-- Search (Request Number / Transaction Reference / Requester) -->
          <div class="admin-filter-field admin-filter-search admin-payments-filter-search">
            <label for="filterSearch" class="admin-filter-label"><?= e(__('admin_payments_search_label')) ?></label>
            <div class="admin-search-input-wrap">
              <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="admin-search-icon" aria-hidden="true">
                <circle cx="11" cy="11" r="8"></circle>
                <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
              </svg>
              <input
                type="text"
                id="filterSearch"
                name="q"
                class="admin-input-control"
                placeholder="<?= e(__('admin_payments_search_placeholder')) ?>"
                value="<?= e($filters['q']) ?>"
              >
            </div>
          </div>

          <!-- Status Filter -->
          <div class="admin-filter-field admin-payments-filter-status">
            <label for="filterStatus" class="admin-filter-label"><?= e(__('admin_payments_status_label')) ?></label>
            <select id="filterStatus" name="status" class="admin-select-control">
              <option value=""><?= e(__('admin_payments_status_all')) ?></option>
              <option value="paid_held_in_escrow" <?= $filters['status'] === 'paid_held_in_escrow' ? 'selected' : '' ?>><?= e(__('payment_status_paid_held_in_escrow')) ?></option>
              <option value="released_to_performer" <?= $filters['status'] === 'released_to_performer' ? 'selected' : '' ?>><?= e(__('payment_status_released_to_performer')) ?></option>
              <option value="pending" <?= $filters['status'] === 'pending' ? 'selected' : '' ?>><?= e(__('payment_status_pending')) ?></option>
              <option value="refunded" <?= $filters['status'] === 'refunded' ? 'selected' : '' ?>><?= e(__('payment_status_refunded')) ?></option>
            </select>
          </div>

          <!-- Currency Filter -->
          <div class="admin-filter-field admin-payments-filter-currency">
            <label for="filterCurrency" class="admin-filter-label"><?= e(__('admin_payments_currency_label')) ?></label>
            <select id="filterCurrency" name="currency" class="admin-select-control">
              <option value=""><?= e(__('admin_payments_currency_all')) ?></option>
              <?php foreach ($currencies as $curr): ?>
                <option value="<?= e($curr) ?>" <?= $filters['currency'] === $curr ? 'selected' : '' ?>>
                  <?= e($curr) ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>

          <!-- Date Range Filter -->
          <div class="admin-filter-field admin-payments-filter-date">
            <label for="filterDate" class="admin-filter-label"><?= e(__('admin_payments_date_label')) ?></label>
            <select id="filterDate" name="date" class="admin-select-control">
              <option value=""><?= e(__('admin_payments_date_all')) ?></option>
              <option value="today" <?= $filters['date'] === 'today' ? 'selected' : '' ?>><?= e(__('admin_payments_date_today')) ?></option>
              <option value="last_7_days" <?= $filters['date'] === 'last_7_days' ? 'selected' : '' ?>><?= e(__('admin_payments_date_7days')) ?></option>
              <option value="last_30_days" <?= $filters['date'] === 'last_30_days' ? 'selected' : '' ?>><?= e(__('admin_payments_date_30days')) ?></option>
            </select>
          </div>

          <!-- Sort By -->
          <div class="admin-filter-field admin-payments-filter-sort">
            <label for="filterSort" class="admin-filter-label"><?= e(__('admin_payments_sort_label')) ?></label>
            <select id="filterSort" name="sort" class="admin-select-control">
              <option value="newest" <?= $filters['sort'] === 'newest' ? 'selected' : '' ?>><?= e(__('admin_payments_sort_newest')) ?></option>
              <option value="oldest" <?= $filters['sort'] === 'oldest' ? 'selected' : '' ?>><?= e(__('admin_payments_sort_oldest')) ?></option>
              <option value="amount_high" <?= $filters['sort'] === 'amount_high' ? 'selected' : '' ?>><?= e(__('admin_payments_sort_amount_high')) ?></option>
              <option value="amount_low" <?= $filters['sort'] === 'amount_low' ? 'selected' : '' ?>><?= e(__('admin_payments_sort_amount_low')) ?></option>
            </select>
          </div>

          <!-- Filter Actions -->
          <div class="admin-filter-actions admin-payments-filter-actions">
            <button type="submit" class="btn btn-gold btn-md admin-btn-filter">
              <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <circle cx="11" cy="11" r="8"></circle>
                <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
              </svg>
              <span><?= e(__('admin_payments_btn_search')) ?></span>
            </button>
            <a href="<?= url('admin/payments/index.php') ?>" class="btn btn-outline btn-md admin-btn-reset">
              <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <polyline points="23 4 23 10 17 10"></polyline>
                <path d="M20.49 15a9 9 0 1 1-2.12-9.36L23 10"></path>
              </svg>
              <span><?= e(__('admin_payments_btn_reset')) ?></span>
            </a>
          </div>

        </form>
      </section>

      <!-- 4. Main Section Header & Count -->
      <div class="admin-table-section-title" style="margin-top:1.5rem; margin-bottom:0.75rem;">
        <h3 style="font-size:1.15rem; font-weight:700; color:var(--admin-text-main); display:flex; align-items:center; gap:0.5rem; margin:0;">
          <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="color:var(--admin-emerald-primary);" aria-hidden="true">
            <rect x="2" y="5" width="20" height="14" rx="2"></rect>
            <line x1="2" y1="10" x2="22" y2="10"></line>
          </svg>
          <?php
            $tableTitleText = strtr(__('admin_payments_table_title', 'المدفوعات (:count)'), [
                ':count' => number_format($total),
            ]);
          ?>
          <span><?= e($tableTitleText) ?></span>
        </h3>
      </div>

      <?php if (empty($items)): ?>
        <!-- Empty State -->
        <section class="admin-table-card">
          <div class="admin-empty-state" style="padding: 3rem 1.5rem; text-align: center;">
            <div class="admin-empty-state-icon" style="margin-bottom: 1rem;">
              <svg width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" style="color: var(--admin-text-muted);">
                <rect x="2" y="5" width="20" height="14" rx="2"></rect>
                <line x1="2" y1="10" x2="22" y2="10"></line>
              </svg>
            </div>
            <?php if (!empty($filters['q']) || !empty($filters['status']) || !empty($filters['currency']) || !empty($filters['date'])): ?>
              <h4 class="admin-empty-state-title"><?= e(__('admin_payments_empty_filtered')) ?></h4>
              <p class="admin-empty-state-desc"><?= e(__('admin_payments_empty_filtered_desc')) ?></p>
              <a href="<?= url('admin/payments/index.php') ?>" class="btn btn-outline btn-md" style="margin-top: 1rem;">
                <?= e(__('admin_payments_btn_reset')) ?>
              </a>
            <?php else: ?>
              <h4 class="admin-empty-state-title"><?= e(__('admin_payments_empty_title')) ?></h4>
            <?php endif; ?>
          </div>
        </section>
      <?php else: ?>

        <!-- Desktop Table View (> 768px) -->
        <section class="admin-table-card admin-desktop-only" aria-label="<?= e(__('admin_payments_title')) ?>">
          <div class="admin-table-responsive">
            <table class="admin-payments-table">
              <thead>
                <tr>
                  <th scope="col" style="width: 45px; text-align: center;"><?= e(__('admin_payments_th_num')) ?></th>
                  <th scope="col"><?= e(__('admin_payments_th_request_num')) ?></th>
                  <th scope="col"><?= e(__('admin_payments_th_requester')) ?></th>
                  <th scope="col"><?= e(__('admin_payments_th_amount')) ?></th>
                  <th scope="col"><?= e(__('admin_payments_th_status')) ?></th>
                  <th scope="col"><?= e(__('admin_payments_th_method')) ?></th>
                  <th scope="col"><?= e(__('admin_payments_th_reference')) ?></th>
                  <th scope="col"><?= e(__('admin_payments_th_date')) ?></th>
                  <th scope="col" style="text-align: center; width: 70px;"><?= e(__('admin_payments_th_actions')) ?></th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($items as $idx => $item): ?>
                  <tr>
                    <!-- # -->
                    <td class="admin-td-index" style="text-align: center;">
                      <?= $from + $idx ?>
                    </td>

                    <!-- Request Number -->
                    <td>
                      <a href="<?= url('admin/requests/show.php?id=' . (int)$item['request_id']) ?>" class="badge-request-num" style="white-space: nowrap;">
                        <?= e($item['request_number']) ?>
                      </a>
                    </td>

                    <!-- Requester -->
                    <td>
                      <div class="admin-user-cell">
                        <div class="admin-user-avatar" aria-hidden="true"><?= e(mb_substr($item['requester_name'] ?? '—', 0, 1, 'UTF-8')) ?></div>
                        <div class="admin-user-info">
                          <span class="admin-user-name"><?= e($item['requester_name']) ?></span>
                          <span class="admin-user-sub"><?= e($item['requester_email']) ?></span>
                        </div>
                      </div>
                    </td>

                    <!-- Amount + Currency -->
                    <td>
                      <div class="admin-payment-amount-cell">
                        <span class="admin-payment-amount"><?= number_format((float)$item['amount'], 2) ?></span>
                        <span class="admin-payment-currency"><?= e($item['currency']) ?></span>
                      </div>
                    </td>

                    <!-- Payment Status -->
                    <td>
                      <?php if ($item['payment_status'] === 'paid_held_in_escrow'): ?>
                        <div style="display: flex; justify-content: center; align-items: center;">
                          <span class="admin-status-dot-only dot-success" title="<?= e(payment_status_name('paid_held_in_escrow')) ?>" aria-label="<?= e(payment_status_name('paid_held_in_escrow')) ?>"></span>
                        </div>
                      <?php else: ?>
                        <span class="badge status-pill-<?= e($item['payment_status']) ?>" style="font-size:0.82rem; padding:0.25rem 0.65rem;">
                          <span class="admin-status-dot" aria-hidden="true"></span>
                          <?= e(payment_status_name($item['payment_status'])) ?>
                        </span>
                      <?php endif; ?>
                    </td>

                    <!-- Payment Method -->
                    <td>
                      <span class="admin-payment-method-text">
                        <?= e(payment_method_name($item['payment_method'])) ?>
                      </span>
                    </td>

                    <!-- Transaction Reference -->
                    <td>
                      <?php if (!empty($item['transaction_reference'])): ?>
                        <span class="admin-payment-ref"><?= e($item['transaction_reference']) ?></span>
                      <?php else: ?>
                        <span style="color: var(--admin-text-subtle);">—</span>
                      <?php endif; ?>
                    </td>

                    <!-- Date -->
                    <td class="admin-td-date">
                      <?php
                        $dateVal = !empty($item['paid_at']) ? $item['paid_at'] : $item['created_at'];
                        echo e(format_datetime($dateVal));
                      ?>
                    </td>

                    <!-- Actions -->
                    <td style="text-align: center;">
                      <a href="<?= url('admin/payments/show.php?id=' . (int)$item['id']) ?>" class="admin-action-btn" title="<?= e(__('admin_payments_action_details')) ?>" aria-label="<?= e(__('admin_payments_action_details')) ?>">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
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

        <!-- Mobile Payment Cards View (<= 768px) -->
        <section class="admin-mobile-only" style="display: none; flex-direction: column; gap: 1rem;" aria-label="<?= e(__('admin_payments_title')) ?>">
          <?php foreach ($items as $item): ?>
            <article class="admin-mobile-payment-card">
              <div style="display: flex; justify-content: space-between; align-items: center;">
                <a href="<?= url('admin/requests/show.php?id=' . (int)$item['request_id']) ?>" class="badge-request-num">
                  <?= e($item['request_number']) ?>
                </a>
                <?php if ($item['payment_status'] === 'paid_held_in_escrow'): ?>
                  <span class="admin-status-dot-only dot-success" title="<?= e(payment_status_name('paid_held_in_escrow')) ?>" aria-label="<?= e(payment_status_name('paid_held_in_escrow')) ?>"></span>
                <?php else: ?>
                  <span class="badge status-pill-<?= e($item['payment_status']) ?>">
                    <span class="admin-status-dot" aria-hidden="true"></span>
                    <?= e(payment_status_name($item['payment_status'])) ?>
                  </span>
                <?php endif; ?>
              </div>

              <div style="display: flex; justify-content: space-between; align-items: baseline; margin: 0.25rem 0;">
                <div class="admin-payment-amount-cell">
                  <span class="admin-payment-amount" style="font-size: 1.25rem;"><?= number_format((float)$item['amount'], 2) ?></span>
                  <span class="admin-payment-currency"><?= e($item['currency']) ?></span>
                </div>
                <span class="admin-payment-method-text">
                  <?= e(payment_method_name($item['payment_method'])) ?>
                </span>
              </div>

              <div class="admin-user-cell" style="margin: 0.25rem 0;">
                <div class="admin-user-avatar" aria-hidden="true"><?= e(mb_substr($item['requester_name'] ?? '—', 0, 1, 'UTF-8')) ?></div>
                <div class="admin-user-info">
                  <span class="admin-user-name"><?= e($item['requester_name']) ?></span>
                  <span class="admin-user-sub"><?= e($item['requester_email']) ?></span>
                </div>
              </div>

              <div style="font-size: 0.85rem; color: var(--admin-text-subtle); display: flex; flex-direction: column; gap: 0.35rem;">
                <?php if (!empty($item['transaction_reference'])): ?>
                  <div>
                    <strong><?= e(__('admin_payments_th_reference')) ?>:</strong> 
                    <span class="admin-payment-ref"><?= e($item['transaction_reference']) ?></span>
                  </div>
                <?php endif; ?>
                <div>
                  <strong><?= e(__('admin_payments_th_date')) ?>:</strong> 
                  <span class="admin-td-date"><?= e(format_datetime(!empty($item['paid_at']) ? $item['paid_at'] : $item['created_at'])) ?></span>
                </div>
              </div>

              <div style="margin-top: 0.5rem;">
                <a href="<?= url('admin/payments/show.php?id=' . (int)$item['id']) ?>" class="btn btn-outline btn-sm" style="width: 100%; justify-content: center;">
                  <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path>
                    <circle cx="12" cy="12" r="3"></circle>
                  </svg>
                  <span><?= e(__('admin_payments_action_details')) ?></span>
                </a>
              </div>
            </article>
          <?php endforeach; ?>
        </section>

        <!-- Pagination Bar -->
        <?php if ($total > 0): ?>
          <div class="admin-pagination-bar" style="margin-top:1.25rem; background:var(--admin-surface-card); border:1px solid var(--admin-border-card); border-radius:var(--admin-card-radius);">
            <div class="admin-pagination-info">
              <?php
                $paginationInfoText = strtr(__('admin_payments_pagination_info', 'عرض :from إلى :to من :total دفعة'), [
                    ':from'  => (string)$from,
                    ':to'    => (string)$to,
                    ':total' => number_format($total),
                ]);
              ?>
              <?= e($paginationInfoText) ?>
            </div>

            <?php if ($totalPages > 1): ?>
              <div class="admin-pagination-controls">
                <!-- Previous Page -->
                <?php if ($page > 1): ?>
                  <a href="<?= build_payment_filter_url(['page' => $page - 1]) ?>" class="admin-page-btn" aria-label="Previous">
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

                <!-- Page Numbers -->
                <?php
                  $startP = max(1, $page - 2);
                  $endP   = min($totalPages, $page + 2);
                ?>
                <?php for ($p = $startP; $p <= $endP; $p++): ?>
                  <?php if ($p === $page): ?>
                    <span class="admin-page-btn active" aria-current="page"><?= $p ?></span>
                  <?php else: ?>
                    <a href="<?= build_payment_filter_url(['page' => $p]) ?>" class="admin-page-btn"><?= $p ?></a>
                  <?php endif; ?>
                <?php endfor; ?>

                <!-- Next Page -->
                <?php if ($page < $totalPages): ?>
                  <a href="<?= build_payment_filter_url(['page' => $page + 1]) ?>" class="admin-page-btn" aria-label="Next">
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
              </div>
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
