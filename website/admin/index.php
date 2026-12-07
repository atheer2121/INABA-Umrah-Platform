<?php
/**
 * INABA (إنابة) — Admin Portal Dashboard
 * Phase A1: Final Admin Shell + Admin Dashboard
 * Authoritative Visual Reference: Approved Image #1
 * Enforces strict server-side administrator authorization and renders genuine database metrics.
 */

require_once __DIR__ . '/../bootstrap.php';

// Enforce Admin or Supervisor access to the Administrative Review Dashboard
RequireRole::handle(['admin', 'supervisor']);

$adminDashboardService = new AdminDashboardService();
$dashboardData = $adminDashboardService->getDashboardData();

$metrics          = $dashboardData['metrics'];
$statusDist       = $dashboardData['status_distribution'];
$requestTrend     = $dashboardData['request_trend'];
$recentRequests   = $dashboardData['recent_requests'];
$recentPerformers = $dashboardData['recent_performer_applications'];

$adminName = Auth::name() ?? __('admin_role_administrator');
$pageTitle = __('admin_portal_title');
$locale = current_locale();
$dir = current_direction();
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
  <link rel="stylesheet" href="<?= asset_url('css/admin.css') ?>">
</head>
<body class="admin-body">

<div class="admin-shell">
  <!-- 1. Shared Admin Sidebar -->
  <?php require __DIR__ . '/includes/sidebar.php'; ?>

  <!-- 2. Main Viewport -->
  <div class="admin-main-viewport">
    <!-- Shared Admin Topbar -->
    <?php require __DIR__ . '/includes/topbar.php'; ?>

    <!-- Main Content Canvas -->
    <main class="admin-content-canvas" id="mainContent">

      <!-- 4. Compact Kaaba Architectural Banner (Approved Image #1 Reference) -->
      <section class="admin-banner-card" aria-label="<?= e(__('admin_banner_title')) ?>">
        <div class="admin-banner-content">
          <h2 class="admin-banner-title"><?= e(__('admin_banner_title')) ?></h2>
          <p class="admin-banner-sub"><?= e(__('admin_banner_subtitle')) ?></p>
          <div class="admin-banner-accent-line" aria-hidden="true"></div>
        </div>
        <div class="admin-banner-visual" aria-hidden="true">
          <img src="<?= asset_url('images/kaaba-mecca.svg') ?>" alt="" class="admin-banner-kaaba-img">
        </div>
      </section>

      <!-- 5. Primary Dashboard Metrics (6 Genuine Source-Backed Cards) -->
      <section class="admin-metrics-grid" aria-label="<?= e(__('admin_portal_title')) ?>">
        <!-- Card 1: Total Users -->
        <div class="admin-metric-card metric-users">
          <div class="admin-metric-header">
            <span class="admin-metric-label"><?= e(__('admin_metric_total_users')) ?></span>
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
            <div class="admin-metric-value"><?= e($metrics['total_users']['formatted']) ?></div>
            <div class="admin-metric-note"><?= e(__('admin_metric_total_registered')) ?></div>
          </div>
        </div>

        <!-- Card 2: Active Umrah Requests -->
        <div class="admin-metric-card metric-requests">
          <div class="admin-metric-header">
            <span class="admin-metric-label"><?= e(__('admin_metric_active_requests')) ?></span>
            <div class="admin-metric-icon-wrap" aria-hidden="true">
              <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
                <polyline points="14 2 14 8 20 8"></polyline>
                <line x1="16" y1="13" x2="8" y2="13"></line>
                <line x1="16" y1="17" x2="8" y2="17"></line>
                <polyline points="10 9 9 9 8 9"></polyline>
              </svg>
            </div>
          </div>
          <div class="admin-metric-body">
            <div class="admin-metric-value"><?= e($metrics['active_requests']['formatted']) ?></div>
            <div class="admin-metric-note">
              <?= e(str_replace(':count', number_format($metrics['active_requests']['total']), __('admin_metric_total_requests'))) ?>
            </div>
          </div>
        </div>

        <!-- Card 3: Completed Payments -->
        <div class="admin-metric-card metric-payments">
          <div class="admin-metric-header">
            <span class="admin-metric-label"><?= e(__('admin_metric_completed_payments')) ?></span>
            <div class="admin-metric-icon-wrap" aria-hidden="true">
              <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <rect x="2" y="5" width="20" height="14" rx="2"></rect>
                <line x1="2" y1="10" x2="22" y2="10"></line>
              </svg>
            </div>
          </div>
          <div class="admin-metric-body">
            <div class="admin-metric-value"><?= e($metrics['completed_payments']['formatted']) ?></div>
            <div class="admin-metric-note">
              <?php if (!empty($metrics['completed_payments']['note'])): ?>
                <?= e($metrics['completed_payments']['note']) ?>
              <?php else: ?>
                <?= e(__('admin_metric_escrow_secured')) ?>
              <?php endif; ?>
            </div>
          </div>
        </div>

        <!-- Card 4: Issued Completion Certificates -->
        <div class="admin-metric-card metric-certificates">
          <div class="admin-metric-header">
            <span class="admin-metric-label"><?= e(__('admin_metric_certificates')) ?></span>
            <div class="admin-metric-icon-wrap" aria-hidden="true">
              <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <circle cx="12" cy="8" r="7"></circle>
                <polyline points="8.21 13.89 7 23 12 20 17 23 15.79 13.88"></polyline>
              </svg>
            </div>
          </div>
          <div class="admin-metric-body">
            <div class="admin-metric-value"><?= e($metrics['completion_certificates']['formatted']) ?></div>
            <div class="admin-metric-note"><?= e(__('admin_metric_total_certified')) ?></div>
          </div>
        </div>

        <!-- Card 5: Performer Applications -->
        <div class="admin-metric-card metric-performers">
          <div class="admin-metric-header">
            <span class="admin-metric-label"><?= e(__('admin_metric_performer_apps')) ?></span>
            <div class="admin-metric-icon-wrap" aria-hidden="true">
              <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <path d="M16 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path>
                <circle cx="8.5" cy="7" r="4"></circle>
                <polyline points="17 11 19 13 23 9"></polyline>
              </svg>
            </div>
          </div>
          <div class="admin-metric-body">
            <div class="admin-metric-value"><?= e($metrics['performer_applications']['formatted']) ?></div>
            <div class="admin-metric-note">
              <?= e(str_replace(':count', number_format($metrics['performer_applications']['pending_review']), __('admin_metric_pending_review'))) ?>
            </div>
          </div>
        </div>

        <!-- Card 6: Assignments -->
        <div class="admin-metric-card metric-assignments">
          <div class="admin-metric-header">
            <span class="admin-metric-label"><?= e(__('admin_metric_assignments')) ?></span>
            <div class="admin-metric-icon-wrap" aria-hidden="true">
              <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <path d="M10 13a5 5 0 0 0 7.54.54l3-3a5 5 0 0 0-7.07-7.07l-1.72 1.71"></path>
                <path d="M14 11a5 5 0 0 0-7.54-.54l-3 3a5 5 0 0 0 7.07 7.07l1.71-1.71"></path>
              </svg>
            </div>
          </div>
          <div class="admin-metric-body">
            <div class="admin-metric-value"><?= e($metrics['assignments']['formatted']) ?></div>
            <div class="admin-metric-note">
              <?= e(str_replace(':count', number_format($metrics['assignments']['active']), __('admin_metric_active_assignments'))) ?>
            </div>
          </div>
        </div>
      </section>

      <!-- 6. Analytics Section (Status Distribution + 30-Day Trend) -->
      <section class="admin-analytics-grid">
        
        <!-- Left / Right 1: Umrah Requests Status Distribution -->
        <div class="admin-chart-card admin-status-distribution-card">
          <div class="admin-chart-header">
            <h3 class="admin-chart-title"><?= e(__('admin_chart_status_title')) ?></h3>
          </div>

          <div class="admin-chart-body admin-donut-layout">
            <?php
            $donutColors = [
                '#0E4D34', '#C59B27', '#2563EB', '#059669', '#D97706',
                '#DC2626', '#4B5563', '#7C3AED', '#0891B2', '#64748B'
            ];
            $totalReq = $statusDist['total'];
            $circumference = 2 * M_PI * 68; // r = 68
            $offsetAccumulator = 0;
            ?>

            <?php if ($totalReq > 0): ?>
              <!-- SVG Donut Chart -->
              <div class="admin-donut-wrapper">
                <svg class="admin-donut-svg" viewBox="0 0 180 180" width="180" height="180" aria-hidden="true">
                  <!-- Background Track -->
                  <circle cx="90" cy="90" r="68" fill="none" stroke="var(--admin-border-subtle, #e2e8f0)" stroke-width="22" />
                  
                  <?php foreach ($statusDist['items'] as $index => $item): 
                    $slicePct = $item['percentage'] / 100;
                    $dashLength = $slicePct * $circumference;
                    $dashSpace  = $circumference - $dashLength;
                    $color = $donutColors[$index % count($donutColors)];
                    $currentOffset = $offsetAccumulator;
                    $offsetAccumulator += $dashLength;
                  ?>
                    <circle 
                      cx="90" 
                      cy="90" 
                      r="68" 
                      fill="none" 
                      stroke="<?= e($color) ?>" 
                      stroke-width="22" 
                      stroke-dasharray="<?= sprintf('%.2f %.2f', $dashLength, $dashSpace) ?>" 
                      stroke-dashoffset="<?= sprintf('%.2f', -$currentOffset) ?>"
                      transform="rotate(-90 90 90)" 
                    />
                  <?php endforeach; ?>
                </svg>

                <div class="admin-donut-center-info">
                  <span class="admin-donut-center-count"><?= number_format($totalReq) ?></span>
                  <span class="admin-donut-center-label"><?= e(__('admin_chart_status_total')) ?></span>
                </div>
              </div>

              <!-- Status Items Legend List -->
              <div class="admin-donut-legend">
                <?php foreach ($statusDist['items'] as $index => $item): 
                  $color = $donutColors[$index % count($donutColors)];
                ?>
                  <div class="admin-legend-item">
                    <div class="admin-legend-label-wrap">
                      <span class="admin-legend-dot" style="background-color: <?= e($color) ?>;" aria-hidden="true"></span>
                      <span class="admin-legend-label"><?= e($item['label']) ?></span>
                    </div>
                    <div class="admin-legend-values">
                      <strong class="admin-legend-count"><?= number_format($item['count']) ?></strong>
                      <span class="admin-legend-pct"><?= sprintf('%.1f%%', $item['percentage']) ?></span>
                    </div>
                  </div>
                <?php endforeach; ?>
              </div>

            <?php else: ?>
              <div class="admin-empty-chart-state">
                <svg width="40" height="40" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                  <circle cx="12" cy="12" r="10"></circle>
                  <line x1="12" y1="8" x2="12" y2="12"></line>
                  <line x1="12" y1="16" x2="12.01" y2="16"></line>
                </svg>
                <p><?= e(__('admin_chart_no_data')) ?></p>
              </div>
            <?php endif; ?>
          </div>
        </div>

        <!-- Left / Right 2: 30-Day Request Trend Line Chart -->
        <div class="admin-chart-card admin-trend-card">
          <div class="admin-chart-header">
            <h3 class="admin-chart-title"><?= e(__('admin_chart_trend_title')) ?></h3>
          </div>

          <div class="admin-chart-body admin-trend-body">
            <?php
            $timeline = $requestTrend['timeline'];
            $maxCount = max(5, $requestTrend['max_count']);
            $chartWidth = 560;
            $chartHeight = 180;
            $padX = 40;
            $padY = 25;
            $usableWidth = $chartWidth - ($padX * 2);
            $usableHeight = $chartHeight - ($padY * 2);
            $totalPoints = count($timeline);

            $pathPoints = [];
            $circlePoints = [];

            foreach ($timeline as $idx => $point) {
                $x = $padX + ($idx * ($usableWidth / max(1, $totalPoints - 1)));
                $y = $chartHeight - $padY - (($point['count'] / $maxCount) * $usableHeight);
                $pathPoints[] = sprintf('%.1f,%.1f', $x, $y);
                $circlePoints[] = [
                    'x'     => $x,
                    'y'     => $y,
                    'count' => $point['count'],
                    'label' => $point['label'],
                    'date'  => $point['date'],
                ];
            }
            $linePathData = 'M ' . implode(' L ', $pathPoints);
            $areaPathData = $linePathData . sprintf(' L %.1f,%.1f L %.1f,%.1f Z', $chartWidth - $padX, $chartHeight - $padY, $padX, $chartHeight - $padY);
            ?>

            <div class="admin-trend-svg-container">
              <svg class="admin-trend-svg" viewBox="0 0 <?= $chartWidth ?> <?= $chartHeight ?>" preserveAspectRatio="none" aria-hidden="true">
                <defs>
                  <linearGradient id="trendAreaGradient" x1="0" y1="0" x2="0" y2="1">
                    <stop offset="0%" stop-color="#0E4D34" stop-opacity="0.25" />
                    <stop offset="100%" stop-color="#0E4D34" stop-opacity="0.0" />
                  </linearGradient>
                </defs>

                <!-- Horizontal Grid Lines -->
                <line x1="<?= $padX ?>" y1="<?= $chartHeight - $padY ?>" x2="<?= $chartWidth - $padX ?>" y2="<?= $chartHeight - $padY ?>" stroke="var(--admin-border-subtle, #e2e8f0)" stroke-width="1" />
                <line x1="<?= $padX ?>" y1="<?= $chartHeight - $padY - ($usableHeight * 0.5) ?>" x2="<?= $chartWidth - $padX ?>" y2="<?= $chartHeight - $padY - ($usableHeight * 0.5) ?>" stroke="var(--admin-border-subtle, #e2e8f0)" stroke-dasharray="4 4" stroke-width="1" />
                <line x1="<?= $padX ?>" y1="<?= $padY ?>" x2="<?= $chartWidth - $padX ?>" y2="<?= $padY ?>" stroke="var(--admin-border-subtle, #e2e8f0)" stroke-dasharray="4 4" stroke-width="1" />

                <!-- Filled Area Under Curve -->
                <path d="<?= $areaPathData ?>" fill="url(#trendAreaGradient)" />

                <!-- Trend Line -->
                <path d="<?= $linePathData ?>" fill="none" stroke="#0E4D34" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" />

                <!-- Key Data Point Markers -->
                <?php foreach ($circlePoints as $idx => $pt): ?>
                  <?php if ($pt['count'] > 0 || $idx % 5 === 0): ?>
                    <circle cx="<?= sprintf('%.1f', $pt['x']) ?>" cy="<?= sprintf('%.1f', $pt['y']) ?>" r="3.5" fill="#0E4D34" stroke="#ffffff" stroke-width="1.5">
                      <title><?= e($pt['date']) ?>: <?= number_format($pt['count']) ?></title>
                    </circle>
                  <?php endif; ?>
                <?php endforeach; ?>
              </svg>

              <!-- X-Axis Milestone Dates -->
              <div class="admin-trend-milestones">
                <?php 
                $sampleIndexes = [0, 7, 14, 21, 29];
                foreach ($sampleIndexes as $sampleIdx): 
                  if (isset($timeline[$sampleIdx])):
                ?>
                  <span class="admin-trend-milestone-tag"><?= e($timeline[$sampleIdx]['label']) ?></span>
                <?php 
                  endif;
                endforeach; 
                ?>
              </div>
            </div>
          </div>
        </div>

      </section>

      <!-- 7. Recent Data Records (Umrah Requests + Performer Applications) -->
      <section class="admin-tables-grid">

        <!-- Table 1: Recent Umrah Requests -->
        <div class="admin-table-card">
          <div class="admin-table-header">
            <h3 class="admin-table-title"><?= e(__('admin_recent_requests_title')) ?></h3>
          </div>

          <div class="admin-table-body">
            <?php if (!empty($recentRequests)): ?>
              <!-- Desktop Table View -->
              <div class="admin-table-responsive">
                <table class="admin-table">
                  <thead>
                    <tr>
                      <th scope="col"><?= e(__('admin_th_request_number')) ?></th>
                      <th scope="col"><?= e(__('admin_th_beneficiary')) ?></th>
                      <th scope="col"><?= e(__('admin_th_created_at')) ?></th>
                      <th scope="col"><?= e(__('admin_th_status')) ?></th>
                    </tr>
                  </thead>
                  <tbody>
                    <?php foreach ($recentRequests as $req): ?>
                      <tr>
                        <td class="admin-td-code"><?= e($req['request_number']) ?></td>
                        <td class="admin-td-beneficiary">
                          <span class="admin-user-pill">
                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                              <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path>
                              <circle cx="12" cy="7" r="4"></circle>
                            </svg>
                            <span><?= e($req['beneficiary_name']) ?></span>
                          </span>
                        </td>
                        <td class="admin-td-date"><?= e(format_datetime($req['created_at'])) ?></td>
                        <td>
                          <span class="badge <?= e(request_status_badge_class($req['current_status'])) ?>">
                            <?= e(request_status_name($req['current_status'])) ?>
                          </span>
                        </td>
                      </tr>
                    <?php endforeach; ?>
                  </tbody>
                </table>
              </div>

              <!-- Mobile Stacked Card View (Hidden on desktop via CSS) -->
              <div class="admin-mobile-cards-list">
                <?php foreach ($recentRequests as $req): ?>
                  <div class="admin-mobile-item-card">
                    <div class="admin-mobile-card-top">
                      <strong class="admin-td-code"><?= e($req['request_number']) ?></strong>
                      <span class="badge <?= e(request_status_badge_class($req['current_status'])) ?>">
                        <?= e(request_status_name($req['current_status'])) ?>
                      </span>
                    </div>
                    <div class="admin-mobile-card-row">
                      <span class="admin-mobile-label"><?= e(__('admin_th_beneficiary')) ?>:</span>
                      <span class="admin-mobile-value"><?= e($req['beneficiary_name']) ?></span>
                    </div>
                    <div class="admin-mobile-card-row">
                      <span class="admin-mobile-label"><?= e(__('admin_th_created_at')) ?>:</span>
                      <span class="admin-mobile-value"><?= e(format_datetime($req['created_at'])) ?></span>
                    </div>
                  </div>
                <?php endforeach; ?>
              </div>

            <?php else: ?>
              <div class="admin-empty-table-state">
                <svg width="36" height="36" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                  <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
                  <polyline points="14 2 14 8 20 8"></polyline>
                </svg>
                <p><?= e(__('admin_empty_recent_requests')) ?></p>
              </div>
            <?php endif; ?>
          </div>
        </div>

        <!-- Table 2: Recent Performer Applications -->
        <div class="admin-table-card">
          <div class="admin-table-header">
            <h3 class="admin-table-title"><?= e(__('admin_recent_performers_title')) ?></h3>
          </div>

          <div class="admin-table-body">
            <?php if (!empty($recentPerformers)): ?>
              <!-- Desktop Table View -->
              <div class="admin-table-responsive">
                <table class="admin-table">
                  <thead>
                    <tr>
                      <th scope="col"><?= e(__('admin_th_applicant')) ?></th>
                      <th scope="col"><?= e(__('admin_th_submitted_at')) ?></th>
                      <th scope="col"><?= e(__('admin_th_status')) ?></th>
                    </tr>
                  </thead>
                  <tbody>
                    <?php foreach ($recentPerformers as $perf): ?>
                      <tr>
                        <td class="admin-td-beneficiary">
                          <span class="admin-user-pill">
                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                              <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path>
                              <circle cx="12" cy="7" r="4"></circle>
                            </svg>
                            <span><?= e($perf['applicant_name']) ?></span>
                          </span>
                        </td>
                        <td class="admin-td-date"><?= e(format_datetime($perf['created_at'])) ?></td>
                        <td>
                          <span class="badge <?= e(performer_application_status_badge_class($perf['application_status'])) ?>">
                            <?= e(performer_application_status_name($perf['application_status'])) ?>
                          </span>
                        </td>
                      </tr>
                    <?php endforeach; ?>
                  </tbody>
                </table>
              </div>

              <!-- Mobile Stacked Card View (Hidden on desktop via CSS) -->
              <div class="admin-mobile-cards-list">
                <?php foreach ($recentPerformers as $perf): ?>
                  <div class="admin-mobile-item-card">
                    <div class="admin-mobile-card-top">
                      <strong class="admin-mobile-value"><?= e($perf['applicant_name']) ?></strong>
                      <span class="badge <?= e(performer_application_status_badge_class($perf['application_status'])) ?>">
                        <?= e(performer_application_status_name($perf['application_status'])) ?>
                      </span>
                    </div>
                    <div class="admin-mobile-card-row">
                      <span class="admin-mobile-label"><?= e(__('admin_th_submitted_at')) ?>:</span>
                      <span class="admin-mobile-value"><?= e(format_datetime($perf['created_at'])) ?></span>
                    </div>
                  </div>
                <?php endforeach; ?>
              </div>

            <?php else: ?>
              <div class="admin-empty-table-state">
                <svg width="36" height="36" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                  <path d="M16 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path>
                  <circle cx="8.5" cy="7" r="4"></circle>
                </svg>
                <p><?= e(__('admin_empty_recent_performers')) ?></p>
              </div>
            <?php endif; ?>
          </div>
        </div>

      </section>

    </main>
  </div>
</div>

<script src="<?= asset_url('js/admin.js') ?>"></script>
</body>
</html>
