<?php
/**
 * INABA (إنابة) — Performer Portal Achievements
 * "سجل الإنجازات"
 *
 * Displays only authentic, verified metrics and completed Umrah records
 * belonging strictly to the authenticated performer.
 * Strictly 3NF schema compliant: Beneficiary name from `beneficiaries.full_name`.
 */

require_once __DIR__ . '/../bootstrap.php';

// Strict Performer Authorization
$performerProfile = RequirePerformer::handle();
$userId = Auth::id();

$locale = current_locale();
$dir    = current_direction();

$service = new PerformerAchievementsService();
$page    = max(1, (int)($_GET['page'] ?? 1));
$perPage = 10;

$pageData = $service->getAchievementsPageData($userId, $page, $perPage);
$metrics  = $pageData['metrics'];
$history  = $pageData['history'];
$items    = $history['items'];
$total    = $history['total'];
$totalPages = $history['total_pages'];

$flashSuccess = Session::getFlash('success');
$flashError   = Session::getFlash('error');

$topbarTitle = __('perf_nav_achievements', 'سجل الإنجازات');
?>
<!DOCTYPE html>
<html lang="<?= e($locale) ?>" dir="<?= e($dir) ?>" data-theme="light">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= e(__('perf_nav_achievements', 'سجل الإنجازات')) ?> — <?= e(__('app_name', 'إنابة')) ?></title>
  <link rel="icon" type="image/x-icon" href="<?= asset_url('images/favicon/favicon.ico') ?>">
  <link rel="icon" type="image/png" sizes="32x32" href="<?= asset_url('images/favicon/favicon-32x32.png') ?>">
  <link rel="apple-touch-icon" href="<?= asset_url('images/favicon/apple-touch-icon.png') ?>">
  <meta name="description" content="<?= e(__('perf_achievements_subtitle', 'استعراض العمرات المنجزة، مراحل المناسك المكتملة، وتوثيقات الشهادات الصادرة باسمك')) ?>">
  <meta name="robots" content="noindex, nofollow">

  <!-- Google Fonts: Cairo (Arabic) & Inter (English) -->
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;500;600;700;800&family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">

  <script>
    (function() {
      try {
        const savedTheme = localStorage.getItem('inaba_theme');
        if (savedTheme === 'dark' || (!savedTheme && window.matchMedia('(prefers-color-scheme: dark)').matches)) {
          document.documentElement.setAttribute('data-theme', 'dark');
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
        <!-- 1. Breadcrumb Navigation Bar -->
        <nav class="perf-breadcrumb-bar" aria-label="<?= e(__('breadcrumb', 'مسار التنقل')) ?>">
          <div class="perf-breadcrumb-list">
            <a href="<?= url('performer/index.php') ?>" class="perf-breadcrumb-link" title="<?= e(__('nav_dashboard', 'الرئيسية')) ?>">
              <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"></path>
                <polyline points="9 22 9 12 15 12 15 22"></polyline>
              </svg>
            </a>
            <span class="perf-breadcrumb-sep"><?= ($dir === 'rtl') ? '‹' : '›' ?></span>
            <span class="perf-breadcrumb-current" aria-current="page">
              <?= e(__('perf_nav_achievements', 'سجل الإنجازات')) ?>
            </span>
          </div>
        </nav>

        <!-- Flash Feedback Notifications -->
        <?php if ($flashSuccess): ?>
          <div class="perf-alert perf-alert-success" role="alert">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
              <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path>
              <polyline points="22 4 12 14.01 9 11.01"></polyline>
            </svg>
            <span><?= e($flashSuccess) ?></span>
          </div>
        <?php endif; ?>

        <?php if ($flashError): ?>
          <div class="perf-alert perf-alert-error" role="alert">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
              <circle cx="12" cy="12" r="10"></circle>
              <line x1="12" y1="8" x2="12" y2="12"></line>
              <line x1="12" y1="16" x2="12.01" y2="16"></line>
            </svg>
            <span><?= e($flashError) ?></span>
          </div>
        <?php endif; ?>

        <!-- 2. Hero Banner (Approved Kaaba Architecture) -->
        <section class="perf-hero-card" aria-label="<?= e(__('perf_achievements_title', 'سجل الإنجازات')) ?>">
          <div class="perf-hero-text">
            <h1 class="perf-hero-greeting">
              <span><?= e(__('perf_achievements_title', 'سجل الإنجازات')) ?></span>
              <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="#C5A869" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <circle cx="12" cy="8" r="7"></circle>
                <polyline points="8.21 13.89 7 23 12 20 17 23 15.79 13.88"></polyline>
              </svg>
            </h1>
            <p class="perf-hero-desc">
              <?= e(__('perf_achievements_subtitle', 'استعراض العمرات المنجزة، مراحل المناسك المكتملة، وتوثيقات الشهادات الصادرة باسمك')) ?>
            </p>
          </div>

          <!-- Hero Architectural Sacred Emblem -->
          <div class="perf-hero-image-wrap" aria-hidden="true">
            <div class="perf-kaaba-emblem-badge">
              <svg width="68" height="68" viewBox="0 0 68 68" fill="none" xmlns="http://www.w3.org/2000/svg">
                <rect x="14" y="20" width="40" height="40" rx="3" fill="#0E2018" stroke="#C5A869" stroke-width="2"/>
                <rect x="14" y="27" width="40" height="6" fill="#C5A869"/>
                <rect x="30" y="38" width="8" height="22" rx="1" fill="#C5A869"/>
                <circle cx="34" cy="14" r="5" fill="#C5A869" fill-opacity="0.3"/>
                <circle cx="34" cy="14" r="2.5" fill="#C5A869"/>
              </svg>
            </div>
          </div>
        </section>

        <!-- 3. Real 4-Card Achievement Metrics Row -->
        <section class="perf-metrics-grid perf-metrics-grid-4" aria-label="<?= e(__('perf_achievements_title', 'سجل الإنجازات')) ?>">
          <!-- Metric 1: Completed Umrahs -->
          <div class="perf-metric-card">
            <div class="perf-metric-icon-box perf-tint-<?= e($metrics['completed_umrahs']['tint']) ?>" aria-hidden="true">
              <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path>
                <polyline points="22 4 12 14.01 9 11.01"></polyline>
              </svg>
            </div>
            <div class="perf-metric-title"><?= e($metrics['completed_umrahs']['label']) ?></div>
            <div class="perf-metric-value"><?= number_format($metrics['completed_umrahs']['count']) ?></div>
            <div class="perf-metric-note"><?= e($metrics['completed_umrahs']['note']) ?></div>
          </div>

          <!-- Metric 2: Completed Ritual Stages -->
          <div class="perf-metric-card">
            <div class="perf-metric-icon-box perf-tint-<?= e($metrics['completed_steps']['tint']) ?>" aria-hidden="true">
              <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                <polygon points="12 2 2 7 12 12 22 7 12 2"></polygon>
                <polyline points="2 17 12 22 22 17"></polyline>
                <polyline points="2 12 12 17 22 12"></polyline>
              </svg>
            </div>
            <div class="perf-metric-title"><?= e($metrics['completed_steps']['label']) ?></div>
            <div class="perf-metric-value"><?= number_format($metrics['completed_steps']['count']) ?></div>
            <div class="perf-metric-note"><?= e($metrics['completed_steps']['note']) ?></div>
          </div>

          <!-- Metric 3: Verified Evidence -->
          <div class="perf-metric-card">
            <div class="perf-metric-icon-box perf-tint-<?= e($metrics['verified_evidences']['tint']) ?>" aria-hidden="true">
              <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                <path d="M23 19a2 2 0 0 1-2 2H3a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h4l2-3h6l2 3h4a2 2 0 0 1 2 2z"></path>
                <circle cx="12" cy="13" r="4"></circle>
              </svg>
            </div>
            <div class="perf-metric-title"><?= e($metrics['verified_evidences']['label']) ?></div>
            <div class="perf-metric-value"><?= number_format($metrics['verified_evidences']['count']) ?></div>
            <div class="perf-metric-note"><?= e($metrics['verified_evidences']['note']) ?></div>
          </div>

          <!-- Metric 4: Certificates Issued -->
          <div class="perf-metric-card">
            <div class="perf-metric-icon-box perf-tint-<?= e($metrics['certificates_issued']['tint']) ?>" aria-hidden="true">
              <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                <circle cx="12" cy="8" r="7"></circle>
                <polyline points="8.21 13.89 7 23 12 20 17 23 15.79 13.88"></polyline>
              </svg>
            </div>
            <div class="perf-metric-title"><?= e($metrics['certificates_issued']['label']) ?></div>
            <div class="perf-metric-value"><?= number_format($metrics['certificates_issued']['count']) ?></div>
            <div class="perf-metric-note"><?= e($metrics['certificates_issued']['note']) ?></div>
          </div>
        </section>

        <!-- 4. Real Achievement Summary Card -->
        <section class="perf-achieve-summary-box" aria-label="<?= e(__('perf_achieve_summary_title', 'ملخص العطاء والإنجاز')) ?>">
          <div class="perf-achieve-summary-content">
            <h2 class="perf-achieve-summary-title">
              <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="color: var(--perf-gold-primary);" aria-hidden="true">
                <path d="M12 2l3.09 6.26L22 9.27l-5 4.87 1.18 6.88L12 17.77l-6.18 3.25L7 14.14 2 9.27l6.91-1.01L12 2z"></path>
              </svg>
              <span><?= e(__('perf_achieve_summary_title', 'ملخص العطاء والإنجاز')) ?></span>
            </h2>
            <p class="perf-achieve-summary-text">
              <?= e(__('perf_achieve_summary_desc', 'سجل موثق يجسد أمانتك وإخلاصك في أداء مناسك العمرة بالإنابة نيابة عن المستفيدين وفق الهدي النبوي الشريف.')) ?>
            </p>
          </div>

          <div class="perf-achieve-summary-badge" style="flex-shrink: 0;">
            <span class="perf-cert-badge-active" style="padding: 0.5rem 1rem; font-size: 0.88rem;">
              <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"></path>
              </svg>
              <span><?= e(__('perf_approved_badge', 'مؤدي عمرة معتمد ومؤهل')) ?></span>
            </span>
          </div>
        </section>

        <!-- 5. Main Achievements History (Completed Umrahs) -->
        <section class="perf-card" aria-label="<?= e(__('perf_achieve_history_title', 'العمرات المنجزة')) ?>">
          <div class="perf-card-header">
            <div class="perf-card-title-group">
              <h2 class="perf-card-title">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="perf-title-icon" aria-hidden="true">
                  <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path>
                  <polyline points="22 4 12 14.01 9 11.01"></polyline>
                </svg>
                <span><?= e(__('perf_achieve_history_title', 'العمرات المنجزة')) ?></span>
                <span class="perf-badge-count"><?= number_format($total) ?></span>
              </h2>
              <p class="perf-card-subtitle"><?= e(__('perf_achieve_history_subtitle', 'قائمة بكافة تكليفات العمرة التي أتممتها بنجاح مع بيانات الشهادات والإثباتات')) ?></p>
            </div>
          </div>

          <?php if (empty($items)): ?>
            <!-- Premium Empty State -->
            <div class="perf-empty-state">
              <div class="perf-empty-icon-wrap" aria-hidden="true">
                <svg width="34" height="34" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                  <circle cx="12" cy="8" r="7"></circle>
                  <polyline points="8.21 13.89 7 23 12 20 17 23 15.79 13.88"></polyline>
                </svg>
              </div>
              <h3 class="perf-empty-title"><?= e(__('perf_achieve_empty_title', 'لا توجد عمرات منجزة بعد')) ?></h3>
              <p class="perf-empty-desc"><?= e(__('perf_achieve_empty_desc', 'ستظهر إنجازاتك هنا بعد إتمام أول عمرة بالإنابة واعتمادها.')) ?></p>
            </div>
          <?php else: ?>
            <!-- Completed Umrahs List -->
            <div class="perf-assignments-list">
              <?php foreach ($items as $item): ?>
                <?php
                  $condLabel = beneficiary_condition_name($item['beneficiary_condition'] ?? '');
                  $cert = $item['cert_status'];

                  $modalJson = json_encode([
                      'assignment_id'        => (int)$item['assignment_id'],
                      'request_number'       => $item['request_number'],
                      'assignment_status'    => $item['assignment_status'],
                      'status_name'          => __('admin_assign_st_completed', 'مكتملة بنجاح'),
                      'beneficiary_name'     => $item['beneficiary_name'],
                      'condition_name'       => $condLabel,
                      'requester_name'       => $item['requester_name'] ?? '—',
                      'assigned_at'          => format_datetime($item['assigned_at']),
                      'completed_at'         => !empty($item['completed_at']) ? format_datetime($item['completed_at']) : '—',
                      'proxy_reason'         => $item['proxy_reason'] ?? '',
                      'special_supplications'=> $item['special_supplications'] ?? '',
                      'has_certificate'      => $cert['has_certificate'],
                      'certificate_number'   => $cert['certificate_number'] ?? '',
                      'certificate_issued_at'=> $cert['issued_at'] ?? '',
                      'completed_steps'      => (int)$item['completed_steps_count'],
                      'verified_evidences'   => (int)$item['verified_evidences_count'],
                  ], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE);
                ?>
                <article class="perf-assignment-row">
                  <!-- 1. Actions / Details Col -->
                  <div class="perf-row-action-col" style="gap: 0.5rem; display: flex; align-items: center;">
                    <button type="button" class="perf-btn-details perf-trigger-details" data-assignment='<?= e($modalJson) ?>'>
                      <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path>
                        <circle cx="12" cy="12" r="3"></circle>
                      </svg>
                      <span><?= e(__('perf_btn_view_details', 'عرض التفاصيل')) ?></span>
                    </button>

                    <?php if ($cert['has_certificate'] && !empty($cert['pdf_path'])): ?>
                      <a href="<?= url('performer/certificate.php?id=' . (int)$cert['certificate_id']) ?>" target="_blank" rel="noopener noreferrer" class="perf-cert-btn" title="<?= e(__('perf_achieve_btn_view_cert', 'عرض الشهادة')) ?>">
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                          <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
                          <polyline points="14 2 14 8 20 8"></polyline>
                          <line x1="12" y1="18" x2="12" y2="12"></line>
                          <line x1="9" y1="15" x2="15" y2="15"></line>
                        </svg>
                        <span><?= e(__('perf_achieve_btn_view_cert', 'عرض الشهادة')) ?></span>
                      </a>
                    <?php endif; ?>
                  </div>

                  <!-- 2. Certificate Status -->
                  <div class="perf-row-date-col">
                    <div class="perf-col-label"><?= e(__('perf_achieve_metric_certificates', 'الشهادات الصادرة')) ?></div>
                    <div>
                      <span class="<?= e($cert['class']) ?>">
                        <?php if ($cert['has_certificate']): ?>
                          <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <polyline points="20 6 9 17 4 12"></polyline>
                          </svg>
                        <?php else: ?>
                          <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <circle cx="12" cy="12" r="10"></circle>
                            <line x1="12" y1="8" x2="12" y2="12"></line>
                            <line x1="12" y1="16" x2="12.01" y2="16"></line>
                          </svg>
                        <?php endif; ?>
                        <span><?= e($cert['label']) ?></span>
                      </span>
                    </div>
                  </div>

                  <!-- 3. Completion Date -->
                  <div class="perf-row-date-col">
                    <div class="perf-col-label"><?= e(__('perf_achieve_completion_date', 'تاريخ الإنجاز')) ?></div>
                    <div class="perf-col-value perf-date-text">
                      <span dir="ltr"><?= e($item['completed_date']) ?></span>
                      <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="perf-col-icon-subtle" aria-hidden="true">
                        <rect x="3" y="4" width="18" height="18" rx="2" ry="2"></rect>
                        <line x1="16" y1="2" x2="16" y2="6"></line>
                        <line x1="8" y1="2" x2="8" y2="6"></line>
                        <line x1="3" y1="10" x2="21" y2="10"></line>
                      </svg>
                    </div>
                  </div>

                  <!-- 4. Beneficiary Details (STRICT SCHEMA COMPLIANCE: beneficiaries.full_name) -->
                  <div class="perf-row-beneficiary-col">
                    <div class="perf-col-label"><?= e(__('perf_lbl_beneficiary', 'اسم المستفيد')) ?></div>
                    <div class="perf-col-value">
                      <span><?= e($item['beneficiary_name']) ?></span>
                      <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="color: #3B82F6;" aria-hidden="true">
                        <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path>
                        <circle cx="12" cy="7" r="4"></circle>
                      </svg>
                    </div>
                    <?php if (!empty($condLabel)): ?>
                      <span class="perf-condition-chip"><?= e($condLabel) ?></span>
                    <?php endif; ?>
                  </div>

                  <!-- 5. Request Number -->
                  <div class="perf-row-req-col">
                    <div class="perf-col-label"><?= e(__('perf_lbl_request_num', 'رقم الطلب')) ?></div>
                    <span class="perf-req-code" dir="ltr"><?= e($item['request_number']) ?></span>
                  </div>

                  <!-- 6. Status Badge: Completed -->
                  <div class="perf-row-status-col">
                    <span class="perf-status-pill perf-status-green">
                      <span><?= e(__('admin_assign_st_completed', 'مكتملة بنجاح')) ?></span>
                      <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <polyline points="20 6 9 17 4 12"></polyline>
                      </svg>
                    </span>
                  </div>
                </article>
              <?php endforeach; ?>
            </div>

            <!-- Pagination Bar -->
            <?php if ($totalPages > 1): ?>
              <div class="perf-ec-pagination-bar" style="margin-top: 1.5rem; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 1rem;">
                <div class="perf-pagination-info" style="font-size: 0.88rem; color: var(--perf-text-muted);">
                  <?= strtr(__('pagination_page_info', 'صفحة :page من :total'), [':page' => (string)$page, ':total' => (string)$totalPages]) ?>
                </div>

                <div class="perf-pagination-btns" style="display: flex; gap: 0.5rem;">
                  <?php if ($page > 1): ?>
                    <a href="?page=<?= ($page - 1) ?>" class="perf-btn-outline-full" style="width: auto; padding: 0.45rem 1rem;">
                      <?= ($dir === 'rtl') ? '› السابق' : '‹ Previous' ?>
                    </a>
                  <?php endif; ?>

                  <?php if ($page < $totalPages): ?>
                    <a href="?page=<?= ($page + 1) ?>" class="perf-btn-outline-full" style="width: auto; padding: 0.45rem 1rem;">
                      <?= ($dir === 'rtl') ? 'التالي ‹' : 'Next ›' ?>
                    </a>
                  <?php endif; ?>
                </div>
              </div>
            <?php endif; ?>
          <?php endif; ?>
        </section>
      </main>
    </div>
  </div>

  <!-- Completed Umrah Details Modal Dialog -->
  <div class="perf-modal-backdrop" id="perfAssignmentModal" role="dialog" aria-modal="true" aria-labelledby="modalTitle">
    <div class="perf-modal-card">
      <div class="perf-modal-header">
        <h3 class="perf-modal-title" id="modalTitle"><?= e(__('perf_modal_details_title', 'تفاصيل التكليف، بيانات المستفيد، والأدعية المخصصة')) ?></h3>
        <button type="button" class="perf-modal-close-btn" id="perfModalCloseBtn" aria-label="<?= e(__('perf_modal_close', 'إغلاق النافذة')) ?>">
          <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <line x1="18" y1="6" x2="6" y2="18"></line>
            <line x1="6" y1="6" x2="18" y2="18"></line>
          </svg>
        </button>
      </div>

      <div class="perf-modal-body">
        <div class="perf-modal-grid">
          <div class="perf-modal-field">
            <span class="perf-modal-lbl"><?= e(__('perf_lbl_request_num', 'رقم الطلب')) ?></span>
            <span class="perf-modal-val" id="modalReqNumber" style="font-family: monospace;">—</span>
          </div>
          <div class="perf-modal-field">
            <span class="perf-modal-lbl"><?= e(__('admin_assign_th_status', 'حالة الإسناد')) ?></span>
            <span class="perf-modal-val" id="modalStatus">—</span>
          </div>
          <div class="perf-modal-field">
            <span class="perf-modal-lbl"><?= e(__('perf_lbl_beneficiary', 'اسم المستفيد')) ?></span>
            <span class="perf-modal-val" id="modalBeneficiary">—</span>
          </div>
          <div class="perf-modal-field">
            <span class="perf-modal-lbl"><?= e(__('perf_lbl_requester', 'مقدم الطلب')) ?></span>
            <span class="perf-modal-val" id="modalRequester">—</span>
          </div>
          <div class="perf-modal-field">
            <span class="perf-modal-lbl"><?= e(__('perf_lbl_assigned_date', 'تاريخ الإسناد')) ?></span>
            <span class="perf-modal-val" id="modalAssignedAt" dir="ltr">—</span>
          </div>
          <div class="perf-modal-field">
            <span class="perf-modal-lbl"><?= e(__('perf_achieve_completion_date', 'تاريخ الإنجاز')) ?></span>
            <span class="perf-modal-val" id="modalCompletedAt" dir="ltr">—</span>
          </div>
          <div class="perf-modal-field">
            <span class="perf-modal-lbl"><?= e(__('perf_achieve_metric_certificates', 'الشهادات الصادرة')) ?></span>
            <span class="perf-modal-val" id="modalCertificate">—</span>
          </div>
          <div class="perf-modal-field">
            <span class="perf-modal-lbl"><?= e(__('perf_achieve_metric_verified_evidence', 'الأدلة المعتمدة')) ?></span>
            <span class="perf-modal-val" id="modalEvidence">—</span>
          </div>
        </div>

        <div class="perf-modal-field perf-modal-full" id="modalProxyReasonField">
          <span class="perf-modal-lbl"><?= e(__('perf_modal_proxy_reason', 'مسوغات الإنابة وظروف المستفيد')) ?></span>
          <div class="perf-modal-box" id="modalProxyReason">—</div>
        </div>

        <div class="perf-modal-field perf-modal-full" id="modalSpecialSupplicationsField">
          <span class="perf-modal-lbl"><?= e(__('perf_modal_special_supplications', 'الأدعية والوصايا الخاصة المطلوب الدعاء بها للمستفيد')) ?></span>
          <div class="perf-modal-box perf-supplications-box" id="modalSpecialSupplications">—</div>
        </div>
      </div>
    </div>
  </div>

  <!-- Shared Performer Scripts -->
  <script>
    document.addEventListener('DOMContentLoaded', function() {
      // 1. Mobile Drawer Toggle
      const mobileToggleBtn = document.getElementById('perfMobileToggleBtn');
      const drawerCloseBtn  = document.getElementById('perfDrawerCloseBtn');
      const sidebar         = document.getElementById('perfSidebar');
      const drawerBackdrop  = document.getElementById('perfDrawerBackdrop');

      function openDrawer() {
        if (sidebar) sidebar.classList.add('active');
        if (drawerBackdrop) drawerBackdrop.classList.add('active');
        document.body.style.overflow = 'hidden';
      }

      function closeDrawer() {
        if (sidebar) sidebar.classList.remove('active');
        if (drawerBackdrop) drawerBackdrop.classList.remove('active');
        document.body.style.overflow = '';
      }

      if (mobileToggleBtn) mobileToggleBtn.addEventListener('click', openDrawer);
      if (drawerCloseBtn) drawerCloseBtn.addEventListener('click', closeDrawer);
      if (drawerBackdrop) drawerBackdrop.addEventListener('click', closeDrawer);

      // 2. Language & Theme Toggles
      const langTrigger = document.getElementById('perfLangDropdownTrigger');
      const langMenu    = document.getElementById('perfLangDropdownMenu');
      if (langTrigger && langMenu) {
        langTrigger.addEventListener('click', function(e) {
          e.stopPropagation();
          const isActive = langMenu.classList.toggle('active');
          langTrigger.setAttribute('aria-expanded', isActive ? 'true' : 'false');
        });
      }

      const themeToggleBtn = document.getElementById('perfThemeToggleBtn');
      if (themeToggleBtn) {
        themeToggleBtn.addEventListener('click', function() {
          const isDark = document.documentElement.getAttribute('data-theme') === 'dark';
          const next = isDark ? 'light' : 'dark';
          document.documentElement.setAttribute('data-theme', next);
          localStorage.setItem('inaba_theme', next);
        });
      }

      // Close dropdowns when clicking outside
      document.addEventListener('click', function(e) {
        if (langMenu && !langMenu.contains(e.target) && !langTrigger.contains(e.target)) {
          langMenu.classList.remove('active');
          if (langTrigger) langTrigger.setAttribute('aria-expanded', 'false');
        }
      });

      // 3. Assignment Details Modal
      const modal = document.getElementById('perfAssignmentModal');
      const closeBtn = document.getElementById('perfModalCloseBtn');

      function closeModal() {
        if (modal) modal.classList.remove('active');
        document.body.style.overflow = '';
      }

      function openModal(data) {
        if (!modal) return;
        document.getElementById('modalReqNumber').textContent = data.request_number || '—';
        document.getElementById('modalStatus').textContent = data.status_name || '—';
        document.getElementById('modalBeneficiary').textContent = data.beneficiary_name + (data.condition_name ? ' (' + data.condition_name + ')' : '');
        document.getElementById('modalRequester').textContent = data.requester_name || '—';
        document.getElementById('modalAssignedAt').textContent = data.assigned_at || '—';
        document.getElementById('modalCompletedAt').textContent = data.completed_at || '—';

        const certText = data.has_certificate 
          ? ('<?= e(__('perf_achieve_cert_available', 'الشهادة متاحة')) ?>' + (data.certificate_number ? ' (' + data.certificate_number + ')' : ''))
          : '<?= e(__('perf_achieve_cert_pending', 'بانتظار إصدار الشهادة')) ?>';
        document.getElementById('modalCertificate').textContent = certText;

        const evidenceText = (data.verified_evidences || 0) + ' <?= e(__('perf_achieve_evidences_verified', 'أدلة معتمدة')) ?>';
        document.getElementById('modalEvidence').textContent = evidenceText;

        const reasonBox = document.getElementById('modalProxyReason');
        const reasonField = document.getElementById('modalProxyReasonField');
        if (data.proxy_reason && data.proxy_reason.trim() !== '') {
          reasonBox.textContent = data.proxy_reason;
          reasonField.style.display = 'block';
        } else {
          reasonField.style.display = 'none';
        }

        const suppBox = document.getElementById('modalSpecialSupplications');
        const suppField = document.getElementById('modalSpecialSupplicationsField');
        if (data.special_supplications && data.special_supplications.trim() !== '') {
          suppBox.textContent = data.special_supplications;
          suppField.style.display = 'block';
        } else {
          suppField.style.display = 'none';
        }

        modal.classList.add('active');
        document.body.style.overflow = 'hidden';
      }

      document.querySelectorAll('.perf-trigger-details').forEach(function(btn) {
        btn.addEventListener('click', function() {
          try {
            const raw = this.getAttribute('data-assignment');
            if (!raw) return;
            const data = JSON.parse(raw);
            openModal(data);
          } catch (e) {
            console.error('Error opening details modal:', e);
          }
        });
      });

      if (closeBtn) closeBtn.addEventListener('click', closeModal);
      if (modal) {
        modal.addEventListener('click', function(e) {
          if (e.target === modal) closeModal();
        });
      }

      document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape') {
          closeModal();
          closeDrawer();
        }
      });
    });
  </script>
</body>
</html>
