<?php
/**
 * INABA (إنابة) — Admin Assignment Details Workspace
 * Phase A5: Assignment Details + Request Summary + Performer Info + History + Execution + Safe Reassignment
 */

require_once __DIR__ . '/../../bootstrap.php';

// Enforce Admin or Supervisor access to Assignment Details Workspace
RequireRole::handle(['admin', 'supervisor']);

$assignmentId = (int)($_GET['id'] ?? 0);
if ($assignmentId <= 0) {
    Session::flash('error', 'admin_assign_err_invalid_input');
    header('Location: ' . url('admin/assignments/index.php'));
    exit;
}

$assignmentService = new AdminAssignmentService();
$adminRepo = new AdminAssignmentRepository();

// Handle Administrative Reassignment Action (POST + CSRF + PRG)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        Session::flash('error', 'csrf_invalid');
        header('Location: ' . url('admin/assignments/show.php?id=' . $assignmentId));
        exit;
    }

    // Reassignment is an Administrative Review capability (Admin or Supervisor)
    if (!function_exists('auth_has_role') || (!auth_has_role('admin') && !auth_has_role('supervisor'))) {
        Session::flash('error', __('auth_access_denied'));
        header('Location: ' . url('admin/assignments/show.php?id=' . $assignmentId));
        exit;
    }

    $action = trim((string)($_POST['admin_action'] ?? ''));
    if ($action === 'confirm_execution_date') {
        $execDate = trim((string)($_POST['approved_execution_date'] ?? ''));
        $adminId = (int)Auth::id();
        $result = $assignmentService->confirmExecutionDate($assignmentId, $execDate, $adminId);
        if (!empty($result['success'])) {
            Session::flash('success', 'admin_assign_success_date_updated');
        } else {
            Session::flash('error', $result['error'] ?? 'admin_assign_err_transaction_failed');
        }
        header('Location: ' . url('admin/assignments/show.php?id=' . $assignmentId));
        exit;
    }

    if ($action === 'reassign') {
        $newPerformerId = (int)($_POST['new_performer_id'] ?? 0);
        $reason = trim((string)($_POST['reassignment_reason'] ?? ''));
        $adminId = (int)Auth::id();

        $result = $assignmentService->reassignAssignment($assignmentId, $newPerformerId, $adminId, $reason);

        if (!empty($result['success'])) {
            Session::flash('success', 'admin_assign_success_reassigned');
            $newId = (int)($result['assignment_id'] ?? $assignmentId);
            header('Location: ' . url('admin/assignments/show.php?id=' . $newId));
            exit;
        } else {
            Session::flash('error', $result['error'] ?? 'admin_assign_err_transaction_failed');
            header('Location: ' . url('admin/assignments/show.php?id=' . $assignmentId));
            exit;
        }
    }
}

// Fetch Full Assignment Aggregate Details
$data = $assignmentService->getAssignmentDetails($assignmentId);
if (!$data || empty($data['assignment'])) {
    Session::flash('error', 'admin_assign_err_not_found');
    header('Location: ' . url('admin/assignments/index.php'));
    exit;
}

$assignment   = $data['assignment'];
$history      = $data['history'];
$stepProgress = $data['step_progress'];

$eligiblePerformers = $adminRepo->getEligiblePerformers();

$adminName   = Auth::name() ?? __('admin_role_administrator');
$pageTitle   = __('admin_assign_details_title') . ' #' . $assignment['id'];
$topbarTitle = __('admin_assign_details_title');
$locale      = current_locale();
$dir         = current_direction();

$flashSuccess = Session::getFlash('success');
$flashError   = Session::getFlash('error');

$isAdmin = function_exists('auth_has_role') && auth_has_role('admin');

$assignStatus = $assignment['assignment_status'];
$statusName   = assignment_status_name($assignStatus);
$statusPillClass = 'status-pill-' . $assignStatus;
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

      <!-- Header Navigation Row -->
      <section class="admin-header-row" aria-label="<?= e(__('admin_assign_details_title')) ?>">
        <div>
          <div style="display:flex; align-items:center; gap:0.75rem; margin-bottom:0.35rem;">
            <a href="<?= url('admin/assignments/index.php') ?>" class="btn btn-outline btn-sm" style="padding:0.35rem 0.65rem;">
              <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <line x1="<?= $dir === 'rtl' ? '5' : '19' ?>" y1="12" x2="<?= $dir === 'rtl' ? '19' : '5' ?>" y2="12"></line>
                <polyline points="<?= $dir === 'rtl' ? '12 5 19 12 12 19' : '12 19 5 12 12 5' ?>"></polyline>
              </svg>
              <span><?= e(__('admin_assign_back_to_list')) ?></span>
            </a>
            <span class="badge-request-num"><?= e($assignment['request_number']) ?></span>
            <span class="badge <?= e($statusPillClass) ?>">
              <span class="admin-status-dot" aria-hidden="true"></span>
              <?= e($statusName) ?>
            </span>
          </div>
          <h2 class="admin-greeting-heading"><?= e(__('admin_assign_details_title')) ?> #<?= (int)$assignment['id'] ?></h2>
          <p class="admin-greeting-sub"><?= e(__('admin_assign_details_subtitle')) ?></p>
        </div>

        <div class="admin-header-actions">
          <a href="<?= url('admin/requests/show.php?id=' . (int)$assignment['request_id']) ?>" class="btn btn-outline btn-md">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
              <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
              <polyline points="14 2 14 8 20 8"></polyline>
            </svg>
            <span><?= e(__('admin_assign_back_to_request')) ?></span>
          </a>
        </div>
      </section>

      <!-- Details Multi-Card Grid -->
      <div class="admin-details-grid" style="display:grid; grid-template-columns:repeat(auto-fit, minmax(360px, 1fr)); gap:1.25rem;">

        <!-- 1. Assignment Overview Card -->
        <div class="admin-details-card">
          <div class="admin-details-card-header">
            <div class="admin-card-icon" aria-hidden="true">
              <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <path d="M10 13a5 5 0 0 0 7.54.54l3-3a5 5 0 0 0-7.07-7.07l-1.72 1.71"></path>
                <path d="M14 11a5 5 0 0 0-7.54-.54l-3 3a5 5 0 0 0 7.07 7.07l1.71-1.71"></path>
              </svg>
            </div>
            <h3 class="admin-details-card-title"><?= e(__('admin_assign_sec_overview')) ?></h3>
          </div>
          <div class="admin-details-card-body">
            <dl class="admin-info-dl">
              <div class="admin-info-row">
                <dt class="admin-info-dt"><?= e(__('admin_assign_id_label')) ?></dt>
                <dd class="admin-info-dd"><strong>#<?= (int)$assignment['id'] ?></strong></dd>
              </div>
              <div class="admin-info-row">
                <dt class="admin-info-dt"><?= e(__('admin_assign_th_status')) ?></dt>
                <dd class="admin-info-dd">
                  <span class="badge <?= e($statusPillClass) ?>">
                    <span class="admin-status-dot" aria-hidden="true"></span>
                    <?= e($statusName) ?>
                  </span>
                </dd>
              </div>
              <div class="admin-info-row">
                <dt class="admin-info-dt"><?= e(__('admin_assign_assigned_by')) ?></dt>
                <dd class="admin-info-dd"><?= e($assignment['assigner_name']) ?></dd>
              </div>
              <div class="admin-info-row">
                <dt class="admin-info-dt"><?= e(__('admin_assign_th_assigned_at')) ?></dt>
                <dd class="admin-info-dd"><?= e(format_datetime($assignment['assigned_at'])) ?></dd>
              </div>
              <div class="admin-info-row">
                <dt class="admin-info-dt"><?= e(__('admin_assign_th_responded_at')) ?></dt>
                <dd class="admin-info-dd">
                  <?= $assignment['responded_at'] ? e(format_datetime($assignment['responded_at'])) : '—' ?>
                </dd>
              </div>
              <div class="admin-info-row">
                <dt class="admin-info-dt"><?= e(__('admin_assign_th_completed_at')) ?></dt>
                <dd class="admin-info-dd">
                  <?= !empty($assignment['completed_at']) ? e(format_datetime($assignment['completed_at'])) : ('— (' . e(__('admin_assign_not_completed')) . ')') ?>
                </dd>
              </div>
              <div class="admin-info-row" style="flex-wrap: wrap;">
                <dt class="admin-info-dt"><?= e(__('admin_assign_approved_date_label', 'موعد التنفيذ المعتمد')) ?></dt>
                <dd class="admin-info-dd" style="display:flex; align-items:center; gap:0.5rem; flex-wrap:wrap;">
                  <?php if (!empty($assignment['approved_execution_date'])): ?>
                    <span style="font-weight:700; color:#065F46;"><?= e(format_localized_date($assignment['approved_execution_date'], $locale)) ?></span>
                    <span class="status-pill status-pill-active" style="font-size:0.75rem; padding:2px 8px;"><?= e(__('admin_status_approved', 'معتمد')) ?></span>
                  <?php elseif (!empty($assignment['preferred_date'])): ?>
                    <span style="color:#B45309;"><?= e(format_localized_date($assignment['preferred_date'], $locale)) ?></span>
                    <span class="status-pill status-pill-pending" style="font-size:0.75rem; padding:2px 8px;"><?= e(__('perf_awaiting_admin_date_confirmation', 'بانتظار الاعتماد')) ?></span>
                  <?php else: ?>
                    <span style="color:var(--admin-text-subtle);"><?= e(__('perf_awaiting_admin_date_confirmation', 'غير محدد')) ?></span>
                  <?php endif; ?>

                  <?php if (!in_array($assignStatus, ['completed', 'cancelled', 'reassigned'], true) && AdminAssignmentRepository::supportsApprovedExecutionDate()): ?>
                    <button type="button" class="btn btn-outline btn-sm" onclick="document.getElementById('dateModal').style.display='flex';" style="padding:0.2rem 0.6rem; font-size:0.75rem;">
                      <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"></path><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"></path></svg>
                      <span><?= e(__('admin_assign_confirm_date_btn', 'اعتماد / تعديل')) ?></span>
                    </button>
                  <?php endif; ?>
                </dd>
              </div>
            </dl>
          </div>
        </div>

        <!-- 2. Request & Beneficiary Card -->
        <div class="admin-details-card">
          <div class="admin-details-card-header">
            <div class="admin-card-icon" aria-hidden="true">
              <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
                <polyline points="14 2 14 8 20 8"></polyline>
              </svg>
            </div>
            <h3 class="admin-details-card-title"><?= e(__('admin_assign_sec_request')) ?></h3>
          </div>
          <div class="admin-details-card-body">
            <dl class="admin-info-dl">
              <div class="admin-info-row">
                <dt class="admin-info-dt"><?= e(__('admin_assign_th_request_num')) ?></dt>
                <dd class="admin-info-dd">
                  <a href="<?= url('admin/requests/show.php?id=' . (int)$assignment['request_id']) ?>" class="badge-request-num">
                    <?= e($assignment['request_number']) ?>
                  </a>
                </dd>
              </div>
              <div class="admin-info-row">
                <dt class="admin-info-dt"><?= e(__('admin_req_th_status', 'حالة الطلب')) ?></dt>
                <dd class="admin-info-dd">
                  <span class="badge <?= e(request_status_badge_class($assignment['request_current_status'])) ?>">
                    <?= e(request_status_name($assignment['request_current_status'])) ?>
                  </span>
                </dd>
              </div>
              <div class="admin-info-row">
                <dt class="admin-info-dt"><?= e(__('admin_assign_sec_beneficiary')) ?></dt>
                <dd class="admin-info-dd">
                  <strong><?= e($assignment['beneficiary_name']) ?></strong>
                  <span style="font-size:0.8rem; color:var(--admin-text-subtle);">
                    (<?= e(beneficiary_condition_name($assignment['beneficiary_condition'] ?? '')) ?>)
                  </span>
                </dd>
              </div>
              <?php if (!empty($assignment['relationship_to_beneficiary'])): ?>
                <div class="admin-info-row">
                  <dt class="admin-info-dt"><?= e(__('req_relationship', 'صلة القرابة')) ?></dt>
                  <dd class="admin-info-dd"><?= e(relationship_name($assignment['relationship_to_beneficiary'])) ?></dd>
                </div>
              <?php endif; ?>
              <div class="admin-info-row">
                <dt class="admin-info-dt"><?= e(__('admin_assign_sec_requester')) ?></dt>
                <dd class="admin-info-dd">
                  <?= e($assignment['requester_name']) ?>
                  <span dir="ltr" style="font-size:0.8rem; color:var(--admin-text-subtle); display:block;"><?= e($assignment['requester_email']) ?></span>
                </dd>
              </div>
              <?php if (!empty($assignment['preferred_date']) || !empty($assignment['preferred_period'])): ?>
                <div class="admin-info-row">
                  <dt class="admin-info-dt"><?= !empty($assignment['preferred_date']) ? e(__('req_preferred_date_label', 'التاريخ المفضل لتنفيذ العمرة')) : e(__('req_period_label', 'الفترة المفضلة')) ?></dt>
                  <dd class="admin-info-dd"><?= e(preferred_execution_display($assignment['preferred_date'] ?? null, $assignment['preferred_period'] ?? null)) ?></dd>
                </div>
              <?php endif; ?>
              <div class="admin-info-row">
                <dt class="admin-info-dt"><?= e(__('req_date', 'تاريخ تقديم الطلب')) ?></dt>
                <dd class="admin-info-dd"><?= e(format_datetime($assignment['request_created_at'])) ?></dd>
              </div>
              <?php if (!empty($assignment['proxy_reason'])): ?>
                <div class="admin-info-row" style="flex-direction:column; align-items:flex-start; gap:0.35rem;">
                  <dt class="admin-info-dt"><?= e(__('req_reason_label', 'مسوغات طلب الإنابة')) ?></dt>
                  <dd class="admin-info-dd" style="width:100%; font-size:0.85rem; line-height:1.6; background:var(--admin-surface-subtle); padding:0.65rem 0.85rem; border-radius:6px; border:1px solid var(--admin-border-subtle);">
                    <?= nl2br(e($assignment['proxy_reason'])) ?>
                  </dd>
                </div>
              <?php endif; ?>
              <?php if (!empty($assignment['special_supplications'])): ?>
                <div class="admin-info-row" style="flex-direction:column; align-items:flex-start; gap:0.35rem;">
                  <dt class="admin-info-dt"><?= e(__('req_supplications_label', 'الأدعية المخصصة')) ?></dt>
                  <dd class="admin-info-dd" style="width:100%; font-size:0.85rem; line-height:1.6; background:rgba(212, 175, 55, 0.08); padding:0.65rem 0.85rem; border-radius:6px; border:1px solid rgba(212, 175, 55, 0.25); color:var(--admin-gold-primary);">
                    <?= nl2br(e($assignment['special_supplications'])) ?>
                  </dd>
                </div>
              <?php endif; ?>
            </dl>
          </div>
        </div>

        <!-- 3. Assigned Performer Details Card -->
        <div class="admin-details-card">
          <div class="admin-details-card-header">
            <div class="admin-card-icon" aria-hidden="true">
              <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path>
                <circle cx="12" cy="7" r="4"></circle>
              </svg>
            </div>
            <h3 class="admin-details-card-title"><?= e(__('admin_assign_sec_performer')) ?></h3>
          </div>
          <div class="admin-details-card-body">
            <dl class="admin-info-dl">
              <div class="admin-info-row">
                <dt class="admin-info-dt"><?= e(__('admin_user_name', 'الاسم الكامل')) ?></dt>
                <dd class="admin-info-dd">
                  <strong><?= e($assignment['performer_name']) ?></strong>
                  <span class="badge-performer-approved" style="display:inline-flex;">
                    <span class="badge-dot" aria-hidden="true"></span>
                    <span><?= e(__('admin_assign_approved_badge')) ?></span>
                  </span>
                </dd>
              </div>
              <div class="admin-info-row">
                <dt class="admin-info-dt"><?= e(__('admin_user_email', 'البريد الإلكتروني')) ?></dt>
                <dd class="admin-info-dd"><span dir="ltr"><?= e($assignment['performer_email']) ?></span></dd>
              </div>
              <div class="admin-info-row">
                <dt class="admin-info-dt"><?= e(__('admin_user_phone', 'الجوال')) ?></dt>
                <dd class="admin-info-dd"><span dir="ltr"><?= e($assignment['performer_phone'] ?: '—') ?></span></dd>
              </div>
              <?php if (!empty($assignment['performer_experience_years'])): ?>
                <div class="admin-info-row">
                  <dt class="admin-info-dt"><?= e(__('admin_perf_th_experience', 'سنوات الخبرة')) ?></dt>
                  <dd class="admin-info-dd"><?= (int)$assignment['performer_experience_years'] ?> سنوات</dd>
                </div>
              <?php endif; ?>
              <?php if (!empty($assignment['performer_profile_id'])): ?>
                <div class="admin-info-row" style="margin-top:0.5rem;">
                  <dt class="admin-info-dt"></dt>
                  <dd class="admin-info-dd">
                    <a href="<?= url('admin/performers/show.php?id=' . (int)$assignment['performer_profile_id']) ?>" class="btn btn-outline btn-sm">
                      <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path>
                        <circle cx="12" cy="12" r="3"></circle>
                      </svg>
                      <span><?= e(__('admin_assign_view_performer')) ?></span>
                    </a>
                  </dd>
                </div>
              <?php endif; ?>
            </dl>
          </div>
        </div>

        <!-- 4. Reassignment Reason Card (Visible if status is 'reassigned' or reason recorded) -->
        <?php if (!empty($assignment['reassignment_reason']) || $assignStatus === 'reassigned'): ?>
          <div class="admin-details-card" style="border-left: 4px solid var(--admin-gold-primary);">
            <div class="admin-details-card-header">
              <div class="admin-card-icon" style="color:var(--admin-gold-primary);" aria-hidden="true">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                  <polyline points="1 4 1 10 7 10"></polyline>
                  <path d="M3.51 15a9 9 0 1 0 2.13-9.36L1 10"></path>
                </svg>
              </div>
              <h3 class="admin-details-card-title"><?= e(__('admin_assign_sec_reassignment')) ?></h3>
            </div>
            <div class="admin-details-card-body">
              <div class="admin-reason-history-box">
                <strong style="display:block; margin-bottom:0.35rem; color:var(--admin-text-main); font-size:0.9rem;">
                  <?= e(__('admin_assign_reassign_reason_label')) ?>:
                </strong>
                <?= nl2br(e($assignment['reassignment_reason'] ?: 'لم يتم تسجيل سبب تفصيلي')) ?>
              </div>
            </div>
          </div>
        <?php endif; ?>

        <!-- 5. Ritual Execution Progress Card (Read-Only) -->
        <div class="admin-details-card" style="grid-column: 1 / -1;">
          <div class="admin-details-card-header">
            <div class="admin-card-icon" aria-hidden="true">
              <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <polygon points="12 2 2 7 12 12 22 7 12 2"></polygon>
                <polyline points="2 17 12 22 22 17"></polyline>
                <polyline points="2 12 12 17 22 12"></polyline>
              </svg>
            </div>
            <h3 class="admin-details-card-title"><?= e(__('admin_assign_sec_execution')) ?></h3>
          </div>
          <div class="admin-details-card-body">
            <?php if (empty($stepProgress)): ?>
              <div class="admin-text-subtle" style="font-size:0.88rem; line-height:1.6;">
                ℹ️ لم يبدأ المؤدي تسجيل وتوثيق خطوات المناسك الميدانية لهذا الإسناد بعد.
              </div>
            <?php else: ?>
              <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(240px, 1fr)); gap:1rem;">
                <?php foreach ($stepProgress as $step): ?>
                  <?php
                    $stepStatus = $step['step_status'] ?? 'pending';
                    $badgeClass = match ($stepStatus) {
                        'completed' => 'badge-success',
                        'active'    => 'badge-primary',
                        default     => 'badge-secondary',
                    };
                    $stepName = canonical_umrah_step_name($step['step_order']) ?: (current_locale() === 'ar' ? $step['step_name_ar'] : $step['step_name_en']);
                  ?>
                  <div style="background:var(--admin-surface-subtle); border:1px solid var(--admin-border-subtle); border-radius:9px; padding:1.15rem; display:flex; flex-direction:column; gap:0.5rem;">
                    <div style="display:flex; justify-content:space-between; align-items:center;">
                      <span style="width:26px; height:26px; border-radius:50%; background:var(--admin-surface-card); border:1px solid var(--admin-border-card); display:flex; align-items:center; justify-content:center; font-weight:700; font-size:0.85rem; color:var(--admin-text-main);">
                        <?= (int)$step['step_order'] ?>
                      </span>
                      <span class="badge <?= e($badgeClass) ?>"><?= e($stepStatus) ?></span>
                    </div>
                    <strong style="font-size:0.95rem; color:var(--admin-text-main); margin-top:0.25rem;"><?= e($stepName) ?></strong>
                    <p style="font-size:0.8rem; color:var(--admin-text-subtle); margin:0; line-height:1.5;">
                      <?= e($step['step_description']) ?>
                    </p>
                    <?php if (!empty($step['performer_notes'])): ?>
                      <div style="margin-top:0.5rem; padding-top:0.5rem; border-top:1px solid var(--admin-border-subtle); font-size:0.8rem; color:var(--admin-emerald-primary);">
                        <strong>توثيق المؤدي:</strong> <?= e($step['performer_notes']) ?>
                      </div>
                    <?php endif; ?>
                    <?php if (!empty($step['evidences'])): ?>
                      <div style="margin-top:0.5rem; padding-top:0.5rem; border-top:1px solid var(--admin-border-subtle); display:flex; flex-direction:column; gap:0.4rem;">
                        <strong style="font-size:0.78rem; color:var(--admin-text-subtle);">
                          <?= e(__('admin_assign_evidences_count', 'أدلة الإثبات المرفقة')) ?> (<?= count($step['evidences']) ?>):
                        </strong>
                        <div style="display:flex; flex-wrap:wrap; gap:0.4rem;">
                          <?php foreach ($step['evidences'] as $ev): ?>
                            <a href="<?= url('admin/requests/evidence.php?id=' . (int)$ev['id']) ?>" target="_blank" class="btn btn-outline btn-xs" style="font-size:0.75rem; display:inline-flex; align-items:center; gap:0.3rem;" rel="noopener noreferrer">
                              <span><?= $ev['file_type'] === 'video' ? '📹' : ($ev['file_type'] === 'audio' ? '🎙️' : '📷') ?></span>
                              <span><?= e($ev['caption'] ?: __('admin_view_evidence', 'عرض الدليل')) ?></span>
                            </a>
                          <?php endforeach; ?>
                        </div>
                      </div>
                    <?php endif; ?>
                    <?php if (!empty($step['completed_at'])): ?>
                      <div style="font-size:0.75rem; color:var(--admin-text-subtle); margin-top:auto;">
                        <?= e(format_datetime($step['completed_at'])) ?>
                      </div>
                    <?php endif; ?>
                  </div>
                <?php endforeach; ?>
              </div>
            <?php endif; ?>
          </div>
        </div>

        <!-- 6. Request Full Assignments History Card (Preserves Immutable Historical Record) -->
        <div class="admin-details-card" style="grid-column: 1 / -1;">
          <div class="admin-details-card-header">
            <div class="admin-card-icon" aria-hidden="true">
              <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <circle cx="12" cy="12" r="10"></circle>
                <polyline points="12 6 12 12 14 14"></polyline>
              </svg>
            </div>
            <h3 class="admin-details-card-title"><?= e(__('admin_assign_sec_history')) ?> (<?= count($history) ?>)</h3>
          </div>
          <div class="admin-details-card-body">
            <div class="admin-table-responsive">
              <table class="admin-data-table">
                <thead>
                  <tr>
                    <th scope="col">#</th>
                    <th scope="col"><?= e(__('admin_assign_th_performer')) ?></th>
                    <th scope="col"><?= e(__('admin_assign_th_status')) ?></th>
                    <th scope="col"><?= e(__('admin_assign_th_assigned_at')) ?></th>
                    <th scope="col"><?= e(__('admin_assign_th_responded_at')) ?></th>
                    <th scope="col"><?= e(__('admin_assign_assigned_by')) ?></th>
                    <th scope="col"><?= e(__('admin_assign_sec_reassignment')) ?></th>
                    <th scope="col" style="text-align:center;"><?= e(__('admin_assign_th_actions')) ?></th>
                  </tr>
                </thead>
                <tbody>
                  <?php foreach ($history as $hItem): ?>
                    <?php
                      $isCurrentRow = ((int)$hItem['id'] === (int)$assignment['id']);
                      $hStatus = $hItem['assignment_status'];
                      $hStatusClass = 'status-pill-' . $hStatus;
                    ?>
                    <tr style="<?= $isCurrentRow ? 'background:var(--admin-surface-subtle); font-weight:600;' : '' ?>">
                      <td>
                        #<?= (int)$hItem['id'] ?>
                        <?php if ($isCurrentRow): ?>
                          <span style="font-size:0.75rem; color:var(--admin-emerald-primary);">(الحالي)</span>
                        <?php endif; ?>
                      </td>
                      <td><?= e($hItem['performer_name']) ?></td>
                      <td>
                        <span class="badge <?= e($hStatusClass) ?>" style="font-size:0.78rem;">
                          <?= e(assignment_status_name($hStatus)) ?>
                        </span>
                      </td>
                      <td style="font-size:0.82rem; color:var(--admin-text-subtle);"><?= e(format_datetime($hItem['assigned_at'])) ?></td>
                      <td style="font-size:0.82rem; color:var(--admin-text-subtle);"><?= $hItem['responded_at'] ? e(format_datetime($hItem['responded_at'])) : '—' ?></td>
                      <td style="font-size:0.85rem;"><?= e($hItem['assigner_name']) ?></td>
                      <td style="font-size:0.82rem; color:var(--admin-text-subtle); max-width:200px;">
                        <?= !empty($hItem['reassignment_reason']) ? e($hItem['reassignment_reason']) : '—' ?>
                      </td>
                      <td style="text-align:center;">
                        <?php if (!$isCurrentRow): ?>
                          <a href="<?= url('admin/assignments/show.php?id=' . (int)$hItem['id']) ?>" class="btn btn-icon btn-sm" title="<?= e(__('admin_assign_action_view')) ?>">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                              <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path>
                              <circle cx="12" cy="12" r="3"></circle>
                            </svg>
                          </a>
                        <?php else: ?>
                          <span style="color:var(--admin-emerald-primary); font-size:0.82rem;">—</span>
                        <?php endif; ?>
                      </td>
                    </tr>
                  <?php endforeach; ?>
                </tbody>
              </table>
            </div>
          </div>
        </div>

        <!-- 7. Administrative Actions Panel Card -->
        <div class="admin-details-card" style="grid-column: 1 / -1;">
          <div class="admin-details-card-header">
            <div class="admin-card-icon" aria-hidden="true">
              <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"></path>
              </svg>
            </div>
            <h3 class="admin-details-card-title"><?= e(__('admin_assign_sec_actions')) ?></h3>
          </div>
          <div class="admin-details-card-body">

            <?php if (in_array($assignStatus, ['assigned', 'accepted', 'declined'], true) && !in_array($assignment['request_current_status'], ['cancelled', 'rejected', 'completed'], true)): ?>
              <!-- Action: Safe Reassignment Allowed for Admin and Supervisor -->
              <div style="background:var(--admin-surface-subtle); border:1px solid var(--admin-border-subtle); border-radius:9px; padding:1.25rem;">
                <h4 style="margin:0 0 0.5rem 0; font-size:1rem; color:var(--admin-text-main); display:flex; align-items:center; gap:0.5rem;">
                  <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <polyline points="1 4 1 10 7 10"></polyline>
                    <path d="M3.51 15a9 9 0 1 0 2.13-9.36L1 10"></path>
                  </svg>
                  <span><?= e(__('admin_assign_reassign_modal_title')) ?></span>
                </h4>
                <p style="font-size:0.85rem; color:var(--admin-text-subtle); margin-bottom:1rem; line-height:1.5;">
                  <?= $assignStatus === 'declined' 
                    ? 'يقوم هذا الإجراء بإنشاء إسناد جديد لمؤدٍ بديل مع الحفاظ الكامل على سجل الرفض السابق للمؤدي الحالي دون أي تعديل.' 
                    : 'إعادة إسناد هذا الطلب ستحفظ السجل الحالي كـ "أعيد إسناده" مع السبب المرفق، وتنشئ إسناداً جديداً للمؤدي البديل دون فقدان أي بيانات تاريخية.' ?>
                </p>

                <form method="POST" action="<?= url('admin/assignments/show.php?id=' . (int)$assignment['id']) ?>" onsubmit="return confirm('<?= e(__('admin_assign_reassign_confirm_btn')) ?>؟');">
                  <?= csrf_field() ?>
                  <input type="hidden" name="admin_action" value="reassign">

                  <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(280px, 1fr)); gap:1rem; margin-bottom:1rem;">
                    <!-- New Performer Selection -->
                    <div class="admin-form-group">
                      <label for="newPerformerId" class="admin-filter-label">
                        <?= e(__('admin_assign_new_performer_label')) ?> <span style="color:#dc2626;">*</span>
                      </label>
                      <select id="newPerformerId" name="new_performer_id" class="admin-select-control" required>
                        <option value=""><?= e(__('admin_assign_select_perf_label')) ?>...</option>
                        <?php foreach ($eligiblePerformers as $cand): ?>
                          <?php if ((int)$cand['id'] !== (int)$assignment['performer_user_id']): ?>
                            <option value="<?= (int)$cand['id'] ?>">
                              <?= e($cand['full_name']) ?> (<?= strtr(__('admin_assign_active_tasks_count'), [':count' => (string)$cand['active_assignments_count']]) ?>)
                            </option>
                          <?php endif; ?>
                        <?php endforeach; ?>
                      </select>
                    </div>

                    <!-- Reassignment Reason Textarea -->
                    <div class="admin-form-group">
                      <label for="reassignReason" class="admin-filter-label">
                        <?= e(__('admin_assign_reassign_reason_label')) ?> <span style="color:#dc2626;">*</span>
                      </label>
                      <input type="text" id="reassignReason" name="reassignment_reason" class="admin-input-control" placeholder="<?= e(__('admin_assign_reassign_reason_placeholder')) ?>" minlength="5" required>
                    </div>
                  </div>

                  <button type="submit" class="btn btn-gold btn-md">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                      <polyline points="23 4 23 10 17 10"></polyline>
                      <path d="M20.49 15a9 9 0 1 1-2.12-9.36L23 10"></path>
                    </svg>
                    <span><?= e(__('admin_assign_reassign_confirm_btn')) ?></span>
                  </button>
                </form>
              </div>

            <?php elseif ($assignStatus === 'in_progress'): ?>
              <!-- In Progress Safe Conservative Notice -->
              <div class="admin-flash-alert admin-flash-warning" style="margin:0;">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                  <circle cx="12" cy="12" r="10"></circle>
                  <line x1="12" y1="8" x2="12" y2="12"></line>
                  <line x1="12" y1="16" x2="12.01" y2="16"></line>
                </svg>
                <span><?= e(__('admin_assign_in_progress_notice')) ?></span>
              </div>

            <?php elseif ($assignStatus === 'completed'): ?>
              <!-- Completed Notice -->
              <div class="admin-flash-alert admin-flash-success" style="margin:0;">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                  <polyline points="20 6 9 17 4 12"></polyline>
                </svg>
                <span><?= e(__('admin_assign_completed_notice')) ?></span>
              </div>

            <?php else: ?>
              <!-- Read-only Terminal State -->
              <div class="admin-protection-note">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                  <circle cx="12" cy="12" r="10"></circle>
                  <line x1="12" y1="8" x2="12" y2="12"></line>
                  <line x1="12" y1="16" x2="12.01" y2="16"></line>
                </svg>
                <span>
                  <?= e(str_replace(':status', $statusName, __('admin_assign_terminal_notice', 'هذا الإسناد في حالة غير نشطة (:status) وتاريخه للقراءة والتوثيق فقط.'))) ?>
                </span>
              </div>
            <?php endif; ?>

          </div>
        </div>

      </div>

    </main>
  </div>
</div>

<!-- Confirm / Update Execution Date Modal -->
<?php if (!in_array($assignStatus, ['completed', 'cancelled', 'reassigned'], true) && AdminAssignmentRepository::supportsApprovedExecutionDate()): ?>
  <div id="dateModal" style="display:none; position:fixed; inset:0; background:rgba(0,0,0,0.5); z-index:9999; align-items:center; justify-content:center;">
    <div style="background:var(--admin-card-bg, #fff); border-radius:12px; width:90%; max-width:480px; padding:1.5rem; box-shadow:0 20px 25px -5px rgba(0,0,0,0.2);">
      <h4 style="margin:0 0 1rem; font-size:1.15rem; font-weight:800;"><?= e(__('admin_assign_confirm_date_btn', 'اعتماد / تحديث موعد التنفيذ')) ?></h4>
      <form method="POST" action="<?= url('admin/assignments/show.php?id=' . $assignmentId) ?>">
        <?= csrf_field() ?>
        <input type="hidden" name="admin_action" value="confirm_execution_date">
        <div class="admin-form-group" style="margin-bottom:1rem;">
          <label class="admin-filter-label" style="font-weight:700;"><?= e(__('admin_assign_approved_date_label', 'تاريخ التنفيذ المعتمد (بتوقيت مكة المكرمة)')) ?></label>
          <input type="date" name="approved_execution_date" class="admin-input-control" value="<?= e($assignment['approved_execution_date'] ?? $assignment['preferred_date'] ?? date('Y-m-d')) ?>" required min="<?= date('Y-m-d') ?>">
          <span class="admin-text-subtle" style="font-size:0.8rem; margin-top:0.25rem; display:block;">
            سيتم قفل بدء التنفيذ لدى المؤدي حتى حلول هذا اليوم بتوقيت مكة المكرمة.
          </span>
        </div>
        <div style="display:flex; justify-content:flex-end; gap:0.75rem; margin-top:1.5rem;">
          <button type="button" class="btn btn-outline btn-sm" onclick="document.getElementById('dateModal').style.display='none';"><?= e(__('admin_assign_cancel_modal_btn', 'إلغاء')) ?></button>
          <button type="submit" class="btn btn-gold btn-sm"><?= e(__('perf_btn_confirm', 'تأكيد وحفظ')) ?></button>
        </div>
      </form>
    </div>
  </div>
<?php endif; ?>

<script src="<?= asset_url('js/admin.js') ?>"></script>
</body>
</html>
