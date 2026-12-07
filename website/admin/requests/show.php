<?php
/**
 * INABA (إنابة) — Admin Umrah Request Details & Review Workspace
 * Phase A4: Full Aggregate Details + Timeline + Execution + Payment + Certificate + Administrative Actions
 */

require_once __DIR__ . '/../../bootstrap.php';

// Enforce Admin or Supervisor access to Umrah Request Review Workspace
RequireRole::handle(['admin', 'supervisor']);

$currentAdminId = Auth::id() ?? 0;
$requestId = (int)($_GET['id'] ?? 0);

$requestService = new AdminRequestService();

// POST Actions Handler (PRG Pattern + CSRF + Concurrency Guard)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        Session::flash('error', __('auth_csrf_failed', 'انتهت صلاحية الجلسة، يرجى المحاولة مجدداً.'));
        header('Location: ' . url('admin/requests/show.php?id=' . $requestId));
        exit;
    }

    $action = trim((string)($_POST['admin_action'] ?? ''));

    if ($action === 'start_review') {
        $notes = trim((string)($_POST['review_notes'] ?? ''));
        $result = $requestService->startReview($requestId, $currentAdminId, $notes ?: null);
        if ($result['success']) {
            Session::flash('success', __('admin_req_success_review_started'));
        } else {
            Session::flash('error', __($result['error'] ?? 'admin_err_status_update_failed'));
        }
        header('Location: ' . url('admin/requests/show.php?id=' . $requestId));
        exit;
    }

    if ($action === 'approve') {
        $notes = trim((string)($_POST['approval_notes'] ?? ''));
        $result = $requestService->approveRequest($requestId, $currentAdminId, $notes ?: null);
        if ($result['success']) {
            Session::flash('success', __('admin_req_success_approved'));
        } else {
            Session::flash('error', __($result['error'] ?? 'admin_err_status_update_failed'));
        }
        header('Location: ' . url('admin/requests/show.php?id=' . $requestId));
        exit;
    }

    if ($action === 'needs_update') {
        $reason = trim((string)($_POST['update_reason'] ?? ''));
        $result = $requestService->requestUpdate($requestId, $currentAdminId, $reason);
        if ($result['success']) {
            Session::flash('success', __('admin_req_success_needs_update'));
        } else {
            Session::flash('error', __($result['error'] ?? 'admin_err_status_update_failed'));
        }
        header('Location: ' . url('admin/requests/show.php?id=' . $requestId));
        exit;
    }

    if ($action === 'reject') {
        $reason = trim((string)($_POST['rejection_reason'] ?? ''));
        $result = $requestService->rejectRequest($requestId, $currentAdminId, $reason);
        if ($result['success']) {
            Session::flash('success', __('admin_req_success_rejected'));
        } else {
            Session::flash('error', __($result['error'] ?? 'admin_err_status_update_failed'));
        }
        header('Location: ' . url('admin/requests/show.php?id=' . $requestId));
        exit;
    }

    // Return to under_review from needs_update
    if ($action === 'reopen_review') {
        $notes = trim((string)($_POST['review_notes'] ?? ''));
        $result = $requestService->transitionStatus($requestId, 'under_review', $currentAdminId, $notes ?: null);
        if ($result['success']) {
            Session::flash('success', __('admin_req_success_review_started'));
        } else {
            Session::flash('error', __($result['error'] ?? 'admin_err_status_update_failed'));
        }
        header('Location: ' . url('admin/requests/show.php?id=' . $requestId));
        exit;
    }

    // R9: Supervisor Verify Ritual Step
    if ($action === 'verify_step') {
        $stepId = (int)($_POST['step_id'] ?? 0);
        $result = $requestService->verifyStep($requestId, $stepId, $currentAdminId);
        if ($result['success']) {
            Session::flash('success', __('admin_req_success_step_verified', 'تم اعتماد توثيق الخطوة بنجاح.'));
        } else {
            Session::flash('error', __($result['error'] ?? 'admin_err_step_verify_failed', 'تعذر اعتماد الخطوة.'));
        }
        header('Location: ' . url('admin/requests/show.php?id=' . $requestId));
        exit;
    }

    // R9: Supervisor Verify/Reject Media Evidence
    if ($action === 'verify_evidence') {
        $evidenceId = (int)($_POST['evidence_id'] ?? 0);
        $status = trim((string)($_POST['evidence_status'] ?? ''));
        $notes = trim((string)($_POST['rejection_notes'] ?? ''));
        $result = $requestService->verifyEvidence($evidenceId, $status, $notes ?: null, $currentAdminId);
        if ($result['success']) {
            $msg = $status === 'verified'
                ? __('admin_req_success_evidence_verified', 'تم اعتماد دليل الإثبات بنجاح.')
                : __('admin_req_success_evidence_rejected', 'تم رفض دليل الإثبات وتدوين الملاحظات.');
            Session::flash('success', $msg);
        } else {
            Session::flash('error', __($result['error'] ?? 'admin_err_evidence_verify_failed', 'تعذر تحديث حالة الدليل.'));
        }
        header('Location: ' . url('admin/requests/show.php?id=' . $requestId));
        exit;
    }

    // R9: Final Approval of Completion & Certificate Issuance
    if ($action === 'approve_completion') {
        $notes = trim((string)($_POST['completion_notes'] ?? ''));
        $result = $requestService->approveCompletion($requestId, $currentAdminId, $notes ?: null);
        if ($result['success']) {
            Session::flash('success', __('admin_req_success_completed_and_issued', 'تم اعتماد إنجاز الطلب بنجاح وإصدار شهادة الإتمام الإلكترونية.'));
        } else {
            Session::flash('error', __($result['error'] ?? 'admin_err_completion_failed', 'تعذر اعتماد إنجاز الطلب.'));
        }
        header('Location: ' . url('admin/requests/show.php?id=' . $requestId));
        exit;
    }
}


// Fetch Full Aggregate Details
$data = $requestService->getRequestDetails($requestId);

$locale      = current_locale();
$dir         = current_direction();
$topbarTitle = __('admin_requests_title');
$isAdmin     = function_exists('auth_has_role') && auth_has_role('admin');
?>
<!DOCTYPE html>
<html lang="<?= e($locale) ?>" dir="<?= e($dir) ?>" data-theme="light">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= $data ? e($data['request']['request_number']) . ' — ' : '' ?><?= e(__('admin_requests_title')) ?> — <?= e(__('app_name')) ?></title>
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
  <!-- Shared Admin Sidebar (Active: طلبات العمرة) -->
  <?php require dirname(__DIR__) . '/includes/sidebar.php'; ?>

  <!-- Main Viewport -->
  <div class="admin-main-viewport">
    <!-- Shared Admin Topbar -->
    <?php require dirname(__DIR__) . '/includes/topbar.php'; ?>

    <!-- Main Content Canvas -->
    <main class="admin-content-canvas" id="mainContent">

      <!-- Flash Messages -->
      <?php if ($flashSuccess = Session::getFlash('success')): ?>
        <div class="admin-alert admin-alert-success" role="alert">
          <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path>
            <polyline points="22 4 12 14.01 9 11.01"></polyline>
          </svg>
          <span><?= e($flashSuccess) ?></span>
        </div>
      <?php endif; ?>

      <?php if ($flashError = Session::getFlash('error')): ?>
        <div class="admin-alert admin-alert-danger" role="alert">
          <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <circle cx="12" cy="12" r="10"></circle>
            <line x1="12" y1="8" x2="12" y2="12"></line>
            <line x1="12" y1="16" x2="12.01" y2="16"></line>
          </svg>
          <span><?= e($flashError) ?></span>
        </div>
      <?php endif; ?>

      <!-- Top Navigation & Back Link -->
      <div class="admin-details-top-nav">
        <a href="<?= url('admin/requests/index.php') ?>" class="admin-back-link">
          <span style="<?= current_direction() === 'rtl' ? 'transform:scaleX(-1); display:inline-block;' : '' ?>">←</span>
          <span><?= e(__('admin_requests_title')) ?></span>
        </a>
      </div>

      <?php if (!$data): ?>
        <!-- Not Found State -->
        <div class="admin-table-card">
          <div class="admin-empty-state">
            <div class="admin-empty-icon" aria-hidden="true">⚠️</div>
            <h4 class="admin-empty-title"><?= e(__('admin_err_req_not_found')) ?></h4>
            <a href="<?= url('admin/requests/index.php') ?>" class="btn btn-gold btn-sm" style="margin-top:1rem;">
              <?= e(__('admin_requests_title')) ?>
            </a>
          </div>
        </div>
      <?php else: ?>
        <?php
          $req          = $data['request'];
          $docs         = $data['documents'];
          $history      = $data['history'];
          $assignments  = $data['assignments'];
          $stepProgress = $data['step_progress'];
          $payment      = $data['payment'];
          $certificate  = $data['certificate'];

          $statusBadge = request_status_badge_class($req['current_status']);
          $statusLabel = request_status_name($req['current_status']);

          // Requester masked identity
          $rawIdNum = trim((string)($req['requester_identity_number'] ?? ''));
          $maskedId = '';
          if ($rawIdNum !== '') {
              $idLen = strlen($rawIdNum);
              $maskedId = ($idLen <= 4) ? '****' : str_repeat('*', max(4, $idLen - 4)) . substr($rawIdNum, -4);
          }

          // Latest assignment
          $currentAssignment = !empty($assignments) ? $assignments[0] : null;
        ?>

        <!-- Hero Card: Request Overview Banner -->
        <section class="admin-details-hero-card">
          <div class="admin-details-hero-start">
            <div class="admin-user-avatar lg" aria-hidden="true" style="border-radius:12px; background:rgba(14, 77, 52, 0.1); color:var(--admin-emerald-primary);">
              <svg width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
                <polyline points="14 2 14 8 20 8"></polyline>
                <line x1="16" y1="13" x2="8" y2="13"></line>
                <line x1="16" y1="17" x2="8" y2="17"></line>
                <polyline points="10 9 9 9 8 9"></polyline>
              </svg>
            </div>
            <div class="admin-details-hero-info">
              <div class="admin-hero-title-row">
                <h2 class="admin-details-user-name" dir="ltr" style="font-family:monospace; letter-spacing:0.02em;">
                  <?= e($req['request_number']) ?>
                </h2>
                <span class="badge <?= e($statusBadge) ?>">
                  <span class="admin-status-dot" aria-hidden="true"></span>
                  <?= e($statusLabel) ?>
                </span>
              </div>
              <div class="admin-details-meta-row">
                <span><?= e(__('admin_req_th_beneficiary')) ?>: <strong><?= e($req['beneficiary_name']) ?></strong></span>
                <span class="admin-hero-meta-sep">•</span>
                <span><?= e(__('admin_req_th_requester')) ?>: <?= e($req['requester_name']) ?></span>
                <span class="admin-hero-meta-sep">•</span>
                <span><?= e(__('admin_req_th_date')) ?>: <?= e(format_datetime($req['request_created_at'])) ?></span>
              </div>
            </div>
          </div>
        </section>

        <!-- Details Grid Layout -->
        <div class="admin-details-grid">

          <!-- 1. Beneficiary Information Card -->
          <div class="admin-details-card">
            <div class="admin-details-card-header">
              <div class="admin-card-icon" aria-hidden="true">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                  <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path>
                  <circle cx="12" cy="7" r="4"></circle>
                </svg>
              </div>
              <h3 class="admin-details-card-title"><?= e(__('admin_req_sec_beneficiary')) ?></h3>
            </div>
            <div class="admin-details-card-body">
              <dl class="admin-info-dl">
                <div class="admin-info-row">
                  <dt class="admin-info-dt"><?= e(__('admin_req_th_beneficiary')) ?></dt>
                  <dd class="admin-info-dd"><strong><?= e($req['beneficiary_name']) ?></strong></dd>
                </div>
                <div class="admin-info-row">
                  <dt class="admin-info-dt"><?= e(__('req_beneficiary_condition_label', 'حالة المستفيد')) ?></dt>
                  <dd class="admin-info-dd">
                    <span class="badge <?= ($req['beneficiary_condition'] === 'deceased') ? 'badge-primary' : 'badge-warning' ?>">
                      <?= e(beneficiary_condition_name($req['beneficiary_condition'])) ?>
                    </span>
                  </dd>
                </div>
                <div class="admin-info-row">
                  <dt class="admin-info-dt"><?= e(__('req_beneficiary_country_label', 'الدولة')) ?></dt>
                  <dd class="admin-info-dd"><?= e($req['beneficiary_country']) ?></dd>
                </div>
                <?php if (!empty($req['beneficiary_city'])): ?>
                  <div class="admin-info-row">
                    <dt class="admin-info-dt"><?= e(__('req_beneficiary_city_label', 'المدينة')) ?></dt>
                    <dd class="admin-info-dd"><?= e($req['beneficiary_city']) ?></dd>
                  </div>
                <?php endif; ?>
                <div class="admin-info-row">
                  <dt class="admin-info-dt"><?= e(__('req_rel_label', 'صلة القرابة')) ?></dt>
                  <dd class="admin-info-dd"><?= e(relationship_name($req['relationship_to_beneficiary'])) ?></dd>
                </div>
              </dl>
            </div>
          </div>

          <!-- 2. Requester Information Card -->
          <div class="admin-details-card">
            <div class="admin-details-card-header">
              <div class="admin-card-icon" aria-hidden="true">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                  <path d="M16 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path>
                  <circle cx="8.5" cy="7" r="4"></circle>
                </svg>
              </div>
              <h3 class="admin-details-card-title"><?= e(__('admin_req_sec_requester')) ?></h3>
            </div>
            <div class="admin-details-card-body">
              <dl class="admin-info-dl">
                <div class="admin-info-row">
                  <dt class="admin-info-dt"><?= e(__('admin_user_name', 'الاسم الكامل')) ?></dt>
                  <dd class="admin-info-dd"><strong><?= e($req['requester_name']) ?></strong></dd>
                </div>
                <div class="admin-info-row">
                  <dt class="admin-info-dt"><?= e(__('admin_user_email', 'البريد الإلكتروني')) ?></dt>
                  <dd class="admin-info-dd"><span dir="ltr"><?= e($req['requester_email']) ?></span></dd>
                </div>
                <div class="admin-info-row">
                  <dt class="admin-info-dt"><?= e(__('admin_user_phone', 'رقم الجوال')) ?></dt>
                  <dd class="admin-info-dd"><span dir="ltr"><?= e($req['requester_phone'] ?: '—') ?></span></dd>
                </div>
                <?php if ($maskedId !== ''): ?>
                  <div class="admin-info-row">
                    <dt class="admin-info-dt"><?= e(__('admin_user_identity_num', 'رقم الهوية')) ?></dt>
                    <dd class="admin-info-dd"><span class="admin-masked-pill"><?= e($maskedId) ?></span></dd>
                  </div>
                <?php endif; ?>
                <div class="admin-info-row">
                  <dt class="admin-info-dt"><?= e(__('admin_user_account_status', 'حالة الحساب')) ?></dt>
                  <dd class="admin-info-dd">
                    <span class="badge <?= ($req['requester_account_status'] === 'active') ? 'badge-success' : 'badge-danger' ?>">
                      <?= e($req['requester_account_status']) ?>
                    </span>
                  </dd>
                </div>
              </dl>
            </div>
          </div>

          <!-- 3. Proxy Justification & Request Business Details -->
          <div class="admin-details-card" style="grid-column: 1 / -1;">
            <div class="admin-details-card-header">
              <div class="admin-card-icon" aria-hidden="true">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                  <circle cx="12" cy="12" r="10"></circle>
                  <line x1="12" y1="16" x2="12" y2="12"></line>
                  <line x1="12" y1="8" x2="12.01" y2="8"></line>
                </svg>
              </div>
              <h3 class="admin-details-card-title"><?= e(__('admin_req_sec_business')) ?></h3>
            </div>
            <div class="admin-details-card-body">
              <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(260px, 1fr)); gap:1rem; margin-bottom:1.25rem;">
                <div style="background:var(--admin-surface-subtle); padding:1rem; border-radius:8px; border:1px solid var(--admin-border-subtle);">
                  <span style="font-size:0.8rem; color:var(--admin-text-subtle); display:block;"><?= !empty($req['preferred_date']) ? e(__('req_preferred_date_label', 'التاريخ المفضل لتنفيذ العمرة')) : e(__('req_period_label', 'الفترة المفضلة')) ?></span>
                  <strong style="color:var(--admin-text-main); font-size:0.95rem;"><?= e(preferred_execution_display($req['preferred_date'] ?? null, $req['preferred_period'] ?? null)) ?></strong>
                </div>
                <div style="background:var(--admin-surface-subtle); padding:1rem; border-radius:8px; border:1px solid var(--admin-border-subtle);">
                  <span style="font-size:0.8rem; color:var(--admin-text-subtle); display:block;"><?= e(__('req_pledge_label', 'إقرار المستفيد الفردي')) ?></span>
                  <strong style="color:var(--admin-emerald-primary); font-size:0.95rem;">✓ تم الإقرار والالتزام الشرعي</strong>
                </div>
              </div>

              <div style="margin-bottom:1rem;">
                <strong style="display:block; font-size:0.9rem; color:var(--admin-text-main); margin-bottom:0.35rem;"><?= e(__('req_reason_label', 'مسوغات طلب الإنابة')) ?>:</strong>
                <div style="background:var(--admin-surface-subtle); border:1px solid var(--admin-border-subtle); border-radius:8px; padding:1rem; font-size:0.9rem; line-height:1.7; color:var(--admin-text-main);">
                  <?= nl2br(e($req['proxy_reason'])) ?>
                </div>
              </div>

              <?php if (!empty($req['special_supplications'])): ?>
                <div>
                  <strong style="display:block; font-size:0.9rem; color:var(--admin-text-main); margin-bottom:0.35rem;"><?= e(__('req_supplications_label', 'الأدعية المخصصة')) ?>:</strong>
                  <div style="background:rgba(212, 175, 55, 0.08); border:1px solid rgba(212, 175, 55, 0.3); border-radius:8px; padding:1rem; font-size:0.9rem; line-height:1.7; color:var(--admin-text-main);">
                    <?= nl2br(e($req['special_supplications'])) ?>
                  </div>
                </div>
              <?php endif; ?>
            </div>
          </div>

          <!-- 4. Supporting Documents Card -->
          <div class="admin-details-card" style="grid-column: 1 / -1;">
            <div class="admin-details-card-header">
              <div class="admin-card-icon" aria-hidden="true">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                  <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
                  <polyline points="14 2 14 8 20 8"></polyline>
                </svg>
              </div>
              <h3 class="admin-details-card-title"><?= e(__('admin_req_sec_documents')) ?></h3>
            </div>
            <div class="admin-details-card-body">
              <?php if (!empty($docs)): ?>
                <div class="admin-docs-grid">
                  <?php foreach ($docs as $doc): ?>
                    <div class="admin-doc-card">
                      <div class="admin-doc-icon" aria-hidden="true">
                        <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                          <path d="M13 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V9z"></path>
                          <polyline points="13 2 13 9 20 9"></polyline>
                        </svg>
                      </div>
                      <div class="admin-doc-content">
                        <strong class="admin-doc-type"><?= e(request_document_type_name($doc['document_type'])) ?></strong>
                        <span class="admin-doc-name" title="<?= e($doc['file_name']) ?>"><?= e($doc['file_name']) ?></span>
                        <div class="admin-doc-meta">
                          <span><?= number_format($doc['file_size_kb']) ?> KB</span>
                          <span>•</span>
                          <span><?= e(format_datetime($doc['uploaded_at'])) ?></span>
                        </div>
                      </div>
                      <div class="admin-doc-action">
                        <a href="<?= url('admin/requests/document.php?id=' . $doc['id']) ?>" target="_blank" rel="noopener" class="btn btn-outline btn-sm">
                          <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path>
                            <circle cx="12" cy="12" r="3"></circle>
                          </svg>
                          <span><?= e(__('admin_req_doc_view_btn')) ?></span>
                        </a>
                      </div>
                    </div>
                  <?php endforeach; ?>
                </div>
              <?php else: ?>
                <div class="admin-text-subtle" style="padding:0.75rem 0;">
                  <?= e(__('admin_req_no_documents')) ?>
                </div>
              <?php endif; ?>
            </div>
          </div>

          <!-- 5. Status History Timeline Card -->
          <div class="admin-details-card" style="grid-column: 1 / -1;">
            <div class="admin-details-card-header">
              <div class="admin-card-icon" aria-hidden="true">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                  <circle cx="12" cy="12" r="10"></circle>
                  <polyline points="12 6 12 12 16 14"></polyline>
                </svg>
              </div>
              <h3 class="admin-details-card-title"><?= e(__('admin_req_sec_timeline')) ?></h3>
            </div>
            <div class="admin-details-card-body">
              <?php if (empty($history)): ?>
                <div class="admin-text-subtle"><?= e(__('admin_req_no_history')) ?></div>
              <?php else: ?>
                <div class="admin-timeline">
                  <?php foreach ($history as $h): ?>
                    <div class="admin-timeline-item">
                      <div class="admin-timeline-indicator">
                        <div class="admin-timeline-dot"></div>
                        <div class="admin-timeline-line"></div>
                      </div>
                      <div class="admin-timeline-content">
                        <div class="admin-timeline-header">
                          <div style="display:flex; align-items:center; gap:0.5rem; flex-wrap:wrap;">
                            <span class="badge <?= e(request_status_badge_class($h['new_status'])) ?>">
                              <?= e(request_status_name($h['new_status'])) ?>
                            </span>
                            <?php if (!empty($h['old_status'])): ?>
                              <span style="font-size:0.78rem; color:var(--admin-text-subtle);">
                                (<?= e(request_status_name($h['old_status'])) ?> → <?= e(request_status_name($h['new_status'])) ?>)
                              </span>
                            <?php endif; ?>
                            <?php if (!empty($h['changer_name'])): ?>
                              <span style="font-size:0.78rem; color:var(--admin-text-muted);">
                                • <?= e($h['changer_name']) ?>
                              </span>
                            <?php endif; ?>
                          </div>
                          <div class="admin-timeline-date" style="font-size:0.82rem; color:var(--admin-text-subtle);">
                            <?= e(format_datetime($h['created_at'])) ?>
                          </div>
                        </div>
                        <?php if (!empty($h['change_reason_or_notes'])): ?>
                          <div class="admin-timeline-notes" style="margin-top:0.4rem; font-size:0.86rem; color:var(--admin-text-main);">
                            <?= nl2br(e($h['change_reason_or_notes'])) ?>
                          </div>
                        <?php endif; ?>
                      </div>
                    </div>
                  <?php endforeach; ?>
                </div>
              <?php endif; ?>
            </div>
          </div>

          <!-- 6. Assignment & Performer Information Card (Read-Only) -->
          <div class="admin-details-card">
            <div class="admin-details-card-header">
              <div class="admin-card-icon" aria-hidden="true">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                  <path d="M10 13a5 5 0 0 0 7.54.54l3-3a5 5 0 0 0-7.07-7.07l-1.72 1.71"></path>
                  <path d="M14 11a5 5 0 0 0-7.54-.54l-3 3a5 5 0 0 0 7.07 7.07l1.71-1.71"></path>
                </svg>
              </div>
              <h3 class="admin-details-card-title"><?= e(__('admin_req_sec_assignment')) ?></h3>
            </div>
            <div class="admin-details-card-body">
              <?php if ($currentAssignment): ?>
                <dl class="admin-info-dl">
                  <div class="admin-info-row">
                    <dt class="admin-info-dt"><?= e(__('admin_req_th_performer')) ?></dt>
                    <dd class="admin-info-dd"><strong><?= e($currentAssignment['performer_name']) ?></strong></dd>
                  </div>
                  <div class="admin-info-row">
                    <dt class="admin-info-dt"><?= e(__('admin_user_email', 'البريد الإلكتروني')) ?></dt>
                    <dd class="admin-info-dd"><span dir="ltr"><?= e($currentAssignment['performer_email']) ?></span></dd>
                  </div>
                  <div class="admin-info-row">
                    <dt class="admin-info-dt"><?= e(__('admin_user_phone', 'الجوال')) ?></dt>
                    <dd class="admin-info-dd"><span dir="ltr"><?= e($currentAssignment['performer_phone'] ?: '—') ?></span></dd>
                  </div>
                  <div class="admin-info-row">
                    <dt class="admin-info-dt"><?= e(__('admin_req_assignment_status_label')) ?></dt>
                    <dd class="admin-info-dd">
                      <span class="badge <?= e(assignment_status_badge_class($currentAssignment['assignment_status'])) ?>"><?= e(assignment_status_name($currentAssignment['assignment_status'])) ?></span>
                    </dd>
                  </div>
                  <div class="admin-info-row">
                    <dt class="admin-info-dt"><?= e(__('admin_req_assigned_date_label')) ?></dt>
                    <dd class="admin-info-dd"><?= e(format_datetime($currentAssignment['assigned_at'])) ?></dd>
                  </div>
                </dl>
                <div style="margin-top:0.75rem; padding-top:0.75rem; border-top:1px solid var(--admin-border-subtle);">
                  <a href="<?= url('admin/assignments/show.php?id=' . (int)$currentAssignment['id']) ?>" class="btn btn-outline btn-sm">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                      <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path>
                      <circle cx="12" cy="12" r="3"></circle>
                    </svg>
                    <span><?= e(__('admin_assign_action_view', 'عرض التفاصيل')) ?></span>
                  </a>
                </div>
              <?php else: ?>
                <div class="admin-text-subtle" style="font-size:0.88rem; line-height:1.6;">
                  ℹ️ <?= e(__('admin_req_no_assignment')) ?>
                </div>
                <?php if ($req['current_status'] === 'approved'): ?>
                  <?php
                    $isEscrowPaid = !empty($payment) && in_array($payment['payment_status'] ?? '', ['paid_held_in_escrow', 'released_to_performer'], true);
                  ?>
                  <?php if ($isEscrowPaid): ?>
                    <div style="margin-top:0.75rem;">
                      <a href="<?= url('admin/assignments/create.php?request_id=' . (int)$req['request_id']) ?>" class="btn btn-gold btn-sm">
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                          <line x1="12" y1="5" x2="12" y2="19"></line>
                          <line x1="5" y1="12" x2="19" y2="12"></line>
                        </svg>
                        <span><?= e(__('admin_assign_create_new_btn', 'إسناد جديد')) ?></span>
                      </a>
                    </div>
                  <?php else: ?>
                    <div style="margin-top:0.75rem; padding:0.65rem 0.85rem; border-radius:8px; background:rgba(217,119,6,0.1); border:1px solid rgba(217,119,6,0.25); color:#b45309; font-size:0.85rem; line-height:1.5;">
                      ⚠️ <?= e(__('admin_req_payment_escrow_warning', 'بانتظار سداد رسوم العمرة: تم اعتماد الطلب رقابياً، ولكن لا يمكن إسناد مؤدٍ حتى يتم سداد الرسوم من قبل مقدم الطلب وتأكيد احتجازها في الضمان (Escrow).')) ?>
                    </div>
                  <?php endif; ?>
                <?php endif; ?>
              <?php endif; ?>
            </div>
          </div>

          <!-- 7. Simulated Escrow Payment Summary Card (Read-Only) -->
          <div class="admin-details-card">
            <div class="admin-details-card-header">
              <div class="admin-card-icon" aria-hidden="true">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                  <rect x="2" y="5" width="20" height="14" rx="2"></rect>
                  <line x1="2" y1="10" x2="22" y2="10"></line>
                </svg>
              </div>
              <h3 class="admin-details-card-title"><?= e(__('admin_req_sec_payment')) ?></h3>
            </div>
            <div class="admin-details-card-body">
              <?php if ($payment): ?>
                <div style="font-size:1.6rem; font-weight:800; color:var(--admin-emerald-primary); margin-bottom:1rem;">
                  <?= number_format((float)$payment['amount'], 2) ?> <?= e($payment['currency']) ?>
                </div>
                <dl class="admin-info-dl">
                  <div class="admin-info-row">
                    <dt class="admin-info-dt"><?= e(__('payment_status', 'حالة الدفع')) ?></dt>
                    <dd class="admin-info-dd">
                      <span class="badge <?= e(payment_status_badge_class($payment['payment_status'])) ?>"><?= e(payment_status_name($payment['payment_status'])) ?></span>
                    </dd>
                  </div>
                  <div class="admin-info-row">
                    <dt class="admin-info-dt"><?= e(__('payment_ref', 'الرقم المرجعي')) ?></dt>
                    <dd class="admin-info-dd"><span class="admin-masked-pill" dir="ltr"><?= e($payment['transaction_reference']) ?></span></dd>
                  </div>
                  <div class="admin-info-row">
                    <dt class="admin-info-dt"><?= e(__('payment_method', 'طريقة الدفع')) ?></dt>
                    <dd class="admin-info-dd"><?= e(payment_method_name($payment['payment_method'])) ?></dd>
                  </div>
                  <div class="admin-info-row">
                    <dt class="admin-info-dt"><?= e(__('payment_date', 'تاريخ السداد')) ?></dt>
                    <dd class="admin-info-dd"><?= e($payment['paid_at'] ? format_datetime($payment['paid_at']) : '—') ?></dd>
                  </div>
                </dl>
              <?php else: ?>
                <div class="admin-text-subtle" style="font-size:0.88rem; line-height:1.6;">
                  ℹ️ <?= e(__('admin_req_no_payment')) ?>
                </div>
              <?php endif; ?>
            </div>
          </div>

          <!-- 8. Execution Progress Stages Card (Read-Only) -->
          <div class="admin-details-card" style="grid-column: 1 / -1;">
            <div class="admin-details-card-header">
              <div class="admin-card-icon" aria-hidden="true">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                  <polygon points="12 2 2 7 12 12 22 7 12 2"></polygon>
                  <polyline points="2 17 12 22 22 17"></polyline>
                  <polyline points="2 12 12 17 22 12"></polyline>
                </svg>
              </div>
              <h3 class="admin-details-card-title"><?= e(__('admin_req_sec_execution')) ?></h3>
            </div>
            <div class="admin-details-card-body">
              <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(240px, 1fr)); gap:1rem;">
                <?php foreach ($stepProgress as $step): ?>
                  <?php
                    $stepId = (int)($step['step_id'] ?? $step['id'] ?? 0);
                    $stepStatus = $step['step_status'] ?? 'pending';
                    $badgeClass = match ($stepStatus) {
                        'completed' => 'badge-success',
                        'active'    => 'badge-primary',
                        default     => 'badge-secondary',
                    };
                    $stepName = canonical_umrah_step_name($step['step_order']) ?: (current_locale() === 'ar' ? $step['step_name_ar'] : $step['step_name_en']);
                    $evidences = is_array($step['evidences'] ?? null) ? $step['evidences'] : [];
                    $evidenceCount = count($evidences);
                  ?>
                  <div style="background:var(--admin-surface-subtle); border:1px solid var(--admin-border-subtle); border-radius:9px; padding:1.15rem; display:flex; flex-direction:column; gap:0.5rem;">
                    <div style="display:flex; justify-content:space-between; align-items:center;">
                      <span style="width:26px; height:26px; border-radius:50%; background:var(--admin-surface-card); border:1px solid var(--admin-border-card); display:flex; align-items:center; justify-content:center; font-weight:700; font-size:0.85rem; color:var(--admin-text-main);">
                        <?= (int)$step['step_order'] ?>
                      </span>
                      <span class="badge <?= e($badgeClass) ?>"><?= e(umrah_step_status_name($stepStatus)) ?></span>
                    </div>
                    <strong style="font-size:0.95rem; color:var(--admin-text-main); margin-top:0.25rem;"><?= e($stepName) ?></strong>
                    <p style="font-size:0.8rem; color:var(--admin-text-subtle); margin:0; line-height:1.5;">
                      <?= e($step['step_description']) ?>
                    </p>
                    <?php if (!empty($step['performer_notes'])): ?>
                      <div style="margin-top:0.5rem; padding-top:0.5rem; border-top:1px solid var(--admin-border-subtle); font-size:0.8rem; color:var(--admin-emerald-primary);">
                        <strong><?= e(__('admin_req_performer_notes_label', 'توثيق المؤدي:')) ?></strong> <?= e($step['performer_notes']) ?>
                      </div>
                    <?php endif; ?>

                    <!-- Step Supervisor Verification Status -->
                    <?php
                      $pendingEvCount = 0;
                      $rejectedEvCount = 0;
                      foreach ($evidences as $evItem) {
                          $evSt = (string)($evItem['verification_status'] ?? 'pending');
                          if ($evSt === 'pending') {
                              $pendingEvCount++;
                          } elseif ($evSt === 'rejected') {
                              $rejectedEvCount++;
                          }
                      }
                      $canApproveThisStep = ($evidenceCount === 0 || ($pendingEvCount === 0 && $rejectedEvCount === 0));
                    ?>
                    <div style="margin-top:0.5rem; padding-top:0.5rem; border-top:1px solid var(--admin-border-subtle); display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:0.5rem; font-size:0.78rem;">
                      <?php if (!empty($step['supervisor_verified_at'])): ?>
                        <span class="badge badge-success" style="font-size:0.75rem;">
                          <?= e(__('admin_step_verified_by_supervisor', '✓ معتمد من الإشراف')) ?> <?= !empty($step['verifier_name']) ? '(' . e($step['verifier_name']) . ')' : '' ?>
                        </span>
                      <?php elseif ($req['current_status'] === 'documentation_review' && $stepStatus === 'completed' && $stepId > 0): ?>
                        <span class="admin-text-subtle"><?= e(__('admin_step_waiting_supervisor', 'بانتظار اعتماد الإشراف')) ?></span>
                        <?php if ($canApproveThisStep): ?>
                          <form method="POST" action="<?= url('admin/requests/show.php?id=' . $req['request_id']) ?>" style="display:inline;">
                            <?= csrf_field() ?>
                            <input type="hidden" name="admin_action" value="verify_step">
                            <input type="hidden" name="step_id" value="<?= $stepId ?>">
                            <button type="submit" class="btn btn-outline btn-xs" style="color:var(--admin-emerald-primary); border-color:var(--admin-emerald-primary); font-size:0.72rem;">
                              <?= e(__('admin_step_btn_verify', '✓ اعتماد الخطوة')) ?>
                            </button>
                          </form>
                        <?php else: ?>
                          <span class="badge badge-secondary" style="font-size:0.7rem;" title="<?= e(__('admin_step_unverified_ev_warning')) ?>">
                            <?= e(__('admin_step_req_ev_first', '⚠️ يتطلب اعتماد الأدلة أولاً')) ?>
                          </span>
                        <?php endif; ?>
                      <?php elseif ($req['current_status'] === 'in_progress'): ?>
                        <span class="admin-text-subtle" style="font-size:0.73rem;">
                          ℹ️ <?= e(__('admin_step_waiting_performer_review', 'بانتظار إرسال المؤدي للتوثيق للمراجعة الإدارية.')) ?>
                        </span>
                      <?php else: ?>
                        <span class="admin-text-subtle">—</span>
                      <?php endif; ?>
                    </div>

                    <?php if ($evidenceCount > 0): ?>
                      <div style="margin-top:0.5rem; padding-top:0.5rem; border-top:1px solid var(--admin-border-subtle); display:flex; flex-direction:column; gap:0.5rem;">
                        <strong style="font-size:0.78rem; color:var(--admin-text-subtle);">
                          <?= e(__('admin_assign_evidences_count', 'أدلة الإثبات المرفقة')) ?> (<?= $evidenceCount ?>):
                        </strong>
                        <div style="display:flex; flex-direction:column; gap:0.4rem;">
                          <?php foreach ($evidences as $ev): ?>
                            <?php
                              $evId = (int)($ev['id'] ?? 0);
                              $rawStatus = (string)($ev['verification_status'] ?? 'pending');
                              $evStatus = in_array($rawStatus, ['pending', 'verified', 'rejected'], true) ? $rawStatus : 'pending';
                              $evBadge = match ($evStatus) {
                                  'verified' => 'badge-success',
                                  'rejected' => 'badge-danger',
                                  default    => 'badge-secondary',
                              };
                              $fileType = (string)($ev['file_type'] ?? 'image');
                              $fileIcon = $fileType === 'video' ? '📹' : ($fileType === 'audio' ? '🎙️' : '📷');
                              $captionText = !empty($ev['caption']) ? (string)$ev['caption'] : __('admin_view_evidence', 'عرض الدليل');
                              $rejectionNotes = trim((string)($ev['rejection_notes'] ?? ''));
                            ?>
                            <div style="display:flex; align-items:center; justify-content:space-between; flex-wrap:wrap; gap:0.35rem; background:var(--admin-surface-card); padding:0.35rem 0.6rem; border-radius:6px; border:1px solid var(--admin-border-subtle);">
                              <a href="<?= url('admin/requests/evidence.php?id=' . $evId) ?>" target="_blank" class="btn btn-outline btn-xs" style="font-size:0.75rem; display:inline-flex; align-items:center; gap:0.3rem;" rel="noopener noreferrer">
                                <span><?= $fileIcon ?></span>
                                <span><?= e($captionText) ?></span>
                              </a>
                              <div style="display:flex; align-items:center; gap:0.3rem;">
                                <span class="badge <?= e($evBadge) ?>" style="font-size:0.7rem;" <?= ($evStatus === 'rejected' && $rejectionNotes !== '') ? 'title="' . e($rejectionNotes) . '"' : '' ?>>
                                  <?= e($evStatus === 'verified' ? __('status_verified', 'معتمد') : ($evStatus === 'rejected' ? __('status_rejected', 'مرفوض') : __('status_under_review', 'قيد المراجعة'))) ?>
                                </span>
                                <?php if ($req['current_status'] === 'documentation_review'): ?>
                                  <?php if ($evStatus !== 'verified' && $evId > 0): ?>
                                    <form method="POST" action="<?= url('admin/requests/show.php?id=' . $req['request_id']) ?>" style="display:inline;">
                                      <?= csrf_field() ?>
                                      <input type="hidden" name="admin_action" value="verify_evidence">
                                      <input type="hidden" name="evidence_id" value="<?= $evId ?>">
                                      <input type="hidden" name="evidence_status" value="verified">
                                      <button type="submit" class="btn btn-xs btn-outline" style="color:var(--admin-emerald-primary); padding:2px 6px; font-size:0.7rem;" title="اعتماد الدليل">✓</button>
                                    </form>
                                  <?php endif; ?>
                                  <?php if ($evStatus !== 'rejected' && $evId > 0): ?>
                                    <form method="POST" action="<?= url('admin/requests/show.php?id=' . $req['request_id']) ?>" style="display:inline;" onsubmit="var r = prompt('يرجى إدخال سبب رفض دليل الإثبات:'); if (!r) return false; this.rejection_notes.value = r;">
                                      <?= csrf_field() ?>
                                      <input type="hidden" name="admin_action" value="verify_evidence">
                                      <input type="hidden" name="evidence_id" value="<?= $evId ?>">
                                      <input type="hidden" name="evidence_status" value="rejected">
                                      <input type="hidden" name="rejection_notes" value="">
                                      <button type="submit" class="btn btn-xs btn-outline" style="color:#dc2626; padding:2px 6px; font-size:0.7rem;" title="رفض الدليل">✕</button>
                                    </form>
                                  <?php endif; ?>
                                <?php endif; ?>
                              </div>
                            </div>
                            <?php if ($evStatus === 'rejected' && $rejectionNotes !== ''): ?>
                              <div style="font-size:0.72rem; color:#dc2626; padding-right:0.5rem;">
                                ⚠️ سبب الرفض: <?= e($rejectionNotes) ?>
                              </div>
                            <?php endif; ?>
                          <?php endforeach; ?>
                        </div>
                      </div>
                    <?php elseif ($stepStatus === 'completed' || $stepStatus === 'active'): ?>
                      <div style="margin-top:0.5rem; padding-top:0.5rem; border-top:1px solid var(--admin-border-subtle); font-size:0.75rem; color:var(--admin-text-subtle);">
                        <span>ℹ️ <?= e(__('perf_lbl_no_evidences_yet', 'لا توجد أدلة مرفوعة لهذه المرحلة.')) ?></span>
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
            </div>
          </div>

          <!-- 9. Completion Certificate Summary Card (Read-Only) -->
          <div class="admin-details-card">
            <div class="admin-details-card-header">
              <div class="admin-card-icon" aria-hidden="true">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                  <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
                  <circle cx="12" cy="14" r="3"></circle>
                </svg>
              </div>
              <h3 class="admin-details-card-title"><?= e(__('admin_req_sec_certificate')) ?></h3>
            </div>
            <div class="admin-details-card-body">
              <?php
                $isCompleted = (($req['current_status'] ?? '') === 'completed');
              ?>
              <?php if ($certificate && $isCompleted): ?>
                <div style="text-align:center; padding:1rem 0;">
                  <div style="font-size:2rem; margin-bottom:0.5rem;">📜</div>
                  <strong style="display:block; font-size:1.05rem; color:var(--admin-emerald-primary); margin-bottom:0.25rem;">
                    <?= e(__('req_cert_available', 'شهادة إنجاز معتمدة')) ?>
                  </strong>
                  <div style="font-family:monospace; font-size:0.92rem; color:var(--admin-gold-primary); font-weight:700; margin-bottom:0.75rem;">
                    <?= e($certificate['certificate_number']) ?>
                  </div>
                  <div style="font-size:0.8rem; color:var(--admin-text-subtle);">
                    <?= e(__('admin_cert_issued_date_label', 'تاريخ الإصدار:')) ?> <?= e(format_datetime($certificate['issued_at'])) ?>
                    <?php if (!empty($certificate['issuer_name'])): ?>
                      (<?= e(__('admin_cert_th_issuer', 'الجهة المصادقة')) ?>: <?= e($certificate['issuer_name']) ?>)
                    <?php endif; ?>
                  </div>
                  <div style="margin-top:1rem; padding-top:0.75rem; border-top:1px solid var(--admin-border-subtle); display:flex; justify-content:center; gap:0.5rem; flex-wrap:wrap;">
                    <a href="<?= url('admin/certificates/show.php?id=' . (int)$certificate['id']) ?>" class="btn btn-outline btn-xs">
                      <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path><polyline points="14 2 14 8 20 8"></polyline></svg>
                      <span><?= e(__('admin_cert_view_record', 'عرض سجل الشهادة')) ?></span>
                    </a>
                    <a href="<?= url('verify-certificate.php?token=' . urlencode($certificate['verification_hash_qr'])) ?>" target="_blank" class="btn btn-gold btn-xs" rel="noopener noreferrer">
                      <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"></circle><polyline points="12 6 12 12 14 14"></polyline></svg>
                      <span><?= e(__('admin_cert_verify_public', 'التحقق العام المباشر')) ?></span>
                    </a>
                  </div>
                </div>
              <?php elseif ($certificate && !$isCompleted): ?>
                <div class="alert alert-warning" style="font-size:0.84rem; margin:0; line-height:1.6; border:1px solid #facc15; background:#fefce8; color:#854d0e; border-radius:8px; padding:0.85rem;">
                  <div style="display:flex; align-items:flex-start; gap:0.5rem;">
                    <span style="font-size:1.1rem;">⚠️</span>
                    <div>
                      <strong>تنبيه اتساق البيانات (سجل شهادة قديم/تجريبي):</strong><br>
                      يوجد سجل شهادة في قاعدة البيانات برقم (<code><?= e($certificate['certificate_number']) ?></code>)، ولكن حالة الطلب الحالية هي (<strong><?= e(request_status_name($req['current_status'])) ?></strong>) ولم يكتمل بعد.
                      <div style="margin-top:0.35rem; font-family:monospace; font-size:0.75rem; color:#a16207; direction:ltr; text-align:left;">
                        Certificate record exists but the request is not completed.
                      </div>
                    </div>
                  </div>
                </div>
              <?php else: ?>
                <div class="admin-text-subtle" style="font-size:0.88rem; line-height:1.6;">
                  ℹ️ <?= e(__('admin_req_no_certificate')) ?>
                </div>
              <?php endif; ?>
            </div>
          </div>

          <!-- 10. Administrative Review Actions Panel Card -->
          <div class="admin-details-card">
            <div class="admin-details-card-header">
              <div class="admin-card-icon" aria-hidden="true">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                  <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"></path>
                </svg>
              </div>
              <h3 class="admin-details-card-title"><?= e(__('admin_req_sec_actions')) ?></h3>
            </div>
            <div class="admin-details-card-body">
              <div class="admin-current-status-row" style="margin-bottom:1.25rem;">
                <span class="admin-status-label"><?= e(__('admin_req_th_status')) ?>:</span>
                <span class="badge <?= e($statusBadge) ?>">
                  <span class="admin-status-dot" aria-hidden="true"></span>
                  <?= e($statusLabel) ?>
                </span>
              </div>

              <?php if ($req['current_status'] === 'new'): ?>
                <!-- Action: Start Review -->
                <form method="POST" action="<?= url('admin/requests/show.php?id=' . $req['request_id']) ?>" class="admin-decision-form" onsubmit="return confirm(<?= htmlspecialchars(json_encode(__('admin_req_confirm_start_review')), ENT_QUOTES, 'UTF-8') ?>);">
                  <?= csrf_field() ?>
                  <input type="hidden" name="admin_action" value="start_review">
                  <div class="admin-form-group">
                    <label for="reviewNotes" class="admin-filter-label"><?= e(__('admin_req_notes_label')) ?></label>
                    <input type="text" id="reviewNotes" name="review_notes" class="admin-input-control" placeholder="<?= e(__('admin_req_notes_placeholder')) ?>">
                  </div>
                  <button type="submit" class="btn btn-gold btn-md" style="width:100%; justify-content:center;">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                      <polygon points="5 3 19 12 5 21 5 3"></polygon>
                    </svg>
                    <span><?= e(__('admin_req_btn_start_review')) ?></span>
                  </button>
                </form>

              <?php elseif ($req['current_status'] === 'under_review'): ?>
                <!-- Actions: Approve / Needs Update / Reject -->
                <div class="admin-decision-forms-stack">
                  <!-- Form 1: Approve -->
                  <form method="POST" action="<?= url('admin/requests/show.php?id=' . $req['request_id']) ?>" class="admin-decision-form" onsubmit="return confirm(<?= htmlspecialchars(json_encode(__('admin_req_confirm_approve')), ENT_QUOTES, 'UTF-8') ?>);">
                    <?= csrf_field() ?>
                    <input type="hidden" name="admin_action" value="approve">
                    <div class="admin-form-group">
                      <label for="appNotes" class="admin-filter-label"><?= e(__('admin_req_notes_label')) ?></label>
                      <input type="text" id="appNotes" name="approval_notes" class="admin-input-control" placeholder="<?= e(__('admin_req_notes_placeholder')) ?>">
                    </div>
                    <button type="submit" class="btn btn-gold btn-md" style="width:100%; justify-content:center;">
                      <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <polyline points="20 6 9 17 4 12"></polyline>
                      </svg>
                      <span><?= e(__('admin_req_btn_approve')) ?></span>
                    </button>
                  </form>

                  <div class="admin-form-divider"></div>

                  <!-- Form 2: Request Update -->
                  <form method="POST" action="<?= url('admin/requests/show.php?id=' . $req['request_id']) ?>" class="admin-decision-form" onsubmit="return confirm(<?= htmlspecialchars(json_encode(__('admin_req_confirm_needs_update')), ENT_QUOTES, 'UTF-8') ?>);">
                    <?= csrf_field() ?>
                    <input type="hidden" name="admin_action" value="needs_update">
                    <div class="admin-form-group">
                      <label for="updReason" class="admin-filter-label"><?= e(__('admin_req_reason_label')) ?> <span style="color:#dc2626;">*</span></label>
                      <input type="text" id="updReason" name="update_reason" class="admin-input-control" placeholder="<?= e(__('admin_req_reason_placeholder')) ?>" required>
                    </div>
                    <button type="submit" class="btn btn-outline btn-md admin-btn-warning-outline" style="width:100%; justify-content:center;">
                      <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"></path>
                        <path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"></path>
                      </svg>
                      <span><?= e(__('admin_req_btn_needs_update')) ?></span>
                    </button>
                  </form>

                  <div class="admin-form-divider"></div>

                  <!-- Form 3: Reject -->
                  <form method="POST" action="<?= url('admin/requests/show.php?id=' . $req['request_id']) ?>" class="admin-decision-form" onsubmit="return confirm(<?= htmlspecialchars(json_encode(__('admin_req_confirm_reject')), ENT_QUOTES, 'UTF-8') ?>);">
                    <?= csrf_field() ?>
                    <input type="hidden" name="admin_action" value="reject">
                    <div class="admin-form-group">
                      <label for="rejReason" class="admin-filter-label"><?= e(__('admin_req_reason_label')) ?> <span style="color:#dc2626;">*</span></label>
                      <input type="text" id="rejReason" name="rejection_reason" class="admin-input-control" placeholder="<?= e(__('admin_req_reason_placeholder')) ?>" required>
                    </div>
                    <button type="submit" class="btn btn-outline btn-md admin-btn-danger-outline" style="width:100%; justify-content:center;">
                      <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <circle cx="12" cy="12" r="10"></circle>
                        <line x1="15" y1="9" x2="9" y2="15"></line>
                        <line x1="9" y1="9" x2="15" y2="15"></line>
                      </svg>
                      <span><?= e(__('admin_req_btn_reject')) ?></span>
                    </button>
                  </form>
                </div>

              <?php elseif ($req['current_status'] === 'needs_update'): ?>
                <!-- Action: Reopen Review -->
                <form method="POST" action="<?= url('admin/requests/show.php?id=' . $req['request_id']) ?>" class="admin-decision-form">
                  <?= csrf_field() ?>
                  <input type="hidden" name="admin_action" value="reopen_review">
                  <div class="admin-form-group">
                    <label for="reopenNotes" class="admin-filter-label"><?= e(__('admin_req_notes_label')) ?></label>
                    <input type="text" id="reopenNotes" name="review_notes" class="admin-input-control" placeholder="<?= e(__('admin_req_notes_placeholder')) ?>">
                  </div>
                  <button type="submit" class="btn btn-gold btn-md" style="width:100%; justify-content:center;">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                      <polyline points="23 4 23 10 17 10"></polyline>
                      <path d="M20.49 15a9 9 0 1 1-2.12-9.36L23 10"></path>
                    </svg>
                    <span><?= e(__('admin_req_btn_start_review')) ?></span>
                  </button>
                </form>

              <?php elseif ($req['current_status'] === 'documentation_review'): ?>
                <!-- R9 Action: Documentation Review & Final Completion Gate -->
                <?php
                  $readiness = $requestService->getFinalReviewReadiness($req['request_id']);
                ?>
                <div style="display:flex; flex-direction:column; gap:1rem;">
                  <div style="background:var(--admin-surface-subtle); border:1px solid var(--admin-border-subtle); border-radius:8px; padding:0.85rem; font-size:0.85rem;">
                    <strong style="display:block; margin-bottom:0.5rem; color:var(--admin-text-main);">
                      📋 تدقيق متطلبات الاعتماد النهائي:
                    </strong>
                    <div style="display:flex; flex-direction:column; gap:0.4rem;">
                      <div>
                        <?= $readiness['all_steps_completed'] ? '✅' : '❌' ?>
                        <span>اكتمال مناسك العمرة: <strong><?= (int)$readiness['completed_steps'] ?>/4</strong> مراحل مكتملة</span>
                      </div>
                      <div>
                        <?= $readiness['all_steps_verified'] ? '✅' : '❌' ?>
                        <span>اعتماد الإشراف للمناسك: <strong><?= (int)$readiness['verified_steps'] ?>/4</strong> مراحل معتمدة إشرافياً</span>
                      </div>
                      <div>
                        <?= $readiness['all_evidence_verified'] ? '✅' : '❌' ?>
                        <span>أدلة التوثيق الميداني (إجمالي <?= (int)$readiness['total_evidence'] ?>):
                          <span style="color:#15803d; font-weight:700;"><?= (int)$readiness['verified_evidence'] ?> معتمد</span>
                          <?php if ($readiness['pending_evidence'] > 0): ?>
                            ، <span style="color:#a16207; font-weight:700;"><?= (int)$readiness['pending_evidence'] ?> قيد التدقيق</span>
                          <?php endif; ?>
                          <?php if ($readiness['rejected_evidence'] > 0): ?>
                            ، <span style="color:#b91c1c; font-weight:700;"><?= (int)$readiness['rejected_evidence'] ?> مرفوض</span>
                          <?php endif; ?>
                        </span>
                      </div>
                      <div>
                        <?= $readiness['pdf_generator_available'] ? '✅' : '⏸️' ?>
                        <span>محرك إصدار الشهادات الرقمية (PDF):
                          <?= $readiness['pdf_generator_available'] ? '<span style="color:#15803d;">جاهز</span>' : '<span style="color:#b45309; font-weight:700;">غير مهيأ على الخادم (معلق)</span>' ?>
                        </span>
                      </div>
                    </div>
                  </div>

                  <!-- PDF Generator Library Blocker (Active & Preserved) -->
                  <?php if (!$readiness['pdf_generator_available']): ?>
                    <div class="alert alert-warning" style="font-size:0.84rem; margin:0; line-height:1.6; border:1px solid #facc15; background:#fefce8; color:#854d0e; border-radius:8px;">
                      <div style="display:flex; align-items:flex-start; gap:0.5rem;">
                        <span style="font-size:1.2rem;">⏸️</span>
                        <div>
                          <strong><?= e(__('admin_pdf_blocker_title', 'حاجز النظام — توليد ملف الشهادة (PDF) غير متاح:')) ?></strong><br>
                          <?= e(__('admin_pdf_blocker_desc', 'خدمة توليد ملفات الشهادات المعتمدة (PDF) غير متوفرة على هذا الخادم لعدم توفر مكتبة معالجة PDF معتمدة. لا يمكن تحويل الطلب إلى مكتمل أو إدراج سجل الشهادة حتى يتوفر محرك التوليد المعتمد.')) ?>
                          <div style="margin-top:0.35rem; font-family:monospace; font-size:0.75rem; color:#a16207; direction:ltr; text-align:left;">
                            CERTIFICATE PDF GENERATION LIBRARY BLOCKER — FINAL COMPLETION PAUSED
                          </div>
                        </div>
                      </div>
                    </div>
                  <?php endif; ?>

                  <?php if ($readiness['rejected_evidence'] > 0): ?>
                    <div class="alert alert-danger" style="font-size:0.82rem; margin:0;">
                      ⚠️ لا يمكن اعتماد الإنجاز نظراً لوجود أدلة إثبات مرفوضة (<?= (int)$readiness['rejected_evidence'] ?>). يرجى معالجة وتدقيق الأدلة الميدانية أولاً.
                    </div>
                  <?php elseif ($readiness['pending_evidence'] > 0): ?>
                    <div class="alert alert-warning" style="font-size:0.82rem; margin:0;">
                      ℹ️ توجد أدلة إثبات ميدانية بانتظار تدقيق الإشراف (<?= (int)$readiness['pending_evidence'] ?>). يجب تدقيق واعتماد كافة الأدلة المرفوعة قبل الإنجاز النهائي.
                    </div>
                  <?php elseif (!$readiness['all_steps_completed']): ?>
                    <div class="alert alert-warning" style="font-size:0.82rem; margin:0;">
                      ⚠️ لم تكتمل بعد كافة مناسك العمرة الـ 4 المطلوبة لاعتماد الإنجاز.
                    </div>
                  <?php elseif (!$readiness['all_steps_verified']): ?>
                    <div class="alert alert-warning" style="font-size:0.82rem; margin:0;">
                      ⚠️ يجب اعتماد كافة مراحل المناسك الأربعة من قبل المشرف الإداري قبل الإنجاز النهائي.
                    </div>
                  <?php endif; ?>

                  <?php if ($readiness['is_ready_for_completion']): ?>
                    <!-- Form active only when server readiness is 100% satisfied and PDF generator available -->
                    <form method="POST" action="<?= url('admin/requests/show.php?id=' . $req['request_id']) ?>" class="admin-decision-form" onsubmit="return confirm('هل أنت متأكد من اعتماد إنجاز هذا الطلب وإصدار شهادة الإتمام الإلكترونية للمستفيد؟ هذا الإجراء نهائي.');">
                      <?= csrf_field() ?>
                      <input type="hidden" name="admin_action" value="approve_completion">
                      <div class="admin-form-group">
                        <label for="compNotes" class="admin-filter-label"><?= e(__('admin_req_completion_notes_label', 'ملاحظات الاعتماد والشهادة (اختياري)')) ?></label>
                        <input type="text" id="compNotes" name="completion_notes" class="admin-input-control" placeholder="<?= e(__('admin_req_completion_notes_ph', 'أدخل أي ملاحظات إدارية ترغب بتوثيقها في سجل الإنجاز...')) ?>">
                      </div>
                      <button type="submit" class="btn btn-gold btn-md" style="width:100%; justify-content:center; font-weight:700;">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                          <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path>
                          <polyline points="22 4 12 14.01 9 11.01"></polyline>
                        </svg>
                        <span><?= e(__('admin_req_btn_approve_completion', 'اعتماد الإنجاز وإصدار شهادة الإتمام')) ?></span>
                      </button>
                    </form>
                  <?php else: ?>
                    <!-- Disabled State with Explicit Rationale -->
                    <div style="display:flex; flex-direction:column; gap:0.5rem;">
                      <button type="button" class="btn btn-gold btn-md" style="width:100%; justify-content:center; font-weight:700; opacity:0.55; cursor:not-allowed;" disabled title="<?= e(__('admin_completion_blocked_tooltip', 'الاعتماد النهائي معلق لحين استيفاء كافة الشروط وتوفر مكتبة إصدار ملفات الشهادات.')) ?>">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                          <rect x="3" y="11" width="18" height="11" rx="2" ry="2"></rect>
                          <path d="M7 11V7a5 5 0 0 1 10 0v4"></path>
                        </svg>
                        <span><?= e(__('admin_req_btn_approve_completion', 'اعتماد الإنجاز وإصدار شهادة الإتمام')) ?> (معلق)</span>
                      </button>
                    </div>
                  <?php endif; ?>
                </div>


              <?php else: ?>
                <!-- Operational / Terminal State Notice -->
                <div class="admin-protection-note">
                  <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <circle cx="12" cy="12" r="10"></circle>
                    <line x1="12" y1="8" x2="12" y2="12"></line>
                    <line x1="12" y1="16" x2="12.01" y2="16"></line>
                  </svg>
                  <span>
                    الطلب في مرحلة إجرائية متقدمة (<?= e($statusLabel) ?>). التغييرات الإجرائية مقيدة بمسار التنفيذ الميداني أو الإسنادات.
                  </span>
                </div>
              <?php endif; ?>
            </div>
          </div>

        </div>
      <?php endif; ?>

    </main>
  </div>
</div>

<script src="<?= asset_url('js/admin.js') ?>"></script>
</body>
</html>
