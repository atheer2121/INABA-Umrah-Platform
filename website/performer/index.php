<?php
/**
 * INABA (إنابة) — Performer Portal Dashboard
 * Phase P1: Dedicated Shell + Performer Dashboard
 * Authoritative Visual Reference: Approved Performer Dashboard Image
 * Real assignments, metrics, eligibility, upcoming tasks, and profile summary.
 */

require_once __DIR__ . '/../bootstrap.php';

// Enforce strict performer authorization (DB validated: active + performer role + approved profile)
$performerProfile = RequirePerformer::handle();

$userId = Auth::id();
$dashboardService = new PerformerDashboardService();
$dashboardData = $dashboardService->getDashboardData($userId);

$profile           = $dashboardData['profile'];
$metrics           = $dashboardData['metrics'];
$recentAssignments = $dashboardData['recent_assignments'];
$upcomingTasks     = $dashboardData['upcoming_tasks'];

// Resolve performer avatar using the canonical helper
$performerAvatar = resolve_user_avatar(
    $profile['profile_image_path'] ?? null,
    $profile['full_name'] ?? Auth::name() ?? null
);

// Determine canonical execution URL for Quick Action
$activeExecutableAssignments = [];
if (!empty($recentAssignments) && is_array($recentAssignments)) {
    foreach ($recentAssignments as $ra) {
        if (in_array($ra['assignment_status'] ?? '', ['accepted', 'in_progress'], true)) {
            $activeExecutableAssignments[] = (int)$ra['assignment_id'];
        }
    }
}

if (count($activeExecutableAssignments) === 1) {
    // Exactly one active executable assignment: navigate directly to its execution workspace
    $quickExecutionUrl = url('performer/assignment-details.php?id=' . $activeExecutableAssignments[0]);
} else {
    // 0 or multiple active executable assignments: route to the assignments list
    $quickExecutionUrl = url('performer/assignments.php');
}

$performerFullName = trim((string)($profile['full_name'] ?? Auth::name() ?? ''));
if ($performerFullName !== '') {
    $personalizedGreeting = strtr(__('perf_hero_welcome', 'أهلاً بك، :name'), [
        ':name' => $performerFullName,
    ]);
} else {
    $personalizedGreeting = __('perf_hero_welcome_fallback', 'أهلاً بك، أخي مؤدي العمرة المعتمد');
}

$pageTitle   = __('perf_nav_dashboard') . ' — ' . __('perf_portal_title');
$topbarTitle = __('perf_nav_dashboard');

$flashSuccess = Session::getFlash('success');
$flashError   = Session::getFlash('error');

$locale = current_locale();
$dir = current_direction();

if (!function_exists('perf_status_badge_meta')) {
    function perf_status_badge_meta(string $status, string $locale = 'ar'): array {
        return match ($status) {
            'assigned', 'pending' => [
                'label' => ($locale === 'ar') ? 'معلقة بانتظار الاستجابة' : assignment_status_name($status),
                'class' => 'perf-badge-amber',
                'icon'  => 'clock',
            ],
            'accepted', 'in_progress' => [
                'label' => ($locale === 'ar') ? 'قيد التنفيذ الميداني' : assignment_status_name($status),
                'class' => 'perf-badge-blue',
                'icon'  => 'gear',
            ],
            'completed' => [
                'label' => ($locale === 'ar') ? 'مكتملة بنجاح' : assignment_status_name($status),
                'class' => 'perf-badge-green',
                'icon'  => 'check',
            ],
            'cancelled' => [
                'label' => ($locale === 'ar') ? 'ملغاة' : assignment_status_name($status),
                'class' => 'perf-badge-red',
                'icon'  => 'x',
            ],
            default => [
                'label' => assignment_status_name($status),
                'class' => 'perf-badge-neutral',
                'icon'  => 'dot',
            ],
        };
    }
}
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
        <!-- Flash Feedback Notifications -->
        <?php if ($flashSuccess): ?>
          <div class="perf-alert perf-alert-success" role="alert">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
              <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path>
              <polyline points="22 4 12 14.01 9 11.01"></polyline>
            </svg>
            <span><?= e(__($flashSuccess, $flashSuccess)) ?></span>
          </div>
        <?php endif; ?>

        <?php if ($flashError): ?>
          <div class="perf-alert perf-alert-error" role="alert">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
              <circle cx="12" cy="12" r="10"></circle>
              <line x1="12" y1="8" x2="12" y2="12"></line>
              <line x1="12" y1="16" x2="12.01" y2="16"></line>
            </svg>
            <span><?= e(__($flashError, $flashError)) ?></span>
          </div>
        <?php endif; ?>

        <!-- 1. Hero / Banner (Personalized Greeting + Kaaba Architecture) -->
        <section class="perf-hero-card perf-dashboard-hero" aria-label="<?= e($personalizedGreeting) ?>">
          <div class="perf-hero-text">
            <h1 class="perf-hero-greeting">
              <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" class="perf-hero-user-icon" aria-hidden="true">
                <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path>
                <circle cx="12" cy="7" r="4"></circle>
              </svg>
              <span><?= e($personalizedGreeting) ?></span>
            </h1>
            <div class="perf-hero-welcome"><?= e(__('perf_hero_greeting', 'تقبل الله طاعاتك وبارك في مسعك، وجعل أداءك للعمرة في ميزان حسناتك')) ?></div>
            <p class="perf-hero-desc"><?= e(__('perf_hero_desc', 'أنت تؤدي رسالة عظيمة. فكل عمرة توكل إليك هي أمانة وثقة من إخواننا في المؤمنين.')) ?></p>
          </div>

          <div class="perf-hero-image-wrap" aria-hidden="true">
            <img src="<?= asset_url('images/kaaba-mecca.svg') ?>" alt="Kaaba Architecture">
          </div>
        </section>        <!-- 2. 5 Summary Metric Cards Grid -->
        <section class="perf-metrics-grid" aria-label="<?= e(__('admin_payments_title', 'الإحصائيات')) ?>">
          <!-- Card 1: Total Assignments -->
          <div class="perf-metric-card">
            <div class="perf-metric-icon-box perf-tint-teal" aria-hidden="true">
              <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <polygon points="12 2 2 7 12 12 22 7 12 2"></polygon>
                <polyline points="2 17 12 22 22 17"></polyline>
                <polyline points="2 12 12 17 22 12"></polyline>
              </svg>
            </div>
            <div class="perf-metric-title"><?= e($metrics['total']['label']) ?></div>
            <div class="perf-metric-value"><?= number_format($metrics['total']['count']) ?></div>
            <div class="perf-metric-note"><?= e($metrics['total']['note']) ?></div>
          </div>

          <!-- Card 2: Awaiting Response -->
          <div class="perf-metric-card">
            <div class="perf-metric-icon-box perf-tint-amber" aria-hidden="true">
              <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <circle cx="12" cy="12" r="10"></circle>
                <polyline points="12 6 12 12 16 14"></polyline>
              </svg>
            </div>
            <div class="perf-metric-title"><?= e($metrics['assigned']['label']) ?></div>
            <div class="perf-metric-value"><?= number_format($metrics['assigned']['count']) ?></div>
            <div class="perf-metric-note"><?= e($metrics['assigned']['note']) ?></div>
          </div>

          <!-- Card 3: Accepted -->
          <div class="perf-metric-card">
            <div class="perf-metric-icon-box perf-tint-purple" aria-hidden="true">
              <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <path d="M16 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path>
                <circle cx="8.5" cy="7" r="4"></circle>
                <polyline points="17 11 19 13 23 9"></polyline>
              </svg>
            </div>
            <div class="perf-metric-title"><?= e($metrics['accepted']['label']) ?></div>
            <div class="perf-metric-value"><?= number_format($metrics['accepted']['count']) ?></div>
            <div class="perf-metric-note"><?= e($metrics['accepted']['note']) ?></div>
          </div>

          <!-- Card 4: In Progress -->
          <div class="perf-metric-card">
            <div class="perf-metric-icon-box perf-tint-blue" aria-hidden="true">
              <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <circle cx="12" cy="12" r="3"></circle>
                <path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 0 1 0 2.83 2 2 0 0 1-2.83 0l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-2 2 2 2 0 0 1-2-2v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 0 1-2.83 0 2 2 0 0 1 0-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1-2-2 2 2 0 0 1 2-2h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 0 1 0-2.83 2 2 0 0 1 2.83 0l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 2-2 2 2 0 0 1 2 2v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 0 1 2.83 0 2 2 0 0 1 0 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 2 2 2 2 0 0 1-2 2h-.09a1.65 1.65 0 0 0-1.51 1z"></path>
              </svg>
            </div>
            <div class="perf-metric-title"><?= e($metrics['in_progress']['label']) ?></div>
            <div class="perf-metric-value"><?= number_format($metrics['in_progress']['count']) ?></div>
            <div class="perf-metric-note"><?= e($metrics['in_progress']['note']) ?></div>
          </div>

          <!-- Card 5: Completed -->
          <div class="perf-metric-card">
            <div class="perf-metric-icon-box perf-tint-green" aria-hidden="true">
              <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path>
                <polyline points="22 4 12 14.01 9 11.01"></polyline>
              </svg>
            </div>
            <div class="perf-metric-title"><?= e($metrics['completed']['label']) ?></div>
            <div class="perf-metric-value"><?= number_format($metrics['completed']['count']) ?></div>
            <div class="perf-metric-note"><?= e($metrics['completed']['note']) ?></div>
          </div>
        </section>

        <!-- 3. Primary Workspace Grid (Recent Assignments + Profile / Quick Actions) -->
        <div class="perf-workspace-grid">
          <!-- Main Primary Column: Recent Assignments -->
          <div class="perf-column-main">
            <!-- Section A: Recent Assignments -->
            <section class="perf-card perf-assignments-card" aria-label="<?= e(__('perf_recent_assignments_title')) ?>">
              <div class="perf-card-header">
                <div class="perf-card-title-group">
                  <h2 class="perf-card-title">
                    <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="perf-title-icon" aria-hidden="true">
                      <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
                      <polyline points="14 2 14 8 20 8"></polyline>
                      <line x1="16" y1="13" x2="8" y2="13"></line>
                      <line x1="16" y1="17" x2="8" y2="17"></line>
                      <polyline points="10 9 9 9 8 9"></polyline>
                    </svg>
                    <span><?= e(__('perf_recent_assignments_title', 'أحدث التكليفات الميدانية المسندة إليك')) ?></span>
                  </h2>
                  <p class="perf-card-subtitle"><?= e(__('perf_recent_assignments_subtitle', 'يرجى مراجعة التفاصيل وتأكيد القبول أو بدء التنفيذ في الموعد المحدد')) ?></p>
                </div>

                <a href="<?= url('performer/assignments.php') ?>" class="perf-btn-gold">
                  <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <?php if ($dir === 'rtl'): ?>
                      <polyline points="15 18 9 12 15 6"></polyline>
                    <?php else: ?>
                      <polyline points="9 18 15 12 9 6"></polyline>
                    <?php endif; ?>
                  </svg>
                  <span><?= e(__('perf_btn_view_all_assignments', 'عرض كافة التكليفات')) ?></span>
                </a>
              </div>

              <?php if (empty($recentAssignments)): ?>
                <!-- Empty State -->
                <div class="perf-empty-state">
                  <div class="perf-empty-icon-wrap" aria-hidden="true">
                    <svg width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round">
                      <rect x="2" y="5" width="20" height="14" rx="2"></rect>
                      <line x1="2" y1="10" x2="22" y2="10"></line>
                    </svg>
                  </div>
                  <h4 class="perf-empty-title"><?= e(__('perf_empty_assignments_title')) ?></h4>
                  <p class="perf-empty-desc"><?= e(__('perf_empty_assignments_desc')) ?></p>
                </div>
              <?php else: ?>
                <!-- Assignments List matching Approved Reference -->
                <div class="perf-assignments-list">
                  <?php foreach ($recentAssignments as $item): ?>
                    <?php
                      $badgeMeta = perf_status_badge_meta($item['assignment_status'], $locale);
                      $statusLabel = $badgeMeta['label'];
                      $statusClass = $badgeMeta['class'];
                      $statusIcon  = $badgeMeta['icon'];
                      $condLabel   = beneficiary_condition_name($item['beneficiary_condition'] ?? '');

                      $modalJson = json_encode([
                          'assignment_id'        => (int)$item['assignment_id'],
                          'request_number'       => $item['request_number'],
                          'assignment_status'    => $item['assignment_status'],
                          'status_name'          => $statusLabel,
                          'beneficiary_name'     => $item['beneficiary_name'],
                          'condition_name'       => $condLabel,
                          'requester_name'       => $item['requester_name'],
                          'assigned_at'          => format_datetime($item['assigned_at']),
                          'proxy_reason'         => $item['proxy_reason'] ?? '',
                          'special_supplications'=> $item['special_supplications'] ?? '',
                      ], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE);
                    ?>
                    <article class="perf-assignment-row">
                      <!-- 1. Details Action Button (Reference shows Action button on the left in RTL) -->
                      <div class="perf-row-action-col">
                        <button type="button" class="perf-btn-details perf-trigger-details" data-assignment='<?= e($modalJson) ?>'>
                          <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path>
                            <circle cx="12" cy="12" r="3"></circle>
                          </svg>
                          <span><?= e(__('perf_btn_view_short', 'عرض')) ?></span>
                        </button>
                      </div>

                      <!-- 2. Date -->
                      <div class="perf-row-date-col">
                        <div class="perf-col-label"><?= e(__('perf_lbl_assigned_date', 'تاريخ الإسناد')) ?></div>
                        <div class="perf-col-value perf-date-text">
                          <span dir="ltr"><?= e(format_date($item['assigned_at'])) ?></span>
                          <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="perf-col-icon-subtle" aria-hidden="true">
                            <rect x="3" y="4" width="18" height="18" rx="2" ry="2"></rect>
                            <line x1="16" y1="2" x2="16" y2="6"></line>
                            <line x1="8" y1="2" x2="8" y2="6"></line>
                            <line x1="3" y1="10" x2="21" y2="10"></line>
                          </svg>
                        </div>
                      </div>

                      <!-- 3. Requester Details -->
                      <div class="perf-row-requester-col">
                        <div class="perf-col-label"><?= e(__('perf_lbl_requester', 'مقدم الطلب')) ?></div>
                        <div class="perf-col-value">
                          <span><?= e($item['requester_name']) ?></span>
                          <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="color: #10B981;" aria-hidden="true">
                            <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path>
                            <circle cx="12" cy="7" r="4"></circle>
                          </svg>
                        </div>
                      </div>

                      <!-- 4. Beneficiary Details -->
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

                      <!-- 6. Status Badge -->
                      <div class="perf-row-status-col">
                        <span class="perf-status-pill <?= e($statusClass) ?>">
                          <span><?= e($statusLabel) ?></span>
                          <?php if ($statusIcon === 'clock'): ?>
                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                              <circle cx="12" cy="12" r="10"></circle>
                              <polyline points="12 6 12 12 16 14"></polyline>
                            </svg>
                          <?php elseif ($statusIcon === 'gear'): ?>
                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                              <circle cx="12" cy="12" r="3"></circle>
                              <path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 0 1 0 2.83 2 2 0 0 1-2.83 0l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-2 2 2 2 0 0 1-2-2v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 0 1-2.83 0 2 2 0 0 1 0-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1-2-2 2 2 0 0 1 2-2h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 0 1 0-2.83 2 2 0 0 1 2.83 0l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 2-2 2 2 0 0 1 2 2v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 0 1 2.83 0 2 2 0 0 1 0 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 2 2 2 2 0 0 1-2 2h-.09a1.65 1.65 0 0 0-1.51 1z"></path>
                            </svg>
                          <?php elseif ($statusIcon === 'check'): ?>
                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                              <polyline points="20 6 9 17 4 12"></polyline>
                            </svg>
                          <?php else: ?>
                            <span class="perf-status-dot" aria-hidden="true"></span>
                          <?php endif; ?>
                        </span>
                      </div>
                    </article>
                  <?php endforeach; ?>
                </div>
              <?php endif; ?>
            </section>
          


        <!-- 4. Section: Upcoming Tasks (Real Canonical Step Progress & Table Layout) -->
        <section class="perf-card perf-upcoming-section" aria-label="<?= e(__('perf_upcoming_tasks_title', 'المهام والتكليفات القادمة')) ?>">
          <div class="perf-card-header">
            <div class="perf-card-title-group">
              <h2 class="perf-card-title">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="perf-title-icon" aria-hidden="true">
                  <rect x="3" y="4" width="18" height="18" rx="2" ry="2"></rect>
                  <line x1="16" y1="2" x2="16" y2="6"></line>
                  <line x1="8" y1="2" x2="8" y2="6"></line>
                  <line x1="3" y1="10" x2="21" y2="10"></line>
                </svg>
                <span><?= e(__('perf_upcoming_tasks_title', 'المهام والتكليفات القادمة')) ?></span>
              </h2>
              <p class="perf-card-subtitle"><?= e(__('perf_upcoming_tasks_subtitle', 'مواعيد العمرات المجدولة والتكليفات بانتظار التنفيذ')) ?></p>
            </div>

            <a href="<?= url('performer/assignments.php') ?>" class="perf-btn-light-gold">
              <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <?php if ($dir === 'rtl'): ?>
                  <polyline points="15 18 9 12 15 6"></polyline>
                <?php else: ?>
                  <polyline points="9 18 15 12 9 6"></polyline>
                <?php endif; ?>
              </svg>
              <span><?= e(__('perf_btn_view_all_tasks', 'عرض جميع المهام')) ?></span>
            </a>
          </div>

          <?php if (empty($upcomingTasks)): ?>
            <!-- Clean Empty State (Approved Visual Reference) -->
            <div class="perf-empty-state">
              <div class="perf-empty-icon-wrap" aria-hidden="true">
                <svg width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                  <path d="M16 4h2a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2h2"></path>
                  <rect x="8" y="2" width="8" height="4" rx="1" ry="1"></rect>
                  <line x1="9" y1="11" x2="15" y2="11"></line>
                  <line x1="9" y1="15" x2="15" y2="15"></line>
                </svg>
              </div>
              <h4 class="perf-empty-title"><?= e(__('perf_empty_tasks_title')) ?></h4>
              <p class="perf-empty-desc"><?= e(__('perf_empty_tasks_desc')) ?></p>
            </div>
          <?php else: ?>
            <!-- Reference Data Table for Upcoming Ritual Step Tasks -->
            <div class="perf-table-responsive">
              <table class="perf-tasks-table">
                <thead>
                  <tr>
                    <th scope="col" class="perf-th-status"><?= e(__('perf_th_status', 'الحالة')) ?></th>
                    <th scope="col" class="perf-th-req"><?= e(__('perf_lbl_request_num', 'رقم الطلب')) ?></th>
                    <th scope="col" class="perf-th-step"><?= e(__('perf_th_current_ritual', 'النسك الحالي')) ?></th>
                    <th scope="col" class="perf-th-beneficiary"><?= e(__('perf_lbl_beneficiary', 'اسم المستفيد')) ?></th>
                    <th scope="col" class="perf-th-date"><?= e(__('perf_th_date', 'تاريخ')) ?></th>
                    <th scope="col" class="perf-th-time"><?= e(__('perf_th_time', 'التوقيت')) ?></th>
                  </tr>
                </thead>
                <tbody>
                  <?php foreach ($upcomingTasks as $task): ?>
                    <?php
                      $stepStatus = $task['step_status'] ?? 'pending';
                      $stepStatusLabel = ($stepStatus === 'in_progress')
                          ? (($locale === 'ar') ? 'قيد التنفيذ الميداني' : umrah_step_status_name($stepStatus))
                          : (($locale === 'ar') ? 'بانتظار البدء' : umrah_step_status_name($stepStatus));
                      $stepBadgeClass = ($stepStatus === 'in_progress') ? 'perf-badge-blue' : 'perf-badge-amber';
                      $stepName = canonical_umrah_step_name($task['step_order'] ?? 0) ?: (($locale === 'ar') ? $task['step_name_ar'] : $task['step_name_en']);
                      $taskDate = !empty($task['assigned_at']) ? format_date($task['assigned_at']) : date('Y-m-d');
                      $taskTime = !empty($task['assigned_at']) ? format_time($task['assigned_at'], 'h:i A') : '09:00 ص';
                      if ($locale === 'ar') {
                          $taskTime = str_replace(['AM', 'PM'], ['ص', 'م'], $taskTime);
                      }
                    ?>
                    <tr>
                      <!-- 1. Status Pill -->
                      <td class="perf-td-status">
                        <span class="perf-status-pill <?= e($stepBadgeClass) ?>">
                          <span><?= e($stepStatusLabel) ?></span>
                          <?php if ($stepStatus === 'in_progress'): ?>
                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                              <circle cx="12" cy="12" r="3"></circle>
                              <path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 0 1 0 2.83 2 2 0 0 1-2.83 0l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-2 2 2 2 0 0 1-2-2v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 0 1-2.83 0 2 2 0 0 1 0-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1-2-2 2 2 0 0 1 2-2h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 0 1 0-2.83 2 2 0 0 1 2.83 0l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 2-2 2 2 0 0 1 2 2v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 0 1 2.83 0 2 2 0 0 1 0 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 2 2 2 2 0 0 1-2 2h-.09a1.65 1.65 0 0 0-1.51 1z"></path>
                            </svg>
                          <?php else: ?>
                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                              <circle cx="12" cy="12" r="10"></circle>
                              <polyline points="12 6 12 12 16 14"></polyline>
                            </svg>
                          <?php endif; ?>
                        </span>
                      </td>

                      <!-- 2. Request Number -->
                      <td class="perf-td-req">
                        <span class="perf-req-code" dir="ltr"><?= e($task['request_number']) ?></span>
                      </td>

                      <!-- 3. Current Ritual Stage -->
                      <td class="perf-td-step">
                        <span class="perf-step-highlight"><?= e($stepName) ?></span>
                      </td>

                      <!-- 4. Beneficiary -->
                      <td class="perf-td-beneficiary">
                        <div class="perf-col-value">
                          <span><?= e($task['beneficiary_name']) ?></span>
                          <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="color: #3B82F6;" aria-hidden="true">
                            <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path>
                            <circle cx="12" cy="7" r="4"></circle>
                          </svg>
                        </div>
                      </td>

                      <!-- 5. Date -->
                      <td class="perf-td-date">
                        <div class="perf-col-value perf-date-text">
                          <span dir="ltr"><?= e($taskDate) ?></span>
                          <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="perf-col-icon-subtle" aria-hidden="true">
                            <rect x="3" y="4" width="18" height="18" rx="2" ry="2"></rect>
                            <line x1="16" y1="2" x2="16" y2="6"></line>
                            <line x1="8" y1="8" x2="8" y2="6"></line>
                            <line x1="3" y1="10" x2="21" y2="10"></line>
                          </svg>
                        </div>
                      </td>

                      <!-- 6. Time -->
                      <td class="perf-td-time">
                        <div class="perf-col-value perf-date-text">
                          <span dir="ltr"><?= e($taskTime) ?></span>
                          <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="perf-col-icon-subtle" aria-hidden="true">
                            <circle cx="12" cy="12" r="10"></circle>
                            <polyline points="12 6 12 12 16 14"></polyline>
                          </svg>
                        </div>
                      </td>
                    </tr>
                  <?php endforeach; ?>
                </tbody>
              </table>
            </div>
          <?php endif; ?>
        </section>
          </div>

          <!-- Secondary Compact Column (Profile Summary + Quick Links) -->
          <div class="perf-column-side">
            <!-- Section B: Performer Profile Summary -->
            <section class="perf-card perf-profile-card" aria-label="<?= e(__('perf_profile_title')) ?>">
              <div class="perf-card-header">
                <div class="perf-card-title-group">
                  <h3 class="perf-card-title">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="perf-title-icon" aria-hidden="true">
                      <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path>
                      <circle cx="12" cy="7" r="4"></circle>
                    </svg>
                    <span><?= e(__('perf_profile_title', 'الملف الشخصي لمؤدي العمرة')) ?></span>
                  </h3>
                </div>
              </div>

              <!-- Profile Identity Block: Circular Avatar + Name + Verified Badge + Subtitle -->
              <div class="perf-profile-id-block">
                <div class="perf-profile-avatar-wrap">
                  <div class="perf-profile-avatar-circle" aria-hidden="true">
                    <?php if (!empty($performerAvatar['has_photo']) && !empty($performerAvatar['photo_url'])): ?>
                      <img src="<?= e($performerAvatar['photo_url']) ?>" 
                           alt="<?= e($performerAvatar['name']) ?>" 
                           style="width: 100%; height: 100%; object-fit: cover; border-radius: 50%; display: block;" 
                           onerror="this.style.display='none'; if(this.nextElementSibling){this.nextElementSibling.style.display='block';}">
                      <svg width="34" height="34" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" style="display: none;">
                        <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path>
                        <circle cx="12" cy="7" r="4"></circle>
                      </svg>
                    <?php else: ?>
                      <svg width="34" height="34" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path>
                        <circle cx="12" cy="7" r="4"></circle>
                      </svg>
                    <?php endif; ?>
                  </div>
                  <span class="perf-avatar-online-dot" title="<?= e(__('perf_profile_account_active', 'حساب نشط')) ?>" aria-hidden="true"></span>
                </div>

                <div class="perf-profile-id-info">
                  <h4 class="perf-profile-name">
                    <span><?= e($profile['full_name'] ?? Auth::name() ?? '—') ?></span>
                    <svg class="perf-verified-badge" width="18" height="18" viewBox="0 0 24 24" fill="#3B82F6" stroke="none" aria-hidden="true">
                      <path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm-2 15l-5-5 1.41-1.41L10 14.17l7.59-7.59L19 8l-9 9z"/>
                    </svg>
                  </h4>
                  <div class="perf-profile-role"><?= e(__('perf_profile_role_title', 'مؤدي عمرة معتمد')) ?></div>
                </div>
              </div>

              <!-- Profile Contact Rows with Chevrons (Reference Layout) -->
              <div class="perf-profile-contact-list">
                <!-- Email -->
                <div class="perf-profile-contact-row">
                  <div class="perf-contact-icon-box" aria-hidden="true">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                      <path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"></path>
                      <polyline points="22,6 12,13 2,6"></polyline>
                    </svg>
                  </div>
                  <div class="perf-contact-text" dir="ltr"><?= e($profile['email'] ?? '—') ?></div>
                  <svg class="perf-contact-chevron" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <?php if ($dir === 'rtl'): ?>
                      <polyline points="15 18 9 12 15 6"></polyline>
                    <?php else: ?>
                      <polyline points="9 18 15 12 9 6"></polyline>
                    <?php endif; ?>
                  </svg>
                </div>

                <!-- Phone -->
                <div class="perf-profile-contact-row">
                  <div class="perf-contact-icon-box" aria-hidden="true">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                      <path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z"></path>
                    </svg>
                  </div>
                  <div class="perf-contact-text" dir="ltr"><?= e($profile['phone_number'] ?? '—') ?></div>
                  <svg class="perf-contact-chevron" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <?php if ($dir === 'rtl'): ?>
                      <polyline points="15 18 9 12 15 6"></polyline>
                    <?php else: ?>
                      <polyline points="9 18 15 12 9 6"></polyline>
                    <?php endif; ?>
                  </svg>
                </div>

                <!-- Location (From existing profile data or Saudi default) -->
                <div class="perf-profile-contact-row">
                  <div class="perf-contact-icon-box" aria-hidden="true">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                      <path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"></path>
                      <circle cx="12" cy="10" r="3"></circle>
                    </svg>
                  </div>
                  <div class="perf-contact-text"><?= e($profile['city'] ?? $profile['location'] ?? 'الرياض، المملكة العربية السعودية') ?></div>
                  <svg class="perf-contact-chevron" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <?php if ($dir === 'rtl'): ?>
                      <polyline points="15 18 9 12 15 6"></polyline>
                    <?php else: ?>
                      <polyline points="9 18 15 12 9 6"></polyline>
                    <?php endif; ?>
                  </svg>
                </div>
              </div>

              <!-- Button: View Profile (Reference Style: Icon on right + Text) -->
              <a href="<?= url('performer/profile.php') ?>" class="perf-btn-outline-full">
                <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                  <circle cx="12" cy="12" r="3"></circle>
                  <path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 0 1 0 2.83 2 2 0 0 1-2.83 0l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-2 2 2 2 0 0 1-2-2v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 0 1-2.83 0 2 2 0 0 1 0-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1-2-2 2 2 0 0 1 2-2h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 0 1 0-2.83 2 2 0 0 1 2.83 0l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 2-2 2 2 0 0 1 2 2v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 0 1 2.83 0 2 2 0 0 1 0 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 2 2 2 2 0 0 1-2 2h-.09a1.65 1.65 0 0 0-1.51 1z"></path>
                </svg>
                <span><?= e(__('perf_btn_view_profile', 'عرض الملف الشخصي')) ?></span>
              </a>
            </section>

            <!-- Section C: Quick Actions (Reference 2x2 Grid) -->
            <section class="perf-card perf-quick-card" aria-label="<?= e(__('perf_quick_actions_title', 'الإجراءات السريعة والوصول المباشر')) ?>">
              <div class="perf-card-header">
                <div class="perf-card-title-group">
                  <h3 class="perf-card-title">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="perf-title-icon" aria-hidden="true">
                      <polygon points="13 2 3 14 12 14 11 22 21 10 12 10 13 2"></polygon>
                    </svg>
                    <span><?= e(__('perf_quick_actions_title', 'الإجراءات السريعة والوصول المباشر')) ?></span>
                  </h3>
                </div>
              </div>

              <div class="perf-quick-grid-2x2">
                <!-- Action 1: Assignments (Active) -->
                <a href="<?= url('performer/assignments.php') ?>" class="perf-quick-tile">
                  <div class="perf-qtile-top">
                    <div class="perf-qtile-icon perf-tint-teal" aria-hidden="true">
                      <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <polygon points="12 2 2 7 12 12 22 7 12 2"></polygon>
                        <polyline points="2 17 12 22 22 17"></polyline>
                        <polyline points="2 12 12 17 22 12"></polyline>
                      </svg>
                    </div>
                  </div>
                  <div class="perf-qtile-text">
                    <span class="perf-qtile-title"><?= e(__('perf_nav_assignments', 'إسناداتي وتكليفاتي')) ?></span>
                    <span class="perf-qtile-desc"><?= e(__('perf_quick_link_assignments_desc', 'مراجعة التكليفات المسندة')) ?></span>
                  </div>
                </a>

                <!-- Action 2: Execution & Steps (Active) -->
                <a href="<?= e($quickExecutionUrl) ?>" class="perf-quick-tile">
                  <div class="perf-qtile-top">
                    <div class="perf-qtile-icon perf-tint-blue" aria-hidden="true">
                      <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <circle cx="12" cy="12" r="3"></circle>
                        <path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 0 1 0 2.83 2 2 0 0 1-2.83 0l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-2 2 2 2 0 0 1-2-2v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 0 1-2.83 0 2 2 0 0 1 0-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1-2-2 2 2 0 0 1 2-2h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 0 1 0-2.83 2 2 0 0 1 2.83 0l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 2-2 2 2 0 0 1 2 2v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 0 1 2.83 0 2 2 0 0 1 0 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 2 2 2 2 0 0 1-2 2h-.09a1.65 1.65 0 0 0-1.51 1z"></path>
                      </svg>
                    </div>
                  </div>
                  <div class="perf-qtile-text">
                    <span class="perf-qtile-title"><?= e(__('perf_nav_execution', 'التنفيذ ومراحل العمرة')) ?></span>
                    <span class="perf-qtile-desc"><?= e(__('perf_quick_link_execution_desc', 'بدء تنفيذ المناسك ومتابعة مراحل الطواف والسعي ميدانياً')) ?></span>
                  </div>
                </a>

                <!-- Action 3: Evidence Upload (Active) -->
                <a href="<?= url('performer/evidence-center.php') ?>" class="perf-quick-tile">
                  <div class="perf-qtile-top">
                    <div class="perf-qtile-icon perf-tint-purple" aria-hidden="true">
                      <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <rect x="3" y="3" width="18" height="18" rx="2" ry="2"></rect>
                        <circle cx="8.5" cy="8.5" r="1.5"></circle>
                        <polyline points="21 15 16 10 5 21"></polyline>
                      </svg>
                    </div>
                  </div>
                  <div class="perf-qtile-text">
                    <span class="perf-qtile-title"><?= e(__('perf_nav_evidence', 'رفع أدلة التوثيق')) ?></span>
                    <span class="perf-qtile-desc"><?= e(__('perf_quick_link_evidence_desc', 'تسجيل ورفع المقاطع المرئية وإثباتات كل نسك للمشرف')) ?></span>
                  </div>
                </a>

                <!-- Action 4: Achievements Record -->
                <a href="<?= url('performer/achievements.php') ?>" class="perf-quick-tile">
                  <div class="perf-qtile-top">
                    <div class="perf-qtile-icon perf-tint-amber" aria-hidden="true">
                      <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <line x1="18" y1="20" x2="18" y2="10"></line>
                        <line x1="12" y1="20" x2="12" y2="4"></line>
                        <line x1="6" y1="20" x2="6" y2="14"></line>
                      </svg>
                    </div>
                  </div>
                  <div class="perf-qtile-text">
                    <span class="perf-qtile-title"><?= e(__('perf_nav_achievements', 'سجل الإنجازات')) ?></span>
                    <span class="perf-qtile-desc"><?= e(__('perf_quick_link_achievements_desc', 'عرض إحصائياتك وإنجازاتك')) ?></span>
                  </div>
                </a>
              </div>
            </section>
          </div>
        </div>
      </main>
    </div>
  </div>

  <!-- Assignment Details Accessible Modal Dialog -->
  <div class="perf-modal-backdrop" id="perfAssignmentModal" role="dialog" aria-modal="true" aria-labelledby="modalTitle">
    <div class="perf-modal-card">
      <div class="perf-modal-header">
        <h3 class="perf-modal-title" id="modalTitle"><?= e(__('perf_modal_details_title')) ?></h3>
        <button type="button" class="perf-modal-close-btn" id="perfModalCloseBtn" aria-label="<?= e(__('perf_modal_close')) ?>">
          <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <line x1="18" y1="6" x2="6" y2="18"></line>
            <line x1="6" y1="6" x2="18" y2="18"></line>
          </svg>
        </button>
      </div>

      <div class="perf-modal-body">
        <div class="perf-modal-grid">
          <div class="perf-modal-field">
            <span class="perf-modal-lbl"><?= e(__('perf_lbl_request_num')) ?></span>
            <span class="perf-modal-val" id="modalReqNumber" style="font-family: monospace;">—</span>
          </div>
          <div class="perf-modal-field">
            <span class="perf-modal-lbl"><?= e(__('admin_assign_th_status', 'حالة الإسناد')) ?></span>
            <span class="perf-modal-val" id="modalStatus">—</span>
          </div>
          <div class="perf-modal-field">
            <span class="perf-modal-lbl"><?= e(__('perf_lbl_beneficiary')) ?></span>
            <span class="perf-modal-val" id="modalBeneficiary">—</span>
          </div>
          <div class="perf-modal-field">
            <span class="perf-modal-lbl"><?= e(__('perf_lbl_requester')) ?></span>
            <span class="perf-modal-val" id="modalRequester">—</span>
          </div>
          <div class="perf-modal-field">
            <span class="perf-modal-lbl"><?= e(__('perf_lbl_assigned_date')) ?></span>
            <span class="perf-modal-val" id="modalAssignedDate">—</span>
          </div>
        </div>

        <div class="perf-modal-field">
          <span class="perf-modal-lbl"><?= e(__('perf_modal_proxy_reason')) ?></span>
          <p class="perf-modal-val" id="modalProxyReason" style="font-size: 0.88rem; font-weight: normal; margin: 0; line-height: 1.5;">—</p>
        </div>

        <div class="perf-modal-field">
          <span class="perf-modal-lbl"><?= e(__('perf_modal_special_supplications')) ?></span>
          <p class="perf-modal-val" id="modalSupplications" style="font-size: 0.88rem; font-weight: normal; margin: 0; line-height: 1.5;">—</p>
        </div>
      </div>

      <div class="perf-modal-footer">
        <button type="button" class="perf-btn-gold" id="perfModalFooterCloseBtn" style="font-size: 0.85rem;">
          <?= e(__('perf_modal_close')) ?>
        </button>
      </div>
    </div>
  </div>

  <script src="<?= asset_url('js/performer.js') ?>"></script>
</body>
</html>
