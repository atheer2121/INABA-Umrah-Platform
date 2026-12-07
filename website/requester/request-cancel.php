<?php
/**
 * INABA (إنابة) — Request Cancellation Page
 * Phase R6 — Secure Requester Self-Service Cancellation.
 * Strictly scoped to authenticated requester records (Auth::id()).
 * Accessible ONLY when request satisfies canonical cancellability policy.
 *
 * Implements:
 * - Centralized cancellability guard (pre-execution status, no active assignment, no payment).
 * - Full audit trail preservation (zero row deletions, zero physical file deletions).
 * - Explicit confirmation checkbox and trimmed cancellation reason (5-500 chars).
 * - Pessimistic row locking (SELECT ... FOR UPDATE) and conditional atomic status transition to 'cancelled'.
 * - Replay protection and PRG redirect upon successful cancellation.
 */

require_once __DIR__ . '/../bootstrap.php';

// 1. Enforce Requester Authorization
RequireRole::handle('requester');

$requesterId = Auth::id();

// Strict Route Context: The cancellation workflow is anchored strictly to the page/route context (?id=...)
$requestId = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($requestId <= 0) {
    Session::flash('error', __('req_not_found', 'الطلب غير موجود.'));
    header('Location: ' . url('requester/requests.php'));
    exit;
}

// Form Context Integrity: On POST mutation, strictly verify that the hidden POST request_id
// matches the validated route context ID. Any mismatch, stale form, or tampering rejects the mutation.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $postRequestId = isset($_POST['request_id']) ? (int)$_POST['request_id'] : 0;
    if ($postRequestId <= 0 || $postRequestId !== $requestId) {
        Session::flash('error', __('req_err_action_failed', 'حدث خطأ أثناء معالجة الطلب. يرجى إعادة المحاولة من صفحة الطلب مباشرة.'));
        header('Location: ' . url('requester/requests.php'));
        exit;
    }
}

$requesterService = new RequesterService();
$details = $requesterService->getRequestDetails($requestId, $requesterId);

// 2. Strict Ownership Verification
if (!$details) {
    Session::flash('error', __('req_not_found', 'الطلب غير موجود أو غير مسجل في حسابك.'));
    header('Location: ' . url('requester/requests.php'));
    exit;
}

$req = $details['request'];
$assignment = $details['assignment'];
$payment = $details['payment'];
$cancelPolicy = $details['cancellation_policy'] ?? $requesterService->canRequesterCancelRequest($req, $assignment, $payment);

// 3. Centralized Policy Check: Guard against invalid or blocked states
if (empty($cancelPolicy['can_cancel'])) {
    $errMsg = !empty($cancelPolicy['reason_key']) ? __($cancelPolicy['reason_key']) : __('req_cancel_err_status_blocked');
    Session::flash('error', $errMsg);
    header('Location: ' . url('requester/request-details.php?id=' . $requestId));
    exit;
}

$errors = [];
$cancellationReason = '';
$confirmed = false;

// 4. Handle Cancellation Mutation (POST)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        Session::flash('error', __('auth_csrf_failed', 'فشل التحقق من أمان الجلسة، يرجى المحاولة مرة أخرى.'));
        header('Location: ' . url('requester/request-cancel.php?id=' . $requestId));
        exit;
    }

    $cancellationReason = (string)($_POST['cancellation_reason'] ?? '');
    $confirmed = !empty($_POST['confirm_cancellation']);

    $result = $requesterService->cancelRequest(
        $requestId,
        $requesterId,
        $cancellationReason,
        $confirmed
    );

    if ($result['success']) {
        Session::flash('success', __('req_cancel_success', 'تم إلغاء الطلب بنجاح.'));
        header('Location: ' . url('requester/request-details.php?id=' . $requestId));
        exit;
    }

    $errors = $result['errors'] ?? [];
    if (!empty($result['error']) && empty($errors['general'])) {
        $errors['general'] = [$result['error']];
    }
}

$pageTitle = str_replace(':number', $req['request_number'], __('req_cancel_title'));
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

    <main class="req-content-canvas" id="mainContent" style="max-width:820px; margin:0 auto; padding:1.5rem 1rem;">
      <!-- Breadcrumb Navigation & Contextual Help Link -->
      <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:0.75rem; margin-bottom:1.25rem;">
        <nav class="req-breadcrumb" aria-label="مسار التنقل">
          <a href="<?= url('requester/request-details.php?id=' . (int)$req['id']) ?>" style="color:var(--primary, #0E4D34); text-decoration:none; font-weight:600; font-size:0.9rem; display:inline-flex; align-items:center; gap:0.4rem;">
            <span style="display:inline-block; <?= $dir === 'ltr' ? 'transform:scaleX(-1);' : '' ?>">←</span>
            <span><?= e(__('req_cancel_back_btn')) ?> (<?= e($req['request_number']) ?>)</span>
          </a>
        </nav>
        <a href="<?= url('requester/help.php#faq-12') ?>" style="display:inline-flex; align-items:center; gap:0.35rem; font-size:0.85rem; color:var(--primary, #0E4D34); text-decoration:none; font-weight:600;">
          <span aria-hidden="true">💡</span>
          <span><?= e(__('req_help_need_help_prompt')) ?></span>
        </a>
      </div>

      <!-- Page Header -->
      <header class="req-page-header" style="background:var(--bg-surface, #FFFFFF); border:1px solid var(--border-color, #E2EAE6); border-radius:12px; padding:1.5rem; margin-bottom:1.5rem;">
        <div style="display:flex; align-items:center; gap:0.75rem; flex-wrap:wrap; margin-bottom:0.45rem;">
          <h1 style="font-size:1.4rem; font-weight:800; color:#DC2626; margin:0;">
            <?= e($pageTitle) ?>
          </h1>
          <span class="req-status-chip req-status-chip--<?= e($req['current_status']) ?>">
            <span><?= e(request_status_name($req['current_status'])) ?></span>
          </span>
        </div>
        <p style="margin:0; font-size:0.92rem; color:var(--text-secondary, #3D4E47);">
          <?= e(__('req_cancel_subtitle')) ?>
        </p>
      </header>

      <!-- Global Error Summary -->
      <?php if (!empty($errors['general'])): ?>
        <div class="alert alert-danger" role="alert" style="margin-bottom:1.5rem; display:flex; align-items:flex-start; gap:0.75rem;">
          <span style="font-size:1.25rem; flex-shrink:0;">⚠️</span>
          <div>
            <strong><?= e(__('auth_error_title', 'يرجى مراجعة الملاحظات التالية:')) ?></strong>
            <ul style="margin:0.5rem 0 0 1.25rem; padding:0;">
              <?php foreach ($errors['general'] as $errMsg): ?>
                <li><?= e($errMsg) ?></li>
              <?php endforeach; ?>
            </ul>
          </div>
        </div>
      <?php endif; ?>

      <!-- 1. Request Identity Summary Card -->
      <section class="req-card" style="background:var(--bg-surface, #FFFFFF); border:1px solid var(--border-color, #E2EAE6); border-radius:12px; padding:1.5rem; margin-bottom:1.5rem;">
        <h2 style="font-size:1.1rem; font-weight:700; color:var(--text-main, #14201B); margin:0 0 1rem 0; display:flex; align-items:center; gap:0.5rem;">
          <span>📋</span>
          <span><?= e(__('req_tab_overview')) ?></span>
        </h2>

        <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(200px, 1fr)); gap:1rem;">
          <div style="background:var(--bg-muted, #F8FAF9); padding:0.9rem 1.1rem; border-radius:8px; border:1px solid var(--border-color, #EDF2EF);">
            <span style="font-size:0.78rem; color:var(--text-muted, #6B7D76); display:block;"><?= e(__('req_col_number')) ?></span>
            <strong style="color:var(--text-main, #14201B); font-size:0.95rem; font-family:monospace;"><?= e($req['request_number']) ?></strong>
          </div>

          <div style="background:var(--bg-muted, #F8FAF9); padding:0.9rem 1.1rem; border-radius:8px; border:1px solid var(--border-color, #EDF2EF);">
            <span style="font-size:0.78rem; color:var(--text-muted, #6B7D76); display:block;"><?= e(__('req_col_beneficiary')) ?></span>
            <strong style="color:var(--text-main, #14201B); font-size:0.95rem;"><?= e($req['beneficiary_name']) ?></strong>
          </div>

          <div style="background:var(--bg-muted, #F8FAF9); padding:0.9rem 1.1rem; border-radius:8px; border:1px solid var(--border-color, #EDF2EF);">
            <span style="font-size:0.78rem; color:var(--text-muted, #6B7D76); display:block;"><?= e(__('req_col_date')) ?></span>
            <strong style="color:var(--text-main, #14201B); font-size:0.95rem;"><?= e(format_datetime($req['created_at'], 'Y/m/d H:i')) ?></strong>
          </div>
        </div>
      </section>

      <!-- 2. Warning Card: Cancellation Consequences -->
      <section class="req-attention-banner req-attention-banner--danger" role="region" aria-label="<?= e(__('req_cancel_warning_title')) ?>" style="background:#FEF2F2; border-color:#FECACA; color:#991B1B; padding:1.25rem 1.5rem; margin-bottom:1.5rem; border-radius:10px;">
        <div class="req-attention-banner-icon" aria-hidden="true" style="color:#DC2626;">
          <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"></circle><line x1="12" y1="8" x2="12" y2="12"></line><line x1="12" y1="16" x2="12.01" y2="16"></line></svg>
        </div>
        <div class="req-attention-banner-content">
          <h2 class="req-attention-banner-title" style="font-size:1.05rem; font-weight:700; margin:0 0 0.5rem 0;">
            <?= e(__('req_cancel_warning_title')) ?>
          </h2>
          <ul style="margin:0; padding-inline-start:1.25rem; font-size:0.88rem; line-height:1.7;">
            <li><?= e(__('req_cancel_consequences_1')) ?></li>
            <li><?= e(__('req_cancel_consequences_2')) ?></li>
            <li><?= e(__('req_cancel_consequences_3')) ?></li>
          </ul>
        </div>
      </section>

      <!-- 3. Cancellation Form -->
      <form method="POST" action="<?= url('requester/request-cancel.php?id=' . (int)$req['id']) ?>" id="cancelForm" novalidate>
        <?= csrf_field() ?>
        <input type="hidden" name="request_id" value="<?= (int)$req['id'] ?>">

        <div class="req-card" style="background:var(--bg-surface, #FFFFFF); border:1px solid var(--border-color, #E2EAE6); border-radius:12px; padding:1.5rem; margin-bottom:1.5rem;">
          <!-- Cancellation Reason -->
          <div class="form-group" style="margin-bottom:1.5rem;">
            <label for="cancellation_reason" class="form-label" style="font-weight:700; display:block; margin-bottom:0.35rem; color:var(--text-main, #14201B);">
              <?= e(__('req_cancel_reason_label')) ?> <span style="color:#DC2626;">*</span>
            </label>
            <textarea name="cancellation_reason" 
                      id="cancellation_reason" 
                      rows="4" 
                      class="form-control" 
                      style="width:100%; border-color:var(--border-color, #DEE6E2);" 
                      placeholder="<?= e(__('req_cancel_reason_placeholder')) ?>"
                      required 
                      minlength="5" 
                      maxlength="500" 
                      aria-describedby="hint_reason err_reason"><?= e($cancellationReason) ?></textarea>
            
            <div id="hint_reason" class="req-form-hint" style="font-size:0.78rem; color:var(--text-muted, #6B7D76); margin-top:0.35rem;">
              5 - 500 <?= e(__('chars', 'حرف')) ?>
            </div>

            <?php if (!empty($errors['cancellation_reason'])): ?>
              <div id="err_reason" class="text-danger" style="font-size:0.84rem; margin-top:0.35rem;">
                ⚠️ <?= e(is_array($errors['cancellation_reason']) ? reset($errors['cancellation_reason']) : $errors['cancellation_reason']) ?>
              </div>
            <?php endif; ?>
          </div>

          <!-- Explicit Confirmation Checkbox -->
          <div class="form-group" style="margin-bottom:1.5rem; background:var(--bg-muted, #F8FAF9); border:1px solid var(--border-color, #DEE6E2); border-radius:8px; padding:1rem 1.15rem;">
            <label style="display:flex; align-items:flex-start; gap:0.65rem; cursor:pointer; font-weight:600; font-size:0.92rem; color:var(--text-main, #14201B);">
              <input type="checkbox" 
                     name="confirm_cancellation" 
                     id="confirm_cancellation" 
                     value="1" 
                     style="margin-top:0.25rem; width:18px; height:18px; cursor:pointer;"
                     <?= $confirmed ? 'checked' : '' ?>
                     required
                     aria-describedby="err_confirm">
              <span><?= e(__('req_cancel_confirm_checkbox')) ?></span>
            </label>

            <?php if (!empty($errors['confirm_cancellation'])): ?>
              <div id="err_confirm" class="text-danger" style="font-size:0.84rem; margin-top:0.5rem;">
                ⚠️ <?= e(is_array($errors['confirm_cancellation']) ? reset($errors['confirm_cancellation']) : $errors['confirm_cancellation']) ?>
              </div>
            <?php endif; ?>
          </div>

          <!-- Action Buttons -->
          <div style="display:flex; align-items:center; justify-content:space-between; gap:1rem; flex-wrap:wrap;">
            <a href="<?= url('requester/request-details.php?id=' . (int)$req['id']) ?>" class="btn btn-outline" style="text-decoration:none;">
              <?= e(__('cancel', 'تراجع')) ?>
            </a>

            <button type="submit" 
                    id="submitCancelBtn" 
                    class="btn btn-danger" 
                    style="background:#DC2626; border-color:#DC2626; color:#FFFFFF; display:inline-flex; align-items:center; gap:0.5rem; font-weight:700; min-width:180px; justify-content:center;">
              <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"></circle><line x1="15" y1="9" x2="9" y2="15"></line><line x1="9" y1="9" x2="15" y2="15"></line></svg>
              <span id="cancelBtnText"><?= e(__('req_btn_confirm_cancel_now')) ?></span>
            </button>
          </div>
        </div>
      </form>
    </main>
  </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
  const form = document.getElementById('cancelForm');
  const submitBtn = document.getElementById('submitCancelBtn');
  const submitText = document.getElementById('cancelBtnText');

  if (form && submitBtn) {
    form.addEventListener('submit', function() {
      if (submitBtn.disabled) return false;
      submitBtn.disabled = true;
      if (submitText) {
        submitText.textContent = <?= json_encode(__('req_btn_cancelling')) ?>;
      }
      submitBtn.style.opacity = '0.75';
      submitBtn.style.cursor = 'not-allowed';
    });
  }
});
</script>

<script src="<?= asset_url('js/requester.js') ?>"></script>
</body>
</html>
