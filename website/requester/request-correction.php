<?php
/**
 * INABA (إنابة) — Request Correction & Resubmission Page
 * Phase R5 — Secure Request Correction + Document Re-Upload + Lifecycle Transition.
 * Strictly scoped to authenticated requester records (Auth::id()).
 * Accessible ONLY when request current_status === 'needs_update'.
 *
 * Implements:
 * - Reviewer guidance display (conservative safe note policy).
 * - Beneficiary identity protection (name and condition are immutable here).
 * - Allowlisted editing of request fields (relationship, period, reason, supplications).
 * - Safe metadata display for existing historical documents.
 * - Secure replacement/additional document uploads via RequestDocumentService.
 * - Meaningful change enforcement (at least 1 change required).
 * - Optimistic concurrency protection and atomic lifecycle transition: needs_update -> under_review.
 */

require_once __DIR__ . '/../bootstrap.php';

// 1. Enforce Requester Authorization
RequireRole::handle('requester');

$requesterId = Auth::id();
$requestId = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($requestId <= 0 && isset($_POST['request_id'])) {
    $requestId = (int)$_POST['request_id'];
}

if ($requestId <= 0) {
    Session::flash('error', __('req_not_found'));
    header('Location: ' . url('requester/requests.php'));
    exit;
}

$requesterService = new RequesterService();
$details = $requesterService->getRequestDetails($requestId, $requesterId);

// 2. Strict Ownership & Status Verification
if (!$details) {
    Session::flash('error', __('req_not_found'));
    header('Location: ' . url('requester/requests.php'));
    exit;
}

$req = $details['request'];
$history = $details['history'];
$documents = $details['documents'];

// Invariant: Only requests currently in 'needs_update' may enter this page
if ($req['current_status'] !== 'needs_update') {
    Session::flash('error', __('req_err_not_needs_update'));
    header('Location: ' . url('requester/request-details.php?id=' . $requestId));
    exit;
}

// Extract latest reviewer guidance note for needs_update using safe note policy
$latestNeedsUpdateNote = null;
if (!empty($history)) {
    foreach ($history as $h) {
        if ($h['new_status'] === 'needs_update' && !empty($h['change_reason_or_notes'])) {
            $latestNeedsUpdateNote = $h['change_reason_or_notes'];
        }
    }
}

$errors = [];
$formValues = [
    'relationship_to_beneficiary' => $req['relationship_to_beneficiary'],
    'preferred_period'            => $req['preferred_period'],
    'proxy_reason'                => $req['proxy_reason'],
    'special_supplications'       => $req['special_supplications'] ?? '',
];

// 3. Handle Form Submission (POST)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        Session::flash('error', __('auth_csrf_failed', 'فشل التحقق من أمان الجلسة، يرجى المحاولة مرة أخرى.'));
        header('Location: ' . url('requester/request-correction.php?id=' . $requestId));
        exit;
    }

    $formValues['relationship_to_beneficiary'] = trim((string)($_POST['relationship_to_beneficiary'] ?? ''));
    $formValues['preferred_period']            = trim((string)($_POST['preferred_period'] ?? 'asap'));
    $formValues['proxy_reason']                = trim((string)($_POST['proxy_reason'] ?? ''));
    $formValues['special_supplications']       = trim((string)($_POST['special_supplications'] ?? ''));

    $result = $requesterService->resubmitNeedsUpdateRequest(
        $requestId,
        $requesterId,
        $formValues,
        $_FILES
    );

    if ($result['success']) {
        Session::flash('success', __('req_correction_success'));
        header('Location: ' . url('requester/request-details.php?id=' . $requestId));
        exit;
    }

    if (!empty($result['status_changed'])) {
        Session::flash('error', __('req_err_status_changed'));
        header('Location: ' . url('requester/request-details.php?id=' . $requestId));
        exit;
    }

    $errors = $result['errors'] ?? [];
    if (!empty($result['error']) && empty($errors['general'])) {
        $errors['general'] = [$result['error']];
    }
}

$pageTitle = str_replace(':number', $req['request_number'], __('req_correction_title'));
$dir = current_direction();
$lang = current_locale();

$beneficiaryCondition = $req['beneficiary_condition'] ?? 'deceased';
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
      <!-- Breadcrumb Navigation & Contextual Help Link -->
      <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:0.75rem; margin-bottom:1rem;">
        <nav class="req-breadcrumb" aria-label="مسار التنقل">
          <a href="<?= url('requester/request-details.php?id=' . (int)$req['id']) ?>" style="color:var(--primary, #0E4D34); text-decoration:none; font-weight:600; font-size:0.9rem; display:inline-flex; align-items:center; gap:0.4rem;">
            <span style="display:inline-block; <?= $dir === 'ltr' ? 'transform:scaleX(-1);' : '' ?>">←</span>
            <span><?= e(__('req_det_title')) ?> (<?= e($req['request_number']) ?>)</span>
          </a>
        </nav>
        <a href="<?= url('requester/help.php#faq-11') ?>" style="display:inline-flex; align-items:center; gap:0.35rem; font-size:0.85rem; color:var(--primary, #0E4D34); text-decoration:none; font-weight:600;">
          <span aria-hidden="true">💡</span>
          <span><?= e(__('req_help_need_help_prompt')) ?></span>
        </a>
      </div>

      <!-- Page Header -->
      <header class="req-page-header" style="background:var(--bg-surface, #FFFFFF); border:1px solid var(--border-color, #E2EAE6); border-radius:12px; padding:1.5rem; margin-bottom:1.5rem; display:flex; justify-content:space-between; align-items:flex-start; flex-wrap:wrap; gap:1.25rem;">
        <div>
          <div style="display:flex; align-items:center; gap:0.75rem; flex-wrap:wrap; margin-bottom:0.45rem;">
            <h1 style="font-size:1.45rem; font-weight:800; color:var(--text-main, #14201B); margin:0;">
              <?= e($pageTitle) ?>
            </h1>
            <span class="req-status-chip req-status-chip--needs_update">
              <span><?= e(request_status_name('needs_update')) ?></span>
            </span>
          </div>
          <p style="margin:0 0 0.5rem 0; font-size:0.95rem; color:var(--text-secondary, #3D4E47);">
            <?= e(__('req_col_beneficiary')) ?>: <strong style="color:var(--primary, #0E4D34);"><?= e($req['beneficiary_name']) ?></strong> 
            (<?= e(beneficiary_condition_name($req['beneficiary_condition'])) ?>)
          </p>
          <div style="font-size:0.88rem; color:var(--text-muted, #6B7D76);">
            <?= e(__('req_correction_subtitle')) ?>
          </div>
        </div>
      </header>

      <!-- Reviewer Guidance Banner -->
      <section class="req-attention-banner req-attention-banner--needs_update" role="region" aria-label="<?= e(__('req_reviewer_guidance_title')) ?>">
        <div class="req-attention-banner-icon" aria-hidden="true">
          <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"></path><line x1="12" y1="9" x2="12" y2="13"></line><line x1="12" y1="17" x2="12.01" y2="17"></line></svg>
        </div>
        <div class="req-attention-banner-content">
          <h2 class="req-attention-banner-title"><?= e(__('req_reviewer_guidance_title')) ?></h2>
          <p class="req-attention-banner-desc"><?= e(__('req_reviewer_guidance_desc')) ?></p>
          <?php if (!empty($latestNeedsUpdateNote)): ?>
            <div class="req-attention-banner-note">
              <strong><?= e(__('req_safe_note_label')) ?></strong>
              <p style="margin:0.25rem 0 0 0; white-space:pre-wrap;"><?= e($latestNeedsUpdateNote) ?></p>
            </div>
          <?php endif; ?>
        </div>
      </section>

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

      <!-- Correction Form -->
      <form method="POST" action="<?= url('requester/request-correction.php?id=' . (int)$req['id']) ?>" enctype="multipart/form-data" id="correctionForm" novalidate>
        <?= csrf_field() ?>
        <input type="hidden" name="request_id" value="<?= (int)$req['id'] ?>">

        <!-- Section 1: Beneficiary Immutable Identity Summary -->
        <div class="req-card" style="background:var(--bg-surface, #FFFFFF); border:1px solid var(--border-color, #E2EAE6); border-radius:12px; padding:1.5rem; margin-bottom:1.5rem;">
          <h2 style="font-size:1.15rem; font-weight:700; color:var(--text-main, #14201B); margin:0 0 1rem 0; display:flex; align-items:center; gap:0.5rem;">
            <span>👤</span>
            <span><?= e(__('req_tab_beneficiary')) ?></span>
          </h2>

          <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(220px, 1fr)); gap:1rem; margin-bottom:1rem;">
            <div style="background:var(--bg-muted, #F8FAF9); padding:1rem 1.15rem; border-radius:8px; border:1px solid var(--border-color, #EDF2EF);">
              <span style="font-size:0.8rem; color:var(--text-muted, #6B7D76); display:block;"><?= e(__('req_beneficiary_name_label')) ?></span>
              <strong style="color:var(--text-main, #14201B); font-size:1rem;"><?= e($req['beneficiary_name']) ?></strong>
            </div>

            <div style="background:var(--bg-muted, #F8FAF9); padding:1rem 1.15rem; border-radius:8px; border:1px solid var(--border-color, #EDF2EF);">
              <span style="font-size:0.8rem; color:var(--text-muted, #6B7D76); display:block;"><?= e(__('req_beneficiary_condition_label', 'حالة المستفيد الشرعية')) ?></span>
              <strong style="color:var(--text-main, #14201B); font-size:1rem;"><?= e(beneficiary_condition_name($req['beneficiary_condition'])) ?></strong>
            </div>

            <div style="background:var(--bg-muted, #F8FAF9); padding:1rem 1.15rem; border-radius:8px; border:1px solid var(--border-color, #EDF2EF);">
              <span style="font-size:0.8rem; color:var(--text-muted, #6B7D76); display:block;"><?= e(__('req_beneficiary_country_label', 'دولة المستفيد')) ?></span>
              <strong style="color:var(--text-main, #14201B); font-size:1rem;"><?= e($req['beneficiary_country']) ?></strong>
            </div>
          </div>

          <div style="background:var(--bg-muted, #F8FAF9); border:1px solid var(--border-color, #E2EAE6); border-radius:8px; padding:0.85rem 1rem; font-size:0.85rem; color:var(--text-muted, #6B7D76);">
            ℹ️ <?= e(__('req_immutable_beneficiary_notice', 'بيانات هوية المستفيد الأساسية محفوظة لحماية سلامة السجل التاريخي للطلب ولا يمكن تعديلها من هذا النموذج.')) ?>
          </div>
        </div>

        <!-- Section 2: Editable Request Details -->
        <div class="req-card" style="background:var(--bg-surface, #FFFFFF); border:1px solid var(--border-color, #E2EAE6); border-radius:12px; padding:1.5rem; margin-bottom:1.5rem;">
          <h2 style="font-size:1.15rem; font-weight:700; color:var(--text-main, #14201B); margin:0 0 1.25rem 0; display:flex; align-items:center; gap:0.5rem;">
            <span>📝</span>
            <span><?= e(__('req_tab_overview', 'نظرة عامة')) ?></span>
          </h2>

          <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(260px, 1fr)); gap:1.25rem; margin-bottom:1.25rem;">
            <!-- Relationship to Beneficiary -->
            <div class="form-group">
              <label for="relationship_to_beneficiary" class="form-label" style="font-weight:600; display:block; margin-bottom:0.35rem;">
                <?= e(__('req_relationship_label', 'صلة القرابة بالمستفيد')) ?> <span style="color:#DC2626;">*</span>
              </label>
              <select name="relationship_to_beneficiary" id="relationship_to_beneficiary" class="form-control" style="width:100%;" required aria-describedby="err_relationship">
                <option value="son_daughter" <?= $formValues['relationship_to_beneficiary'] === 'son_daughter' ? 'selected' : '' ?>><?= e(relationship_name('son_daughter')) ?></option>
                <option value="parent" <?= $formValues['relationship_to_beneficiary'] === 'parent' ? 'selected' : '' ?>><?= e(relationship_name('parent')) ?></option>
                <option value="brother_sister" <?= $formValues['relationship_to_beneficiary'] === 'brother_sister' ? 'selected' : '' ?>><?= e(relationship_name('brother_sister')) ?></option>
                <option value="spouse" <?= $formValues['relationship_to_beneficiary'] === 'spouse' ? 'selected' : '' ?>><?= e(relationship_name('spouse')) ?></option>
                <option value="relative" <?= $formValues['relationship_to_beneficiary'] === 'relative' ? 'selected' : '' ?>><?= e(relationship_name('relative')) ?></option>
                <option value="agent" <?= $formValues['relationship_to_beneficiary'] === 'agent' ? 'selected' : '' ?>><?= e(relationship_name('agent')) ?></option>
              </select>
              <?php if (!empty($errors['relationship_to_beneficiary'])): ?>
                <div id="err_relationship" class="text-danger" style="font-size:0.82rem; margin-top:0.25rem;">
                  <?= e(is_array($errors['relationship_to_beneficiary']) ? reset($errors['relationship_to_beneficiary']) : $errors['relationship_to_beneficiary']) ?>
                </div>
              <?php endif; ?>
            </div>

            <!-- Preferred Period -->
            <div class="form-group">
              <label for="preferred_period" class="form-label" style="font-weight:600; display:block; margin-bottom:0.35rem;">
                <?= e(__('req_period_label', 'الفترة المفضلة لأداء العمرة')) ?> <span style="color:#DC2626;">*</span>
              </label>
              <select name="preferred_period" id="preferred_period" class="form-control" style="width:100%;" required>
                <option value="asap" <?= $formValues['preferred_period'] === 'asap' ? 'selected' : '' ?>><?= e(__('req_period_asap', 'في أقرب وقت متاح')) ?></option>
                <option value="this_month" <?= $formValues['preferred_period'] === 'this_month' ? 'selected' : '' ?>><?= e(__('req_period_this_month', 'خلال هذا الشهر')) ?></option>
                <option value="next_month" <?= $formValues['preferred_period'] === 'next_month' ? 'selected' : '' ?>><?= e(__('req_period_next_month', 'الشهر القادم')) ?></option>
                <option value="ramadan" <?= $formValues['preferred_period'] === 'ramadan' ? 'selected' : '' ?>><?= e(__('req_period_ramadan', 'شهر رمضان المبارك')) ?></option>
              </select>
            </div>
          </div>

          <!-- Proxy Reason -->
          <div class="form-group" style="margin-bottom:1.25rem;">
            <label for="proxy_reason" class="form-label" style="font-weight:600; display:block; margin-bottom:0.35rem;">
              <?= e(__('req_reason_label')) ?> <span style="color:#DC2626;">*</span>
            </label>
            <textarea name="proxy_reason" id="proxy_reason" rows="3" class="form-control" style="width:100%;" required minlength="10" aria-describedby="err_proxy_reason"><?= e($formValues['proxy_reason']) ?></textarea>
            <?php if (!empty($errors['proxy_reason'])): ?>
              <div id="err_proxy_reason" class="text-danger" style="font-size:0.82rem; margin-top:0.25rem;">
                <?= e(is_array($errors['proxy_reason']) ? reset($errors['proxy_reason']) : $errors['proxy_reason']) ?>
              </div>
            <?php endif; ?>
          </div>

          <!-- Special Supplications -->
          <div class="form-group">
            <label for="special_supplications" class="form-label" style="font-weight:600; display:block; margin-bottom:0.35rem;">
              <?= e(__('req_supplications_label')) ?> <span style="color:var(--text-muted, #6B7D76); font-weight:normal;">(<?= e(__('req_supplications_optional', 'اختياري')) ?>)</span>
            </label>
            <textarea name="special_supplications" id="special_supplications" rows="3" class="form-control" style="width:100%;" maxlength="1000" aria-describedby="err_supplications"><?= e($formValues['special_supplications']) ?></textarea>
            <?php if (!empty($errors['special_supplications'])): ?>
              <div id="err_supplications" class="text-danger" style="font-size:0.82rem; margin-top:0.25rem;">
                <?= e(is_array($errors['special_supplications']) ? reset($errors['special_supplications']) : $errors['special_supplications']) ?>
              </div>
            <?php endif; ?>
          </div>
        </div>

        <!-- Section 3: Existing Documents (Metadata-Only Audit Trail) -->
        <div class="req-card" style="background:var(--bg-surface, #FFFFFF); border:1px solid var(--border-color, #E2EAE6); border-radius:12px; padding:1.5rem; margin-bottom:1.5rem;">
          <h2 style="font-size:1.15rem; font-weight:700; color:var(--text-main, #14201B); margin:0 0 0.5rem 0; display:flex; align-items:center; gap:0.5rem;">
            <span>📁</span>
            <span><?= e(__('req_existing_docs_title')) ?></span>
          </h2>
          <p style="font-size:0.86rem; color:var(--text-muted, #6B7D76); margin:0 0 1.25rem 0;">
            <?= e(__('req_existing_docs_desc')) ?>
          </p>

          <?php if (empty($documents)): ?>
            <p style="color:var(--text-muted, #6B7D76); font-size:0.9rem;"><?= e(__('req_no_docs', 'لا توجد مستندات مرفقة حالياً لهذا الطلب.')) ?></p>
          <?php else: ?>
            <div class="table-responsive">
              <table class="req-table">
                <thead>
                  <tr>
                    <th><?= e(__('doc_col_name', 'اسم الملف')) ?></th>
                    <th><?= e(__('doc_col_type', 'نوع المستند')) ?></th>
                    <th><?= e(__('doc_col_size', 'الحجم')) ?></th>
                    <th><?= e(__('doc_col_date', 'تاريخ الرفع')) ?></th>
                    <th><?= e(__('doc_col_status', 'حالة الاعتماد')) ?></th>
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

        <!-- Section 4: Replacement or Additional Document Uploads -->
        <div class="req-card" style="background:var(--bg-surface, #FFFFFF); border:1px solid var(--border-color, #E2EAE6); border-radius:12px; padding:1.5rem; margin-bottom:1.5rem;">
          <h2 style="font-size:1.15rem; font-weight:700; color:var(--text-main, #14201B); margin:0 0 0.5rem 0; display:flex; align-items:center; gap:0.5rem;">
            <span>📤</span>
            <span><?= e(__('req_upload_replacement_title', 'رفع مستندات بديلة أو إضافية')) ?></span>
          </h2>
          <p style="font-size:0.86rem; color:var(--text-muted, #6B7D76); margin:0 0 1.25rem 0;">
            <?= e(__('req_upload_replacement_desc', 'إذا طلب فريق المراجعة تحديث أي مستند، يمكنك رفع نسخة بديلة مصححة هنا. ستبدأ المستندات الجديدة بحالة قيد المراجعة.')) ?>
          </p>

          <div style="background:var(--bg-muted, #FFFBEB); border:1px solid #FDE68A; color:#92400E; border-radius:8px; padding:0.75rem 1rem; font-size:0.84rem; margin-bottom:1.5rem;">
            ⚠️ <?= e(__('req_file_reselect_notice', 'في حال وجود خطأ بالنموذج، يرجى إعادة اختيار الملفات المرفقة لأسباب أمنية.')) ?>
          </div>

          <div style="display:flex; flex-direction:column; gap:1.25rem;">
            <?php if ($beneficiaryCondition === 'deceased'): ?>
              <!-- Death Certificate Replacement -->
              <div class="req-doc-upload-card">
                <div class="req-doc-upload-header">
                  <label class="req-doc-label" for="doc_death_certificate">
                    <span><?= e(__('req_doc_death_cert_title', 'شهادة الوفاة')) ?></span>
                    <span class="req-doc-badge req-doc-badge-optional"><?= e(__('req_doc_replace_label', 'رفع مستند بديل / جديد')) ?></span>
                  </label>
                  <span class="req-doc-desc"><?= e(__('req_doc_death_cert_desc', 'وثيقة رسمية صادرة من الجهات المختصة تثبت وفاة المستفيد.')) ?></span>
                </div>
                <div class="req-doc-dropzone" id="dropzone_death_certificate">
                  <input type="file" 
                         name="doc_death_certificate" 
                         id="doc_death_certificate" 
                         class="req-file-input" 
                         accept=".pdf,.jpg,.jpeg,.png,.webp"
                         style="position:absolute; inset:0; opacity:0; width:100%; height:100%; cursor:pointer;">
                  <div class="req-dropzone-prompt">
                    <span style="font-size:1.5rem;">📄</span>
                    <div style="font-weight:600; font-size:0.9rem; margin-top:0.35rem;"><?= e(__('req_doc_choose_file', 'اختيار ملف')) ?></div>
                    <div class="req-form-hint"><?= e(__('req_doc_hint_max_size', 'PDF, JPG, PNG, WEBP — الحد الأقصى 5 ميجابايت')) ?></div>
                  </div>
                </div>
                <div id="preview_death_certificate" class="req-doc-preview" style="display:none; margin-top:0.65rem; background:var(--bg-muted, #F8FAF9); padding:0.5rem 0.85rem; border-radius:6px; font-size:0.84rem;"></div>
                <?php if (!empty($errors['doc_death_certificate'])): ?>
                  <div class="text-danger" style="font-size:0.82rem; margin-top:0.35rem;">
                    ⚠️ <?= e(is_array($errors['doc_death_certificate']) ? reset($errors['doc_death_certificate']) : $errors['doc_death_certificate']) ?>
                  </div>
                <?php endif; ?>
              </div>
            <?php else: ?>
              <!-- Medical Report Replacement -->
              <div class="req-doc-upload-card">
                <div class="req-doc-upload-header">
                  <label class="req-doc-label" for="doc_medical_report">
                    <span><?= e(__('req_doc_medical_title', 'تقرير إثبات العجز الصحي')) ?></span>
                    <span class="req-doc-badge req-doc-badge-optional"><?= e(__('req_doc_replace_label', 'رفع مستند بديل / جديد')) ?></span>
                  </label>
                  <span class="req-doc-desc"><?= e(__('req_doc_medical_desc', 'تقرير طبي رسمي معتمد يوضح حالة العجز عن أداء مناسك العمرة.')) ?></span>
                </div>
                <div class="req-doc-dropzone" id="dropzone_medical_report">
                  <input type="file" 
                         name="doc_medical_report" 
                         id="doc_medical_report" 
                         class="req-file-input" 
                         accept=".pdf,.jpg,.jpeg,.png,.webp"
                         style="position:absolute; inset:0; opacity:0; width:100%; height:100%; cursor:pointer;">
                  <div class="req-dropzone-prompt">
                    <span style="font-size:1.5rem;">🏥</span>
                    <div style="font-weight:600; font-size:0.9rem; margin-top:0.35rem;"><?= e(__('req_doc_choose_file', 'اختيار ملف')) ?></div>
                    <div class="req-form-hint"><?= e(__('req_doc_hint_max_size', 'PDF, JPG, PNG, WEBP — الحد الأقصى 5 ميجابايت')) ?></div>
                  </div>
                </div>
                <div id="preview_medical_report" class="req-doc-preview" style="display:none; margin-top:0.65rem; background:var(--bg-muted, #F8FAF9); padding:0.5rem 0.85rem; border-radius:6px; font-size:0.84rem;"></div>
                <?php if (!empty($errors['doc_medical_report'])): ?>
                  <div class="text-danger" style="font-size:0.82rem; margin-top:0.35rem;">
                    ⚠️ <?= e(is_array($errors['doc_medical_report']) ? reset($errors['doc_medical_report']) : $errors['doc_medical_report']) ?>
                  </div>
                <?php endif; ?>
              </div>
            <?php endif; ?>

            <!-- Beneficiary ID Replacement / Addition -->
            <div class="req-doc-upload-card">
              <div class="req-doc-upload-header">
                <label class="req-doc-label" for="doc_beneficiary_id">
                  <span><?= e(__('req_doc_id_title', 'إثبات هوية المستفيد')) ?></span>
                  <span class="req-doc-badge req-doc-badge-optional"><?= e(__('req_doc_replace_label', 'رفع مستند بديل / جديد')) ?></span>
                </label>
                <span class="req-doc-desc"><?= e(__('req_doc_id_desc', 'بطاقة الهوية الوطنية أو جواز السفر (اختياري، يوصى به لتدقيق الاسم والبيانات).')) ?></span>
              </div>
              <div class="req-doc-dropzone" id="dropzone_beneficiary_id">
                <input type="file" 
                       name="doc_beneficiary_id" 
                       id="doc_beneficiary_id" 
                       class="req-file-input" 
                       accept=".pdf,.jpg,.jpeg,.png,.webp"
                       style="position:absolute; inset:0; opacity:0; width:100%; height:100%; cursor:pointer;">
                <div class="req-dropzone-prompt">
                  <span style="font-size:1.5rem;">🪪</span>
                  <div style="font-weight:600; font-size:0.9rem; margin-top:0.35rem;"><?= e(__('req_doc_choose_file', 'اختيار ملف')) ?></div>
                  <div class="req-form-hint"><?= e(__('req_doc_hint_max_size', 'PDF, JPG, PNG, WEBP — الحد الأقصى 5 ميجابايت')) ?></div>
                </div>
              </div>
              <div id="preview_beneficiary_id" class="req-doc-preview" style="display:none; margin-top:0.65rem; background:var(--bg-muted, #F8FAF9); padding:0.5rem 0.85rem; border-radius:6px; font-size:0.84rem;"></div>
              <?php if (!empty($errors['doc_beneficiary_id'])): ?>
                <div class="text-danger" style="font-size:0.82rem; margin-top:0.35rem;">
                  ⚠️ <?= e(is_array($errors['doc_beneficiary_id']) ? reset($errors['doc_beneficiary_id']) : $errors['doc_beneficiary_id']) ?>
                </div>
              <?php endif; ?>
            </div>

            <!-- Other Document Replacement / Addition -->
            <div class="req-doc-upload-card">
              <div class="req-doc-upload-header">
                <label class="req-doc-label" for="doc_other">
                  <span><?= e(__('req_doc_other_title', 'مستند إضافي / داعم')) ?></span>
                  <span class="req-doc-badge req-doc-badge-optional"><?= e(__('req_doc_replace_label', 'رفع مستند بديل / جديد')) ?></span>
                </label>
                <span class="req-doc-desc"><?= e(__('req_doc_other_desc', 'أي وثيقة رسمية إضافية تدعم طلب الاستنابة (اختياري).')) ?></span>
              </div>
              <div class="req-doc-dropzone" id="dropzone_other">
                <input type="file" 
                       name="doc_other" 
                       id="doc_other" 
                       class="req-file-input" 
                       accept=".pdf,.jpg,.jpeg,.png,.webp"
                       style="position:absolute; inset:0; opacity:0; width:100%; height:100%; cursor:pointer;">
                <div class="req-dropzone-prompt">
                  <span style="font-size:1.5rem;">📎</span>
                  <div style="font-weight:600; font-size:0.9rem; margin-top:0.35rem;"><?= e(__('req_doc_choose_file')) ?></div>
                  <div class="req-form-hint"><?= e(__('req_doc_hint_max_size')) ?></div>
                </div>
              </div>
              <div id="preview_other" class="req-doc-preview" style="display:none; margin-top:0.65rem; background:var(--bg-muted, #F8FAF9); padding:0.5rem 0.85rem; border-radius:6px; font-size:0.84rem;"></div>
              <?php if (!empty($errors['doc_other'])): ?>
                <div class="text-danger" style="font-size:0.82rem; margin-top:0.35rem;">
                  ⚠️ <?= e(is_array($errors['doc_other']) ? reset($errors['doc_other']) : $errors['doc_other']) ?>
                </div>
              <?php endif; ?>
            </div>
          </div>
        </div>

        <!-- Section 5: Confirmation Card & Submit Actions -->
        <div class="req-card" style="background:var(--bg-surface, #FFFFFF); border:1px solid var(--border-color, #E2EAE6); border-radius:12px; padding:1.5rem; margin-bottom:2rem;">
          <h2 style="font-size:1.15rem; font-weight:700; color:var(--text-main, #14201B); margin:0 0 0.5rem 0;">
            <?= e(__('req_correction_confirm_title')) ?>
          </h2>
          <p style="font-size:0.88rem; color:var(--text-secondary, #3D4E47); line-height:1.65; margin:0 0 1.25rem 0;">
            <?= e(__('req_correction_confirm_desc')) ?>
          </p>

          <div style="display:flex; align-items:center; justify-content:flex-end; gap:0.75rem; flex-wrap:wrap;">
            <a href="<?= url('requester/request-details.php?id=' . (int)$req['id']) ?>" class="btn btn-outline" style="text-decoration:none;">
              <?= e(__('cancel', 'إلغاء')) ?>
            </a>
            <button type="submit" id="submitCorrectionBtn" class="btn btn-primary" style="display:inline-flex; align-items:center; gap:0.5rem; font-weight:700; min-width:180px; justify-content:center;">
              <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"></polyline></svg>
              <span id="submitBtnText"><?= e(__('req_btn_resubmit_now')) ?></span>
            </button>
          </div>
        </div>
      </form>
    </main>
  </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
  // 1. File Input Preview Setup
  const fileInputs = [
    { inputId: 'doc_death_certificate', previewId: 'preview_death_certificate' },
    { inputId: 'doc_medical_report',    previewId: 'preview_medical_report' },
    { inputId: 'doc_beneficiary_id',    previewId: 'preview_beneficiary_id' },
    { inputId: 'doc_other',             previewId: 'preview_other' }
  ];

  fileInputs.forEach(item => {
    const input = document.getElementById(item.inputId);
    const preview = document.getElementById(item.previewId);
    if (!input || !preview) return;

    input.addEventListener('change', function() {
      if (this.files && this.files.length > 0) {
        const file = this.files[0];
        const sizeKb = Math.ceil(file.size / 1024);
        preview.textContent = '📎 ' + file.name + ' (' + sizeKb + ' KB)';
        preview.style.display = 'block';
      } else {
        preview.textContent = '';
        preview.style.display = 'none';
      }
    });
  });

  // 2. Double-Submission Protection
  const form = document.getElementById('correctionForm');
  const submitBtn = document.getElementById('submitCorrectionBtn');
  const submitText = document.getElementById('submitBtnText');

  if (form && submitBtn) {
    form.addEventListener('submit', function() {
      if (submitBtn.disabled) return false;
      submitBtn.disabled = true;
      if (submitText) {
        submitText.textContent = <?= json_encode(__('req_btn_submitting')) ?>;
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
