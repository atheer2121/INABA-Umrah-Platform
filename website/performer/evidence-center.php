<?php
/**
 * INABA (إنابة) — Performer Portal Evidence Center
 * "مركز وأدلة التوثيق"
 * 
 * Central hub for all ritual execution proofs across all performer assignments.
 * Displays real aggregate counts, robust filter bar, secure media streaming,
 * and seamlessly preserves the existing rejected evidence replacement workflow.
 * Strictly scoped to authenticated performer: Auth::id().
 */

require_once __DIR__ . '/../bootstrap.php';

// Strict Performer Authorization
$performerProfile = RequirePerformer::handle();
$userId = Auth::id();

$assignmentService = new PerformerAssignmentService();

// Handle Replacement of Rejected Evidence via existing service workflow
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        Session::flash('error', __('auth_csrf_invalid'));
        header('Location: ' . url('performer/evidence-center.php'));
        exit;
    }

    $action = trim((string)($_POST['action'] ?? $_POST['performer_action'] ?? ''));

    if ($action === 'replace_rejected_evidence') {
        $assignmentId = (int)($_POST['assignment_id'] ?? 0);
        $evidenceId   = (int)($_POST['evidence_id'] ?? 0);
        $caption      = trim((string)($_POST['caption'] ?? ''));
        $file         = $_FILES['evidence_file'] ?? $_FILES['replacement_file'] ?? [];

        if ($assignmentId <= 0 || $evidenceId <= 0) {
            Session::flash('error', __('perf_err_replacement_not_allowed'));
            header('Location: ' . url('performer/evidence-center.php'));
            exit;
        }

        $result = $assignmentService->replaceRejectedEvidence($assignmentId, $userId, $evidenceId, $file, $caption);
        if ($result['success']) {
            Session::flash('success', __('perf_msg_replacement_success'));
        } else {
            Session::flash('error', __($result['error'] ?? 'perf_err_replacement_failed'));
        }
        header('Location: ' . url('performer/evidence-center.php'));
        exit;
    }

    Session::flash('error', __('perf_err_invalid_action'));
    header('Location: ' . url('performer/evidence-center.php'));
    exit;
}

// Read Query Filters
$rawFilters = [
    'q'             => $_GET['q'] ?? '',
    'assignment_id' => $_GET['assignment_id'] ?? '',
    'step_order'    => $_GET['step_order'] ?? '',
    'status'        => $_GET['status'] ?? '',
];
$page = max(1, (int)($_GET['page'] ?? 1));
$perPage = 10;

// Fetch Real Data Bundle
$data = $assignmentService->getEvidenceCenterData($userId, $rawFilters, $page, $perPage);
$stats = $data['stats'];
$assignments = $data['assignments'];
$list = $data['list'];
$filters = $data['filters'];

$locale = current_locale();
$dir    = current_direction();

$pageTitle   = __('perf_evidence_center_title', 'رفع أدلة التوثيق');
$topbarTitle = __('perf_evidence_center_title', 'رفع أدلة التوثيق');

$flashSuccess = Session::getFlash('success');
$flashError   = Session::getFlash('error');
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
            <a href="<?= url('performer/assignments.php') ?>" class="perf-breadcrumb-link">
              <?= e(__('nav_assignments', 'إسناداتي')) ?>
            </a>
            <span class="perf-breadcrumb-sep"><?= ($dir === 'rtl') ? '‹' : '›' ?></span>
            <span class="perf-breadcrumb-current" aria-current="page">
              <?= e(__('perf_evidence_center_title', 'رفع أدلة التوثيق')) ?>
            </span>
          </div>
        </nav>

        <!-- Flash Feedback Notifications -->
        <?php if ($flashSuccess): ?>
          <div class="perf-alert perf-alert-success" role="alert" style="margin-bottom: 1.25rem;">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
              <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path>
              <polyline points="22 4 12 14.01 9 11.01"></polyline>
            </svg>
            <span><?= e(__($flashSuccess, $flashSuccess)) ?></span>
          </div>
        <?php endif; ?>

        <?php if ($flashError): ?>
          <div class="perf-alert perf-alert-error" role="alert" style="margin-bottom: 1.25rem;">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
              <circle cx="12" cy="12" r="10"></circle>
              <line x1="12" y1="8" x2="12" y2="12"></line>
              <line x1="12" y1="16" x2="12.01" y2="16"></line>
            </svg>
            <span><?= e(__($flashError, $flashError)) ?></span>
          </div>
        <?php endif; ?>

        <!-- 2. HERO & STATISTICS CARD -->
        <section class="perf-ec-hero" aria-label="<?= e(__('perf_evidence_center_title')) ?>">
          <!-- Artwork Illustration: Kaaba Vector -->
          <div class="perf-hero-artwork" aria-hidden="true">
            <svg viewBox="0 0 200 130" fill="none" xmlns="http://www.w3.org/2000/svg" style="width:100%; height:100%;">
              <rect width="200" height="130" rx="10" fill="url(#ec-hero-bg)" />
              <defs>
                <linearGradient id="ec-hero-bg" x1="0" y1="0" x2="200" y2="130" gradientUnits="userSpaceOnUse">
                  <stop stop-color="#FBF7EE" />
                  <stop offset="1" stop-color="#F3EAD6" />
                </linearGradient>
              </defs>
              <path d="M30 130V65C30 58 35 52 42 52C49 52 54 58 54 65V130" fill="#E6D7BA" opacity="0.45" />
              <path d="M146 130V65C146 58 151 52 158 52C165 52 170 58 170 65V130" fill="#E6D7BA" opacity="0.45" />
              <rect x="94" y="22" width="12" height="75" rx="2" fill="#D8C59F" opacity="0.5" />
              <polygon points="100,5 92,23 108,23" fill="#C5A869" opacity="0.7" />
              <circle cx="100" cy="36" r="6" fill="#FFFFFF" opacity="0.9" />
              <polygon points="68,82 100,99 100,126 68,109" fill="#1C2420" />
              <polygon points="100,99 132,82 132,109 100,126" fill="#141B17" />
              <polygon points="100,72 132,82 100,99 68,82" fill="#2E3933" />
              <polygon points="68,87 100,104 100,107 68,90" fill="#C5A869" />
              <polygon points="100,104 132,87 132,90 100,107" fill="#B39556" />
              <rect x="76" y="93" width="7" height="12" rx="1" fill="#C5A869" opacity="0.85" transform="skewY(27)" />
            </svg>
          </div>

          <!-- Hero Central Body -->
          <div class="perf-hero-body">
            <div style="display: flex; align-items: center; gap: 0.65rem; margin-bottom: 0.35rem;">
              <h1 class="perf-hero-title" style="margin: 0; font-size: 1.45rem;">
                <?= e(__('perf_evidence_center_title', 'رفع أدلة التوثيق')) ?>
              </h1>
              <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="color: var(--perf-emerald-primary);" aria-hidden="true">
                <rect x="3" y="3" width="18" height="18" rx="2" ry="2"></rect>
                <circle cx="8.5" cy="8.5" r="1.5"></circle>
                <polyline points="21 15 16 10 5 21"></polyline>
              </svg>
            </div>
            <p class="perf-hero-desc" style="margin: 0; line-height: 1.6; font-size: 0.88rem; color: var(--perf-text-muted);">
              <?= e(__('perf_evidence_center_desc', 'يمكنك متابعة جميع أدلة التوثيق التي رفعتها لمراحل مناسك العمرة، ومعرفة حالة المراجعة، وإعادة رفع الأدلة المرفوضة عند الحاجة.')) ?>
            </p>
          </div>

          <!-- Real Performer Evidence Stats Card -->
          <div class="perf-ec-stats-card">
            <!-- Total Row -->
            <div class="perf-ec-stat-total-row">
              <div class="perf-ec-stat-total-lbl">
                <span><?= e(__('perf_stat_total_evidences', 'الإجمالي الكلي للأدلة')) ?></span>
                <span class="perf-ec-stat-total-sub"><?= e(__('perf_stat_all_assignments', 'جميع الأدلة في جميع الإسنادات')) ?></span>
              </div>
              <span class="perf-ec-stat-total-num"><?= $stats['total'] ?></span>
            </div>

            <!-- Sub Stats Grid (Pending, Verified, Rejected) -->
            <div class="perf-ec-stat-sub-grid">
              <!-- Pending -->
              <div class="perf-ec-stat-pill-box perf-ec-stat-pill-pending">
                <span class="perf-ec-stat-pill-title">
                  <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <circle cx="12" cy="12" r="10"></circle>
                    <polyline points="12 6 12 12 16 14"></polyline>
                  </svg>
                  <span><?= e(__('perf_stat_pending_review', 'قيد المراجعة')) ?></span>
                </span>
                <span class="perf-ec-stat-pill-num"><?= $stats['pending'] ?></span>
              </div>

              <!-- Verified -->
              <div class="perf-ec-stat-pill-box perf-ec-stat-pill-verified">
                <span class="perf-ec-stat-pill-title">
                  <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <polyline points="20 6 9 17 4 12"></polyline>
                  </svg>
                  <span><?= e(__('perf_stat_accepted', 'مقبولة')) ?></span>
                </span>
                <span class="perf-ec-stat-pill-num"><?= $stats['verified'] ?></span>
              </div>

              <!-- Rejected -->
              <div class="perf-ec-stat-pill-box perf-ec-stat-pill-rejected">
                <span class="perf-ec-stat-pill-title">
                  <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <circle cx="12" cy="12" r="10"></circle>
                    <line x1="15" y1="9" x2="9" y2="15"></line>
                    <line x1="9" y1="9" x2="15" y2="15"></line>
                  </svg>
                  <span><?= e(__('perf_stat_rejected', 'مرفوضة')) ?>:</span>
                </span>
                <span class="perf-ec-stat-pill-num"><?= $stats['rejected'] ?></span>
              </div>
            </div>
          </div>
        </section>

        <!-- 3. SEARCH & FILTER BAR -->
        <section class="perf-ec-filter-card" aria-label="<?= e(__('filter_label', 'الفلاتر')) ?>">
          <form method="GET" action="<?= url('performer/evidence-center.php') ?>" class="perf-ec-filter-form">
            <!-- Search Text Input -->
            <div class="perf-ec-search-wrap">
              <svg class="perf-ec-search-icon" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <circle cx="11" cy="11" r="8"></circle>
                <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
              </svg>
              <input type="text" name="q" value="<?= e($filters['q']) ?>" placeholder="<?= e(__('perf_filter_search_placeholder', 'بحث في الأدلة (رقم الطلب، الوصف، المستفيد)...')) ?>" class="perf-ec-search-input" aria-label="<?= e(__('search_label', 'بحث')) ?>">
            </div>

            <!-- Assignment Select -->
            <select name="assignment_id" class="perf-ec-select" aria-label="<?= e(__('perf_filter_all_assignments')) ?>" onchange="this.form.submit()">
              <option value=""><?= e(__('perf_filter_all_assignments', 'جميع الإسنادات')) ?></option>
              <?php foreach ($assignments as $asg): ?>
                <option value="<?= (int)$asg['assignment_id'] ?>" <?= ($filters['assignment_id'] === (int)$asg['assignment_id']) ? 'selected' : '' ?>>
                  <?= e($asg['request_number']) ?> — <?= e($asg['beneficiary_name']) ?>
                </option>
              <?php endforeach; ?>
            </select>

            <!-- Stage Select (1 to 4) -->
            <select name="step_order" class="perf-ec-select" aria-label="<?= e(__('perf_filter_all_stages')) ?>" onchange="this.form.submit()">
              <option value=""><?= e(__('perf_filter_all_stages', 'جميع المراحل')) ?></option>
              <option value="1" <?= ($filters['step_order'] === 1) ? 'selected' : '' ?>>1. <?= e(canonical_umrah_step_name(1) ?: 'الإحرام') ?></option>
              <option value="2" <?= ($filters['step_order'] === 2) ? 'selected' : '' ?>>2. <?= e(canonical_umrah_step_name(2) ?: 'الطواف') ?></option>
              <option value="3" <?= ($filters['step_order'] === 3) ? 'selected' : '' ?>>3. <?= e(canonical_umrah_step_name(3) ?: 'السعي') ?></option>
              <option value="4" <?= ($filters['step_order'] === 4) ? 'selected' : '' ?>>4. <?= e(canonical_umrah_step_name(4) ?: 'الحلق أو التقصير') ?></option>
            </select>

            <!-- Verification Status Select -->
            <select name="status" class="perf-ec-select" aria-label="<?= e(__('perf_filter_all_statuses')) ?>" onchange="this.form.submit()">
              <option value=""><?= e(__('perf_filter_all_statuses', 'جميع الحالات')) ?></option>
              <option value="pending" <?= ($filters['status'] === 'pending') ? 'selected' : '' ?>><?= e(__('status_pending', 'قيد المراجعة')) ?></option>
              <option value="verified" <?= ($filters['status'] === 'verified') ? 'selected' : '' ?>><?= e(__('status_verified', 'معتمد')) ?></option>
              <option value="rejected" <?= ($filters['status'] === 'rejected') ? 'selected' : '' ?>><?= e(__('status_rejected', 'مرفوض')) ?></option>
            </select>

            <!-- Reset Filters Link -->
            <a href="<?= url('performer/evidence-center.php') ?>" class="perf-ec-reset-btn" title="<?= e(__('perf_filter_reset')) ?>">
              <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <polyline points="1 4 1 10 7 10"></polyline>
                <path d="M3.51 15a9 9 0 1 0 2.13-9.36L1 10"></path>
              </svg>
              <span><?= e(__('perf_filter_reset', 'إعادة الضبط')) ?></span>
            </a>
          </form>
        </section>

        <!-- 4. EVIDENCE LIST SECTION -->
        <section aria-label="<?= e(__('perf_evidence_list_title')) ?>">
          <div class="perf-ec-list-header">
            <h2 class="perf-ec-list-title"><?= e(__('perf_evidence_list_title', 'قائمة أدلة التوثيق')) ?></h2>
            <p class="perf-ec-list-sub"><?= e(__('perf_evidence_list_sub', 'جميع الأدلة التي قمت برفعها في إسناداتك ومراحل العمرة')) ?></p>
          </div>

          <?php if (empty($list['items'])): ?>
            <!-- Professional Empty State -->
            <div class="perf-evidence-empty-box" style="padding: 3.5rem 1.5rem; text-align: center;">
              <div class="perf-evidence-empty-icon" style="margin: 0 auto 1rem; width: 64px; height: 64px; background: var(--perf-surface-subtle); border-radius: 50%; display: flex; align-items: center; justify-content: center;" aria-hidden="true">
                <svg width="34" height="34" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" style="color: var(--perf-text-muted);">
                  <rect x="3" y="3" width="18" height="18" rx="2" ry="2"></rect>
                  <circle cx="8.5" cy="8.5" r="1.5"></circle>
                  <polyline points="21 15 16 10 5 21"></polyline>
                </svg>
              </div>
              <strong class="perf-evidence-empty-title" style="font-size: 1.15rem; color: var(--perf-text-main); display: block; margin-bottom: 0.35rem;">
                <?= e(__('perf_evidence_empty_title', 'لا توجد أدلة توثيق مرفوعة حتى الآن.')) ?>
              </strong>
              <p class="perf-evidence-empty-desc" style="max-width: 480px; margin: 0 auto 1.5rem; font-size: 0.88rem; color: var(--perf-text-muted);">
                <?= e(__('perf_evidence_empty_desc', 'ستظهر هنا كافة ملفات التوثيق من صور ومقاطع فيديو وتسجيلات صوتية فور رفعها أثناء تنفيذ مناسك العمرة.')) ?>
              </p>
              <a href="<?= url('performer/assignments.php') ?>" class="perf-btn-reset" style="background: var(--perf-emerald-primary); color: #fff; padding: 0.7rem 1.75rem; border-radius: 8px; font-size: 0.88rem; font-weight: 700; display: inline-flex; align-items: center; gap: 0.5rem;">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                  <?php if ($dir === 'rtl'): ?>
                    <polyline points="9 18 15 12 9 6"></polyline>
                  <?php else: ?>
                    <polyline points="15 18 9 12 15 6"></polyline>
                  <?php endif; ?>
                </svg>
                <span><?= e(__('perf_btn_back_to_list', 'العودة إلى إسناداتي')) ?></span>
              </a>
            </div>

          <?php else: ?>
            <!-- Evidence Items Loop -->
            <div style="display: flex; flex-direction: column; gap: 0.85rem;">
              <?php foreach ($list['items'] as $item): ?>
                <?php
                  $evId = (int)$item['evidence_id'];
                  $assignmentId = (int)$item['assignment_id'];
                  $fileType = $item['file_type'] ?? 'image';
                  $verStatus = (string)($item['verification_status'] ?? 'pending');
                  $rejectionNotes = trim((string)($item['rejection_notes'] ?? ''));
                  $isRejected = ($verStatus === 'rejected');
                  $isVerified = ($verStatus === 'verified');
                  $isPending = ($verStatus === 'pending');
                  $stepOrder = (int)($item['step_order'] ?? 1);
                  $stepName = canonical_umrah_step_name($stepOrder) ?: (($locale === 'ar') ? $item['step_name_ar'] : $item['step_name_en']);
                  $secureStreamUrl = url('performer/evidence.php?id=' . $evId);
                ?>
                <article class="perf-ec-card <?= $isRejected ? 'perf-ec-card-rejected' : '' ?>" id="evidence-row-<?= $evId ?>">
                  <!-- 1. Status Column -->
                  <div class="perf-ec-col-status">
                    <?php if ($isVerified): ?>
                      <span style="font-size: 0.75rem; font-weight: 800; color: #059669; background: rgba(16, 185, 129, 0.1); border: 1px solid rgba(16, 185, 129, 0.3); border-radius: 6px; padding: 4px 8px; text-align: center; display: inline-flex; align-items: center; justify-content: center; gap: 0.25rem;">
                        <span>✓</span>
                        <span><?= e(__('status_verified', 'معتمد')) ?></span>
                      </span>
                    <?php elseif ($isRejected): ?>
                      <span style="font-size: 0.75rem; font-weight: 800; color: #DC2626; background: rgba(239, 68, 68, 0.1); border: 1px solid rgba(239, 68, 68, 0.3); border-radius: 6px; padding: 4px 8px; text-align: center; display: inline-flex; align-items: center; justify-content: center; gap: 0.25rem;">
                        <span>✕</span>
                        <span><?= e(__('status_rejected', 'مرفوض')) ?></span>
                      </span>
                    <?php else: ?>
                      <span style="font-size: 0.75rem; font-weight: 700; color: #D97706; background: rgba(245, 158, 11, 0.1); border: 1px solid rgba(245, 158, 11, 0.3); border-radius: 6px; padding: 4px 8px; text-align: center; display: inline-flex; align-items: center; justify-content: center; gap: 0.25rem;">
                        <span>⏳</span>
                        <span><?= e(__('status_pending', 'قيد المراجعة')) ?></span>
                      </span>
                    <?php endif; ?>

                    <span style="font-size: 0.72rem; color: var(--perf-text-muted); text-align: center;">
                      <?= e(format_datetime($item['uploaded_at'] ?? 'now')) ?>
                    </span>
                  </div>

                  <!-- 2. Media Preview Column -->
                  <div class="perf-ec-col-preview">
                    <div class="perf-ec-thumb-box">
                      <?php if ($fileType === 'image'): ?>
                        <a href="<?= $secureStreamUrl ?>" target="_blank" rel="noopener noreferrer" style="display:block; width:100%; height:100%;">
                          <img src="<?= $secureStreamUrl ?>" alt="<?= e($item['caption'] ?: $stepName) ?>" loading="lazy" class="perf-ec-thumb-img">
                        </a>
                      <?php elseif ($fileType === 'video'): ?>
                        <video src="<?= $secureStreamUrl ?>" preload="metadata" controls style="width:100%; height:100%; object-fit:cover; border-radius:8px;"></video>
                      <?php else: ?>
                        <!-- Audio Player -->
                        <div class="perf-ec-thumb-audio">
                          <audio src="<?= $secureStreamUrl ?>" preload="none" controls style="width: 100%; height: 32px;"></audio>
                        </div>
                      <?php endif; ?>
                    </div>

                    <span class="perf-ec-meta-file">
                      <span class="perf-evidence-badge">
                        <?php if ($fileType === 'image'): ?>
                          <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="3" width="18" height="18" rx="2" ry="2"></rect><circle cx="8.5" cy="8.5" r="1.5"></circle><polyline points="21 15 16 10 5 21"></polyline></svg>
                          <?= e(__('evidence_type_photo', 'صورة')) ?>
                        <?php elseif ($fileType === 'video'): ?>
                          <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polygon points="23 7 16 12 23 17 23 7"></polygon><rect x="1" y="5" width="15" height="14" rx="2" ry="2"></rect></svg>
                          <?= e(__('evidence_type_video', 'فيديو')) ?>
                        <?php else: ?>
                          <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 1a3 3 0 0 0-3 3v8a3 3 0 0 0 6 0V4a3 3 0 0 0-3-3z"></path><path d="M19 10v2a7 7 0 0 1-14 0v-2"></path><line x1="12" y1="19" x2="12" y2="23"></line><line x1="8" y1="23" x2="16" y2="23"></line></svg>
                          <?= e(__('evidence_type_audio', 'تسجيل صوتي')) ?>
                        <?php endif; ?>
                      </span>
                    </span>
                  </div>

                  <!-- 3. Content Details Column -->
                  <div class="perf-ec-col-content">
                    <h3 class="perf-ec-caption-title">
                      <?= !empty($item['caption']) ? e($item['caption']) : e($stepName) ?>
                    </h3>
                    <p class="perf-ec-caption-desc">
                      <?= e($item['beneficiary_name']) ?> — <?= e($stepName) ?>
                    </p>

                    <!-- Rejection Reason Callout -->
                    <?php if ($isRejected && !empty($rejectionNotes)): ?>
                      <div class="perf-ec-rejection-callout">
                        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                          <circle cx="12" cy="12" r="10"></circle>
                          <line x1="12" y1="8" x2="12" y2="12"></line>
                          <line x1="12" y1="16" x2="12.01" y2="16"></line>
                        </svg>
                        <span><strong><?= e(__('perf_lbl_rejection_reason', 'سبب الرفض')) ?>:</strong> <?= e($rejectionNotes) ?></span>
                      </div>
                    <?php endif; ?>
                  </div>

                  <!-- 4. Stage & Order Info Column -->
                  <div class="perf-ec-col-stage">
                    <span class="perf-ec-stage-lbl"><?= e(__('step_label', 'المرحلة')) ?>:</span>
                    <span class="perf-ec-stage-val"><?= e($stepName) ?></span>
                    <span class="perf-ec-stage-lbl" style="margin-top:0.25rem;"><?= e(__('perf_th_req_number', 'رقم الإسناد')) ?>:</span>
                    <span class="perf-ec-req-val"><?= e($item['request_number']) ?></span>
                  </div>

                  <!-- 5. Actions Column -->
                  <div class="perf-ec-col-action">
                    <!-- View Assignment Details Link -->
                    <a href="<?= url('performer/assignment-details.php?id=' . $assignmentId) ?>" class="perf-ec-btn-details">
                      <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path>
                        <circle cx="12" cy="12" r="3"></circle>
                      </svg>
                      <span><?= e(__('perf_btn_view_details', 'عرض التفاصيل')) ?></span>
                    </a>

                    <!-- Re-upload Action if Rejected -->
                    <?php if ($isRejected): ?>
                      <button type="button" class="perf-ec-btn-reupload" onclick="toggleReuploadForm(<?= $evId ?>)">
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                          <polyline points="23 4 23 10 17 10"></polyline>
                          <path d="M20.49 15a9 9 0 1 1-2.12-9.36L23 10"></path>
                        </svg>
                        <span><?= e(__('perf_btn_reupload_evidence', 'إعادة رفع الدليل')) ?></span>
                      </button>
                    <?php endif; ?>
                  </div>
                </article>

                <!-- Hidden Re-upload Container for Rejected Evidence -->
                <?php if ($isRejected): ?>
                  <div id="reupload_box_<?= $evId ?>" style="display: none; margin: -0.5rem 0 1.25rem 0; padding: 1rem 1.25rem; background: rgba(239, 68, 68, 0.04); border: 1px dashed rgba(239, 68, 68, 0.35); border-radius: 10px;">
                    <form method="POST" action="<?= url('performer/evidence-center.php') ?>" enctype="multipart/form-data" style="display: flex; gap: 0.75rem; align-items: center; flex-wrap: wrap;">
                      <?= csrf_field() ?>
                      <input type="hidden" name="action" value="replace_rejected_evidence">
                      <input type="hidden" name="performer_action" value="replace_rejected_evidence">
                      <input type="hidden" name="assignment_id" value="<?= $assignmentId ?>">
                      <input type="hidden" name="evidence_id" value="<?= $evId ?>">

                      <div style="flex: 1; min-width: 200px;">
                        <input type="file" name="evidence_file" accept="image/*,video/*,audio/*" required style="font-size: 0.82rem; color: var(--perf-text-main);" aria-label="<?= e(__('perf_btn_reupload_evidence')) ?>">
                      </div>

                      <div style="flex: 2; min-width: 200px;">
                        <input type="text" name="caption" placeholder="<?= e(__('perf_lbl_evidence_caption', 'وصف الدليل البديل (اختياري)')) ?>" maxlength="255" style="width: 100%; box-sizing: border-box; padding: 0.5rem 0.75rem; border-radius: 6px; border: 1px solid var(--perf-border-card); font-size: 0.82rem; background: var(--perf-surface-card); color: var(--perf-text-main);">
                      </div>

                      <button type="submit" class="perf-btn-reset" style="background: #DC2626; color: #fff; font-size: 0.82rem; font-weight: 700; padding: 0.55rem 1.25rem; border-radius: 6px; border: none; cursor: pointer; display: inline-flex; align-items: center; gap: 0.35rem;">
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="23 4 23 10 17 10"></polyline><path d="M20.49 15a9 9 0 1 1-2.12-9.36L23 10"></path></svg>
                        <span><?= e(__('perf_btn_confirm', 'تأكيد إعادة الرفع')) ?></span>
                      </button>

                      <button type="button" class="perf-btn-reset" onclick="toggleReuploadForm(<?= $evId ?>)" style="padding: 0.55rem 1rem; font-size: 0.82rem; color: var(--perf-text-muted);">
                        <?= e(__('perf_btn_cancel', 'إلغاء')) ?>
                      </button>
                    </form>
                  </div>
                <?php endif; ?>
              <?php endforeach; ?>
            </div>

            <!-- 5. PAGINATION BAR -->
            <?php if ($list['total_pages'] > 1): ?>
              <?php
                $queryParams = $_GET;
                unset($queryParams['page']);
                $buildPageUrl = function($pageNum) use ($queryParams) {
                    $queryParams['page'] = $pageNum;
                    return url('performer/evidence-center.php?' . http_build_query($queryParams));
                };
                $startItem = (($list['page'] - 1) * $list['per_page']) + 1;
                $endItem   = min($list['page'] * $list['per_page'], $list['total']);
              ?>
              <div class="perf-ec-pagination-bar">
                <div>
                  <?= e(__('perf_lbl_showing_results', 'عرض')) ?> <strong><?= $startItem ?></strong> <?= e(__('perf_lbl_to', 'إلى')) ?> <strong><?= $endItem ?></strong> <?= e(__('perf_lbl_of', 'من إجمالي')) ?> <strong><?= $list['total'] ?></strong> <?= e(__('perf_lbl_result', 'نتيجة')) ?>
                </div>

                <div class="perf-ec-pagination-links">
                  <?php if ($list['page'] > 1): ?>
                    <a href="<?= $buildPageUrl($list['page'] - 1) ?>" class="perf-ec-page-link" aria-label="Previous">
                      <?= ($dir === 'rtl') ? '›' : '‹' ?>
                    </a>
                  <?php endif; ?>

                  <?php for ($p = 1; $p <= $list['total_pages']; $p++): ?>
                    <a href="<?= $buildPageUrl($p) ?>" class="perf-ec-page-link <?= ($p === $list['page']) ? 'active' : '' ?>">
                      <?= $p ?>
                    </a>
                  <?php endfor; ?>

                  <?php if ($list['page'] < $list['total_pages']): ?>
                    <a href="<?= $buildPageUrl($list['page'] + 1) ?>" class="perf-ec-page-link" aria-label="Next">
                      <?= ($dir === 'rtl') ? '‹' : '›' ?>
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

  <script>
    function toggleReuploadForm(evidenceId) {
      var box = document.getElementById('reupload_box_' + evidenceId);
      if (box) {
        box.style.display = (box.style.display === 'none' || box.style.display === '') ? 'block' : 'none';
      }
    }
  </script>

  <script src="<?= asset_url('js/performer.js') ?>"></script>
</body>
</html>
