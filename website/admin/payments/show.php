<?php
/**
 * INABA (إنابة) — Admin Payment Details
 * Phase A6: Real Payment Data + Linked Umrah Request + Requester & Beneficiary Details
 * Strictly adheres to 3NF database schema (database/schema.sql).
 */

require_once __DIR__ . '/../../bootstrap.php';

// Strict Admin-only Access Guard
RequireRole::handle('admin');

$paymentId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
$paymentService = new AdminPaymentService();
$payment = $paymentId ? $paymentService->getPaymentDetails($paymentId) : null;

$adminName   = Auth::name() ?? __('admin_role_administrator');
$pageTitle   = __('admin_payments_detail_title') . ($payment ? ' #' . $payment['id'] : '');
$topbarTitle = __('admin_payments_detail_title');
$locale      = current_locale();
$dir         = current_direction();

$flashSuccess = Session::getFlash('success');
$flashError   = Session::getFlash('error');

// Handle Bank Transfer Confirmation (Admin-only mutation for R7)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'confirm_bank_transfer') {
    if (!verify_csrf()) {
        Session::flash('error', __('auth_csrf_failed', 'فشل التحقق من أمان الجلسة.'));
        header('Location: ' . url('admin/payments/show.php?id=' . (int)$paymentId));
        exit;
    }

    $adminId = (int)Auth::id();
    $res = $paymentService->confirmBankTransfer((int)$paymentId, $adminId);

    if ($res['success']) {
        Session::flash('success', __('admin_payments_msg_confirmed', 'تم تأكيد استلام التحويل البنكي واحتجاز الرسوم في الضمان بنجاح.'));
    } else {
        Session::flash('error', __($res['error'] ?? 'admin_payments_err_failed', 'تعذر تأكيد التحويل البنكي.'));
    }

    header('Location: ' . url('admin/payments/show.php?id=' . (int)$paymentId));
    exit;
}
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
  <!-- Shared Admin Sidebar (Active: المدفوعات) -->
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

      <?php if (!$payment): ?>
        <!-- Not Found State -->
        <section class="admin-details-card" style="text-align: center; padding: 3rem 1.5rem;">
          <div class="admin-empty-state-icon" style="margin-bottom: 1rem;">
            <svg width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" style="color: var(--admin-text-muted);">
              <circle cx="12" cy="12" r="10"></circle>
              <line x1="12" y1="8" x2="12" y2="12"></line>
              <line x1="12" y1="16" x2="12.01" y2="16"></line>
            </svg>
          </div>
          <h3 style="font-size: 1.25rem; font-weight: 700; margin-bottom: 0.5rem; color: var(--admin-text-main);">
            <?= e(__('admin_payments_err_not_found')) ?>
          </h3>
          <div style="margin-top: 1.5rem;">
            <a href="<?= url('admin/payments/index.php') ?>" class="btn btn-gold btn-md">
              <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <line x1="<?= $dir === 'rtl' ? '5' : '19' ?>" y1="12" x2="<?= $dir === 'rtl' ? '19' : '5' ?>" y2="12"></line>
                <polyline points="<?= $dir === 'rtl' ? '12 5 19 12 12 19' : '12 19 5 12 12 5' ?>"></polyline>
              </svg>
              <span><?= e(__('admin_payments_back_to_list')) ?></span>
            </a>
          </div>
        </section>
      <?php else: ?>

        <!-- 1. Header Row -->
        <section class="admin-header-row" aria-label="<?= e(__('admin_payments_detail_title')) ?>">
          <div>
            <div style="display:flex; align-items:center; gap:0.75rem; margin-bottom:0.35rem; flex-wrap: wrap;">
              <a href="<?= url('admin/payments/index.php') ?>" class="btn btn-outline btn-sm" style="padding:0.35rem 0.65rem;">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                  <line x1="<?= $dir === 'rtl' ? '5' : '19' ?>" y1="12" x2="<?= $dir === 'rtl' ? '19' : '5' ?>" y2="12"></line>
                  <polyline points="<?= $dir === 'rtl' ? '12 5 19 12 12 19' : '12 19 5 12 12 5' ?>"></polyline>
                </svg>
                <span><?= e(__('admin_payments_back_to_list')) ?></span>
              </a>
              <span class="badge-request-num"><?= e($payment['request_number']) ?></span>
              <span class="status-pill status-pill-<?= e($payment['payment_status']) ?>">
                <?= e(payment_status_name($payment['payment_status'])) ?>
              </span>
            </div>
            <h2 class="admin-greeting-heading"><?= e(__('admin_payments_detail_title')) ?></h2>
            <p class="admin-greeting-sub"><?= e(__('admin_payments_detail_subtitle')) ?></p>
          </div>

          <div class="admin-header-actions">
            <a href="<?= url('admin/requests/show.php?id=' . (int)$payment['request_id']) ?>" class="btn btn-outline btn-md">
              <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
                <polyline points="14 2 14 8 20 8"></polyline>
              </svg>
              <span><?= e(__('admin_payments_view_request')) ?></span>
            </a>
          </div>
        </section>

        <!-- 2. Details Multi-Card Grid -->
        <div class="admin-details-grid" style="display:grid; grid-template-columns:repeat(auto-fit, minmax(360px, 1fr)); gap:1.25rem;">

          <!-- Card 1: Financial Overview -->
          <div class="admin-details-card">
            <div class="admin-details-card-header">
              <div class="admin-card-icon" aria-hidden="true">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                  <rect x="2" y="5" width="20" height="14" rx="2"></rect>
                  <line x1="2" y1="10" x2="22" y2="10"></line>
                </svg>
              </div>
              <h3 class="admin-details-card-title"><?= e(__('admin_payments_sec_overview')) ?></h3>
            </div>
            <div class="admin-details-card-body">
              <dl class="admin-info-dl">
                <div class="admin-info-row">
                  <dt class="admin-info-dt"><?= e(__('admin_payments_lbl_amount')) ?></dt>
                  <dd class="admin-info-dd">
                    <span class="admin-payment-amount" style="font-size: 1.25rem;"><?= number_format((float)$payment['amount'], 2) ?></span>
                    <span class="admin-payment-currency"><?= e($payment['currency']) ?></span>
                  </dd>
                </div>
                <div class="admin-info-row">
                  <dt class="admin-info-dt"><?= e(__('admin_payments_lbl_status')) ?></dt>
                  <dd class="admin-info-dd">
                    <span class="status-pill status-pill-<?= e($payment['payment_status']) ?>">
                      <?= e(payment_status_name($payment['payment_status'])) ?>
                    </span>
                  </dd>
                </div>
                <div class="admin-info-row">
                  <dt class="admin-info-dt"><?= e(__('admin_payments_lbl_method')) ?></dt>
                  <dd class="admin-info-dd"><?= e(payment_method_name($payment['payment_method'])) ?></dd>
                </div>
                <div class="admin-info-row">
                  <dt class="admin-info-dt"><?= e(__('admin_payments_lbl_reference')) ?></dt>
                  <dd class="admin-info-dd">
                    <?php if (!empty($payment['transaction_reference'])): ?>
                      <span class="admin-payment-ref"><?= e($payment['transaction_reference']) ?></span>
                    <?php else: ?>
                      <span style="color: var(--admin-text-muted);">—</span>
                    <?php endif; ?>
                  </dd>
                </div>
                <div class="admin-info-row">
                  <dt class="admin-info-dt"><?= e(__('admin_payments_lbl_created_at')) ?></dt>
                  <dd class="admin-info-dd"><?= e(format_datetime($payment['created_at'])) ?></dd>
                </div>
                <div class="admin-info-row">
                  <dt class="admin-info-dt"><?= e(__('admin_payments_lbl_paid_at')) ?></dt>
                  <dd class="admin-info-dd">
                    <?= !empty($payment['paid_at']) ? e(format_datetime($payment['paid_at'])) : '—' ?>
                  </dd>
                </div>
                <div class="admin-info-row">
                  <dt class="admin-info-dt"><?= e(__('admin_payments_lbl_released_at')) ?></dt>
                  <dd class="admin-info-dd">
                    <?= !empty($payment['released_at']) ? e(format_datetime($payment['released_at'])) : '—' ?>
                  </dd>
                </div>
              </dl>

              <!-- Escrow Notice -->
              <div style="margin-top: 1.25rem; padding: 0.85rem; border-radius: 8px; background: rgba(14, 77, 52, 0.05); border: 1px solid rgba(14, 77, 52, 0.15); font-size: 0.84rem; color: var(--admin-text-muted); line-height: 1.5;">
                <div style="font-weight: 600; margin-bottom: 0.25rem; color: var(--admin-brand-primary);">
                  🛡️ <?= e(__('admin_payments_simulation_notice')) ?>
                </div>
              </div>

              <!-- Admin Action: Confirm Pending Bank Transfer -->
              <?php if ($payment['payment_status'] === 'pending' && $payment['payment_method'] === 'bank_transfer'): ?>
                <div style="margin-top: 1.5rem; padding: 1.25rem; background: var(--admin-bg-muted, #F9FAFB); border: 1px dashed var(--admin-border-color, #D1D5DB); border-radius: 8px;">
                  <h4 style="font-size: 0.95rem; font-weight: 700; margin: 0 0 0.5rem 0; color: var(--admin-text-main);">
                    <?= e(__('admin_payments_confirm_bank_title', 'تأكيد استلام التحويل البنكي')) ?>
                  </h4>
                  <p style="font-size: 0.85rem; color: var(--admin-text-muted); margin: 0 0 1rem 0; line-height: 1.6;">
                    <?= e(__('admin_payments_confirm_bank_desc', 'يرجى مراجعة كشف الحساب البنكي ومطابقة المبلغ والرقم المرجعي قبل التأكيد واحتجاز المبلغ في الضمان.')) ?>
                  </p>
                  <form method="POST" action="<?= url('admin/payments/show.php?id=' . (int)$payment['id']) ?>">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="confirm_bank_transfer">
                    <button type="submit" class="btn btn-primary btn-md">
                      <?= e(__('admin_payments_btn_confirm_bank', 'تأكيد التحويل واحتجاز الرسوم في الضمان')) ?>
                    </button>
                  </form>
                </div>
              <?php endif; ?>
            </div>
          </div>

          <!-- Card 2: Linked Umrah Request -->
          <div class="admin-details-card">
            <div class="admin-details-card-header">
              <div class="admin-card-icon" aria-hidden="true">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                  <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
                  <polyline points="14 2 14 8 20 8"></polyline>
                </svg>
              </div>
              <h3 class="admin-details-card-title"><?= e(__('admin_payments_sec_request')) ?></h3>
            </div>
            <div class="admin-details-card-body">
              <dl class="admin-info-dl">
                <div class="admin-info-row">
                  <dt class="admin-info-dt"><?= e(__('admin_payments_th_request_num')) ?></dt>
                  <dd class="admin-info-dd">
                    <a href="<?= url('admin/requests/show.php?id=' . (int)$payment['request_id']) ?>" class="badge-request-num">
                      <?= e($payment['request_number']) ?>
                    </a>
                  </dd>
                </div>
                <div class="admin-info-row">
                  <dt class="admin-info-dt"><?= e(__('admin_th_status', 'الحالة')) ?></dt>
                  <dd class="admin-info-dd">
                    <span class="badge <?= e(request_status_badge_class($payment['request_status'])) ?>">
                      <?= e(request_status_name($payment['request_status'])) ?>
                    </span>
                  </dd>
                </div>
                <div class="admin-info-row">
                  <dt class="admin-info-dt"><?= !empty($payment['preferred_date']) ? e(__('req_preferred_date_label', 'التاريخ المفضل لتنفيذ العمرة')) : e(__('period_label', 'الفترة المفضلة')) ?></dt>
                  <dd class="admin-info-dd"><?= e(preferred_execution_display($payment['preferred_date'] ?? null, $payment['preferred_period'] ?? null)) ?></dd>
                </div>
                <div class="admin-info-row">
                  <dt class="admin-info-dt"><?= e(__('admin_th_created_at')) ?></dt>
                  <dd class="admin-info-dd"><?= e(format_datetime($payment['request_created_at'])) ?></dd>
                </div>
                <?php if (!empty($payment['proxy_reason'])): ?>
                  <div class="admin-info-row">
                    <dt class="admin-info-dt"><?= e(__('proxy_reason_label', 'مبرر الإنابة')) ?></dt>
                    <dd class="admin-info-dd" style="font-size: 0.88rem;"><?= e($payment['proxy_reason']) ?></dd>
                  </div>
                <?php endif; ?>
                <?php if (!empty($payment['special_supplications'])): ?>
                  <div class="admin-info-row">
                    <dt class="admin-info-dt"><?= e(__('supplications_label', 'الأدعية المخصصة')) ?></dt>
                    <dd class="admin-info-dd" style="font-size: 0.88rem;"><?= e($payment['special_supplications']) ?></dd>
                  </div>
                <?php endif; ?>
              </dl>
            </div>
          </div>

          <!-- Card 3: Requester Details -->
          <div class="admin-details-card">
            <div class="admin-details-card-header">
              <div class="admin-card-icon" aria-hidden="true">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                  <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path>
                  <circle cx="12" cy="7" r="4"></circle>
                </svg>
              </div>
              <h3 class="admin-details-card-title"><?= e(__('admin_payments_sec_requester')) ?></h3>
            </div>
            <div class="admin-details-card-body">
              <dl class="admin-info-dl">
                <div class="admin-info-row">
                  <dt class="admin-info-dt"><?= e(__('admin_users_th_user', 'الاسم الكامل')) ?></dt>
                  <dd class="admin-info-dd"><strong><?= e($payment['requester_name']) ?></strong></dd>
                </div>
                <div class="admin-info-row">
                  <dt class="admin-info-dt"><?= e(__('admin_users_th_email', 'البريد الإلكتروني')) ?></dt>
                  <dd class="admin-info-dd"><?= e($payment['requester_email']) ?></dd>
                </div>
                <div class="admin-info-row">
                  <dt class="admin-info-dt"><?= e(__('admin_users_th_phone', 'رقم الجوال')) ?></dt>
                  <dd class="admin-info-dd" dir="ltr" style="text-align: <?= $dir === 'rtl' ? 'right' : 'left' ?>;">
                    <?= e($payment['requester_phone']) ?>
                  </dd>
                </div>
                <div class="admin-info-row">
                  <dt class="admin-info-dt"><?= e(__('relationship_label', 'صلة القرابة')) ?></dt>
                  <dd class="admin-info-dd"><?= e(relationship_name($payment['relationship_to_beneficiary'])) ?></dd>
                </div>
              </dl>
            </div>
          </div>

          <!-- Card 4: Beneficiary Details -->
          <div class="admin-details-card">
            <div class="admin-details-card-header">
              <div class="admin-card-icon" aria-hidden="true">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                  <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path>
                  <circle cx="9" cy="7" r="4"></circle>
                  <path d="M23 21v-2a4 4 0 0 0-3-3.87"></path>
                  <path d="M16 3.13a4 4 0 0 1 0 7.75"></path>
                </svg>
              </div>
              <h3 class="admin-details-card-title"><?= e(__('admin_payments_sec_beneficiary')) ?></h3>
            </div>
            <div class="admin-details-card-body">
              <dl class="admin-info-dl">
                <div class="admin-info-row">
                  <dt class="admin-info-dt"><?= e(__('admin_th_beneficiary', 'اسم المستفيد')) ?></dt>
                  <dd class="admin-info-dd"><strong><?= e($payment['beneficiary_name']) ?></strong></dd>
                </div>
                <div class="admin-info-row">
                  <dt class="admin-info-dt"><?= e(__('beneficiary_condition_label', 'حالة المستفيد')) ?></dt>
                  <dd class="admin-info-dd">
                    <span class="badge badge-secondary">
                      <?= e(beneficiary_condition_name($payment['beneficiary_condition'])) ?>
                    </span>
                  </dd>
                </div>
                <div class="admin-info-row">
                  <dt class="admin-info-dt"><?= e(__('location_label', 'الموقع الجغرافي')) ?></dt>
                  <dd class="admin-info-dd">
                    <?= e(country_name_by_code($payment['beneficiary_country'])) ?>
                    <?= !empty($payment['beneficiary_city']) ? ' / ' . e($payment['beneficiary_city']) : '' ?>
                  </dd>
                </div>
              </dl>
            </div>
          </div>

          <!-- Card 5: Related Assignment & Performer -->
          <div class="admin-details-card">
            <div class="admin-details-card-header">
              <div class="admin-card-icon" aria-hidden="true">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                  <path d="M10 13a5 5 0 0 0 7.54.54l3-3a5 5 0 0 0-7.07-7.07l-1.72 1.71"></path>
                  <path d="M14 11a5 5 0 0 0-7.54-.54l-3 3a5 5 0 0 0 7.07 7.07l1.71-1.71"></path>
                </svg>
              </div>
              <h3 class="admin-details-card-title"><?= e(__('admin_payments_sec_assignment')) ?></h3>
            </div>
            <div class="admin-details-card-body">
              <?php if (!empty($payment['assignment'])): ?>
                <?php $assign = $payment['assignment']; ?>
                <dl class="admin-info-dl">
                  <div class="admin-info-row">
                    <dt class="admin-info-dt"><?= e(__('admin_assign_sec_performer', 'المؤدي المسند')) ?></dt>
                    <dd class="admin-info-dd"><strong><?= e($assign['performer_name']) ?></strong></dd>
                  </div>
                  <div class="admin-info-row">
                    <dt class="admin-info-dt"><?= e(__('admin_users_th_email', 'البريد الإلكتروني')) ?></dt>
                    <dd class="admin-info-dd"><?= e($assign['performer_email']) ?></dd>
                  </div>
                  <div class="admin-info-row">
                    <dt class="admin-info-dt"><?= e(__('admin_th_status', 'الحالة')) ?></dt>
                    <dd class="admin-info-dd">
                      <span class="badge <?= e(assignment_status_badge_class($assign['assignment_status'])) ?>">
                        <?= e(assignment_status_name($assign['assignment_status'])) ?>
                      </span>
                    </dd>
                  </div>
                  <div class="admin-info-row">
                    <dt class="admin-info-dt"><?= e(__('admin_assign_th_assigned_at', 'تاريخ الإسناد')) ?></dt>
                    <dd class="admin-info-dd"><?= e(format_datetime($assign['assigned_at'])) ?></dd>
                  </div>
                  <div class="admin-info-row">
                    <dt class="admin-info-dt"><?= e(__('admin_assign_th_completed_at', 'تاريخ الإنجاز')) ?></dt>
                    <dd class="admin-info-dd">
                      <?= !empty($assign['completed_at']) ? e(format_datetime($assign['completed_at'])) : '—' ?>
                    </dd>
                  </div>
                </dl>
                <div style="margin-top: 1rem;">
                  <a href="<?= url('admin/assignments/show.php?id=' . (int)$assign['assignment_id']) ?>" class="btn btn-secondary btn-sm">
                    <?= e(__('admin_assign_view_performer', 'عرض تفاصيل الإسناد')) ?>
                  </a>
                </div>
              <?php else: ?>
                <div style="padding: 1.5rem; text-align: center; color: var(--admin-text-muted); font-size: 0.9rem;">
                  <p><?= e(__('admin_payments_lbl_no_assignment')) ?></p>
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
