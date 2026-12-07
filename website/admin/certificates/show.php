<?php
/**
 * INABA (إنابة) — Admin Completion Certificate Details
 * Phase A7: Certified Completion Details, Verification Context & Linked Request Inspection
 */

require_once __DIR__ . '/../../bootstrap.php';

// Enforce Admin or Supervisor access to Completion Certificate Inspection
RequireRole::handle(['admin', 'supervisor']);

$certId = (int)($_GET['id'] ?? 0);
$certService = new AdminCertificateService();
$cert = $certService->getCertificateDetails($certId);

$pageTitle = $cert ? ($cert['certificate_number'] . ' — ' . __('admin_cert_details_title')) : __('admin_cert_not_found');
$topbarTitle = __('admin_cert_details_title');
$locale = current_locale();
$dir = current_direction();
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
  <!-- Sidebar Include -->
  <?php require __DIR__ . '/../includes/sidebar.php'; ?>

  <!-- Main Viewport -->
  <div class="admin-main-viewport">
    <!-- Topbar Include -->
    <?php require __DIR__ . '/../includes/topbar.php'; ?>

    <main class="admin-content-canvas" id="mainContent">

      <?php if (!$cert): ?>
        <!-- Certificate Not Found State -->
        <div class="admin-table-card">
          <div class="admin-empty-state">
            <div class="admin-empty-icon" aria-hidden="true">
              <svg width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round">
                <circle cx="12" cy="12" r="10"></circle>
                <line x1="12" y1="8" x2="12" y2="12"></line>
                <line x1="12" y1="16" x2="12.01" y2="16"></line>
              </svg>
            </div>
            <h3 class="admin-empty-title"><?= e(__('admin_cert_not_found')) ?></h3>
            <p class="admin-empty-desc"><?= e(__('admin_cert_not_found_desc')) ?></p>
            <a href="<?= url('admin/certificates/index.php') ?>" class="btn btn-gold" style="margin-top:1.25rem;">
              <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <line x1="19" y1="12" x2="5" y2="12"></line>
                <polyline points="<?= $dir === 'rtl' ? '12 19 19 12 12 5' : '12 5 5 12 12 19' ?>"></polyline>
              </svg>
              <?= e(__('admin_cert_back_to_list')) ?>
            </a>
          </div>
        </div>

      <?php else: ?>
        <?php
          $reqStatusBadge = request_status_badge_class($cert['request_status']);
          $reqStatusLabel = request_status_name($cert['request_status']);
        ?>

        <!-- Header Action Bar -->
        <div style="display:flex; align-items:center; justify-content:space-between; flex-wrap:wrap; gap:1rem; margin-bottom:1.5rem;">
          <div style="display:flex; align-items:center; gap:0.75rem;">
            <a href="<?= url('admin/certificates/index.php') ?>" class="btn btn-outline" title="<?= e(__('admin_cert_back_to_list')) ?>">
              <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <line x1="19" y1="12" x2="5" y2="12"></line>
                <polyline points="<?= $dir === 'rtl' ? '12 19 19 12 12 5' : '12 5 5 12 12 19' ?>"></polyline>
              </svg>
              <?= e(__('admin_cert_back_to_list')) ?>
            </a>
            <span class="badge-cert-num" dir="ltr" style="font-size:0.95rem; padding:0.35rem 0.85rem;">
              <?= e($cert['certificate_number']) ?>
            </span>
          </div>

          <div style="display:flex; align-items:center; gap:0.65rem;">
            <a href="<?= url('admin/requests/show.php?id=' . (int)$cert['request_id']) ?>" class="btn btn-outline">
              <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
                <polyline points="14 2 14 8 20 8"></polyline>
              </svg>
              <?= e(__('admin_cert_back_to_request')) ?>
            </a>
            <a href="<?= url('verify-certificate.php') ?>" target="_blank" class="btn btn-gold">
              <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <circle cx="12" cy="12" r="10"></circle>
                <line x1="2" y1="12" x2="22" y2="12"></line>
                <path d="M12 2a15.3 15.3 0 0 1 4 10 15.3 15.3 0 0 1-4 10 15.3 15.3 0 0 1-4-10 15.3 15.3 0 0 1 4-10z"></path>
              </svg>
              <?= e(__('admin_cert_test_public_verify')) ?>
            </a>
          </div>
        </div>

        <!-- Read-Only Certified Record Banner -->
        <div class="alert alert-info" style="margin-bottom:1.5rem; display:flex; align-items:flex-start; gap:0.75rem; border-radius:10px;">
          <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="flex-shrink:0; margin-top:0.15rem;" aria-hidden="true">
            <rect x="3" y="11" width="18" height="11" rx="2" ry="2"></rect>
            <path d="M7 11V7a5 5 0 0 1 10 0v4"></path>
          </svg>
          <div style="font-size:0.86rem; line-height:1.5;">
            <?= e(__('admin_cert_readonly_notice')) ?>
          </div>
        </div>

        <?php if ($cert['request_status'] !== 'completed'): ?>
          <!-- Legacy / Inconsistent Data Diagnostic Warning -->
          <div class="alert alert-warning" style="margin-bottom:1.5rem; display:flex; align-items:flex-start; gap:0.75rem; border-radius:10px; border:1px solid #facc15; background:#fefce8; color:#854d0e;">
            <span style="font-size:1.3rem;">⚠️</span>
            <div style="font-size:0.86rem; line-height:1.6;">
              <strong>تنبيه اتساق البيانات الإداري (طلب غير مكتمل):</strong><br>
              هذا السجل مرتبط بطلب إنابة لم يكتمل بعد (الحالة الحالية للطلب: <strong><?= e($reqStatusLabel) ?></strong>). وفقاً لسياسة النظام المعتمدة، لا تعتبر هذه الشهادة صادرة رسمياً ولا تظهر للمستفيد في بوابته، كما تم حجبها عن التحقق العام.
              <div style="margin-top:0.35rem; font-family:monospace; font-size:0.75rem; color:#a16207; direction:ltr; text-align:left;">
                WARNING: Inconsistent legacy/demo certificate record linked to non-completed request.
              </div>
            </div>
          </div>
        <?php endif; ?>

        <!-- Details Grid Layout -->
        <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(340px, 1fr)); gap:1.5rem; margin-bottom:1.5rem;">

          <!-- Section 1: Certificate Overview -->
          <div class="admin-table-card">
            <div class="admin-table-header">
              <h2 class="admin-table-title" style="display:flex; align-items:center; gap:0.5rem;">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="color:var(--admin-gold-primary);" aria-hidden="true">
                  <circle cx="12" cy="8" r="7"></circle>
                  <polyline points="8.21 13.89 7 23 12 20 17 23 15.79 13.88"></polyline>
                </svg>
                <?= e(__('admin_cert_sec_overview')) ?>
              </h2>
            </div>

            <div style="display:flex; flex-direction:column; gap:0.85rem; font-size:0.9rem;">
              <div>
                <span class="admin-text-muted" style="display:block; font-size:0.8rem; margin-bottom:0.25rem;"><?= e(__('admin_cert_th_number')) ?></span>
                <span class="badge-cert-num" dir="ltr" style="font-size:0.88rem;">
                  <?= e($cert['certificate_number']) ?>
                </span>
              </div>

              <div>
                <span class="admin-text-muted" style="display:block; font-size:0.8rem; margin-bottom:0.25rem;"><?= e(__('admin_cert_th_issued_at')) ?></span>
                <span class="admin-date-text" dir="ltr" style="font-size:0.92rem; font-weight:600; color:var(--admin-text-main);">
                  <?= e(format_datetime($cert['issued_at'], 'Y-m-d H:i:s')) ?>
                </span>
              </div>

              <div>
                <span class="admin-text-muted" style="display:block; font-size:0.8rem; margin-bottom:0.25rem;"><?= e(__('admin_cert_created_at')) ?></span>
                <span class="admin-date-text" dir="ltr" style="font-size:0.88rem;">
                  <?= e(format_datetime($cert['created_at'])) ?>
                </span>
              </div>

              <div>
                <span class="admin-text-muted" style="display:block; font-size:0.8rem; margin-bottom:0.25rem;"><?= e(__('admin_cert_pdf_document', 'وثيقة الشهادة الإلكترونية')) ?></span>
                <?php if (!empty($cert['certificate_pdf_path'])): ?>
                  <span class="badge badge-success" style="display:inline-flex; align-items:center; gap:0.4rem; font-size:0.84rem; padding:0.35rem 0.65rem;">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                      <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
                      <polyline points="14 2 14 8 20 8"></polyline>
                      <line x1="16" y1="13" x2="8" y2="13"></line>
                      <line x1="16" y1="17" x2="8" y2="17"></line>
                      <polyline points="10 9 9 9 8 9"></polyline>
                    </svg>
                    <?= e(__('admin_cert_pdf_ready', 'المستند الإلكتروني مؤرشف ومعتمد')) ?>
                  </span>
                <?php else: ?>
                  <span class="admin-text-subtle"><?= e(__('admin_cert_pdf_not_generated', 'لم يتم إنشاء المستند بعد')) ?></span>
                <?php endif; ?>
              </div>
            </div>
          </div>

          <!-- Section 2: Linked Umrah Request -->
          <div class="admin-table-card">
            <div class="admin-table-header">
              <h2 class="admin-table-title" style="display:flex; align-items:center; gap:0.5rem;">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="color:var(--admin-emerald-primary);" aria-hidden="true">
                  <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
                  <polyline points="14 2 14 8 20 8"></polyline>
                </svg>
                <?= e(__('admin_cert_sec_request')) ?>
              </h2>
              <a href="<?= url('admin/requests/show.php?id=' . (int)$cert['request_id']) ?>" class="badge-request-num" dir="ltr">
                <?= e($cert['request_number']) ?>
              </a>
            </div>

            <div style="display:flex; flex-direction:column; gap:0.85rem; font-size:0.9rem;">
              <div>
                <span class="admin-text-muted" style="display:block; font-size:0.8rem; margin-bottom:0.25rem;"><?= e(__('admin_req_th_status')) ?></span>
                <span class="badge <?= e($reqStatusBadge) ?>">
                  <span class="admin-status-dot" aria-hidden="true"></span>
                  <?= e($reqStatusLabel) ?>
                </span>
              </div>

              <div>
                <span class="admin-text-muted" style="display:block; font-size:0.8rem; margin-bottom:0.25rem;"><?= !empty($cert['preferred_date']) ? e(__('req_preferred_date_label', 'التاريخ المفضل لتنفيذ العمرة')) : e(__('admin_req_preferred_period', 'الفترة المفضلة')) ?></span>
                <span style="font-weight:600; color:var(--admin-text-main);">
                  <?= e(preferred_execution_display($cert['preferred_date'] ?? null, $cert['preferred_period'] ?? null)) ?>
                </span>
              </div>

              <div>
                <span class="admin-text-muted" style="display:block; font-size:0.8rem; margin-bottom:0.25rem;"><?= e(__('admin_req_relation', 'صلة القرابة بالمستفيد')) ?></span>
                <span style="font-weight:600; color:var(--admin-text-main);">
                  <?= e(relationship_name($cert['relationship_to_beneficiary'])) ?>
                </span>
              </div>

              <?php if (!empty($cert['proxy_reason'])): ?>
                <div>
                  <span class="admin-text-muted" style="display:block; font-size:0.8rem; margin-bottom:0.25rem;"><?= e(__('admin_req_proxy_reason', 'سبب الإنابة / العذر الشرعي')) ?></span>
                  <p style="margin:0; font-size:0.85rem; color:var(--admin-text-main); line-height:1.45; background:var(--admin-surface-subtle); padding:0.5rem 0.75rem; border-radius:6px;">
                    <?= nl2br(e($cert['proxy_reason'])) ?>
                  </p>
                </div>
              <?php endif; ?>
            </div>
          </div>

          <!-- Section 3: Beneficiary Details -->
          <div class="admin-table-card">
            <div class="admin-table-header">
              <h2 class="admin-table-title" style="display:flex; align-items:center; gap:0.5rem;">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                  <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path>
                  <circle cx="12" cy="7" r="4"></circle>
                </svg>
                <?= e(__('admin_cert_sec_beneficiary')) ?>
              </h2>
            </div>

            <div style="display:flex; flex-direction:column; gap:0.85rem; font-size:0.9rem;">
              <div>
                <span class="admin-text-muted" style="display:block; font-size:0.8rem; margin-bottom:0.25rem;"><?= e(__('admin_cert_th_beneficiary')) ?></span>
                <strong style="font-size:1.05rem; color:var(--admin-text-main); display:block;">
                  <?= e($cert['beneficiary_name']) ?>
                </strong>
                <?php if (!empty($cert['beneficiary_condition'])): ?>
                  <span class="admin-text-muted" style="font-size:0.82rem;">
                    (<?= e(beneficiary_condition_name($cert['beneficiary_condition'])) ?>)
                  </span>
                <?php endif; ?>
              </div>

              <div>
                <span class="admin-text-muted" style="display:block; font-size:0.8rem; margin-bottom:0.25rem;"><?= e(__('beneficiary_country', 'دولة المستفيد')) ?></span>
                <span style="font-weight:600; color:var(--admin-text-main);">
                  <?= e($cert['beneficiary_country']) ?><?= !empty($cert['beneficiary_city']) ? ' — ' . e($cert['beneficiary_city']) : '' ?>
                </span>
              </div>

              <?php if (!empty($cert['special_supplications'])): ?>
                <div>
                  <span class="admin-text-muted" style="display:block; font-size:0.8rem; margin-bottom:0.25rem;"><?= e(__('admin_req_supplications', 'الأدعية والوصايا الخاصة')) ?></span>
                  <p style="margin:0; font-size:0.85rem; color:var(--admin-text-main); line-height:1.45; background:var(--admin-surface-subtle); padding:0.5rem 0.75rem; border-radius:6px;">
                    <?= nl2br(e($cert['special_supplications'])) ?>
                  </p>
                </div>
              <?php endif; ?>
            </div>
          </div>

          <!-- Section 4: Requester Details -->
          <div class="admin-table-card">
            <div class="admin-table-header">
              <h2 class="admin-table-title" style="display:flex; align-items:center; gap:0.5rem;">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                  <path d="M16 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path>
                  <circle cx="8.5" cy="7" r="4"></circle>
                </svg>
                <?= e(__('admin_cert_sec_requester')) ?>
              </h2>
            </div>

            <div style="display:flex; flex-direction:column; gap:0.85rem; font-size:0.9rem;">
              <div>
                <span class="admin-text-muted" style="display:block; font-size:0.8rem; margin-bottom:0.25rem;"><?= e(__('admin_cert_th_requester')) ?></span>
                <strong style="font-size:1rem; color:var(--admin-text-main); display:block;">
                  <?= e($cert['requester_name']) ?>
                </strong>
              </div>

              <div>
                <span class="admin-text-muted" style="display:block; font-size:0.8rem; margin-bottom:0.25rem;"><?= e(__('requester_email')) ?></span>
                <span dir="ltr" style="font-weight:600; color:var(--admin-text-main); display:block;">
                  <?= e($cert['requester_email']) ?>
                </span>
              </div>

              <?php if (!empty($cert['requester_phone'])): ?>
                <div>
                  <span class="admin-text-muted" style="display:block; font-size:0.8rem; margin-bottom:0.25rem;"><?= e(__('requester_phone')) ?></span>
                  <span dir="ltr" style="font-weight:600; color:var(--admin-text-main); display:block;">
                    <?= e($cert['requester_phone']) ?>
                  </span>
                </div>
              <?php endif; ?>
            </div>
          </div>

          <!-- Section 5: Issuance & Authority Context -->
          <div class="admin-table-card">
            <div class="admin-table-header">
              <h2 class="admin-table-title" style="display:flex; align-items:center; gap:0.5rem;">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                  <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"></path>
                </svg>
                <?= e(__('admin_cert_sec_issuance')) ?>
              </h2>
            </div>

            <div style="display:flex; flex-direction:column; gap:0.85rem; font-size:0.9rem;">
              <div>
                <span class="admin-text-muted" style="display:block; font-size:0.8rem; margin-bottom:0.25rem;"><?= e(__('admin_cert_th_issuer')) ?></span>
                <strong style="font-size:1rem; color:var(--admin-text-main); display:block;">
                  <?= e($cert['issuer_name']) ?>
                </strong>
                <span dir="ltr" class="admin-text-muted" style="font-size:0.82rem;">
                  <?= e($cert['issuer_email']) ?>
                </span>
              </div>

              <div>
                <span class="admin-text-muted" style="display:block; font-size:0.8rem; margin-bottom:0.25rem;"><?= e(__('admin_cert_th_issued_at')) ?></span>
                <span class="admin-date-text" dir="ltr" style="font-size:0.9rem; font-weight:600;">
                  <?= e(format_datetime($cert['issued_at'])) ?>
                </span>
              </div>
            </div>
          </div>

          <!-- Section 6: Field Completion Context -->
          <div class="admin-table-card">
            <div class="admin-table-header">
              <h2 class="admin-table-title" style="display:flex; align-items:center; gap:0.5rem;">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                  <polyline points="9 11 12 14 22 4"></polyline>
                  <path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"></path>
                </svg>
                <?= e(__('admin_cert_sec_completion')) ?>
              </h2>
            </div>

            <div style="display:flex; flex-direction:column; gap:0.85rem; font-size:0.9rem;">
              <div>
                <span class="admin-text-muted" style="display:block; font-size:0.8rem; margin-bottom:0.25rem;"><?= e(__('admin_cert_performer_label')) ?></span>
                <?php if (!empty($cert['performer_name'])): ?>
                  <strong style="font-size:1rem; color:var(--admin-text-main); display:block;">
                    <?= e($cert['performer_name']) ?>
                  </strong>
                <?php else: ?>
                  <span class="admin-text-subtle"><?= e(__('admin_cert_unassigned_performer')) ?></span>
                <?php endif; ?>
              </div>

              <?php if (!empty($cert['assignment_completed_at'])): ?>
                <div>
                  <span class="admin-text-muted" style="display:block; font-size:0.8rem; margin-bottom:0.25rem;"><?= e(__('admin_assign_th_completed_at')) ?></span>
                  <span class="admin-date-text" dir="ltr">
                    <?= e(format_datetime($cert['assignment_completed_at'])) ?>
                  </span>
                </div>
              <?php endif; ?>
            </div>
          </div>

        </div>

        <!-- Section 7: Verification Information Full Width -->
        <div class="admin-table-card" style="margin-bottom:1.5rem;">
          <div class="admin-table-header">
            <h2 class="admin-table-title" style="display:flex; align-items:center; gap:0.5rem;">
              <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <rect x="3" y="3" width="7" height="7"></rect>
                <rect x="14" y="3" width="7" height="7"></rect>
                <rect x="14" y="14" width="7" height="7"></rect>
                <rect x="3" y="14" width="7" height="7"></rect>
              </svg>
              <?= e(__('admin_cert_sec_verification')) ?>
            </h2>
          </div>

          <div style="display:flex; flex-direction:column; gap:1rem;">
            <div>
              <span class="admin-text-muted" style="display:block; font-size:0.82rem; margin-bottom:0.4rem;">
                <?= e(__('admin_cert_verification_hash')) ?>
              </span>
              <div class="admin-cert-code-box">
                <span id="verificationHashText" dir="ltr"><?= e($cert['verification_hash_qr']) ?></span>
                <button type="button" class="admin-copy-btn" id="copyHashBtn" onclick="copyVerificationCode()">
                  <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <rect x="9" y="9" width="13" height="13" rx="2" ry="2"></rect>
                    <path d="M5 15H4a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h9a2 2 0 0 1 2 2v1"></path>
                  </svg>
                  <span id="copyBtnLabel"><?= e(__('admin_cert_copy_hash')) ?></span>
                </button>
              </div>
              <span class="admin-text-muted" style="display:block; font-size:0.8rem; margin-top:0.4rem;">
                <?= e(__('admin_cert_verification_hash_hint')) ?>
              </span>
            </div>

            <!-- Public Verification Portal Integration Notice -->
            <div style="background:var(--admin-surface-subtle); border:1px solid var(--admin-border-subtle); padding:1rem; border-radius:8px; display:flex; align-items:center; justify-content:space-between; flex-wrap:wrap; gap:1rem;">
              <div>
                <strong style="color:var(--admin-text-main); font-size:0.92rem; display:block;">
                  <?= e(__('admin_cert_public_portal_notice')) ?>
                </strong>
                <p style="margin:0.25rem 0 0 0; font-size:0.84rem; color:var(--admin-text-muted); line-height:1.45;">
                  <?= e(__('admin_cert_public_portal_desc')) ?>
                </p>
              </div>
              <a href="<?= url('verify-certificate.php') ?>" target="_blank" class="btn btn-gold">
                <?= e(__('admin_cert_test_public_verify')) ?>
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                  <path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6"></path>
                  <polyline points="15 3 21 3 21 9"></polyline>
                  <line x1="10" y1="14" x2="21" y2="3"></line>
                </svg>
              </a>
            </div>
          </div>
        </div>

      <?php endif; ?>

    </main>
  </div>
</div>

<script>
function copyVerificationCode() {
  const hashText = document.getElementById('verificationHashText');
  const copyLabel = document.getElementById('copyBtnLabel');
  if (!hashText) return;

  const textToCopy = hashText.textContent.trim();
  navigator.clipboard.writeText(textToCopy).then(() => {
    if (copyLabel) {
      const original = copyLabel.textContent;
      copyLabel.textContent = "<?= e(__('admin_cert_copied')) ?>";
      setTimeout(() => {
        copyLabel.textContent = original;
      }, 2000);
    }
  }).catch(() => {
    // Fallback for older browsers
    const textarea = document.createElement('textarea');
    textarea.value = textToCopy;
    document.body.appendChild(textarea);
    textarea.select();
    document.execCommand('copy');
    document.body.removeChild(textarea);
    if (copyLabel) {
      copyLabel.textContent = "<?= e(__('admin_cert_copied')) ?>";
      setTimeout(() => {
        copyLabel.textContent = "<?= e(__('admin_cert_copy_hash')) ?>";
      }, 2000);
    }
  });
}
</script>
<script src="<?= asset_url('js/admin.js') ?>"></script>
</body>
</html>
