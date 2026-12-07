<?php
/**
 * INABA (إنابة) — Requester Dashboard
 * Authentic UX/UI matching approved visual reference.
 * Real database-backed summary statistics and latest requests for the authenticated requester.
 */

require_once __DIR__ . '/../bootstrap.php';

// Enforce authentication & requester role
RequireRole::handle('requester');

$requesterId = Auth::id();
$requesterService = new RequesterService();
$dashboardData = $requesterService->getDashboardData($requesterId);

$counts = $dashboardData['counts'] ?? [
    'total'        => 0,
    'active'       => 0,
    'completed'    => 0,
    'needs_update' => 0,
];
$recentRequests = $dashboardData['recent_requests'] ?? [];

$rawUserName = trim((string)(Auth::name() ?? ''));
if ($rawUserName !== '') {
    $greetingFormat = __('req_greeting', 'مرحباً، :name');
    $userGreeting = str_replace(':name', $rawUserName, $greetingFormat);
} else {
    $userGreeting = __('req_greeting_fallback', 'مرحباً بك');
}
$pageTitle = __('req_dash_title');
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
  <!-- Reusable Sidebar -->
  <?php require __DIR__ . '/includes/sidebar.php'; ?>

  <!-- Main Viewport -->
  <div class="req-main-viewport">
    <!-- Reusable Topbar -->
    <?php require __DIR__ . '/includes/topbar.php'; ?>

    <!-- Content Canvas -->
    <main class="req-content-canvas" id="mainContent">

      <!-- 1. Greeting & Page Context Header -->
      <div class="req-greeting-header">
        <h2 class="req-greeting-title"><?= e($userGreeting) ?></h2>
        <p class="req-greeting-subtitle"><?= e(__('req_greeting_sub')) ?></p>
      </div>

      <!-- 2. Compact Kaaba Visual Banner -->
      <div class="req-banner-card">
        <div class="req-banner-text">
          <h3 class="req-banner-title"><?= e(__('req_banner_title')) ?></h3>
          <span class="req-banner-gold-bar" aria-hidden="true"></span>
          <p class="req-banner-sub"><?= e(__('req_banner_sub')) ?></p>
        </div>
        <div class="req-banner-visual" aria-hidden="true">
          <img src="<?= asset_url('images/kaaba-mecca.svg') ?>" alt="الكعبة المشرفة" class="req-banner-img" loading="eager" />
        </div>
      </div>      <!-- 3. Real Database Summary Metrics Grid -->
      <section class="req-metrics-grid" aria-label="إحصائيات الطلبات">
        <!-- Card 1: Total Requests -->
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
        </div>

        <!-- Card 2: Completed Requests -->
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
        </div>

        <!-- Card 3: Active Requests -->
        <div class="req-metric-card metric-active">
          <div class="req-metric-icon-wrap" aria-hidden="true">
            <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
              <path d="M21.5 2v6h-6M21.34 15.57a10 10 0 1 1-.57-8.38l5.67-5.67"></path>
            </svg>
          </div>
          <div class="req-metric-label"><?= e(__('req_stat_active')) ?></div>
          <div class="req-metric-value-row">
            <span class="req-metric-value"><?= (int)($counts['active'] ?? 0) ?></span>
            <span class="req-metric-unit"><?= (int)($counts['active'] ?? 0) === 1 ? e(__('req_count_unit')) : e(__('req_counts_unit')) ?></span>
          </div>
        </div>

        <!-- Card 4: Needs Update -->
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
        </div>
      </section>

      <!-- 4. Action Required Alert (Visible when requests need update or attention) -->
      <?php if (($counts['needs_update'] ?? 0) > 0): ?>
        <div class="req-action-required-banner" style="background:rgba(220, 38, 38, 0.08); border:1px solid rgba(220, 38, 38, 0.25); border-radius:10px; padding:1.15rem 1.25rem; margin-bottom:1.5rem; display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:1rem;">
          <div style="display:flex; align-items:center; gap:0.75rem;">
            <span style="font-size:1.5rem;" aria-hidden="true">⚠️</span>
            <div>
              <strong style="color:#B91C1C; font-size:1rem; display:block;"><?= e(__('req_dash_needs_update_alert_title')) ?></strong>
              <span style="color:var(--text-secondary, #3D4E47); font-size:0.88rem;"><?= e(__('req_dash_needs_update_alert_desc')) ?></span>
            </div>
          </div>
          <a href="<?= url('requester/requests.php?status=needs_update') ?>" class="btn btn-sm btn-primary" style="background:#DC2626; border-color:#B91C1C; color:#FFF; font-weight:700; text-decoration:none;">
            <span><?= e(__('req_dash_btn_review_updates')) ?></span>
            <span>←</span>
          </a>
        </div>
      <?php endif; ?>

      <!-- 5. Dashboard Lower Two-Column Section -->
      <div class="req-dashboard-lower">
        <!-- Main Column: Recent Requests Table & Status Flow (~70%) -->
        <div class="req-recent-col">
          <div class="req-card">
            <div class="req-card-header">
              <div class="req-card-title-wrap">
                <svg class="req-card-icon" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                  <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
                  <polyline points="14 2 14 8 20 8"></polyline>
                  <line x1="16" y1="13" x2="8" y2="13"></line>
                  <line x1="16" y1="17" x2="8" y2="17"></line>
                  <polyline points="10 9 9 9 8 9"></polyline>
                </svg>
                <h3 class="req-card-title"><?= e(__('req_recent_title')) ?></h3>
              </div>

              <?php if (!empty($recentRequests)): ?>
                <a href="<?= url('requester/requests.php') ?>" class="req-view-all-link">
                  <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <line x1="8" y1="6" x2="21" y2="6"></line>
                    <line x1="8" y1="12" x2="21" y2="12"></line>
                    <line x1="8" y1="18" x2="21" y2="18"></line>
                    <line x1="3" y1="6" x2="3.01" y2="6"></line>
                    <line x1="3" y1="12" x2="3.01" y2="12"></line>
                    <line x1="3" y1="18" x2="3.01" y2="18"></line>
                  </svg>
                  <span><?= e(__('req_view_all')) ?></span>
                </a>
              <?php endif; ?>
            </div>

            <?php if (empty($recentRequests)): ?>
              <!-- Clean Production Empty State -->
              <div class="req-empty-state">
                <div class="req-empty-icon" aria-hidden="true">
                  <svg width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
                    <polyline points="14 2 14 8 20 8"></polyline>
                    <circle cx="12" cy="14" r="3"></circle>
                  </svg>
                </div>
                <h4 class="req-empty-title"><?= e(__('req_empty_title')) ?></h4>
                <p class="req-empty-desc"><?= e(__('req_empty_desc')) ?></p>
                <a href="<?= url('requester/new-request.php') ?>" class="btn btn-gold btn-md req-empty-cta">
                  <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <line x1="12" y1="5" x2="12" y2="19"></line>
                    <line x1="5" y1="12" x2="19" y2="12"></line>
                  </svg>
                  <span><?= e(__('req_btn_create_first')) ?></span>
                </a>
              </div>
            <?php else: ?>
              <!-- Desktop Table View -->
              <div class="table-responsive req-table-desktop">
                <table class="req-table">
                  <thead>
                    <tr>
                      <th class="col-index">#</th>
                      <th><?= e(__('req_col_number')) ?></th>
                      <th><?= e(__('req_col_beneficiary')) ?></th>
                      <th><?= e(__('req_col_date')) ?></th>
                      <th><?= e(__('req_col_status')) ?></th>
                      <th class="col-actions"><?= e(__('req_col_actions')) ?></th>
                    </tr>
                  </thead>
                  <tbody>
                    <?php foreach ($recentRequests as $idx => $req): ?>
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
                      <tr>
                        <td class="col-index text-muted"><?= $idx + 1 ?></td>
                        <td>
                          <span class="req-number-badge">#<?= e($req['request_number']) ?></span>
                        </td>
                        <td>
                          <div class="req-beneficiary-cell">
                            <span class="req-beneficiary-name"><?= e($req['beneficiary_name']) ?></span>
                            <?php if (!empty($req['beneficiary_condition'])): ?>
                              <span class="req-beneficiary-condition"><?= e(beneficiary_condition_name($req['beneficiary_condition'])) ?></span>
                            <?php endif; ?>
                          </div>
                        </td>
                        <td class="text-muted">
                          <span class="req-date-text"><?= e(format_date($req['created_at'])) ?></span>
                        </td>
                        <td>
                          <span class="badge <?= e(request_status_badge_class($req['current_status'])) ?>">
                            <?= e(request_status_name($req['current_status'])) ?>
                          </span>
                        </td>
                        <td class="col-actions">
                          <a href="<?= $actUrl ?>" class="btn-table-action" title="<?= e($actLabel) ?>">
                            <?= e($actLabel) ?>
                          </a>
                        </td>
                      </tr>
                    <?php endforeach; ?>
                  </tbody>
                </table>
              </div>

              <!-- Mobile Request Cards View (Displays seamlessly on phones <= 768px) -->
              <div class="req-mobile-cards">
                <?php foreach ($recentRequests as $idx => $req): ?>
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
                  <div class="req-mobile-request-card">
                    <div class="req-mobile-card-top">
                      <div class="req-mobile-card-meta">
                        <span class="req-number-badge">#<?= e($req['request_number']) ?></span>
                        <span class="req-date-text"><?= e(format_date($req['created_at'])) ?></span>
                      </div>
                      <span class="badge <?= e(request_status_badge_class($req['current_status'])) ?>">
                        <?= e(request_status_name($req['current_status'])) ?>
                      </span>
                    </div>

                    <div class="req-mobile-card-body">
                      <div class="req-mobile-label"><?= e(__('req_col_beneficiary')) ?></div>
                      <div class="req-beneficiary-name"><?= e($req['beneficiary_name']) ?></div>
                      <?php if (!empty($req['beneficiary_condition'])): ?>
                        <span class="req-beneficiary-condition"><?= e(beneficiary_condition_name($req['beneficiary_condition'])) ?></span>
                      <?php endif; ?>
                    </div>

                    <div class="req-mobile-card-footer">
                      <a href="<?= $actUrl ?>" class="btn-table-action-mobile">
                        <span><?= e($actLabel) ?></span>
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                          <polyline points="<?= $dir === 'rtl' ? '15 18 9 12 15 6' : '9 18 15 12 9 6' ?>"></polyline>
                        </svg>
                      </a>
                    </div>
                  </div>
                <?php endforeach; ?>
              </div>

              <!-- Table Information Note with Contextual Help Link -->
              <div class="req-recent-note" style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:0.5rem;">
                <div style="display:flex; align-items:center; gap:0.4rem;">
                  <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <circle cx="12" cy="12" r="10"></circle>
                    <line x1="12" y1="16" x2="12" y2="12"></line>
                    <line x1="12" y1="8" x2="12.01" y2="8"></line>
                  </svg>
                  <span><?= e(__('req_recent_table_note')) ?></span>
                </div>
                <a href="<?= url('requester/help.php#statuses') ?>" style="color:var(--primary, #0E4D34); font-weight:600; text-decoration:none; font-size:0.85rem;">
                  <?= e(__('req_help_status_guide_link')) ?> ←
                </a>
              </div>
            <?php endif; ?>
          </div>
        </div>

        <!-- Side Column: New Request CTA + Help Shortcuts (~30%) -->
        <div class="req-shortcuts-col">
          <!-- New Request CTA Card -->
          <a href="<?= url('requester/new-request.php') ?>" class="req-cta-card" aria-label="<?= e(__('req_btn_create_first')) ?>">
            <div class="req-cta-icon-wrap" aria-hidden="true">
              <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                <line x1="12" y1="5" x2="12" y2="19"></line>
                <line x1="5" y1="12" x2="19" y2="12"></line>
              </svg>
            </div>
            <div class="req-cta-content">
              <h4 class="req-cta-title"><?= e(__('req_btn_create_first')) ?></h4>
            </div>
          </a>

          <!-- Saved Beneficiaries Shortcut Card -->
          <a href="<?= url('requester/beneficiaries.php') ?>" class="req-help-card req-beneficiaries-shortcut" style="margin-bottom: 0.75rem;">
            <div class="req-help-icon" aria-hidden="true">
              <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path>
                <circle cx="9" cy="7" r="4"></circle>
                <path d="M23 21v-2a4 4 0 0 0-3-3.87"></path>
                <path d="M16 3.13a4 4 0 0 1 0 7.75"></path>
              </svg>
            </div>
            <div class="req-help-body">
              <h5 class="req-help-title"><?= e(__('beneficiaries_shortcut_title')) ?></h5>
              <span class="req-help-sub"><?= e(__('beneficiaries_shortcut_desc')) ?></span>
            </div>
            <span class="req-help-arrow" aria-hidden="true">
              <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <polyline points="<?= $dir === 'rtl' ? '15 18 9 12 15 6' : '9 18 15 12 9 6' ?>"></polyline>
              </svg>
            </span>
          </a>

          <!-- Help Shortcuts List (Compact Surface Cards) -->
          <div class="req-help-shortcuts">
            <!-- Shortcut 1: How It Works -->
            <a href="<?= url('how-it-works.php') ?>" class="req-help-card">
              <div class="req-help-icon" aria-hidden="true">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                  <path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"></path>
                  <path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z"></path>
                </svg>
              </div>
              <div class="req-help-body">
                <h5 class="req-help-title"><?= e(__('req_help_how_title')) ?></h5>
                <span class="req-help-sub"><?= e(__('req_help_how_sub')) ?></span>
              </div>
              <span class="req-help-arrow" aria-hidden="true">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                  <polyline points="<?= $dir === 'rtl' ? '15 18 9 12 15 6' : '9 18 15 12 9 6' ?>"></polyline>
                </svg>
              </span>
            </a>

            <!-- Shortcut 2: Help Center (Requester Specialized) -->
            <a href="<?= url('requester/help.php') ?>" class="req-help-card">
              <div class="req-help-icon" aria-hidden="true">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                  <circle cx="12" cy="12" r="10"></circle>
                  <path d="M9.09 9a3 3 0 0 1 5.83 1c0 2-3 3-3 3"></path>
                  <line x1="12" y1="17" x2="12.01" y2="17"></line>
                </svg>
              </div>
              <div class="req-help-body">
                <h5 class="req-help-title"><?= e(__('req_nav_help')) ?></h5>
                <span class="req-help-sub"><?= e(__('req_help_faq_sub')) ?></span>
              </div>
              <span class="req-help-arrow" aria-hidden="true">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                  <polyline points="<?= $dir === 'rtl' ? '15 18 9 12 15 6' : '9 18 15 12 9 6' ?>"></polyline>
                </svg>
              </span>
            </a>

            <!-- Shortcut 3: Request Status Guide -->
            <a href="<?= url('requester/help.php#statuses') ?>" class="req-help-card">
              <div class="req-help-icon" aria-hidden="true">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                  <circle cx="12" cy="12" r="10"></circle>
                  <polyline points="12 6 12 12 16 14"></polyline>
                </svg>
              </div>
              <div class="req-help-body">
                <h5 class="req-help-title"><?= e(__('req_help_status_guide_title')) ?></h5>
                <span class="req-help-sub"><?= e(__('req_help_status_guide_sub')) ?></span>
              </div>
              <span class="req-help-arrow" aria-hidden="true">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                  <polyline points="<?= $dir === 'rtl' ? '15 18 9 12 15 6' : '9 18 15 12 9 6' ?>"></polyline>
                </svg>
              </span>
            </a>

            <!-- Shortcut 4: Contact Us -->
            <a href="<?= url('contact.php') ?>" class="req-help-card">
              <div class="req-help-icon" aria-hidden="true">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                  <path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"></path>
                </svg>
              </div>
              <div class="req-help-body">
                <h5 class="req-help-title"><?= e(__('req_help_contact_title')) ?></h5>
                <span class="req-help-sub"><?= e(__('req_help_contact_sub')) ?></span>
              </div>
              <span class="req-help-arrow" aria-hidden="true">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                  <polyline points="<?= $dir === 'rtl' ? '15 18 9 12 15 6' : '9 18 15 12 9 6' ?>"></polyline>
                </svg>
              </span>
            </a>
          </div>
        </div>
      </div>

    </main>
  </div>
</div>

<script src="<?= asset_url('js/requester.js') ?>"></script>
</body>
</html>
