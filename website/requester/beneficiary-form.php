<?php
/**
 * INABA (إنابة) — Requester Beneficiary Create & Edit Form
 * Production-grade form supporting both Creation and Ownership-Enforced Editing.
 * Phase R1: Reusable Beneficiaries Workspace (Historical Immutability & Zero IDOR).
 */

require_once __DIR__ . '/../bootstrap.php';

// Enforce requester authorization
RequireRole::handle('requester');

$requesterId = Auth::id();
$authUser = Auth::user();

$requesterService = new RequesterService();

$isEdit = isset($_GET['id']) && is_numeric($_GET['id']);
$beneficiaryId = $isEdit ? (int)$_GET['id'] : 0;
$beneficiary = null;
$isLocked = false;
$requestCount = 0;

if ($isEdit) {
    // Strictly ownership-verified query: Never trust client ID or raw findById
    $beneficiaryData = $requesterService->getBeneficiaryForEdit($beneficiaryId, $requesterId);
    if (!$beneficiaryData) {
        Session::flash('error', __('beneficiary_form_not_found'));
        header('Location: ' . url('requester/beneficiaries.php'));
        exit;
    }

    $beneficiary = $beneficiaryData['beneficiary'];
    $isLocked = $beneficiaryData['is_locked'];
    $requestCount = $beneficiaryData['request_count'];
}

$errors = [];
$old = [];

// Handle POST Submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        Session::flash('error', __('auth_csrf_failed', 'فشل التحقق من أمان الجلسة، يرجى المحاولة مرة أخرى.'));
        $redirectUrl = $isEdit ? url('requester/beneficiary-form.php?id=' . $beneficiaryId) : url('requester/beneficiary-form.php');
        header('Location: ' . $redirectUrl);
        exit;
    }

    $old = $_POST;

    if ($isEdit) {
        $result = $requesterService->updateBeneficiary($beneficiaryId, $requesterId, $_POST);
        if ($result['success']) {
            Session::flash('success', __('beneficiary_form_updated_success'));
            header('Location: ' . url('requester/beneficiaries.php'));
            exit;
        }

        if (!empty($result['not_found'])) {
            Session::flash('error', __('beneficiary_form_not_found'));
            header('Location: ' . url('requester/beneficiaries.php'));
            exit;
        }

        $errors = $result['errors'];
    } else {
        $result = $requesterService->createBeneficiary($requesterId, $_POST);
        if ($result['success']) {
            Session::flash('success', __('beneficiary_form_created_success'));
            header('Location: ' . url('requester/beneficiaries.php'));
            exit;
        }

        $errors = $result['errors'];
    }
} else {
    // Pre-populate fields in Edit mode
    if ($isEdit && $beneficiary) {
        $old = [
            'full_name'      => $beneficiary['full_name'],
            'condition_type' => $beneficiary['condition_type'],
            'country'        => $beneficiary['country'],
            'city'           => $beneficiary['city'] ?? '',
        ];
    } else {
        $old = [
            'full_name'      => '',
            'condition_type' => 'deceased',
            'country'        => '',
            'city'           => '',
        ];
    }
}

$pageTitle = $isEdit ? __('beneficiary_form_edit_title') : __('beneficiary_form_create_title');
$dir = current_direction();
$lang = current_locale();
?>
<!DOCTYPE html>
<html lang="<?= e($lang) ?>" dir="<?= e($dir) ?>">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= e($pageTitle) ?> — <?= e(__('app_name')) ?></title>
  <link rel="icon" type="image/x-icon" href="<?= asset_url('images/favicon/favicon.ico') ?>">
  <link rel="icon" type="image/png" sizes="32x32" href="<?= asset_url('images/favicon/favicon-32x32.png') ?>">
  <link rel="apple-touch-icon" href="<?= asset_url('images/favicon/apple-touch-icon.png') ?>">

  <!-- Prevent Theme FOUC -->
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
  <!-- Reusable Sidebar Component -->
  <?php require __DIR__ . '/includes/sidebar.php'; ?>

  <!-- Main Viewport -->
  <div class="req-main-viewport">
    <!-- Reusable Topbar Component -->
    <?php require __DIR__ . '/includes/topbar.php'; ?>

    <!-- Content Canvas -->
    <main class="req-content-canvas req-beneficiary-form-page" id="mainContent">

      <!-- Breadcrumbs & Back Navigation & Help Link -->
      <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:0.75rem; margin-bottom:1.25rem;">
        <nav class="req-breadcrumb-nav" aria-label="مسار التنقل">
          <a href="<?= url('requester/beneficiaries.php') ?>" style="display:inline-flex; align-items:center; gap:0.45rem; color:var(--primary); font-size:0.9rem; font-weight:600; text-decoration:none;">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
              <polyline points="<?= $dir === 'rtl' ? '9 18 15 12 9 6' : '15 18 9 12 15 6' ?>"></polyline>
            </svg>
            <span><?= e(__('beneficiary_form_back')) ?></span>
          </a>
        </nav>
        <a href="<?= url('requester/help.php#faq-2') ?>" style="display:inline-flex; align-items:center; gap:0.35rem; font-size:0.85rem; color:var(--primary, #0E4D34); text-decoration:none; font-weight:600;">
          <span aria-hidden="true">💡</span>
          <span><?= e(__('req_help_need_help_prompt')) ?></span>
        </a>
      </div>

      <!-- Architectural Header Banner -->
      <header class="req-requests-banner" aria-label="<?= e($pageTitle) ?>">
        <div class="req-requests-banner-content">
          <div class="req-requests-banner-icon" aria-hidden="true">
            <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
              <?php if ($isEdit): ?>
                <path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"></path>
                <path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"></path>
              <?php else: ?>
                <line x1="12" y1="5" x2="12" y2="19"></line>
                <line x1="5" y1="12" x2="19" y2="12"></line>
              <?php endif; ?>
            </svg>
          </div>
          <div class="req-requests-banner-text">
            <h1 class="req-requests-banner-title"><?= e($pageTitle) ?></h1>
            <p class="req-requests-banner-subtitle">
              <?= e($isEdit ? __('beneficiary_form_edit_sub') : __('beneficiary_form_create_sub')) ?>
            </p>
          </div>
        </div>
      </header>

      <!-- Historical Requests Immutability Notice -->
      <?php if ($isEdit && $isLocked): ?>
        <div class="alert alert-info" role="status" style="margin-bottom:1.5rem; display:flex; align-items:flex-start; gap:0.75rem; border-radius:10px; padding:1.1rem 1.25rem; background:var(--primary-light, #EBF4F0); border:1px solid var(--border-color, #C4E3D4); color:var(--primary, #0E4D34);">
          <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="flex-shrink:0; margin-top:2px;" aria-hidden="true">
            <circle cx="12" cy="12" r="10"></circle>
            <line x1="12" y1="16" x2="12" y2="12"></line>
            <line x1="12" y1="8" x2="12.01" y2="8"></line>
          </svg>
          <div>
            <strong style="display:block; font-size:0.95rem; margin-bottom:0.25rem;"><?= e(__('beneficiary_form_locked_notice')) ?></strong>
            <span style="font-size:0.85rem; opacity:0.9;">
              <?= e(__('beneficiaries_col_requests_count')) ?>: <?= (int)$requestCount ?>
            </span>
          </div>
        </div>
      <?php endif; ?>

      <!-- Error Summary -->
      <?php if (!empty($errors)): ?>
        <div class="alert alert-danger" role="alert" style="margin-bottom:1.5rem; border-radius:10px; padding:1.1rem 1.25rem;">
          <strong style="display:block; font-size:0.95rem; margin-bottom:0.45rem;"><?= e(__('validation_failed')) ?></strong>
          <ul style="margin:0; padding-inline-start:1.25rem; font-size:0.88rem;">
            <?php foreach ($errors as $fieldErrors): ?>
              <?php foreach ((array)$fieldErrors as $msg): ?>
                <li><?= e($msg) ?></li>
              <?php endforeach; ?>
            <?php endforeach; ?>
          </ul>
        </div>
      <?php endif; ?>

      <!-- Form Card -->
      <div class="req-card" style="max-width:860px; margin:0 auto;">
        <div class="req-card-body" style="padding:1.85rem;">
          <form method="POST" action="<?= $isEdit ? url('requester/beneficiary-form.php?id=' . $beneficiaryId) : url('requester/beneficiary-form.php') ?>" novalidate>
            <?= csrf_field() ?>

            <!-- Field 1: Full Name -->
            <div class="form-group" style="margin-bottom:1.5rem;">
              <label class="form-label" for="full_name">
                <?= e(__('req_beneficiary_name_label')) ?>
                <span class="required-star">*</span>
              </label>

              <?php if ($isEdit && $isLocked): ?>
                <input type="text"
                       class="form-control"
                       id="full_name"
                       value="<?= e($old['full_name'] ?? '') ?>"
                       readonly
                       disabled
                       style="background:var(--bg-muted, #F3F6F4); cursor:not-allowed;"
                       aria-describedby="full_name_locked_hint">
                <input type="hidden" name="full_name" value="<?= e($old['full_name'] ?? '') ?>">
                <small id="full_name_locked_hint" class="form-hint" style="color:var(--text-muted); font-size:0.8rem; margin-top:0.35rem;">
                  🔒 <?= e(__('account_identity_locked_notice', 'البيانات موثقة ولا يمكن تعديلها بعد ربطها بطلب معتمد.')) ?>
                </small>
              <?php else: ?>
                <input type="text"
                       name="full_name"
                       id="full_name"
                       class="form-control <?= !empty($errors['full_name']) ? 'is-invalid' : '' ?>"
                       placeholder="<?= e(__('req_beneficiary_name_placeholder')) ?>"
                       value="<?= e($old['full_name'] ?? '') ?>"
                       maxlength="120"
                       required>
                <?php if (!empty($errors['full_name'])): ?>
                  <span class="form-hint" style="color:var(--status-danger);"><?= e(implode(' ', (array)$errors['full_name'])) ?></span>
                <?php else: ?>
                  <span class="form-hint"><?= e(__('req_beneficiary_name_placeholder')) ?></span>
                <?php endif; ?>
              <?php endif; ?>
            </div>

            <!-- Field 2: Condition Type -->
            <div class="form-group" style="margin-bottom:1.5rem;">
              <label class="form-label">
                <?= e(__('req_beneficiary_condition_label')) ?>
                <span class="required-star">*</span>
              </label>

              <?php if ($isEdit && $isLocked): ?>
                <div style="display:inline-flex; align-items:center; gap:0.5rem; background:var(--bg-muted, #F3F6F4); padding:0.65rem 1.15rem; border:1px solid var(--border-color); border-radius:8px;">
                  <span><?= ($old['condition_type'] ?? '') === 'deceased' ? '🕌' : '♿' ?></span>
                  <strong style="color:var(--text-main); font-size:0.9rem;">
                    <?= e(beneficiary_condition_name($old['condition_type'] ?? 'deceased')) ?>
                  </strong>
                  <span style="font-size:0.8rem; color:var(--text-muted); margin-inline-start:0.5rem;">(🔒 <?= e(__('status_approved')) ?>)</span>
                </div>
                <input type="hidden" name="condition_type" value="<?= e($old['condition_type'] ?? 'deceased') ?>">
              <?php else: ?>
                <div style="display:flex; gap:1rem; flex-wrap:wrap; margin-top:0.4rem;">
                  <!-- Deceased Radio Option -->
                  <label style="display:flex; align-items:center; gap:0.6rem; cursor:pointer; background:var(--bg-surface); padding:0.85rem 1.35rem; border:1.5px solid <?= ($old['condition_type'] ?? '') === 'deceased' ? 'var(--primary)' : 'var(--border-color)' ?>; border-radius:8px; transition:border-color 0.2s ease;">
                    <input type="radio"
                           name="condition_type"
                           value="deceased"
                           <?= ($old['condition_type'] ?? 'deceased') === 'deceased' ? 'checked' : '' ?>
                           required>
                    <span style="font-weight:700; color:var(--primary); font-size:0.92rem;">
                      🕌 <?= e(__('beneficiary_condition_deceased')) ?>
                    </span>
                  </label>

                  <!-- Unable Radio Option -->
                  <label style="display:flex; align-items:center; gap:0.6rem; cursor:pointer; background:var(--bg-surface); padding:0.85rem 1.35rem; border:1.5px solid <?= ($old['condition_type'] ?? '') === 'unable' ? 'var(--primary)' : 'var(--border-color)' ?>; border-radius:8px; transition:border-color 0.2s ease;">
                    <input type="radio"
                           name="condition_type"
                           value="unable"
                           <?= ($old['condition_type'] ?? '') === 'unable' ? 'checked' : '' ?>>
                    <span style="font-weight:700; color:var(--primary); font-size:0.92rem;">
                      ♿ <?= e(__('beneficiary_condition_unable')) ?>
                    </span>
                  </label>
                </div>
                <?php if (!empty($errors['condition_type'])): ?>
                  <span class="form-hint" style="color:var(--status-danger);"><?= e(implode(' ', (array)$errors['condition_type'])) ?></span>
                <?php else: ?>
                  <span class="form-hint"><?= e(__('req_beneficiary_condition_hint')) ?></span>
                <?php endif; ?>
              <?php endif; ?>
            </div>

            <!-- Field 3 & 4: Country and City Grid -->
            <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(260px, 1fr)); gap:1.25rem; margin-bottom:2rem;">
              <!-- Country Field -->
              <div class="form-group">
                <label class="form-label" for="country">
                  <?= e(__('req_beneficiary_country_label')) ?>
                  <span class="required-star">*</span>
                </label>
                <input type="text"
                       name="country"
                       id="country"
                       class="form-control <?= !empty($errors['country']) ? 'is-invalid' : '' ?>"
                       placeholder="<?= e(__('req_beneficiary_country_placeholder')) ?>"
                       value="<?= e($old['country'] ?? '') ?>"
                       maxlength="80"
                       required>
                <?php if (!empty($errors['country'])): ?>
                  <span class="form-hint" style="color:var(--status-danger);"><?= e(implode(' ', (array)$errors['country'])) ?></span>
                <?php endif; ?>
              </div>

              <!-- City Field -->
              <div class="form-group">
                <label class="form-label" for="city">
                  <?= e(__('req_beneficiary_city_label')) ?>
                </label>
                <input type="text"
                       name="city"
                       id="city"
                       class="form-control <?= !empty($errors['city']) ? 'is-invalid' : '' ?>"
                       placeholder="<?= e(__('req_beneficiary_city_placeholder')) ?>"
                       value="<?= e($old['city'] ?? '') ?>"
                       maxlength="80">
                <?php if (!empty($errors['city'])): ?>
                  <span class="form-hint" style="color:var(--status-danger);"><?= e(implode(' ', (array)$errors['city'])) ?></span>
                <?php endif; ?>
              </div>
            </div>

            <!-- Form Actions -->
            <div style="display:flex; align-items:center; justify-content:flex-end; gap:0.85rem; padding-top:1.25rem; border-top:1px solid var(--border-light, #EDF3F0);">
              <a href="<?= url('requester/beneficiaries.php') ?>" class="btn btn-outline btn-md">
                <?= e(__('perf_btn_cancel', 'إلغاء')) ?>
              </a>
              <button type="submit" class="btn btn-gold btn-md" style="font-weight:700;">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                  <polyline points="20 6 9 17 4 12"></polyline>
                </svg>
                <span><?= e(__('beneficiary_form_btn_save')) ?></span>
              </button>
            </div>

          </form>
        </div>
      </div>

    </main>
  </div>
</div>

<script src="<?= asset_url('js/requester.js') ?>"></script>
</body>
</html>
