<?php
/**
 * INABA (إنابة) — Request Payment Page
 * Phase R7 — Secure Payment Initiation & Escrow Financial Flow.
 * Strictly scoped to authenticated requester records (Auth::id()).
 * Accessible ONLY when request satisfies canonical payment eligibility policy.
 *
 * Implements:
 * - Centralized payment eligibility policy (ownership, lifecycle, existing payment, authoritative amount).
 * - Server-authoritative payable amount (zero client amount trust).
 * - Supported canonical payment methods (card_simulation, bank_transfer).
 * - Simulated academic escrow notice (zero real card credentials collected).
 * - Context integrity (anchored strictly to route context ?id=... with POST matching).
 * - Pessimistic row locking (SELECT ... FOR UPDATE) inside atomic transaction.
 * - Double submit prevention and PRG redirect upon completion.
 */

require_once __DIR__ . '/../bootstrap.php';

// 1. Enforce Requester Authorization
RequireRole::handle('requester');

$requesterId = Auth::id();

// 2. Strict Route Context Integrity: Anchored strictly to URL ?id=...
$requestId = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($requestId <= 0) {
    Session::flash('error', __('req_not_found', 'الطلب غير موجود.'));
    header('Location: ' . url('requester/requests.php'));
    exit;
}

$requesterService = new RequesterService();

// 3. Handle Payment Submission (POST)
$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Context integrity check: POST request_id must strictly match GET route id
    $postRequestId = isset($_POST['request_id']) ? (int)$_POST['request_id'] : 0;
    if ($postRequestId <= 0 || $postRequestId !== $requestId) {
        Session::flash('error', __('req_err_action_failed', 'حدث خطأ أثناء معالجة الطلب. يرجى إعادة المحاولة من صفحة الطلب مباشرة.'));
        header('Location: ' . url('requester/requests.php'));
        exit;
    }

    if (!verify_csrf()) {
        Session::flash('error', __('auth_csrf_failed', 'فشل التحقق من أمان الجلسة، يرجى المحاولة مرة أخرى.'));
        header('Location: ' . url('requester/payment.php?id=' . $requestId));
        exit;
    }

    $paymentMethod = trim((string)($_POST['payment_method'] ?? ''));

    $result = $requesterService->initiatePayment($requestId, $requesterId, $paymentMethod);

    if ($result['success']) {
        if ($result['payment_method'] === PaymentRepository::METHOD_CARD_SIMULATION) {
            Session::flash('success', __('req_pay_msg_card_success', 'تم سداد الرسوم بنجاح وحجز المبلغ في الضمان (Escrow).'));
        } else {
            Session::flash('success', __('req_pay_msg_bank_success', 'تم تسجيل طلب التحويل البنكي بنجاح وهو بانتظار التأكيد الإداري.'));
        }
        header('Location: ' . url('requester/request-details.php?id=' . $requestId . '&tab=payment'));
        exit;
    }

    $errors['general'] = [$result['error'] ?? __('req_pay_err_failed', 'تعذر إتمام عملية السداد.')];
}

// 4. Fetch Live Details and Evaluate Eligibility Policy
$details = $requesterService->getRequestDetails($requestId, $requesterId);
if (!$details) {
    Session::flash('error', __('req_not_found', 'الطلب غير موجود أو غير مسجل في حسابك.'));
    header('Location: ' . url('requester/requests.php'));
    exit;
}

$req = $details['request'];
$payment = $details['payment'];

// 5. Canonical Payment Eligibility Resolution
// When no existing payment is present, evaluate centralized policy before rendering state.
$eligibility = $details['payment_eligibility'] ?? $requesterService->getPaymentEligibility($requestId, $requesterId);

$paymentRepo = new PaymentRepository();
$bankConfig = $paymentRepo->getBankTransferConfig();
$isBankConfigured = !empty($bankConfig);

$pageTitle = str_replace(':number', $req['request_number'], __('req_pay_title', 'سداد رسوم الطلب :number'));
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
  <style>
    .pay-method-card {
      border: 2px solid var(--border-color, #E2EAE6);
      border-radius: 10px;
      padding: 1.15rem;
      cursor: pointer;
      transition: border-color 0.2s ease, background 0.2s ease, box-shadow 0.2s ease;
      display: flex;
      align-items: flex-start;
      gap: 0.85rem;
      background: var(--bg-surface, #FFFFFF);
    }
    .pay-method-card:hover {
      border-color: var(--primary, #0E4D34);
    }
    .pay-method-card.is-selected {
      border-color: var(--primary, #0E4D34);
      background: rgba(14, 77, 52, 0.03);
      box-shadow: 0 0 0 1px var(--primary, #0E4D34);
    }
    [data-theme="dark"] .pay-method-card {
      background: var(--bg-surface, #1E2824);
      border-color: var(--border-color, #2D3A35);
    }
    [data-theme="dark"] .pay-method-card.is-selected {
      background: rgba(197, 155, 39, 0.08);
      border-color: var(--gold, #C59B27);
    }
  </style>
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
            <span><?= e(__('req_pay_back_btn', 'العودة لتفاصيل الطلب')) ?> (<?= e($req['request_number']) ?>)</span>
          </a>
        </nav>
        <a href="<?= url('requester/help.php#faq-4') ?>" style="display:inline-flex; align-items:center; gap:0.35rem; font-size:0.85rem; color:var(--primary, #0E4D34); text-decoration:none; font-weight:600;">
          <span aria-hidden="true">💡</span>
          <span><?= e(__('req_help_need_help_prompt')) ?></span>
        </a>
      </div>

      <!-- Page Header -->
      <header class="req-page-header" style="background:var(--bg-surface, #FFFFFF); border:1px solid var(--border-color, #E2EAE6); border-radius:12px; padding:1.5rem; margin-bottom:1.5rem;">
        <div style="display:flex; align-items:center; justify-content:space-between; flex-wrap:wrap; gap:0.75rem;">
          <div>
            <h1 style="font-size:1.4rem; font-weight:800; color:var(--primary, #0E4D34); margin:0 0 0.35rem 0;">
              💳 <?= e($pageTitle) ?>
            </h1>
            <p style="margin:0; font-size:0.92rem; color:var(--text-secondary, #3D4E47);">
              <?= e(__('req_pay_subtitle', 'إتمام المعاملة المالية وحجز الرسوم في الضمان الأكاديمي لحين اكتمال المناسك.')) ?>
            </p>
          </div>
          <span class="req-status-chip req-status-chip--<?= e($req['current_status']) ?>">
            <span><?= e(request_status_name($req['current_status'])) ?></span>
          </span>
        </div>
      </header>

      <!-- Global Error Feedback -->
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

      <?php if (!empty($payment)): ?>
        <!-- State A: Payment Already Exists -->
        <section class="req-card" style="background:var(--bg-surface, #FFFFFF); border:1px solid var(--border-color, #E2EAE6); border-radius:12px; padding:2rem; text-align:center; margin-bottom:1.5rem;">
          <div style="font-size:2.5rem; margin-bottom:0.75rem;" aria-hidden="true">
            <?= $payment['payment_status'] === 'pending' ? '⏳' : '✅' ?>
          </div>
          <h2 style="font-size:1.25rem; font-weight:800; color:var(--primary, #0E4D34); margin:0 0 0.5rem 0;">
            <?= e(__('req_pay_already_exists_title', 'يوجد سجل دفع مسجل مسبقاً لهذا الطلب')) ?>
          </h2>
          <p style="color:var(--text-secondary, #3D4E47); font-size:0.92rem; margin:0 0 1.25rem 0; line-height:1.6;">
            <?= $payment['payment_status'] === 'pending'
              ? e(__('req_pay_already_pending_desc', 'تم تسجيل طلب سداد عبر التحويل البنكي وهو بانتظار التأكيد الإداري لمطابقة الرصيد واحتجاز الرسوم في الضمان.'))
              : e(__('req_pay_already_paid_desc', 'تم سداد رسوم هذا الطلب بنجاح وهي محتجزة حالياً في الضمان لحين تنفيذ واكتمال المناسك.')) ?>
          </p>

          <div style="max-width:420px; margin:0 auto 1.5rem auto; background:var(--bg-muted, #F8FAF9); border:1px solid var(--border-color, #E2EAE6); border-radius:10px; padding:1.25rem; text-align:<?= $dir === 'rtl' ? 'right' : 'left' ?>;">
            <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:0.75rem;">
              <span style="font-size:0.85rem; color:var(--text-muted, #6B7D76);"><?= e(__('req_tab_payment', 'حالة السداد')) ?></span>
              <span class="badge <?= e(payment_status_badge_class($payment['payment_status'])) ?>">
                <?= e(payment_status_name($payment['payment_status'])) ?>
              </span>
            </div>
            <div style="font-size:1.5rem; font-weight:800; color:var(--primary, #0E4D34); margin-bottom:0.75rem;">
              <?= number_format((float)$payment['amount'], 2) ?> <?= e($payment['currency']) ?>
            </div>
            <div style="font-size:0.85rem; color:var(--text-secondary, #3D4E47); line-height:1.7;">
              <div><strong><?= e(__('payment_ref', 'الرقم المرجعي')) ?>:</strong> <span style="font-family:monospace;"><?= e($payment['transaction_reference']) ?></span></div>
              <div><strong><?= e(__('payment_method', 'طريقة الدفع')) ?>:</strong> <?= e(payment_method_name($payment['payment_method'])) ?></div>
              <div><strong><?= e(__('payment_date', 'تاريخ السداد')) ?>:</strong> <?= e(format_datetime($payment['paid_at'] ?? $payment['created_at'], 'Y/m/d H:i')) ?></div>
            </div>
          </div>

          <a href="<?= url('requester/request-details.php?id=' . (int)$req['id'] . '&tab=payment') ?>" class="btn btn-primary btn-md">
            <?= e(__('req_pay_btn_view_tab', 'عرض بيانات السداد في تفاصيل الطلب')) ?>
          </a>
        </section>

      <?php elseif (empty($eligibility['can_pay'])): ?>
        <!-- State B: Ineligible for Payment -->
        <section class="req-attention-banner req-attention-banner--warning" role="region" style="background:#FEF3C7; border:1px solid #FCD34D; color:#92400E; padding:1.5rem; border-radius:12px; margin-bottom:1.5rem;">
          <h2 style="font-size:1.15rem; font-weight:800; margin:0 0 0.5rem 0;">
            ⚠️ <?= e(__('req_pay_ineligible_title', 'السداد غير متاح لهذا الطلب حالياً')) ?>
          </h2>
          <p style="font-size:0.92rem; margin:0 0 1.25rem 0; line-height:1.6;">
            <?= e(__($eligibility['reason_key'] ?? 'req_pay_err_status_ineligible', 'حالة الطلب الحالية لا تسمح بإتمام السداد.')) ?>
          </p>
          <a href="<?= url('requester/request-details.php?id=' . (int)$req['id']) ?>" class="btn btn-secondary btn-md">
            <?= e(__('req_cancel_back_btn', 'العودة لتفاصيل الطلب')) ?>
          </a>
        </section>

      <?php else: ?>
        <!-- State C: Payment Flow Active -->

        <!-- 1. Request Summary Card -->
        <section class="req-card" style="background:var(--bg-surface, #FFFFFF); border:1px solid var(--border-color, #E2EAE6); border-radius:12px; padding:1.5rem; margin-bottom:1.5rem;">
          <h2 style="font-size:1.05rem; font-weight:700; color:var(--text-main, #14201B); margin:0 0 1rem 0;">
            <?= e(__('req_cancel_summary_title', 'بيانات الطلب والمستفيد')) ?>
          </h2>
          <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(200px, 1fr)); gap:1rem;">
            <div style="background:var(--bg-muted, #F8FAF9); padding:0.9rem 1.1rem; border-radius:8px; border:1px solid var(--border-color, #EDF2EF);">
              <span style="font-size:0.78rem; color:var(--text-muted, #6B7D76); display:block;"><?= e(__('req_col_number', 'رقم الطلب')) ?></span>
              <strong style="color:var(--text-main, #14201B); font-size:0.95rem; font-family:monospace;"><?= e($req['request_number']) ?></strong>
            </div>
            <div style="background:var(--bg-muted, #F8FAF9); padding:0.9rem 1.1rem; border-radius:8px; border:1px solid var(--border-color, #EDF2EF);">
              <span style="font-size:0.78rem; color:var(--text-muted, #6B7D76); display:block;"><?= e(__('req_col_beneficiary', 'اسم المستفيد')) ?></span>
              <strong style="color:var(--text-main, #14201B); font-size:0.95rem;"><?= e($req['beneficiary_name']) ?></strong>
            </div>
            <div style="background:var(--bg-muted, #F8FAF9); padding:0.9rem 1.1rem; border-radius:8px; border:1px solid var(--border-color, #EDF2EF);">
              <span style="font-size:0.78rem; color:var(--text-muted, #6B7D76); display:block;"><?= e(__('req_col_status', 'الحالة الحالية')) ?></span>
              <strong style="color:var(--text-main, #14201B); font-size:0.95rem;"><?= e(request_status_name($req['current_status'])) ?></strong>
            </div>
          </div>
        </section>

        <!-- 2. Server-Authoritative Amount Display -->
        <section class="req-card" style="background:linear-gradient(135deg, rgba(14, 77, 52, 0.05) 0%, rgba(197, 155, 39, 0.08) 100%); border:1px solid var(--border-color, #C4E3D4); border-radius:12px; padding:1.5rem; margin-bottom:1.5rem; display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:1rem;">
          <div>
            <span style="font-size:0.85rem; color:var(--text-muted, #6B7D76); display:block; font-weight:600; margin-bottom:0.25rem;">
              <?= e(__('req_pay_amount_label', 'إجمالي رسوم أداء العمرة بالإنابة')) ?>
            </span>
            <div style="font-size:2.2rem; font-weight:800; color:var(--primary, #0E4D34); line-height:1.2;">
              <?= number_format((float)($eligibility['amount'] ?? 0), 2) ?> <span style="font-size:1.15rem; font-weight:700; color:var(--gold, #C59B27);"><?= e($eligibility['currency'] ?? 'SAR') ?></span>
            </div>
          </div>
          <div style="font-size:0.84rem; color:var(--text-secondary, #3D4E47); max-width:320px; line-height:1.5;">
            🛡️ <?= e(__('req_pay_escrow_badge_desc', 'المبلغ محدد نظامياً ويُحتجز بالكامل في حساب الضمان (Escrow) حتى إتمام واعتماد مناسك العمرة.')) ?>
          </div>
        </section>

        <!-- 3. Payment Method Form -->
        <form method="POST" action="<?= url('requester/payment.php?id=' . (int)$req['id']) ?>" id="paymentForm" novalidate>
          <?= csrf_field() ?>
          <input type="hidden" name="request_id" value="<?= (int)$req['id'] ?>">

          <fieldset style="border:none; margin:0 0 1.5rem 0; padding:0;">
            <legend style="font-size:1.05rem; font-weight:700; color:var(--text-main, #14201B); margin-bottom:1rem; display:block;">
              <?= e(__('req_pay_choose_method', 'اختر وسيلة الدفع')) ?> <span style="color:#DC2626;">*</span>
            </legend>

            <div style="display:flex; flex-direction:column; gap:1rem;">
              <!-- Option 1: Card Simulation (Academic Escrow Simulation) -->
              <label class="pay-method-card is-selected" id="cardSimLabel" for="method_card_sim">
                <input type="radio" 
                       name="payment_method" 
                       id="method_card_sim" 
                       value="<?= PaymentRepository::METHOD_CARD_SIMULATION ?>" 
                       checked 
                       style="margin-top:0.35rem; cursor:pointer;"
                       onchange="updateSelectedMethod(this.value)">
                <div style="flex:1;">
                  <div style="display:flex; align-items:center; justify-content:space-between; flex-wrap:wrap; gap:0.5rem; margin-bottom:0.25rem;">
                    <strong style="color:var(--text-main, #14201B); font-size:1rem;">
                      💳 <?= e(__('payment_method_card_simulation', 'محاكاة الدفع بالبطاقة الإلكترونية')) ?>
                    </strong>
                    <span class="badge badge-primary" style="font-size:0.75rem;">
                      <?= e(__('req_pay_simulation_badge', 'محاكاة فورية')) ?>
                    </span>
                  </div>
                  <p style="margin:0; font-size:0.85rem; color:var(--text-secondary, #3D4E47); line-height:1.6;">
                    <?= e(__('req_pay_card_simulation_desc', 'نموذج محاكاة أكاديمي لنظام الدفع والضمان. يتم حجز الرسوم فورياً في الضمان دون طلب أي بيانات حقيقية لبطاقتك البنكية.')) ?>
                  </p>
                </div>
              </label>

              <!-- Option 2: Bank Transfer (Requires Canonical Project Configuration) -->
              <label class="pay-method-card" id="bankTransferLabel" for="method_bank_transfer" style="<?= !$isBankConfigured ? 'opacity:0.65; cursor:not-allowed;' : '' ?>">
                <input type="radio" 
                       name="payment_method" 
                       id="method_bank_transfer" 
                       value="<?= PaymentRepository::METHOD_BANK_TRANSFER ?>" 
                       <?= !$isBankConfigured ? 'disabled' : '' ?>
                       style="margin-top:0.35rem; cursor:pointer;"
                       onchange="updateSelectedMethod(this.value)">
                <div style="flex:1;">
                  <div style="display:flex; align-items:center; justify-content:space-between; flex-wrap:wrap; gap:0.5rem; margin-bottom:0.25rem;">
                    <strong style="color:var(--text-main, #14201B); font-size:1rem;">
                      🏦 <?= e(__('payment_method_bank_transfer', 'تحويل بنكي مباشر')) ?> <?= !$isBankConfigured ? '— ' . e(__('req_pay_bank_unavailable_lbl', 'غير متاح حالياً')) : '' ?>
                    </strong>
                    <span class="badge <?= $isBankConfigured ? 'badge-secondary' : 'badge-warning' ?>" style="font-size:0.75rem;">
                      <?= $isBankConfigured ? e(__('req_pay_bank_badge', 'يتطلب تأكيد إداري')) : e(__('req_pay_bank_unavailable_badge', 'غير متاح حالياً')) ?>
                    </span>
                  </div>
                  <p style="margin:0; font-size:0.85rem; color:var(--text-secondary, #3D4E47); line-height:1.6;">
                    <?= $isBankConfigured 
                      ? e(__('req_pay_bank_transfer_desc', 'تسجيل العملية كحوالة بنكية معلقة (Pending) ومراجعتها إدارياً قبل احتجاز الرسوم في الضمان.'))
                      : e(__('req_pay_bank_unconfigured_desc', 'تعليمات وبيانات التحويل البنكي غير مهيأة حالياً في النظام.')) ?>
                  </p>
                </div>
              </label>
            </div>
          </fieldset>

          <!-- Card Simulation Notice Box (Shown when Card Simulation is selected) -->
          <div id="cardSimNotice" class="req-card" style="background:var(--bg-muted, #F8FAF9); border:1px solid var(--border-color, #E2EAE6); border-radius:10px; padding:1.25rem; margin-bottom:1.5rem;">
            <div style="display:flex; align-items:flex-start; gap:0.75rem;">
              <span style="font-size:1.35rem; flex-shrink:0;">🛡️</span>
              <div style="font-size:0.86rem; color:var(--text-secondary, #3D4E47); line-height:1.7;">
                <strong><?= e(__('req_pay_card_safety_title', 'بيئة تجريبية آمنة:')) ?></strong>
                <?= e(__('req_pay_card_safety_desc', 'لا يتم تحصيل أي مبالغ مالية حقيقية ولا يتم طلب أرقام البطاقة أو الرمز السري (CVV/PIN). بمجرد النقر، سيتم قيد المعاملة بحالة "محتجزة في الضمان" وفق نموذج المشروع الأكاديمي.')) ?>
              </div>
            </div>
          </div>

          <!-- Bank Transfer Instructions Box (Shown when Bank Transfer is selected) -->
          <div id="bankTransferNotice" class="req-card" style="display:none; background:var(--bg-muted, #F8FAF9); border:1px solid var(--border-color, #E2EAE6); border-radius:10px; padding:1.25rem; margin-bottom:1.5rem;">
            <?php if (!$isBankConfigured): ?>
              <div style="font-size:0.86rem; color:#92400E; line-height:1.7;">
                <strong>⚠️ BANK TRANSFER CONFIGURATION BLOCKER:</strong>
                <p style="margin:0.35rem 0 0 0;">
                  <?= e(__('req_pay_bank_unconfigured_notice', 'تعليمات وبيانات التحويل البنكي غير مهيأة في النظام حالياً (BANK TRANSFER CONFIGURATION BLOCKER).')) ?>
                </p>
              </div>
            <?php else: ?>
              <h3 style="font-size:0.95rem; font-weight:700; color:var(--primary, #0E4D34); margin:0 0 0.75rem 0;">
                🏦 <?= e(__('req_pay_bank_details_title', 'بيانات الحساب البنكي المعتمد للمنصة')) ?>
              </h3>
              <div style="font-size:0.86rem; color:var(--text-secondary, #3D4E47); line-height:1.8;">
                <div><strong><?= e(__('req_pay_bank_name_lbl', 'المصرف:')) ?></strong> <?= e($bankConfig['bank_name'] ?? '') ?></div>
                <div><strong><?= e(__('req_pay_bank_holder_lbl', 'المستفيد:')) ?></strong> <?= e($bankConfig['account_holder'] ?? '') ?></div>
                <div><strong><?= e(__('req_pay_bank_iban_lbl', 'الآيبان (IBAN):')) ?></strong> <span style="font-family:monospace; font-weight:700;"><?= e($bankConfig['iban'] ?? '') ?></span></div>
                <div style="margin-top:0.5rem; font-size:0.8rem; color:var(--text-muted, #6B7D76);">
                  * <?= e(__('req_pay_bank_notice_note', 'بعد تأكيد الإرسال، سيبقى سجل السداد بحالة (بانتظار السداد / Pending) لحين مطابقة الإشعار واعتماده من قبل الإدارة.')) ?>
                </div>
              </div>
            <?php endif; ?>
          </div>

          <!-- Action Buttons -->
          <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:1rem; margin-top:2rem;">
            <a href="<?= url('requester/request-details.php?id=' . (int)$req['id']) ?>" class="btn btn-secondary btn-md">
              <?= e(__('req_cancel_btn_abort', 'إلغاء والعودة')) ?>
            </a>

            <button type="submit" id="btnSubmitPayment" class="btn btn-primary btn-lg" style="min-width:220px; font-weight:700;">
              <span id="btnSubmitText">
                <?= e(__('req_pay_btn_confirm', 'تأكيد عملية السداد وحجز الرسوم')) ?>
              </span>
            </button>
          </div>
        </form>

      <?php endif; ?>
    </main>
  </div>
</div>

<script src="<?= asset_url('js/requester.js') ?>"></script>
<script>
  function updateSelectedMethod(method) {
    var cardLabel = document.getElementById('cardSimLabel');
    var bankLabel = document.getElementById('bankTransferLabel');
    var cardNotice = document.getElementById('cardSimNotice');
    var bankNotice = document.getElementById('bankTransferNotice');

    if (method === '<?= PaymentRepository::METHOD_CARD_SIMULATION ?>') {
      cardLabel.classList.add('is-selected');
      bankLabel.classList.remove('is-selected');
      if (cardNotice) cardNotice.style.display = 'block';
      if (bankNotice) bankNotice.style.display = 'none';
    } else {
      bankLabel.classList.add('is-selected');
      cardLabel.classList.remove('is-selected');
      if (cardNotice) cardNotice.style.display = 'none';
      if (bankNotice) bankNotice.style.display = 'block';
    }
  }

  // Client Double-Click Protection with UX feedback
  var form = document.getElementById('paymentForm');
  if (form) {
    form.addEventListener('submit', function(e) {
      var btn = document.getElementById('btnSubmitPayment');
      var btnText = document.getElementById('btnSubmitText');
      if (btn && !btn.disabled) {
        btn.disabled = true;
        btn.style.opacity = '0.7';
        btn.style.cursor = 'not-allowed';
        var isAr = (document.documentElement.lang === 'ar');
        btnText.textContent = isAr ? 'جارٍ معالجة الدفع...' : 'Processing Payment...';
      }
    });
  }
</script>
</body>
</html>
