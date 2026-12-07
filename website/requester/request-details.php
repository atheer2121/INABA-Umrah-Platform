<?php
/**
 * INABA (إنابة) — Request Details Lifecycle View
 * Phase R4 — Complete Read-Side Lifecycle Experience.
 * Strictly scoped to authenticated requester records (Auth::id()).
 * Displays status-aware banners, safe lifecycle timeline, ritual execution progress,
 * safe document metadata, read-only payment simulation, and read-only certificate view.
 */

require_once __DIR__ . '/../bootstrap.php';

// Enforce requester authorization
RequireRole::handle('requester');

$requesterId = Auth::id();
$requestId = isset($_GET['id']) ? (int)$_GET['id'] : 0;

$requesterService = new RequesterService();
$details = $requesterService->getRequestDetails($requestId, $requesterId);

// Strict Ownership Enforcement: Never show another user's request
if (!$details) {
    Session::flash('error', __('req_not_found'));
    header('Location: ' . url('requester/requests.php'));
    exit;
}

$req = $details['request'];
$history = $details['history'];
$documents = $details['documents'];
$stepProgress = $details['step_progress'];
$evidences = $details['evidences'] ?? [];
$assignment = $details['assignment'] ?? null;
$payment = $details['payment'];
$certificate = $details['certificate'];
$cancellationPolicy = $details['cancellation_policy'] ?? ['can_cancel' => false];
$paymentEligibility = $details['payment_eligibility'] ?? $requesterService->getPaymentEligibility($requestId, $requesterId);
$activeTab = isset($_GET['tab']) ? trim((string)$_GET['tab']) : 'overview';
$isPaymentTab = ($activeTab === 'payment');

// Safe note policy: Extract latest requester-facing notes for attention banners
$latestNeedsUpdateNote = null;
$latestRejectedNote = null;
$latestCancelledNote = null;

if (!empty($history)) {
    foreach ($history as $h) {
        if ($h['new_status'] === 'needs_update' && !empty($h['change_reason_or_notes'])) {
            $latestNeedsUpdateNote = $h['change_reason_or_notes'];
        }
        if ($h['new_status'] === 'rejected' && !empty($h['change_reason_or_notes'])) {
            $latestRejectedNote = $h['change_reason_or_notes'];
        }
        if ($h['new_status'] === 'cancelled' && !empty($h['change_reason_or_notes'])) {
            $latestCancelledNote = $h['change_reason_or_notes'];
        }
    }
}

$pageTitle = str_replace(':number', $req['request_number'], __('req_det_title'));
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

    <main class="req-content-canvas" id="mainContent">
      <!-- Breadcrumb Navigation & Help Link -->
      <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:0.75rem; margin-bottom:1rem;">
        <nav class="req-breadcrumb" aria-label="مسار التنقل">
          <a href="<?= url('requester/requests.php') ?>" style="color:var(--primary, #0E4D34); text-decoration:none; font-weight:600; font-size:0.9rem; display:inline-flex; align-items:center; gap:0.4rem;">
            <span style="display:inline-block; <?= $dir === 'ltr' ? 'transform:scaleX(-1);' : '' ?>">←</span>
            <span><?= e(__('req_nav_my_requests')) ?></span>
          </a>
        </nav>
        <a href="<?= url('requester/help.php#statuses') ?>" style="display:inline-flex; align-items:center; gap:0.35rem; font-size:0.85rem; color:var(--primary, #0E4D34); text-decoration:none; font-weight:600;">
          <span aria-hidden="true">💡</span>
          <span><?= e(__('req_help_status_guide_link')) ?></span>
        </a>
      </div>

      <!-- 1. Strong Compact Lifecycle Header -->
      <header class="req-page-header" style="background:var(--bg-surface, #FFFFFF); border:1px solid var(--border-color, #E2EAE6); border-radius:12px; padding:1.5rem; margin-bottom:1.5rem; display:flex; justify-content:space-between; align-items:flex-start; flex-wrap:wrap; gap:1.25rem;">
        <div>
          <div style="display:flex; align-items:center; gap:0.75rem; flex-wrap:wrap; margin-bottom:0.45rem;">
            <h1 style="font-size:1.45rem; font-weight:800; color:var(--text-main, #14201B); margin:0;">
              <?= e($req['request_number']) ?>
            </h1>
            <span class="req-status-chip req-status-chip--<?= e($req['current_status']) ?>">
              <span><?= e(request_status_name($req['current_status'])) ?></span>
            </span>
          </div>
          <p style="margin:0 0 0.5rem 0; font-size:0.95rem; color:var(--text-secondary, #3D4E47);">
            <?= e(__('req_col_beneficiary')) ?>: <strong style="color:var(--primary, #0E4D34);"><?= e($req['beneficiary_name']) ?></strong> 
            (<?= e(beneficiary_condition_name($req['beneficiary_condition'])) ?>)
          </p>
          <div style="display:flex; align-items:center; gap:0.5rem; font-size:0.85rem; color:var(--text-muted, #6B7D76);">
            <span><?= e(request_status_explanation($req['current_status'])) ?></span>
            <span style="color:var(--primary, #0E4D34); font-weight:600;">(<?= e(__('req_col_stage_status')) ?>: <?= e(request_next_stage_label($req['current_status'])) ?>)</span>
          </div>
        </div>

        <div style="color:var(--text-muted, #6B7D76); font-size:0.84rem; text-align:inherit; display:flex; flex-direction:column; gap:0.25rem;">
          <div><strong><?= e(__('req_col_date')) ?>:</strong> <?= e(format_datetime($req['created_at'], 'Y/m/d H:i')) ?></div>
          <div><strong><?= e(__('req_col_updated_at')) ?>:</strong> <?= e(!empty($req['updated_at']) ? format_datetime($req['updated_at'], 'Y/m/d H:i') : format_datetime($req['created_at'], 'Y/m/d H:i')) ?></div>
          <div style="display:flex; align-items:center; gap:0.5rem; flex-wrap:wrap; margin-top:0.35rem;">
            <?php if ($req['current_status'] === 'needs_update'): ?>
              <a href="<?= url('requester/request-correction.php?id=' . (int)$req['id']) ?>" class="btn btn-primary btn-sm" style="display:inline-flex; align-items:center; gap:0.4rem; text-decoration:none; font-weight:600;">
                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"></path><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"></path></svg>
                <span><?= e(__('req_btn_correct_resubmit')) ?></span>
              </a>
            <?php endif; ?>

            <?php if ($req['current_status'] === 'completed' && !empty($certificate)): ?>
              <a href="<?= url('requester/certificate.php?request_id=' . (int)$req['id']) ?>" class="btn btn-gold btn-sm" style="display:inline-flex; align-items:center; gap:0.4rem; text-decoration:none; font-weight:700;">
                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path><polyline points="14 2 14 8 20 8"></polyline><line x1="16" y1="13" x2="8" y2="13"></line><line x1="16" y1="17" x2="8" y2="17"></line><polyline points="10 9 9 9 8 9"></polyline></svg>
                <span><?= e(__('req_action_certificate')) ?></span>
              </a>
            <?php endif; ?>

            <?php if (!empty($paymentEligibility['can_pay'])): ?>
              <a href="<?= url('requester/payment.php?id=' . (int)$req['id']) ?>" class="btn btn-primary btn-sm" style="display:inline-flex; align-items:center; gap:0.4rem; text-decoration:none; font-weight:700; background:var(--gold, #C59B27); border-color:#B38B20; color:#14201B;">
                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="2" y="5" width="20" height="14" rx="2"></rect><line x1="2" y1="10" x2="22" y2="10"></line></svg>
                <span><?= e(__('req_btn_proceed_to_payment', 'إتمام الدفع')) ?></span>
              </a>
            <?php elseif (!empty($payment)): ?>
              <?php if ($payment['payment_status'] === 'pending'): ?>
                <span class="badge badge-warning" style="display:inline-flex; align-items:center; gap:0.3rem; font-size:0.78rem; padding:0.4rem 0.75rem;">
                  <span>⏳</span>
                  <span><?= e(__('req_pay_pending_admin_notice', 'بانتظار التأكيد الإداري')) ?></span>
                </span>
              <?php elseif (in_array($payment['payment_status'], ['paid_held_in_escrow', 'released_to_performer'], true)): ?>
                <span class="badge badge-success" style="display:inline-flex; align-items:center; gap:0.3rem; font-size:0.78rem; padding:0.4rem 0.75rem;">
                  <span>🛡️</span>
                  <span><?= e(payment_status_name($payment['payment_status'])) ?></span>
                </span>
              <?php endif; ?>
            <?php endif; ?>

            <?php if (!empty($cancellationPolicy['can_cancel'])): ?>
              <a href="<?= url('requester/request-cancel.php?id=' . (int)$req['id']) ?>" class="btn btn-outline btn-sm" style="display:inline-flex; align-items:center; gap:0.4rem; text-decoration:none; font-weight:600; color:#DC2626; border-color:#FECACA;">
                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"></circle><line x1="15" y1="9" x2="9" y2="15"></line><line x1="9" y1="9" x2="15" y2="15"></line></svg>
                <span><?= e(__('req_btn_cancel_request')) ?></span>
              </a>
            <?php endif; ?>
          </div>

          <?php if (in_array($req['current_status'], ['new', 'under_review', 'needs_update', 'approved'], true) && empty($cancellationPolicy['can_cancel']) && !empty($cancellationPolicy['reason_key'])): ?>
            <div style="font-size:0.78rem; color:var(--text-muted, #8DA59B); margin-top:0.25rem;">
              ℹ️ <?= e(__($cancellationPolicy['reason_key'])) ?>
            </div>
          <?php endif; ?>
        </div>
      </header>

      <!-- 2. Status-Aware Attention Banners (For All 10 Canonical Statuses) -->
      <?php if ($req['current_status'] === 'new'): ?>
        <section class="req-attention-banner req-attention-banner--info" role="region" aria-label="<?= e(__('req_banner_new_title')) ?>">
          <div class="req-attention-banner-icon" aria-hidden="true">
            <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"></circle><line x1="12" y1="8" x2="12" y2="12"></line><line x1="12" y1="16" x2="12.01" y2="16"></line></svg>
          </div>
          <div class="req-attention-banner-content">
            <h2 class="req-attention-banner-title"><?= e(__('req_banner_new_title')) ?></h2>
            <p class="req-attention-banner-desc"><?= e(__('req_banner_new_desc')) ?></p>
          </div>
        </section>

      <?php elseif ($req['current_status'] === 'under_review'): ?>
        <section class="req-attention-banner req-attention-banner--warning" role="region" aria-label="<?= e(__('req_banner_under_review_title')) ?>">
          <div class="req-attention-banner-icon" aria-hidden="true">
            <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"></circle><polyline points="12 6 12 12 16 14"></polyline></svg>
          </div>
          <div class="req-attention-banner-content">
            <h2 class="req-attention-banner-title"><?= e(__('req_banner_under_review_title')) ?></h2>
            <p class="req-attention-banner-desc"><?= e(__('req_banner_under_review_desc')) ?></p>
          </div>
        </section>

      <?php elseif ($req['current_status'] === 'approved'): ?>
        <section class="req-attention-banner req-attention-banner--success" role="region" aria-label="<?= e(__('req_banner_approved_title')) ?>">
          <div class="req-attention-banner-icon" aria-hidden="true">
            <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"></polyline></svg>
          </div>
          <div class="req-attention-banner-content">
            <h2 class="req-attention-banner-title"><?= e(__('req_banner_approved_title')) ?></h2>
            <p class="req-attention-banner-desc"><?= e(__('req_banner_approved_desc')) ?></p>
            <?php if (!empty($payment)): ?>
              <div class="req-attention-banner-note">
                <strong><?= e(__('req_tab_payment', 'حالة الدفع')) ?>:</strong> <?= e(payment_status_name($payment['payment_status'])) ?> (<?= number_format((float)$payment['amount'], 2) ?> <?= e($payment['currency']) ?>)
              </div>
            <?php elseif (!empty($paymentEligibility['can_pay'])): ?>
              <div style="margin-top:0.75rem;">
                <a href="<?= url('requester/payment.php?id=' . (int)$req['id']) ?>" class="btn btn-primary btn-sm" style="display:inline-flex; align-items:center; gap:0.4rem; text-decoration:none; font-weight:700;">
                  <span>💳 <?= e(__('req_btn_proceed_to_payment', 'إتمام الدفع')) ?></span>
                </a>
              </div>
            <?php endif; ?>
          </div>
        </section>

      <?php elseif ($req['current_status'] === 'performer_assigned'): ?>
        <section class="req-attention-banner req-attention-banner--info" role="region" aria-label="<?= e(__('req_banner_performer_assigned_title')) ?>">
          <div class="req-attention-banner-icon" aria-hidden="true">
            <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path><circle cx="12" cy="7" r="4"></circle></svg>
          </div>
          <div class="req-attention-banner-content">
            <h2 class="req-attention-banner-title"><?= e(__('req_banner_performer_assigned_title')) ?></h2>
            <p class="req-attention-banner-desc"><?= e(__('req_banner_performer_assigned_desc')) ?></p>
          </div>
        </section>

      <?php elseif ($req['current_status'] === 'in_progress'): ?>
        <section class="req-attention-banner req-attention-banner--info" role="region" aria-label="<?= e(__('req_banner_in_progress_title')) ?>">
          <div class="req-attention-banner-icon" aria-hidden="true">
            <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="23 4 23 10 17 10"></polyline><polyline points="1 20 1 14 7 14"></polyline><path d="M3.51 9a9 9 0 0 1 14.85-3.36L23 10M1 14l4.64 4.36A9 9 0 0 0 20.49 15"></path></svg>
          </div>
          <div class="req-attention-banner-content">
            <h2 class="req-attention-banner-title"><?= e(__('req_banner_in_progress_title')) ?></h2>
            <p class="req-attention-banner-desc"><?= e(__('req_banner_in_progress_desc')) ?></p>
          </div>
        </section>

      <?php elseif ($req['current_status'] === 'documentation_review'): ?>
        <section class="req-attention-banner req-attention-banner--warning" role="region" aria-label="<?= e(__('req_banner_documentation_review_title')) ?>">
          <div class="req-attention-banner-icon" aria-hidden="true">
            <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"></circle><polyline points="12 6 12 12 16 14"></polyline></svg>
          </div>
          <div class="req-attention-banner-content">
            <h2 class="req-attention-banner-title"><?= e(__('req_banner_documentation_review_title')) ?></h2>
            <p class="req-attention-banner-desc"><?= e(__('req_banner_documentation_review_desc')) ?></p>
          </div>
        </section>

      <?php elseif ($req['current_status'] === 'completed'): ?>
        <section class="req-attention-banner req-attention-banner--success" role="region" aria-label="<?= e(__('req_banner_completed_title')) ?>">
          <div class="req-attention-banner-icon" aria-hidden="true">
            <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"></polyline></svg>
          </div>
          <div class="req-attention-banner-content">
            <h2 class="req-attention-banner-title"><?= e(__('req_banner_completed_title')) ?></h2>
            <p class="req-attention-banner-desc"><?= e(__('req_banner_completed_desc')) ?></p>
          </div>
        </section>

      <?php elseif ($req['current_status'] === 'needs_update'): ?>
        <section class="req-attention-banner req-attention-banner--needs_update" role="region" aria-label="<?= e(__('req_banner_needs_update_title')) ?>">
          <div class="req-attention-banner-icon" aria-hidden="true">
            <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"></path><line x1="12" y1="9" x2="12" y2="13"></line><line x1="12" y1="17" x2="12.01" y2="17"></line></svg>
          </div>
          <div class="req-attention-banner-content">
            <h2 class="req-attention-banner-title"><?= e(__('req_banner_needs_update_title')) ?></h2>
            <p class="req-attention-banner-desc"><?= e(__('req_banner_needs_update_desc')) ?></p>
            <?php if (!empty($latestNeedsUpdateNote)): ?>
              <div class="req-attention-banner-note">
                <strong><?= e(__('req_safe_note_label')) ?></strong>
                <p style="margin:0.25rem 0 0 0;"><?= e($latestNeedsUpdateNote) ?></p>
              </div>
            <?php endif; ?>
            <div style="margin-top:1.15rem;">
              <a href="<?= url('requester/request-correction.php?id=' . (int)$req['id']) ?>" class="btn btn-primary" style="display:inline-flex; align-items:center; gap:0.5rem; text-decoration:none; font-weight:700;">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"></path><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"></path></svg>
                <span><?= e(__('req_btn_correct_resubmit')) ?></span>
              </a>
            </div>
          </div>
        </section>

      <?php elseif ($req['current_status'] === 'rejected'): ?>
        <section class="req-attention-banner req-attention-banner--danger" role="region" aria-label="<?= e(__('req_banner_rejected_title')) ?>">
          <div class="req-attention-banner-icon" aria-hidden="true">
            <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"></circle><line x1="15" y1="9" x2="9" y2="15"></line><line x1="9" y1="9" x2="15" y2="15"></line></svg>
          </div>
          <div class="req-attention-banner-content">
            <h2 class="req-attention-banner-title"><?= e(__('req_banner_rejected_title')) ?></h2>
            <p class="req-attention-banner-desc"><?= e(__('req_banner_rejected_desc')) ?></p>
            <?php if (!empty($latestRejectedNote)): ?>
              <div class="req-attention-banner-note">
                <strong><?= e(__('req_safe_note_label')) ?></strong>
                <p style="margin:0.25rem 0 0 0;"><?= e($latestRejectedNote) ?></p>
              </div>
            <?php endif; ?>
          </div>
        </section>

      <?php elseif ($req['current_status'] === 'cancelled'): ?>
        <section class="req-attention-banner req-attention-banner--info" role="region" aria-label="<?= e(__('req_banner_cancelled_title')) ?>" style="background:var(--bg-muted, #F8FAF9); border-color:var(--border-color, #DEE6E2); color:var(--text-muted, #6B7D76);">
          <div class="req-attention-banner-icon" aria-hidden="true">
            <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"></circle><line x1="15" y1="9" x2="9" y2="15"></line><line x1="9" y1="9" x2="15" y2="15"></line></svg>
          </div>
          <div class="req-attention-banner-content">
            <h2 class="req-attention-banner-title" style="color:var(--text-main, #14201B);"><?= e(__('req_banner_cancelled_title')) ?></h2>
            <p class="req-attention-banner-desc"><?= e(__('req_banner_cancelled_desc')) ?></p>
            <?php if (!empty($latestCancelledNote)): ?>
              <div class="req-attention-banner-note">
                <strong><?= e(__('req_safe_note_label')) ?></strong>
                <p style="margin:0.25rem 0 0 0;"><?= e($latestCancelledNote) ?></p>
              </div>
            <?php endif; ?>
          </div>
        </section>
      <?php endif; ?>

      <!-- 3. Tabbed Container (7 Canonical Tabs with ARIA Accessibility) -->
      <div class="req-card">
        <!-- Tabs Header Navigation -->
        <div class="req-tabs-header" role="tablist" aria-label="أقسام تفاصيل الطلب">
          <button type="button" class="req-tab-btn <?= !$isPaymentTab ? 'active' : '' ?>" role="tab" id="tab-btn-overview" data-tab="tabOverview" aria-selected="<?= !$isPaymentTab ? 'true' : 'false' ?>" aria-controls="tabOverview" tabindex="<?= !$isPaymentTab ? '0' : '-1' ?>">
            📋 <?= e(__('req_tab_overview')) ?>
          </button>
          <button type="button" class="req-tab-btn" role="tab" id="tab-btn-beneficiary" data-tab="tabBeneficiary" aria-selected="false" aria-controls="tabBeneficiary" tabindex="-1">
            👤 <?= e(__('req_tab_beneficiary')) ?>
          </button>
          <button type="button" class="req-tab-btn" role="tab" id="tab-btn-status" data-tab="tabStatus" aria-selected="false" aria-controls="tabStatus" tabindex="-1">
            ⏱️ <?= e(__('req_tab_status')) ?>
          </button>
          <button type="button" class="req-tab-btn" role="tab" id="tab-btn-execution" data-tab="tabExecution" aria-selected="false" aria-controls="tabExecution" tabindex="-1">
            🕋 <?= e(__('req_tab_execution')) ?>
          </button>
          <button type="button" class="req-tab-btn" role="tab" id="tab-btn-documents" data-tab="tabDocuments" aria-selected="false" aria-controls="tabDocuments" tabindex="-1">
            📁 <?= e(__('req_tab_documents')) ?>
          </button>
          <button type="button" class="req-tab-btn <?= $isPaymentTab ? 'active' : '' ?>" role="tab" id="tab-btn-payment" data-tab="tabPayment" aria-selected="<?= $isPaymentTab ? 'true' : 'false' ?>" aria-controls="tabPayment" tabindex="<?= $isPaymentTab ? '0' : '-1' ?>">
            💳 <?= e(__('req_tab_payment')) ?>
          </button>
          <button type="button" class="req-tab-btn" role="tab" id="tab-btn-certificate" data-tab="tabCertificate" aria-selected="false" aria-controls="tabCertificate" tabindex="-1">
            📜 <?= e(__('req_tab_certificate')) ?>
          </button>
        </div>

        <div class="req-tab-content">
          <!-- 1. OVERVIEW TAB -->
          <div class="req-tab-panel <?= !$isPaymentTab ? 'active' : '' ?>" role="tabpanel" id="tabOverview" aria-labelledby="tab-btn-overview" tabindex="0">
            <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(260px, 1fr)); gap:1.25rem; margin-bottom:1.5rem;">
              <div style="background:var(--bg-muted, #F8FAF9); padding:1.25rem; border-radius:8px; border:1px solid var(--border-color, #EDF2EF);">
                <span style="font-size:0.8rem; color:var(--text-muted, #6B7D76); display:block;"><?= e(__('req_rel_label')) ?></span>
                <strong style="color:var(--text-main, #14201B); font-size:1.05rem;"><?= e(relationship_name($req['relationship_to_beneficiary'])) ?></strong>
              </div>

              <div style="background:var(--bg-muted, #F8FAF9); padding:1.25rem; border-radius:8px; border:1px solid var(--border-color, #EDF2EF);">
                <span style="font-size:0.8rem; color:var(--text-muted, #6B7D76); display:block;"><?= !empty($req['preferred_date']) ? e(__('req_preferred_date_label')) : e(__('req_period_label')) ?></span>
                <strong style="color:var(--text-main, #14201B); font-size:1.05rem;"><?= e(preferred_execution_display($req['preferred_date'] ?? null, $req['preferred_period'] ?? null)) ?></strong>
              </div>

              <div style="background:var(--bg-muted, #F8FAF9); padding:1.25rem; border-radius:8px; border:1px solid var(--border-color, #EDF2EF);">
                <span style="font-size:0.8rem; color:var(--text-muted, #6B7D76); display:block;"><?= e(__('req_col_status')) ?></span>
                <span class="req-status-chip req-status-chip--<?= e($req['current_status']) ?>">
                  <?= e(request_status_name($req['current_status'])) ?>
                </span>
              </div>
            </div>

            <div style="margin-bottom:1.5rem;">
              <h3 style="font-size:0.95rem; font-weight:700; color:var(--primary, #0E4D34); margin-bottom:0.5rem;"><?= e(__('req_reason_label')) ?></h3>
              <div style="background:var(--bg-surface, #FFFFFF); border:1px solid var(--border-color, #DEE6E2); border-radius:8px; padding:1.25rem; line-height:1.7; color:var(--text-main, #14201B);">
                <?= nl2br(e($req['proxy_reason'])) ?>
              </div>
            </div>

            <?php if (!empty($req['special_supplications'])): ?>
              <div>
                <h3 style="font-size:0.95rem; font-weight:700; color:var(--primary, #0E4D34); margin-bottom:0.5rem;"><?= e(__('req_supplications_label')) ?></h3>
                <div style="background:var(--bg-muted, #FAF6EB); border:1px solid var(--border-color, #E2C068); border-radius:8px; padding:1.25rem; line-height:1.7; color:var(--text-main, #713F12);">
                  <?= nl2br(e($req['special_supplications'])) ?>
                </div>
              </div>
            <?php endif; ?>
          </div>

          <!-- 2. BENEFICIARY TAB -->
          <div class="req-tab-panel" role="tabpanel" id="tabBeneficiary" aria-labelledby="tab-btn-beneficiary" tabindex="0">
            <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(260px, 1fr)); gap:1.25rem; margin-bottom:1.5rem;">
              <div style="background:var(--bg-muted, #F8FAF9); padding:1.25rem; border-radius:8px; border:1px solid var(--border-color, #EDF2EF);">
                <span style="font-size:0.8rem; color:var(--text-muted, #6B7D76); display:block;"><?= e(__('req_beneficiary_name_label')) ?></span>
                <strong style="color:var(--primary, #0E4D34); font-size:1.15rem;"><?= e($req['beneficiary_name']) ?></strong>
              </div>

              <div style="background:var(--bg-muted, #F8FAF9); padding:1.25rem; border-radius:8px; border:1px solid var(--border-color, #EDF2EF);">
                <span style="font-size:0.8rem; color:var(--text-muted, #6B7D76); display:block;"><?= e(__('req_beneficiary_condition_label')) ?></span>
                <strong style="color:var(--text-main, #14201B); font-size:1.05rem;">
                  <?= e(beneficiary_condition_name($req['beneficiary_condition'])) ?>
                </strong>
              </div>

              <div style="background:var(--bg-muted, #F8FAF9); padding:1.25rem; border-radius:8px; border:1px solid var(--border-color, #EDF2EF);">
                <span style="font-size:0.8rem; color:var(--text-muted, #6B7D76); display:block;"><?= e(__('req_beneficiary_country_label')) ?></span>
                <strong style="color:var(--text-main, #14201B); font-size:1.05rem;"><?= e($req['beneficiary_country']) ?></strong>
              </div>

              <?php if (!empty($req['beneficiary_city'])): ?>
                <div style="background:var(--bg-muted, #F8FAF9); padding:1.25rem; border-radius:8px; border:1px solid var(--border-color, #EDF2EF);">
                  <span style="font-size:0.8rem; color:var(--text-muted, #6B7D76); display:block;"><?= e(__('req_beneficiary_city_label')) ?></span>
                  <strong style="color:var(--text-main, #14201B); font-size:1.05rem;"><?= e($req['beneficiary_city']) ?></strong>
                </div>
              <?php endif; ?>
            </div>

            <div style="background:var(--bg-muted, #F8FAF9); border:1px solid var(--border-color, #E2EAE6); border-radius:8px; padding:1rem 1.25rem; font-size:0.88rem; color:var(--text-muted, #6B7D76);">
              ℹ️ <?= e(__('req_beneficiary_snapshot_note')) ?>
            </div>
          </div>

          <!-- 3. STATUS & TIMELINE TAB -->
          <div class="req-tab-panel" role="tabpanel" id="tabStatus" aria-labelledby="tab-btn-status" tabindex="0">
            <?php if (empty($history)): ?>
              <p style="color:var(--text-muted, #6B7D76);"><?= e(__('req_no_history')) ?></p>
            <?php else: ?>
              <div class="req-timeline">
                <?php foreach ($history as $h): ?>
                  <div class="req-timeline-item">
                    <div class="req-timeline-indicator">
                      <div class="req-timeline-dot"></div>
                      <div class="req-timeline-line"></div>
                    </div>
                    <div class="req-timeline-content">
                      <div class="req-timeline-header">
                        <div class="req-timeline-status">
                          <span class="req-status-chip req-status-chip--<?= e($h['new_status']) ?>">
                            <?= e(request_status_name($h['new_status'])) ?>
                          </span>
                          <?php if (!empty($h['old_status'])): ?>
                            <span style="font-size:0.75rem; color:var(--text-muted, #8DA59B); font-weight:normal; margin-inline-start:0.5rem;">
                              (<?= e(request_status_name($h['old_status'])) ?> → <?= e(request_status_name($h['new_status'])) ?>)
                            </span>
                          <?php endif; ?>
                        </div>
                        <div class="req-timeline-date"><?= e(format_datetime($h['created_at'], 'Y/m/d H:i')) ?></div>
                      </div>

                      <?php
                        // Safe Note Policy: Only show notes for lifecycle states intended for requester communication
                        $isSafeNoteStatus = in_array($h['new_status'], ['needs_update', 'rejected', 'cancelled'], true);
                      ?>
                      <?php if ($isSafeNoteStatus && !empty($h['change_reason_or_notes'])): ?>
                        <p class="req-timeline-notes" style="margin-top:0.5rem; background:rgba(0,0,0,0.03); padding:0.65rem 0.85rem; border-radius:6px; font-size:0.86rem; border-inline-start:3px solid var(--primary, #0E4D34);">
                          <strong><?= e(__('req_safe_note_label')) ?></strong> <?= e($h['change_reason_or_notes']) ?>
                        </p>
                      <?php endif; ?>
                    </div>
                  </div>
                <?php endforeach; ?>
              </div>
            <?php endif; ?>
          </div>

          <!-- 4. UMRAH EXECUTION TAB (Canonical Steps + Safe Evidence) -->
          <div class="req-tab-panel" role="tabpanel" id="tabExecution" aria-labelledby="tab-btn-execution" tabindex="0">
            <?php
              $isExecutionActive = in_array($req['current_status'], ['performer_assigned', 'in_progress', 'documentation_review', 'completed'], true);
            ?>

            <?php if (!$isExecutionActive): ?>
              <!-- Lifecycle Empty State: Execution not started yet -->
              <div class="req-empty-state" style="padding:2.5rem 1rem;">
                <div class="req-empty-icon" style="background:var(--bg-muted, #F4F7F5); color:var(--primary, #0E4D34);">🕋</div>
                <h3 class="req-empty-title" style="font-size:1.15rem;"><?= e(__('req_exec_empty_title')) ?></h3>
                <p class="req-empty-desc"><?= e(__('req_exec_empty_desc')) ?></p>
              </div>
            <?php else: ?>
              <!-- Safe Performer Assignment Banner (Privacy Preserved: No National ID, Phone, Email, or GPS) -->
              <div style="background:var(--bg-muted, #F2F8F5); border:1px solid var(--border-color, #C4E3D4); border-radius:10px; padding:1.15rem; margin-bottom:1.5rem; display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:0.75rem;">
                <div style="display:flex; align-items:center; gap:0.65rem;">
                  <span style="font-size:1.25rem;">🕋</span>
                  <div>
                    <strong style="color:var(--primary, #0E4D34); font-size:0.95rem;"><?= e(__('req_assigned_performer_badge')) ?></strong>
                    <div style="font-size:0.8rem; color:var(--text-muted, #6B7D76);"><?= e(__('req_exec_notice')) ?></div>
                  </div>
                </div>
                <?php if (!empty($assignment['assigned_at'])): ?>
                  <div style="font-size:0.82rem; color:var(--text-muted, #6B7D76);">
                    <strong><?= e(__('req_assigned_at_label')) ?>:</strong> <?= e(format_datetime($assignment['assigned_at'], 'Y/m/d H:i')) ?>
                  </div>
                <?php endif; ?>
              </div>

              <!-- 4 Canonical Umrah Steps Grid (4 Cards in 1 Row on Desktop) -->
              <div class="req-stages-grid-4col">
                <?php foreach ($stepProgress as $step): ?>
                  <?php
                    $stepOrder = (int)($step['step_order'] ?? 0);
                    $stepId = (int)($step['step_id'] ?? $step['id'] ?? 0);
                    $progId = (int)($step['id'] ?? 0);
                    $stepStatus = (string)($step['step_status'] ?? 'pending');
                    $isSupervisorApproved = !empty($step['supervisor_verified_at']);

                    if ($isSupervisorApproved) {
                        $stateBadgeText = __('req_step_state_approved', 'معتمدة من الإشراف');
                        $badgeClass = 'badge-success';
                        $cardModifier = 'stage-approved';
                    } elseif ($stepStatus === 'completed') {
                        $stateBadgeText = __('req_step_state_completed_review', 'مكتملة — قيد المراجعة');
                        $badgeClass = 'badge-warning';
                        $cardModifier = '';
                    } elseif ($stepStatus === 'active') {
                        $stateBadgeText = __('req_step_state_active', 'قيد التنفيذ');
                        $badgeClass = 'badge-primary';
                        $cardModifier = 'stage-active';
                    } else {
                        $stateBadgeText = __('req_step_state_pending', 'بانتظار التنفيذ');
                        $badgeClass = 'badge-secondary';
                        $cardModifier = '';
                    }

                    $stepName = canonical_umrah_step_name($stepOrder) ?: (current_locale() === 'ar' ? ($step['step_name_ar'] ?? '') : ($step['step_name_en'] ?? ''));

                    // Match evidences for this stage safely
                    $stepEvidences = array_filter($evidences, function ($ev) use ($stepId, $progId) {
                        if ($progId > 0 && isset($ev['step_progress_id']) && (int)$ev['step_progress_id'] === $progId) {
                            return true;
                        }
                        return isset($ev['step_id']) && (int)$ev['step_id'] === $stepId;
                    });
                  ?>
                  <div class="req-stage-card-trans <?= e($cardModifier) ?>">
                    <!-- Top: Stage Number + Status Badge -->
                    <div class="req-stage-header-trans">
                      <div class="req-stage-num-badge"><?= $stepOrder ?></div>
                      <span class="badge <?= e($badgeClass) ?>">
                        <?= e($stateBadgeText) ?>
                      </span>
                    </div>

                    <!-- Middle: Stage Name + Description -->
                    <h3 class="req-stage-title-trans"><?= e($stepName) ?></h3>
                    <p class="req-stage-desc-trans"><?= e($step['step_description'] ?? '') ?></p>

                    <!-- Lower: Completion Timestamp / Supervisory State -->
                    <div class="req-stage-meta-trans">
                      <?php if (!empty($step['completed_at'])): ?>
                        <div>
                          <strong><?= e(__('completed_at_label', 'وقت الإتمام')) ?>:</strong>
                          <span><?= e(format_datetime($step['completed_at'], 'Y/m/d H:i')) ?></span>
                        </div>
                      <?php endif; ?>

                      <?php if ($isSupervisorApproved): ?>
                        <div class="req-stage-approval-badge">
                          ✓ <?= e(__('req_step_state_approved', 'معتمدة من الإشراف')) ?>
                        </div>
                      <?php endif; ?>
                    </div>

                    <!-- Bottom: Approved Media Gallery OR Waiting Message OR Zero Evidence Box -->
                    <?php
                      $approvedEvs = array_values(array_filter($stepEvidences, function ($ev) {
                          return ($ev['verification_status'] ?? '') === 'verified';
                      }));
                      $hasApprovedEvs = !empty($approvedEvs);
                    ?>
                    <?php if ($hasApprovedEvs): ?>
                      <div class="req-stage-gallery-trans">
                          <h4 class="req-gallery-heading">
                            <span>📷</span>
                            <span><?= e(__('req_evidence_verified_badge', 'دليل موثق')) ?> (<?= count($approvedEvs) ?>)</span>
                          </h4>

                          <?php
                            $photos = [];
                            $videos = [];
                            $audios = [];
                            foreach ($approvedEvs as $aev) {
                                $ft = (string)($aev['file_type'] ?? 'image');
                                if ($ft === 'video') {
                                    $videos[] = $aev;
                                } elseif ($ft === 'audio') {
                                    $audios[] = $aev;
                                } else {
                                    $photos[] = $aev;
                                }
                            }
                          ?>

                          <?php if (!empty($photos)): ?>
                            <div class="req-gallery-grid">
                              <?php foreach ($photos as $pev): ?>
                                <?php $pevId = (int)$pev['id']; ?>
                                <div class="req-gallery-img-wrap"
                                     onclick="openRequesterLightbox(this)"
                                     onkeydown="if(event.key==='Enter'||event.key===' ')openRequesterLightbox(this);"
                                     data-src="<?= url('requester/evidence.php?id=' . $pevId) ?>"
                                     tabindex="0"
                                     role="button"
                                     aria-label="<?= e(__('req_evidence_open_preview', 'عرض المكبر')) ?>">
                                  <img src="<?= url('requester/evidence.php?id=' . $pevId) ?>"
                                       alt="<?= e(__('req_evidence_type_photo', 'صورة توثيق')) ?>"
                                       loading="lazy">
                                  <span class="req-gallery-img-overlay" aria-hidden="true">🔍</span>
                                </div>
                              <?php endforeach; ?>
                            </div>
                          <?php endif; ?>

                          <?php if (!empty($videos)): ?>
                            <?php foreach ($videos as $vev): ?>
                              <?php $vevId = (int)$vev['id']; ?>
                              <div class="req-gallery-video-item">
                                <span class="req-media-type-tag">📹 <?= e(__('req_evidence_type_video', 'فيديو توثيق')) ?></span>
                                <video class="req-gallery-video-player" controls preload="metadata">
                                  <source src="<?= url('requester/evidence.php?id=' . $vevId) ?>">
                                </video>
                              </div>
                            <?php endforeach; ?>
                          <?php endif; ?>

                          <?php if (!empty($audios)): ?>
                            <?php foreach ($audios as $aev): ?>
                              <?php $aevId = (int)$aev['id']; ?>
                              <div class="req-gallery-audio-item">
                                <span class="req-media-type-tag">🎙️ <?= e(__('req_evidence_type_audio', 'تسجيل صوتي')) ?></span>
                                <audio class="req-gallery-audio-player" controls preload="metadata">
                                  <source src="<?= url('requester/evidence.php?id=' . $aevId) ?>">
                                </audio>
                              </div>
                            <?php endforeach; ?>
                          <?php endif; ?>
                        </div>
                      <?php elseif ($isSupervisorApproved): ?>
                        <div class="req-stage-none-box">
                          ℹ️ <?= e(__('req_evidence_none_approved', 'تم اعتماد هذه المرحلة، ولا توجد وسائط توثيق معتمدة للعرض.')) ?>
                        </div>
                      <?php elseif ($stepStatus === 'completed'): ?>
                        <div class="req-stage-waiting-box">
                          <span aria-hidden="true">⏳</span>
                          <span><?= e(__('req_evidence_waiting_notice', 'تم تنفيذ هذه المرحلة ورفع أدلة التوثيق، وهي قيد المراجعة. ستظهر الأدلة هنا بعد اعتمادها من الإشراف.')) ?></span>
                        </div>
                      <?php endif; ?>
                  </div>
                <?php endforeach; ?>
              </div>
            <?php endif; ?>
          </div>

          <!-- 5. DOCUMENTS TAB -->
          <div class="req-tab-panel" role="tabpanel" id="tabDocuments" aria-labelledby="tab-btn-documents" tabindex="0">
            <?php if (empty($documents)): ?>
              <div class="req-empty-state" style="padding:2.5rem 1rem;">
                <div class="req-empty-icon" style="background:var(--bg-muted, #FAF6EB); color:#C59B27;">📁</div>
                <h3 class="req-empty-title" style="font-size:1.1rem;"><?= e(__('req_tab_documents')) ?></h3>
                <p class="req-empty-desc"><?= e(__('req_no_docs')) ?></p>
              </div>
            <?php else: ?>
              <div class="table-responsive">
                <table class="req-table">
                  <thead>
                    <tr>
                      <th><?= e(__('doc_col_name')) ?></th>
                      <th><?= e(__('doc_col_type')) ?></th>
                      <th><?= e(__('doc_col_size')) ?></th>
                      <th><?= e(__('doc_col_date')) ?></th>
                      <th><?= e(__('doc_col_status')) ?></th>
                    </tr>
                  </thead>
                  <tbody>
                    <?php foreach ($documents as $doc): ?>
                      <tr>
                        <td><strong><?= e($doc['file_name']) ?></strong></td>
                        <td><?= e(request_document_type_name($doc['document_type'])) ?></td>
                        <td><?= number_format((int)$doc['file_size_kb']) ?> KB</td>
                        <td><?= e(format_datetime($doc['uploaded_at'], 'Y/m/d H:i')) ?></td>
                        <td>
                          <span class="badge <?= e(request_document_status_badge_class($doc['verification_status'])) ?>">
                            <?= e(request_document_status_name($doc['verification_status'])) ?>
                          </span>
                        </td>
                      </tr>
                    <?php endforeach; ?>
                  </tbody>
                </table>
              </div>
            <?php endif; ?>
          </div>

          <!-- 6. PAYMENT TAB -->
          <div class="req-tab-panel <?= $isPaymentTab ? 'active' : '' ?>" role="tabpanel" id="tabPayment" aria-labelledby="tab-btn-payment" tabindex="0">
            <?php if (empty($payment)): ?>
              <div class="req-empty-state" style="padding:2.5rem 1rem;">
                <div class="req-empty-icon" style="background:var(--bg-muted, #F3F4F6); color:#4B5563;">💳</div>
                <h3 class="req-empty-title" style="font-size:1.1rem;"><?= e(__('req_tab_payment')) ?></h3>
                <p class="req-empty-desc"><?= e(__('req_payment_empty_desc')) ?></p>
                <?php if (!empty($paymentEligibility['can_pay'])): ?>
                  <div style="margin:1rem 0; font-size:1.5rem; font-weight:800; color:var(--primary, #0E4D34);">
                    <?= number_format((float)$paymentEligibility['amount'], 2) ?> <?= e($paymentEligibility['currency']) ?>
                  </div>
                  <div style="margin-top:0.75rem;">
                    <a href="<?= url('requester/payment.php?id=' . (int)$req['id']) ?>" class="btn btn-primary btn-md" style="font-weight:700;">
                      💳 <?= e(__('req_btn_proceed_to_payment', 'إتمام الدفع الآن')) ?>
                    </a>
                  </div>
                <?php endif; ?>
              </div>
            <?php else: ?>
              <div style="max-width:520px; background:var(--bg-muted, #F8FAF9); border:1px solid var(--border-color, #DEE6E2); border-radius:10px; padding:1.5rem;">
                <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:1rem;">
                  <span style="color:var(--text-muted, #6B7D76); font-weight:600;"><?= e(__('req_tab_payment')) ?></span>
                  <span class="badge <?= e(payment_status_badge_class($payment['payment_status'])) ?>">
                    <?= e(payment_status_name($payment['payment_status'])) ?>
                  </span>
                </div>
                <div style="font-size:1.85rem; font-weight:800; color:var(--primary, #0E4D34); margin-bottom:1rem;">
                  <?= number_format((float)$payment['amount'], 2) ?> <?= e($payment['currency']) ?>
                </div>
                <div style="font-size:0.86rem; color:var(--text-secondary, #3D4E47); line-height:1.7; display:flex; flex-direction:column; gap:0.35rem;">
                  <div><strong><?= e(__('payment_ref')) ?>:</strong> <span style="font-family:monospace;"><?= e($payment['transaction_reference']) ?></span></div>
                  <div><strong><?= e(__('payment_method')) ?>:</strong> <?= e(payment_method_name($payment['payment_method'])) ?></div>
                  <div><strong><?= e(__('payment_date')) ?>:</strong> <?= e(format_datetime($payment['paid_at'] ?? $payment['created_at'], 'Y/m/d H:i')) ?></div>
                  <?php if (!empty($payment['released_at'])): ?>
                    <div><strong>تاريخ تحرير المستحقات:</strong> <?= e(format_datetime($payment['released_at'], 'Y/m/d H:i')) ?></div>
                  <?php endif; ?>
                </div>

                <?php if ($payment['payment_status'] === 'pending'): ?>
                  <div style="margin-top:1.25rem; padding:0.85rem; border-radius:8px; background:rgba(217, 119, 6, 0.08); border:1px solid rgba(217, 119, 6, 0.2); font-size:0.84rem; color:#92400E; line-height:1.6;">
                    ⏳ <?= e(__('req_pay_pending_admin_notice', 'سجل الدفع بانتظار التأكيد الإداري لمطابقة التحويل البنكي واحتجاز الرسوم في الضمان.')) ?>
                  </div>
                <?php endif; ?>
              </div>
            <?php endif; ?>
          </div>

          <!-- 7. CERTIFICATE TAB (Read-Only) -->
          <div class="req-tab-panel" role="tabpanel" id="tabCertificate" aria-labelledby="tab-btn-certificate" tabindex="0">
            <?php
              $isRequestCompleted = (($req['current_status'] ?? '') === 'completed');
              $isCertificateIssued = ($isRequestCompleted && !empty($certificate));
            ?>
            <?php if (!$isCertificateIssued): ?>
              <div class="req-empty-state" style="padding:2.5rem 1rem;">
                <div class="req-empty-icon" style="background:var(--bg-muted, #F4F7F5); color:var(--primary, #0E4D34);">📜</div>
                <h3 class="req-empty-title" style="font-size:1.1rem;"><?= e(__('req_tab_certificate', 'شهادة إتمام العمرة')) ?></h3>
                <p class="req-empty-desc">
                  <?php if ($isRequestCompleted): ?>
                    <?= e(__('req_cert_empty_pending_issue', 'الطلب مكتمل، وشهادة الإتمام قيد الإعداد والإصدار من قبل إدارة المنصة.')) ?>
                  <?php else: ?>
                    <?= e(__('req_cert_not_yet_issued', 'لم تصدر شهادة الإتمام لهذا الطلب بعد. تصدر شهادة الإتمام وتتاح للمستفيد فور اكتمال كافة مناسك العمرة واعتمادها نهائياً.')) ?>
                  <?php endif; ?>
                </p>
              </div>
            <?php else: ?>
              <div style="max-width:580px; background:var(--bg-muted, #FAF6EB); border:2px solid #C59B27; border-radius:12px; padding:2rem; text-align:center;">
                <div style="font-size:2.5rem; margin-bottom:0.5rem;" aria-hidden="true">📜</div>
                <h3 style="color:var(--primary, #0E4D34); font-size:1.35rem; font-weight:800; margin:0 0 0.5rem 0;">
                  <?= e(__('req_cert_available', 'شهادة إتمام إلكترونية معتمدة')) ?>
                </h3>
                <div style="font-size:1rem; color:#854D0E; font-weight:700; margin-bottom:1rem; font-family:monospace;">
                  <?= e($certificate['certificate_number'] ?? '') ?>
                </div>
                <p style="font-size:0.92rem; color:var(--text-main, #713F12); line-height:1.7; margin-bottom:1.5rem;">
                  تم إتمام وتوثيق كافة مناسك العمرة بالإنابة عن المستفيد (<strong><?= e($req['beneficiary_name'] ?? '—') ?></strong>) رحمه الله/حفظه الله، وتدقيق المسوغات بنجاح.
                </p>
                <div style="font-size:0.84rem; color:#854D0E; margin-bottom:1.5rem;">
                  <strong>تاريخ الإصدار:</strong> <?= e(!empty($certificate['issued_at']) ? format_datetime($certificate['issued_at'], 'Y/m/d H:i') : '—') ?>
                </div>

                <div style="display:flex; justify-content:center; gap:0.75rem; flex-wrap:wrap;">
                  <a href="<?= url('requester/certificate.php?request_id=' . (int)$requestId) ?>" class="btn btn-gold btn-md" style="font-weight:700;">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                      <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
                      <polyline points="14 2 14 8 20 8"></polyline>
                      <line x1="16" y1="13" x2="8" y2="13"></line>
                      <line x1="16" y1="17" x2="8" y2="17"></line>
                      <polyline points="10 9 9 9 8 9"></polyline>
                    </svg>
                    <span><?= e(__('req_cert_btn_view_print', 'عرض وطباعة الشهادة الرقمية')) ?></span>
                  </a>

                  <?php
                    $hasPhysicalPdf = false;
                    if (!empty($certificate['certificate_pdf_path'])) {
                        $allowedBaseDir = realpath(__DIR__ . '/../uploads/certificates');
                        $checkPath = realpath(__DIR__ . '/../' . $certificate['certificate_pdf_path']);
                        if ($allowedBaseDir && $checkPath && str_starts_with($checkPath, $allowedBaseDir . DIRECTORY_SEPARATOR) && is_file($checkPath) && filesize($checkPath) > 0) {
                            $hasPhysicalPdf = true;
                        }
                    }
                  ?>
                  <?php if ($hasPhysicalPdf): ?>
                    <a href="<?= url('requester/certificate.php?request_id=' . (int)$requestId . '&download=1') ?>" class="btn btn-outline btn-md">
                      <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path>
                        <polyline points="7 10 12 15 17 10"></polyline>
                        <line x1="12" y1="15" x2="12" y2="3"></line>
                      </svg>
                      <span><?= e(__('req_cert_btn_download_pdf', 'تحميل ملف PDF')) ?></span>
                    </a>
                  <?php endif; ?>

                  <?php if (!empty($certificate['verification_hash_qr'])): ?>
                    <a href="<?= url('verify-certificate.php?token=' . urlencode($certificate['verification_hash_qr'])) ?>" target="_blank" class="btn btn-outline btn-md" rel="noopener noreferrer">
                      <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <circle cx="12" cy="12" r="10"></circle>
                        <polyline points="12 6 12 12 14 14"></polyline>
                      </svg>
                      <span><?= e(__('req_cert_btn_verify_public', 'التحقق العام المباشر')) ?></span>
                    </a>
                  <?php endif; ?>
                </div>
              </div>
            <?php endif; ?>
          </div>
        </div>
      </div>
    </main>
  </div>
</div>

<!-- Lightweight Vanilla Image Lightbox Modal -->
<div class="req-lightbox-backdrop" id="reqLightboxModal" role="dialog" aria-modal="true" aria-label="<?= e(__('req_evidence_open_preview', 'عرض المكبر')) ?>" onclick="closeRequesterLightbox(event)">
  <div class="req-lightbox-content" onclick="event.stopPropagation()">
    <button type="button" class="req-lightbox-close-btn" onclick="closeRequesterLightbox()" aria-label="<?= e(__('req_evidence_close_preview', 'إغلاق')) ?>">✕</button>
    <img id="reqLightboxImg" src="" alt="<?= e(__('req_evidence_type_photo', 'صورة توثيق')) ?>">
  </div>
</div>

<script>
  function openRequesterLightbox(elem) {
    var src = '';
    if (typeof elem === 'string') {
      src = elem;
    } else if (elem && typeof elem.getAttribute === 'function') {
      src = elem.getAttribute('data-src') || elem.getAttribute('src');
      if (!src) {
        var innerImg = elem.querySelector('img');
        if (innerImg) src = innerImg.getAttribute('data-src') || innerImg.getAttribute('src');
      }
    }
    if (!src) return;
    var modal = document.getElementById('reqLightboxModal');
    var img = document.getElementById('reqLightboxImg');
    if (modal && img) {
      img.onerror = function() {
        console.error('Failed to load evidence image:', src);
      };
      img.src = src;
      modal.classList.add('active');
      document.body.style.overflow = 'hidden';
    }
  }
  function closeRequesterLightbox(event) {
    var modal = document.getElementById('reqLightboxModal');
    var img = document.getElementById('reqLightboxImg');
    if (modal) {
      modal.classList.remove('active');
      if (img) img.src = '';
      document.body.style.overflow = '';
    }
  }
  document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') {
      closeRequesterLightbox();
    }
  });
</script>

<script src="<?= asset_url('js/requester.js') ?>"></script>
</body>
</html>
