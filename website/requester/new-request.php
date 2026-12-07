<?php
/**
 * INABA (إنابة) — New Umrah Request Wizard
 * 5-Step atomic submission wizard for proxy Umrah requests with server-side validation and CSRF.
 * Phase R2A: Integrated Saved Beneficiary Selection and Ownership Verification (Zero Duplicates).
 */

require_once __DIR__ . '/../bootstrap.php';

// Enforce requester authorization
RequireRole::handle('requester');

$requesterId = Auth::id();
$authUser = Auth::user();

$requesterService = new RequesterService();
$savedBeneficiaries = $requesterService->getBeneficiaries($requesterId);

// Server-side preselection hint from query parameter (?beneficiary_id=X)
$preselectedBeneficiaryId = null;
if (isset($_GET['beneficiary_id']) && is_numeric($_GET['beneficiary_id'])) {
    $candidateId = (int)$_GET['beneficiary_id'];
    $beneficiaryRepo = new BeneficiaryRepository();
    // Strictly verify ownership through repository: never trust client input
    $candidate = $beneficiaryRepo->findByIdAndRequester($candidateId, $requesterId);
    if ($candidate) {
        $preselectedBeneficiaryId = (int)$candidate['id'];
    }
}

$errors = [];
$old = [];

// Handle Form Submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        Session::flash('error', __('auth_csrf_failed', 'فشل التحقق من أمان الجلسة، يرجى المحاولة مرة أخرى.'));
        header('Location: ' . url('requester/new-request.php'));
        exit;
    }

    $old = $_POST;
    $submittedMode = $_POST['beneficiary_mode'] ?? null;
    $mode = in_array($submittedMode, ['existing', 'new'], true) ? $submittedMode : null;

    $validator = Validator::make($_POST);
    $rules = [
        'beneficiary_mode'            => 'required|in:existing,new',
        'relationship_to_beneficiary' => 'required|in:son_daughter,parent,brother_sister,spouse,relative,agent',
        'proxy_reason'                => 'required|min:10',
    ];

    // Calendar Preferred Date Validation
    $preferredDate = trim((string)($_POST['preferred_date'] ?? ''));
    if (empty($preferredDate)) {
        $validator->addError('preferred_date', __('req_err_preferred_date_required'));
    } else {
        if (!preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $preferredDate, $dateParts) || !checkdate((int)$dateParts[2], (int)$dateParts[3], (int)$dateParts[1])) {
            $validator->addError('preferred_date', __('req_err_preferred_date_invalid'));
        } else {
            $appTz = new DateTimeZone(function_exists('config') ? (config('timezone', 'Asia/Riyadh') ?? 'Asia/Riyadh') : 'Asia/Riyadh');
            $today = (new DateTime('today', $appTz))->format('Y-m-d');
            if ($preferredDate < $today) {
                $validator->addError('preferred_date', __('req_err_preferred_date_past'));
            }
        }
    }

    // Derive backward-compatible preferred_period for schema ENUM('asap','this_month','next_month','ramadan')
    $currMonth = date('Y-m');
    $nextMonth = date('Y-m', strtotime('+1 month'));
    $chosenMonth = substr($preferredDate, 0, 7);
    if ($chosenMonth === $currMonth) {
        $derivedPeriod = 'this_month';
    } elseif ($chosenMonth === $nextMonth) {
        $derivedPeriod = 'next_month';
    } else {
        $derivedPeriod = 'asap';
    }

    if ($mode === 'existing') {
        $rules['beneficiary_id'] = 'required';
    } elseif ($mode === 'new') {
        $rules['beneficiary_name']      = 'required|min:3|max:120';
        $rules['beneficiary_condition'] = 'required|in:deceased,unable';
        $rules['beneficiary_country']   = 'required|max:80';
        $rules['beneficiary_city']      = 'max:80';
    }

    $validator->validate($rules);

    // If mode was invalid or forged, enforce the clear localized error message
    if ($mode === null) {
        $validator->addError('beneficiary_mode', __('req_err_invalid_beneficiary_mode'));
    }

    if (empty($_POST['pledge_single_beneficiary'])) {
        $validator->addError('pledge_single_beneficiary', __('req_pledge_label'));
    }

    // Ownership Verification for Existing Beneficiary Selection
    $verifiedBeneficiary = null;
    if ($mode === 'existing' && empty($validator->errors()['beneficiary_id'])) {
        $selectedBId = (int)($_POST['beneficiary_id'] ?? 0);
        $beneficiaryRepo = new BeneficiaryRepository();
        $verifiedBeneficiary = $beneficiaryRepo->findByIdAndRequester($selectedBId, $requesterId);
        if (!$verifiedBeneficiary) {
            $validator->addError('beneficiary_id', __('req_err_invalid_beneficiary', 'المستفيد المحدد غير صالح أو غير مسجل في حسابك.'));
        }
    }

    // Step 4: Strict Server-Side Document Validation
    $docService = new RequestDocumentService();
    $validatedDocs = [];

    // Determine beneficiary condition for document requirements only when mode is valid
    if ($mode !== null) {
        $activeCondition = 'deceased';
        if ($mode === 'existing' && !empty($verifiedBeneficiary)) {
            $activeCondition = $verifiedBeneficiary['condition_type'] ?? 'deceased';
        } elseif ($mode === 'new') {
            $activeCondition = trim($_POST['beneficiary_condition'] ?? 'deceased');
        }

        // Validate Required Primary Document based on condition
        if ($activeCondition === 'deceased') {
            if (!isset($_FILES['doc_death_certificate']) || $_FILES['doc_death_certificate']['error'] === UPLOAD_ERR_NO_FILE) {
                $validator->addError('doc_death_certificate', __('req_err_doc_death_certificate_required'));
            } else {
                $valResult = $docService->validateUpload($_FILES['doc_death_certificate'], 'death_certificate');
                if (!$valResult['success']) {
                    $validator->addError('doc_death_certificate', $valResult['error']);
                } else {
                    $validatedDocs[] = $valResult['doc'];
                }
            }
        } else {
            if (!isset($_FILES['doc_medical_report']) || $_FILES['doc_medical_report']['error'] === UPLOAD_ERR_NO_FILE) {
                $validator->addError('doc_medical_report', __('req_err_doc_medical_report_required'));
            } else {
                $valResult = $docService->validateUpload($_FILES['doc_medical_report'], 'medical_report');
                if (!$valResult['success']) {
                    $validator->addError('doc_medical_report', $valResult['error']);
                } else {
                    $validatedDocs[] = $valResult['doc'];
                }
            }
        }
    }

    // Validate Optional Beneficiary ID Document if uploaded
    if (isset($_FILES['doc_beneficiary_id']) && $_FILES['doc_beneficiary_id']['error'] !== UPLOAD_ERR_NO_FILE) {
        $valResult = $docService->validateUpload($_FILES['doc_beneficiary_id'], 'beneficiary_id');
        if (!$valResult['success']) {
            $validator->addError('doc_beneficiary_id', $valResult['error']);
        } else {
            $validatedDocs[] = $valResult['doc'];
        }
    }

    // Validate Optional Other Supporting Document if uploaded
    if (isset($_FILES['doc_other']) && $_FILES['doc_other']['error'] !== UPLOAD_ERR_NO_FILE) {
        $valResult = $docService->validateUpload($_FILES['doc_other'], 'other');
        if (!$valResult['success']) {
            $validator->addError('doc_other', $valResult['error']);
        } else {
            $validatedDocs[] = $valResult['doc'];
        }
    }

    if ($validator->passes()) {
        $beneficiaryPayload = [
            'mode' => $mode,
        ];

        if ($mode === 'existing') {
            $beneficiaryPayload['beneficiary_id'] = (int)$_POST['beneficiary_id'];
        } else {
            $beneficiaryPayload['full_name']      = trim($_POST['beneficiary_name']);
            $beneficiaryPayload['condition_type'] = trim($_POST['beneficiary_condition']);
            $beneficiaryPayload['country']        = trim($_POST['beneficiary_country']);
            $beneficiaryPayload['city']           = !empty($_POST['beneficiary_city']) ? trim($_POST['beneficiary_city']) : null;
        }

        $requestData = [
            'relationship_to_beneficiary' => trim($_POST['relationship_to_beneficiary']),
            'proxy_reason'                => trim($_POST['proxy_reason']),
            'preferred_period'            => !empty($_POST['preferred_period']) ? trim($_POST['preferred_period']) : $derivedPeriod,
            'preferred_date'              => $preferredDate,
            'special_supplications'       => !empty($_POST['special_supplications']) ? trim($_POST['special_supplications']) : null,
        ];

        $result = $requesterService->createRequest($requesterId, $beneficiaryPayload, $requestData, $validatedDocs);

        if ($result['success']) {
            $msg = str_replace(':number', $result['request_number'], __('req_request_created_success'));
            Session::flash('success', $msg);
            header('Location: ' . url('requester/request-details.php?id=' . (int)$result['request_id']));
            exit;
        } else {
            $errMsg = str_replace(':error', $result['error'], __('req_request_failed'));
            Session::flash('error', $errMsg);
        }
    } else {
        $errors = $validator->errors();
    }
}

// Determine active mode and initial beneficiary selection
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    if ($preselectedBeneficiaryId !== null) {
        $activeMode = 'existing';
        $activeBeneficiaryId = $preselectedBeneficiaryId;
    } elseif (!empty($savedBeneficiaries)) {
        $activeMode = 'existing';
        $activeBeneficiaryId = (int)$savedBeneficiaries[0]['id'];
    } else {
        $activeMode = 'new';
        $activeBeneficiaryId = 0;
    }
} else {
    $rawSubmittedMode = $old['beneficiary_mode'] ?? null;
    $activeMode = in_array($rawSubmittedMode, ['existing', 'new'], true) ? $rawSubmittedMode : (!empty($savedBeneficiaries) ? 'existing' : 'new');
    $activeBeneficiaryId = (int)($old['beneficiary_id'] ?? 0);
}

// Determine earliest wizard step containing an error to focus on after validation failure
$initialStep = 1;
if (!empty($errors)) {
    $step2Keys = ['beneficiary_mode', 'beneficiary_id', 'beneficiary_name', 'beneficiary_condition', 'beneficiary_country', 'beneficiary_city'];
    $step3Keys = ['relationship_to_beneficiary', 'proxy_reason', 'preferred_period', 'preferred_date', 'special_supplications', 'pledge_single_beneficiary'];
    $step4Keys = ['doc_death_certificate', 'doc_medical_report', 'doc_beneficiary_id', 'doc_other'];

    foreach ($step2Keys as $k) {
        if (!empty($errors[$k])) { $initialStep = 2; break; }
    }
    if ($initialStep === 1) {
        foreach ($step3Keys as $k) {
            if (!empty($errors[$k])) { $initialStep = 3; break; }
        }
    }
    if ($initialStep === 1) {
        foreach ($step4Keys as $k) {
            if (!empty($errors[$k])) { $initialStep = 4; break; }
        }
    }
}

$pageTitle = __('req_new_title');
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
  <link rel="stylesheet" href="<?= asset_url('css/style.css') ?>">
  <link rel="stylesheet" href="<?= asset_url('css/components.css') ?>">
  <link rel="stylesheet" href="<?= asset_url('css/requester.css') ?>">
</head>
<body>

<div class="req-app-layout">
  <!-- Sidebar -->
  <?php require __DIR__ . '/includes/sidebar.php'; ?>

  <!-- Main Viewport -->
  <div class="req-main-viewport">
    <!-- Topbar -->
    <?php require __DIR__ . '/includes/topbar.php'; ?>

    <main class="req-content-canvas">
      <!-- Header -->
      <div class="req-page-header" style="display:flex; justify-content:space-between; align-items:flex-start; flex-wrap:wrap; gap:1rem;">
        <div>
          <h2><?= e(__('req_new_title')) ?></h2>
          <p><?= e(__('req_new_subtitle')) ?></p>
        </div>
        <a href="<?= url('requester/help.php#faq-1') ?>" style="display:inline-flex; align-items:center; gap:0.35rem; font-size:0.85rem; color:var(--primary, #0E4D34); text-decoration:none; font-weight:600;">
          <span aria-hidden="true">💡</span>
          <span><?= e(__('req_help_need_help_prompt')) ?></span>
        </a>
      </div>

      <?php if (!empty($errors)): ?>
        <div id="validationErrorSummary" role="alert" style="margin-bottom:1.5rem; padding:1.25rem; background:#FEE2E2; border:1px solid #FECACA; border-radius:8px; color:#991B1B;">
          <h4 style="margin:0 0 0.5rem 0; font-size:1rem; font-weight:700;">⚠️ يرجى تصحيح الأخطاء التالية / Please fix the following:</h4>
          <ul style="margin:0; padding-inline-start:1.25rem;">
            <?php foreach ($errors as $fieldErrors): ?>
              <?php foreach ((array)$fieldErrors as $err): ?>
                <li><?= e($err) ?></li>
              <?php endforeach; ?>
            <?php endforeach; ?>
          </ul>
          <p style="margin:0.75rem 0 0; font-size:0.88rem; font-weight:600; border-top:1px dashed #F87171; padding-top:0.5rem;">
            🔒 <?= e(__('req_err_reselect_files_notice')) ?>
          </p>
        </div>
      <?php endif; ?>

      <!-- 5-Step Stepper Header -->
      <nav aria-label="<?= e(__('req_wizard_stepper_label')) ?>">
        <ol class="req-wizard-stepper">
          <li class="req-wizard-step <?= $initialStep === 1 ? 'active' : ($initialStep > 1 ? 'completed' : '') ?>" data-step="1" <?= $initialStep === 1 ? 'aria-current="step"' : '' ?>>
            <span class="req-step-circle">1</span>
            <span class="req-step-label"><?= e(__('req_step_1')) ?></span>
          </li>
          <li class="req-wizard-step <?= $initialStep === 2 ? 'active' : ($initialStep > 2 ? 'completed' : '') ?>" data-step="2" <?= $initialStep === 2 ? 'aria-current="step"' : '' ?>>
            <span class="req-step-circle">2</span>
            <span class="req-step-label"><?= e(__('req_step_2')) ?></span>
          </li>
          <li class="req-wizard-step <?= $initialStep === 3 ? 'active' : ($initialStep > 3 ? 'completed' : '') ?>" data-step="3" <?= $initialStep === 3 ? 'aria-current="step"' : '' ?>>
            <span class="req-step-circle">3</span>
            <span class="req-step-label"><?= e(__('req_step_3')) ?></span>
          </li>
          <li class="req-wizard-step <?= $initialStep === 4 ? 'active' : ($initialStep > 4 ? 'completed' : '') ?>" data-step="4" <?= $initialStep === 4 ? 'aria-current="step"' : '' ?>>
            <span class="req-step-circle">4</span>
            <span class="req-step-label"><?= e(__('req_step_4')) ?></span>
          </li>
          <li class="req-wizard-step <?= $initialStep === 5 ? 'active' : '' ?>" data-step="5" <?= $initialStep === 5 ? 'aria-current="step"' : '' ?>>
            <span class="req-step-circle">5</span>
            <span class="req-step-label"><?= e(__('req_step_5')) ?></span>
          </li>
        </ol>
      </nav>

      <!-- Main Form Card -->
      <div class="req-card">
        <div class="req-card-body">
          <form method="POST" action="<?= url('requester/new-request.php') ?>" enctype="multipart/form-data" id="newRequestForm" data-initial-step="<?= $initialStep ?>">
            <?= csrf_field() ?>

            <!-- STEP 1: Requester Information (Read-Only Account Verification) -->
            <div class="req-wizard-panel <?= $initialStep === 1 ? 'active' : '' ?>" data-step="1">
              <div style="background:var(--primary-light, #F2F8F5); border:1px solid var(--border-color, #C4E3D4); border-radius:8px; padding:1.25rem; margin-bottom:1.5rem;">
                <p style="margin:0; color:var(--primary, #0E4D34); font-weight:600; font-size:0.95rem;">
                  ℹ️ <?= e(__('req_requester_info_notice')) ?>
                </p>
              </div>

              <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(280px, 1fr)); gap:1.25rem;">
                <div class="req-form-group">
                  <label class="req-form-label"><?= e(__('auth_full_name_label')) ?></label>
                  <input type="text" id="req_info_name" class="req-form-control" value="<?= e($authUser['full_name'] ?? '') ?>" readonly>
                </div>

                <div class="req-form-group">
                  <label class="req-form-label"><?= e(__('auth_email_label')) ?></label>
                  <input type="email" id="req_info_email" class="req-form-control" value="<?= e($authUser['email'] ?? '') ?>" readonly>
                </div>

                <div class="req-form-group">
                  <label class="req-form-label"><?= e(__('auth_phone_label')) ?></label>
                  <input type="text" id="req_info_phone" class="req-form-control" value="<?= e($authUser['phone_number'] ?? '') ?>" readonly>
                </div>

                <div class="req-form-group">
                  <label class="req-form-label"><?= e(__('auth_identity_type_label')) ?> / <?= e(__('auth_identity_number_label')) ?></label>
                  <input type="text" id="req_info_identity" class="req-form-control" value="<?= e(identity_type_name($authUser['identity_type'] ?? '')) ?> — <?= e($authUser['identity_number'] ?? '') ?> (<?= e($authUser['identity_issuing_country_code'] ?? '') ?>)" readonly>
                </div>
              </div>
            </div>

            <!-- STEP 2: Beneficiary Information (Dual-Mode: Saved vs New) -->
            <div class="req-wizard-panel <?= $initialStep === 2 ? 'active' : '' ?>" data-step="2">
              <!-- Mode Selection Toggle -->
              <input type="hidden" name="beneficiary_mode" id="beneficiary_mode" value="<?= e($activeMode) ?>">

              <?php if (!empty($errors['beneficiary_mode'])): ?>
                <div class="req-field-error" id="beneficiary_mode_error" role="alert" style="margin-bottom:1.25rem; padding:0.75rem 1rem; background:#FEE2E2; border:1px solid #FECACA; border-radius:6px; color:#991B1B; font-size:0.88rem; font-weight:600;">
                  ⚠️ <?= e($errors['beneficiary_mode'][0]) ?>
                </div>
              <?php endif; ?>

              <div style="display:flex; gap:0.75rem; margin-bottom:1.75rem; flex-wrap:wrap;">
                <button type="button"
                        class="btn <?= $activeMode === 'existing' ? 'btn-primary' : 'btn-outline' ?> req-mode-btn"
                        id="btnModeExisting"
                        style="flex:1; min-width:220px; font-weight:700;">
                  <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path>
                    <circle cx="9" cy="7" r="4"></circle>
                    <path d="M23 21v-2a4 4 0 0 0-3-3.87"></path>
                    <path d="M16 3.13a4 4 0 0 1 0 7.75"></path>
                  </svg>
                  <span><?= e(__('req_mode_existing')) ?></span>
                  <?php if (!empty($savedBeneficiaries)): ?>
                    <span class="badge" style="background:rgba(255,255,255,0.25); color:inherit; font-size:0.75rem; padding:0.15rem 0.5rem; border-radius:12px; margin-inline-start:0.35rem;">
                      <?= count($savedBeneficiaries) ?>
                    </span>
                  <?php endif; ?>
                </button>

                <button type="button"
                        class="btn <?= $activeMode === 'new' ? 'btn-primary' : 'btn-outline' ?> req-mode-btn"
                        id="btnModeNew"
                        style="flex:1; min-width:220px; font-weight:700;">
                  <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <line x1="12" y1="5" x2="12" y2="19"></line>
                    <line x1="5" y1="12" x2="19" y2="12"></line>
                  </svg>
                  <span><?= e(__('req_mode_new')) ?></span>
                </button>
              </div>

              <!-- PANEL A: Existing Saved Beneficiary -->
              <div id="panelExistingBeneficiary" style="<?= $activeMode === 'existing' ? '' : 'display:none;' ?>">
                <?php if (empty($savedBeneficiaries)): ?>
                  <!-- Clean Empty State if no saved beneficiaries exist -->
                  <div style="background:var(--bg-muted, #F8FAF9); border:1.5px dashed var(--border-color, #DEE6E2); border-radius:10px; padding:2rem; text-align:center;">
                    <div style="font-size:2rem; margin-bottom:0.5rem;" aria-hidden="true">👥</div>
                    <h4 style="margin:0 0 0.5rem 0; font-size:1.05rem; font-weight:700; color:var(--text-main);">
                      <?= e(__('req_no_saved_beneficiaries')) ?>
                    </h4>
                    <p style="margin:0 0 1.25rem 0; font-size:0.88rem; color:var(--text-muted);">
                      <?= e(__('beneficiaries_empty_desc')) ?>
                    </p>
                    <button type="button" class="btn btn-gold btn-md" id="btnEmptySwitchToNew" style="font-weight:700;">
                      <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <line x1="12" y1="5" x2="12" y2="19"></line>
                        <line x1="5" y1="12" x2="19" y2="12"></line>
                      </svg>
                      <span><?= e(__('req_switch_to_new_beneficiary')) ?></span>
                    </button>
                  </div>
                <?php else: ?>
                  <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:1rem;">
                    <label class="req-form-label" style="margin:0; font-weight:700;">
                      <?= e(__('req_select_beneficiary_label')) ?> <span style="color:#DC2626;">*</span>
                    </label>
                    <a href="<?= url('requester/beneficiaries.php') ?>" target="_blank" style="font-size:0.85rem; color:var(--primary); font-weight:600; text-decoration:none;">
                      <?= e(__('req_manage_beneficiaries')) ?> ↗
                    </a>
                  </div>

                  <?php if (!empty($errors['beneficiary_id'])): ?>
                    <div class="req-field-error" role="alert" style="margin-bottom:0.75rem;">
                      ⚠️ <?= e(is_array($errors['beneficiary_id']) ? reset($errors['beneficiary_id']) : $errors['beneficiary_id']) ?>
                    </div>
                  <?php endif; ?>

                  <div class="req-saved-beneficiaries-grid" style="display:grid; grid-template-columns:repeat(auto-fit, minmax(280px, 1fr)); gap:1rem;">
                    <?php foreach ($savedBeneficiaries as $b): ?>
                      <?php 
                        $bId = (int)$b['id'];
                        $isSelected = ($activeBeneficiaryId === $bId);
                        $isDeceased = ($b['condition_type'] === 'deceased');
                        $conditionKey = 'beneficiary_condition_' . trim($b['condition_type']);
                        $condLabel = __($conditionKey, $b['condition_type']);
                      ?>
                      <label class="req-saved-b-card"
                             style="cursor:pointer; display:flex; flex-direction:column; gap:0.6rem; padding:1.15rem; border-radius:10px; border:2px solid <?= $isSelected ? 'var(--primary, #0E4D34)' : 'var(--border-color, #DEE6E2)' ?>; background:<?= $isSelected ? 'var(--primary-light, #F2F8F5)' : 'var(--bg-surface, #FFFFFF)' ?>; transition:all 0.2s ease;">
                        <div style="display:flex; align-items:flex-start; justify-content:space-between; gap:0.5rem;">
                          <div style="display:flex; align-items:center; gap:0.65rem;">
                            <input type="radio"
                                   name="beneficiary_id"
                                   value="<?= $bId ?>"
                                   <?= $isSelected ? 'checked' : '' ?>
                                   data-name="<?= e($b['full_name']) ?>"
                                   data-condition="<?= e($b['condition_type']) ?>"
                                   data-condition-label="<?= e($condLabel) ?>"
                                   data-country="<?= e($b['country']) ?>"
                                   data-city="<?= e($b['city'] ?? '') ?>"
                                   style="accent-color:var(--primary, #0E4D34); cursor:pointer;">
                            <strong style="font-size:1rem; color:var(--text-main); font-weight:700;">
                              <?= e($b['full_name']) ?>
                            </strong>
                          </div>
                          <span class="badge <?= $isDeceased ? 'badge-primary' : 'badge-gold' ?>" style="font-size:0.75rem; padding:0.2rem 0.55rem; border-radius:6px; flex-shrink:0;">
                            <span><?= $isDeceased ? '🕌' : '♿' ?></span>
                            <span><?= e($condLabel) ?></span>
                          </span>
                        </div>

                        <div style="font-size:0.85rem; color:var(--text-secondary); margin-inline-start:1.85rem;">
                          <span><?= e($b['country']) ?><?= !empty($b['city']) ? ' / ' . e($b['city']) : '' ?></span>
                        </div>
                      </label>
                    <?php endforeach; ?>
                  </div>
                <?php endif; ?>
              </div>

              <!-- PANEL B: Create New Beneficiary Inline -->
              <div id="panelNewBeneficiary" style="<?= $activeMode === 'new' ? '' : 'display:none;' ?>">
                <div class="req-form-group">
                  <label class="req-form-label" for="beneficiary_name"><?= e(__('req_beneficiary_name_label')) ?> <span style="color:#DC2626;">*</span></label>
                  <input type="text"
                         name="beneficiary_name"
                         id="beneficiary_name"
                         class="req-form-control <?= !empty($errors['beneficiary_name']) ? 'is-invalid' : '' ?>"
                         placeholder="<?= e(__('req_beneficiary_name_placeholder')) ?>"
                         value="<?= e($old['beneficiary_name'] ?? '') ?>"
                         aria-invalid="<?= !empty($errors['beneficiary_name']) ? 'true' : 'false' ?>"
                         <?= !empty($errors['beneficiary_name']) ? 'aria-describedby="err_beneficiary_name"' : '' ?>>
                  <?php if (!empty($errors['beneficiary_name'])): ?>
                    <div id="err_beneficiary_name" class="req-field-error" role="alert">
                      ⚠️ <?= e(is_array($errors['beneficiary_name']) ? reset($errors['beneficiary_name']) : $errors['beneficiary_name']) ?>
                    </div>
                  <?php endif; ?>
                </div>

                <fieldset class="req-form-group" style="border:none; padding:0; margin:0 0 1.25rem 0;">
                  <legend class="req-form-label" style="display:block; margin-bottom:0.35rem;"><?= e(__('req_beneficiary_condition_label')) ?> <span style="color:#DC2626;">*</span></legend>
                  <div style="display:flex; gap:1.5rem; flex-wrap:wrap; margin-top:0.35rem;">
                    <label style="display:flex; align-items:center; gap:0.5rem; cursor:pointer; background:var(--bg-surface); padding:0.75rem 1.25rem; border:1px solid var(--border-color); border-radius:8px;">
                      <input type="radio" name="beneficiary_condition" value="deceased" data-label="<?= e(__('beneficiary_condition_deceased')) ?>" <?= (!isset($old['beneficiary_condition']) || $old['beneficiary_condition'] === 'deceased') ? 'checked' : '' ?>>
                      <span style="font-weight:600; color:var(--primary);">🕌 <?= e(__('beneficiary_condition_deceased')) ?></span>
                    </label>
                    <label style="display:flex; align-items:center; gap:0.5rem; cursor:pointer; background:var(--bg-surface); padding:0.75rem 1.25rem; border:1px solid var(--border-color); border-radius:8px;">
                      <input type="radio" name="beneficiary_condition" value="unable" data-label="<?= e(__('beneficiary_condition_unable')) ?>" <?= (isset($old['beneficiary_condition']) && $old['beneficiary_condition'] === 'unable') ? 'checked' : '' ?>>
                      <span style="font-weight:600; color:var(--primary);">♿ <?= e(__('beneficiary_condition_unable')) ?></span>
                    </label>
                  </div>
                  <div class="req-form-hint"><?= e(__('req_beneficiary_condition_hint')) ?></div>
                  <?php if (!empty($errors['beneficiary_condition'])): ?>
                    <div class="req-field-error" role="alert">
                      ⚠️ <?= e(is_array($errors['beneficiary_condition']) ? reset($errors['beneficiary_condition']) : $errors['beneficiary_condition']) ?>
                    </div>
                  <?php endif; ?>
                </fieldset>

                <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(280px, 1fr)); gap:1.25rem;">
                  <div class="req-form-group">
                    <label class="req-form-label" for="beneficiary_country"><?= e(__('req_beneficiary_country_label')) ?> <span style="color:#DC2626;">*</span></label>
                    <input type="text"
                           name="beneficiary_country"
                           id="beneficiary_country"
                           class="req-form-control <?= !empty($errors['beneficiary_country']) ? 'is-invalid' : '' ?>"
                           placeholder="<?= e(__('req_beneficiary_country_placeholder')) ?>"
                           value="<?= e($old['beneficiary_country'] ?? '') ?>"
                           aria-invalid="<?= !empty($errors['beneficiary_country']) ? 'true' : 'false' ?>"
                           <?= !empty($errors['beneficiary_country']) ? 'aria-describedby="err_beneficiary_country"' : '' ?>>
                    <?php if (!empty($errors['beneficiary_country'])): ?>
                      <div id="err_beneficiary_country" class="req-field-error" role="alert">
                        ⚠️ <?= e(is_array($errors['beneficiary_country']) ? reset($errors['beneficiary_country']) : $errors['beneficiary_country']) ?>
                      </div>
                    <?php endif; ?>
                  </div>

                  <div class="req-form-group">
                    <label class="req-form-label" for="beneficiary_city"><?= e(__('req_beneficiary_city_label')) ?></label>
                    <input type="text"
                           name="beneficiary_city"
                           id="beneficiary_city"
                           class="req-form-control <?= !empty($errors['beneficiary_city']) ? 'is-invalid' : '' ?>"
                           placeholder="<?= e(__('req_beneficiary_city_placeholder')) ?>"
                           value="<?= e($old['beneficiary_city'] ?? '') ?>"
                           aria-invalid="<?= !empty($errors['beneficiary_city']) ? 'true' : 'false' ?>"
                           <?= !empty($errors['beneficiary_city']) ? 'aria-describedby="err_beneficiary_city"' : '' ?>>
                    <?php if (!empty($errors['beneficiary_city'])): ?>
                      <div id="err_beneficiary_city" class="req-field-error" role="alert">
                        ⚠️ <?= e(is_array($errors['beneficiary_city']) ? reset($errors['beneficiary_city']) : $errors['beneficiary_city']) ?>
                      </div>
                    <?php endif; ?>
                  </div>
                </div>
              </div>
            </div>

            <!-- STEP 3: Request & Proxy Details -->
            <div class="req-wizard-panel <?= $initialStep === 3 ? 'active' : '' ?>" data-step="3">
              <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(280px, 1fr)); gap:1.25rem;">
                <div class="req-form-group">
                  <label class="req-form-label" for="relationship_to_beneficiary"><?= e(__('req_rel_label')) ?> <span style="color:#DC2626;">*</span></label>
                  <select name="relationship_to_beneficiary"
                          id="relationship_to_beneficiary"
                          class="req-form-control <?= !empty($errors['relationship_to_beneficiary']) ? 'is-invalid' : '' ?>"
                          required
                          aria-invalid="<?= !empty($errors['relationship_to_beneficiary']) ? 'true' : 'false' ?>"
                          <?= !empty($errors['relationship_to_beneficiary']) ? 'aria-describedby="err_relationship_to_beneficiary"' : '' ?>>
                    <option value="son_daughter" <?= (isset($old['relationship_to_beneficiary']) && $old['relationship_to_beneficiary'] === 'son_daughter') ? 'selected' : '' ?>><?= e(relationship_name('son_daughter')) ?></option>
                    <option value="parent" <?= (isset($old['relationship_to_beneficiary']) && $old['relationship_to_beneficiary'] === 'parent') ? 'selected' : '' ?>><?= e(relationship_name('parent')) ?></option>
                    <option value="brother_sister" <?= (isset($old['relationship_to_beneficiary']) && $old['relationship_to_beneficiary'] === 'brother_sister') ? 'selected' : '' ?>><?= e(relationship_name('brother_sister')) ?></option>
                    <option value="spouse" <?= (isset($old['relationship_to_beneficiary']) && $old['relationship_to_beneficiary'] === 'spouse') ? 'selected' : '' ?>><?= e(relationship_name('spouse')) ?></option>
                    <option value="relative" <?= (isset($old['relationship_to_beneficiary']) && $old['relationship_to_beneficiary'] === 'relative') ? 'selected' : '' ?>><?= e(relationship_name('relative')) ?></option>
                    <option value="agent" <?= (isset($old['relationship_to_beneficiary']) && $old['relationship_to_beneficiary'] === 'agent') ? 'selected' : '' ?>><?= e(relationship_name('agent')) ?></option>
                  </select>
                  <?php if (!empty($errors['relationship_to_beneficiary'])): ?>
                    <div id="err_relationship_to_beneficiary" class="req-field-error" role="alert">
                      ⚠️ <?= e(is_array($errors['relationship_to_beneficiary']) ? reset($errors['relationship_to_beneficiary']) : $errors['relationship_to_beneficiary']) ?>
                    </div>
                  <?php endif; ?>
                </div>

                <div class="req-form-group">
                  <label class="req-form-label" for="preferred_date"><?= e(__('req_preferred_date_label')) ?> <span style="color:#DC2626;">*</span></label>
                  <div class="req-date-input-wrap" style="position:relative; display:flex; align-items:center;">
                    <input type="date"
                           name="preferred_date"
                           id="preferred_date"
                           class="req-form-control req-date-input <?= !empty($errors['preferred_date']) ? 'is-invalid' : '' ?>"
                           min="<?= date('Y-m-d') ?>"
                           value="<?= e($old['preferred_date'] ?? date('Y-m-d')) ?>"
                           required
                           aria-invalid="<?= !empty($errors['preferred_date']) ? 'true' : 'false' ?>"
                           <?= !empty($errors['preferred_date']) ? 'aria-describedby="err_preferred_date"' : '' ?>>
                  </div>
                  <p class="req-field-hint" style="margin-top:0.4rem; font-size:0.8rem; color:var(--text-muted); line-height:1.4;">
                    <span style="color:var(--admin-gold-primary, #C59B27); font-weight:bold;">ℹ</span> <?= e(__('req_preferred_date_hint')) ?>
                  </p>
                  <?php if (!empty($errors['preferred_date'])): ?>
                    <div id="err_preferred_date" class="req-field-error" role="alert">
                      ⚠️ <?= e(is_array($errors['preferred_date']) ? reset($errors['preferred_date']) : $errors['preferred_date']) ?>
                    </div>
                  <?php endif; ?>
                </div>
              </div>

              <div class="req-form-group">
                <label class="req-form-label" for="proxy_reason"><?= e(__('req_reason_label')) ?> <span style="color:#DC2626;">*</span></label>
                <textarea name="proxy_reason"
                          id="proxy_reason"
                          rows="3"
                          class="req-form-control <?= !empty($errors['proxy_reason']) ? 'is-invalid' : '' ?>"
                          placeholder="<?= e(__('req_reason_placeholder')) ?>"
                          required
                          aria-invalid="<?= !empty($errors['proxy_reason']) ? 'true' : 'false' ?>"
                          <?= !empty($errors['proxy_reason']) ? 'aria-describedby="err_proxy_reason"' : '' ?>><?= e($old['proxy_reason'] ?? '') ?></textarea>
                <?php if (!empty($errors['proxy_reason'])): ?>
                  <div id="err_proxy_reason" class="req-field-error" role="alert">
                    ⚠️ <?= e(is_array($errors['proxy_reason']) ? reset($errors['proxy_reason']) : $errors['proxy_reason']) ?>
                  </div>
                <?php endif; ?>
              </div>

              <div class="req-form-group">
                <label class="req-form-label" for="special_supplications"><?= e(__('req_supplications_label')) ?></label>
                <textarea name="special_supplications"
                          id="special_supplications"
                          rows="3"
                          class="req-form-control"
                          placeholder="<?= e(__('req_supplications_placeholder')) ?>"><?= e($old['special_supplications'] ?? '') ?></textarea>
              </div>

              <div class="req-form-group" style="background:var(--bg-muted, #F8FAF9); padding:1rem; border:1px solid var(--border-color, #DEE6E2); border-radius:8px;">
                <label style="display:flex; align-items:flex-start; gap:0.75rem; cursor:pointer;">
                  <input type="checkbox" name="pledge_single_beneficiary" id="pledge_single_beneficiary" value="1" <?= (!empty($old['pledge_single_beneficiary']) || empty($old)) ? 'checked' : '' ?> style="margin-top:0.3rem;" required>
                  <span style="font-size:0.9rem; font-weight:600; color:var(--primary, #0E4D34); line-height:1.6;">
                    <?= e(__('req_pledge_label')) ?>
                  </span>
                </label>
                <?php if (!empty($errors['pledge_single_beneficiary'])): ?>
                  <div class="req-field-error" role="alert" style="margin-top:0.5rem;">
                    ⚠️ <?= e(is_array($errors['pledge_single_beneficiary']) ? reset($errors['pledge_single_beneficiary']) : $errors['pledge_single_beneficiary']) ?>
                  </div>
                <?php endif; ?>
              </div>
            </div>

            <!-- STEP 4: Supporting Document Requirements & File Uploads -->
            <div class="req-wizard-panel" data-step="4">
              <div style="margin-bottom:1.5rem;">
                <h4 style="font-size:1.15rem; font-weight:700; color:var(--text-main); margin:0 0 0.35rem 0;">
                  📁 <?= e(__('req_docs_step_title')) ?>
                </h4>
                <p style="margin:0; font-size:0.88rem; color:var(--text-secondary); line-height:1.5;">
                  <?= e(__('req_docs_step_subtitle')) ?>
                </p>
              </div>

              <!-- Dynamic Condition Notice: Deceased -->
              <div id="noticeDocDeceased" style="background:var(--primary-light, #FAF6EB); border:1px solid #E2C068; border-radius:8px; padding:1.15rem; margin-bottom:1.5rem;">
                <div style="display:flex; align-items:center; gap:0.5rem; font-weight:700; color:#854D0E; margin-bottom:0.35rem;">
                  <span>🕌</span>
                  <span><?= e(__('req_docs_deceased_title')) ?></span>
                </div>
                <p style="margin:0; color:#713F12; font-size:0.88rem; line-height:1.6;">
                  <?= e(__('req_docs_deceased_notice')) ?>
                </p>
              </div>

              <!-- Dynamic Condition Notice: Unable -->
              <div id="noticeDocUnable" style="display:none; background:#EFF6FF; border:1px solid #93C5FD; border-radius:8px; padding:1.15rem; margin-bottom:1.5rem;">
                <div style="display:flex; align-items:center; gap:0.5rem; font-weight:700; color:#1E40AF; margin-bottom:0.35rem;">
                  <span>♿</span>
                  <span><?= e(__('req_docs_unable_title')) ?></span>
                </div>
                <p style="margin:0; color:#1E3A8A; font-size:0.88rem; line-height:1.6;">
                  <?= e(__('req_docs_unable_notice')) ?>
                </p>
              </div>

              <!-- Instructions & Security Notice -->
              <div style="background:var(--bg-muted, #F4F7F5); border:1px solid var(--border-color, #DEE6E2); border-radius:8px; padding:1rem 1.15rem; margin-bottom:1.75rem;">
                <div style="font-weight:600; color:var(--primary, #0E4D34); font-size:0.9rem; margin-bottom:0.25rem;">
                  ℹ️ <?= e(__('req_docs_upload_heading')) ?>
                </div>
                <p style="margin:0; color:var(--text-secondary); font-size:0.85rem; line-height:1.6;">
                  <?= e(__('req_docs_upload_instructions')) ?>
                </p>
              </div>

              <!-- PRIMARY UPLOAD CONTROLS (Condition-Toggled) -->
              <!-- 1A. Death Certificate (Visible when condition = deceased) -->
              <div id="doc_death_certificate_wrap" class="req-doc-upload-card" style="margin-bottom:1.5rem;">
                <div class="req-doc-upload-header">
                  <div>
                    <label class="req-doc-label" for="doc_death_certificate">
                      <?= e(__('req_doc_death_cert_label')) ?>
                      <span class="req-doc-badge req-doc-badge-required"><?= e(__('req_doc_required_badge')) ?></span>
                    </label>
                    <span class="req-doc-desc"><?= e(__('req_doc_death_cert_desc')) ?></span>
                  </div>
                </div>

                <div class="req-doc-dropzone" id="dropzone_death_certificate">
                  <input type="file"
                         name="doc_death_certificate"
                         id="doc_death_certificate"
                         class="req-file-input"
                         accept=".pdf,.jpg,.jpeg,.png,.webp"
                         aria-describedby="hint_death_certificate">
                  <div class="req-dropzone-content">
                    <div class="req-dropzone-icon" aria-hidden="true">📄</div>
                    <div class="req-dropzone-text">
                      <strong><?= e(__('req_doc_choose_file')) ?></strong>
                      <span><?= e(__('req_doc_dropzone_hint')) ?></span>
                    </div>
                  </div>
                </div>
                <div id="hint_death_certificate" class="req-form-hint"><?= e(__('req_doc_hint_max_size')) ?></div>
                <?php if (!empty($errors['doc_death_certificate'])): ?>
                  <div class="req-field-error" role="alert" style="margin-top:0.5rem;">
                    ⚠️ <?= e(is_array($errors['doc_death_certificate']) ? reset($errors['doc_death_certificate']) : $errors['doc_death_certificate']) ?>
                  </div>
                <?php endif; ?>

                <!-- Preview container -->
                <div id="preview_death_certificate" class="req-doc-preview" style="display:none;">
                  <div class="req-preview-icon">📎</div>
                  <div class="req-preview-meta">
                    <strong class="req-preview-name"></strong>
                    <span class="req-preview-size"></span>
                  </div>
                  <button type="button" class="btn btn-outline btn-sm req-btn-remove-doc" data-target="doc_death_certificate" aria-label="<?= e(__('req_doc_remove_file')) ?>">
                    ✕ <?= e(__('req_doc_remove_file')) ?>
                  </button>
                </div>
              </div>

              <!-- 1B. Medical Report (Visible when condition = unable) -->
              <div id="doc_medical_report_wrap" class="req-doc-upload-card" style="display:none; margin-bottom:1.5rem;">
                <div class="req-doc-upload-header">
                  <div>
                    <label class="req-doc-label" for="doc_medical_report">
                      <?= e(__('req_doc_medical_report_label')) ?>
                      <span class="req-doc-badge req-doc-badge-required"><?= e(__('req_doc_required_badge')) ?></span>
                    </label>
                    <span class="req-doc-desc"><?= e(__('req_doc_medical_report_desc')) ?></span>
                  </div>
                </div>

                <div class="req-doc-dropzone" id="dropzone_medical_report">
                  <input type="file"
                         name="doc_medical_report"
                         id="doc_medical_report"
                         class="req-file-input"
                         accept=".pdf,.jpg,.jpeg,.png,.webp"
                         aria-describedby="hint_medical_report">
                  <div class="req-dropzone-content">
                    <div class="req-dropzone-icon" aria-hidden="true">🏥</div>
                    <div class="req-dropzone-text">
                      <strong><?= e(__('req_doc_choose_file')) ?></strong>
                      <span><?= e(__('req_doc_dropzone_hint')) ?></span>
                    </div>
                  </div>
                </div>
                <div id="hint_medical_report" class="req-form-hint"><?= e(__('req_doc_hint_max_size')) ?></div>
                <?php if (!empty($errors['doc_medical_report'])): ?>
                  <div class="req-field-error" role="alert" style="margin-top:0.5rem;">
                    ⚠️ <?= e(is_array($errors['doc_medical_report']) ? reset($errors['doc_medical_report']) : $errors['doc_medical_report']) ?>
                  </div>
                <?php endif; ?>

                <!-- Preview container -->
                <div id="preview_medical_report" class="req-doc-preview" style="display:none;">
                  <div class="req-preview-icon">📎</div>
                  <div class="req-preview-meta">
                    <strong class="req-preview-name"></strong>
                    <span class="req-preview-size"></span>
                  </div>
                  <button type="button" class="btn btn-outline btn-sm req-btn-remove-doc" data-target="doc_medical_report" aria-label="<?= e(__('req_doc_remove_file')) ?>">
                    ✕ <?= e(__('req_doc_remove_file')) ?>
                  </button>
                </div>
              </div>

              <!-- OPTIONAL UPLOAD CONTROLS -->
              <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(280px, 1fr)); gap:1.25rem;">
                <!-- 2. Beneficiary ID Document (Optional) -->
                <div id="doc_beneficiary_id_wrap" class="req-doc-upload-card">
                  <div class="req-doc-upload-header">
                    <div>
                      <label class="req-doc-label" for="doc_beneficiary_id">
                        <?= e(__('req_doc_beneficiary_id_label')) ?>
                        <span class="req-doc-badge req-doc-badge-optional"><?= e(__('req_doc_optional_badge')) ?></span>
                      </label>
                      <span class="req-doc-desc"><?= e(__('req_doc_beneficiary_id_desc')) ?></span>
                    </div>
                  </div>

                  <div class="req-doc-dropzone" id="dropzone_beneficiary_id">
                    <input type="file"
                           name="doc_beneficiary_id"
                           id="doc_beneficiary_id"
                           class="req-file-input"
                           accept=".pdf,.jpg,.jpeg,.png,.webp"
                           aria-describedby="hint_beneficiary_id">
                    <div class="req-dropzone-content">
                      <div class="req-dropzone-icon" aria-hidden="true">🪪</div>
                      <div class="req-dropzone-text">
                        <strong><?= e(__('req_doc_choose_file')) ?></strong>
                        <span><?= e(__('req_doc_dropzone_hint')) ?></span>
                      </div>
                    </div>
                  </div>
                  <div id="hint_beneficiary_id" class="req-form-hint"><?= e(__('req_doc_hint_max_size')) ?></div>
                  <?php if (!empty($errors['doc_beneficiary_id'])): ?>
                    <div class="req-field-error" role="alert" style="margin-top:0.5rem;">
                      ⚠️ <?= e(is_array($errors['doc_beneficiary_id']) ? reset($errors['doc_beneficiary_id']) : $errors['doc_beneficiary_id']) ?>
                    </div>
                  <?php endif; ?>

                  <!-- Preview container -->
                  <div id="preview_beneficiary_id" class="req-doc-preview" style="display:none;">
                    <div class="req-preview-icon">📎</div>
                    <div class="req-preview-meta">
                      <strong class="req-preview-name"></strong>
                      <span class="req-preview-size"></span>
                    </div>
                    <button type="button" class="btn btn-outline btn-sm req-btn-remove-doc" data-target="doc_beneficiary_id" aria-label="<?= e(__('req_doc_remove_file')) ?>">
                      ✕ <?= e(__('req_doc_remove_file')) ?>
                    </button>
                  </div>
                </div>

                <!-- 3. Other Supporting Document (Optional) -->
                <div id="doc_other_wrap" class="req-doc-upload-card">
                  <div class="req-doc-upload-header">
                    <div>
                      <label class="req-doc-label" for="doc_other">
                        <?= e(__('req_doc_other_label')) ?>
                        <span class="req-doc-badge req-doc-badge-optional"><?= e(__('req_doc_optional_badge')) ?></span>
                      </label>
                      <span class="req-doc-desc"><?= e(__('req_doc_other_desc')) ?></span>
                    </div>
                  </div>

                  <div class="req-doc-dropzone" id="dropzone_other">
                    <input type="file"
                           name="doc_other"
                           id="doc_other"
                           class="req-file-input"
                           accept=".pdf,.jpg,.jpeg,.png,.webp"
                           aria-describedby="hint_other">
                    <div class="req-dropzone-content">
                      <div class="req-dropzone-icon" aria-hidden="true">📁</div>
                      <div class="req-dropzone-text">
                        <strong><?= e(__('req_doc_choose_file')) ?></strong>
                        <span><?= e(__('req_doc_dropzone_hint')) ?></span>
                      </div>
                    </div>
                  </div>
                  <div id="hint_other" class="req-form-hint"><?= e(__('req_doc_hint_max_size')) ?></div>
                  <?php if (!empty($errors['doc_other'])): ?>
                    <div class="req-field-error" role="alert" style="margin-top:0.5rem;">
                      ⚠️ <?= e(is_array($errors['doc_other']) ? reset($errors['doc_other']) : $errors['doc_other']) ?>
                    </div>
                  <?php endif; ?>

                  <!-- Preview container -->
                  <div id="preview_other" class="req-doc-preview" style="display:none;">
                    <div class="req-preview-icon">📎</div>
                    <div class="req-preview-meta">
                      <strong class="req-preview-name"></strong>
                      <span class="req-preview-size"></span>
                    </div>
                    <button type="button" class="btn btn-outline btn-sm req-btn-remove-doc" data-target="doc_other" aria-label="<?= e(__('req_doc_remove_file')) ?>">
                      ✕ <?= e(__('req_doc_remove_file')) ?>
                    </button>
                  </div>
                </div>
              </div>
            </div>

            <!-- STEP 5: Review & Final Confirmation -->
            <div class="req-wizard-panel <?= $initialStep === 5 ? 'active' : '' ?>" data-step="5">
              <h4 style="font-size:1.15rem; font-weight:700; color:var(--text-main); margin-bottom:1.25rem;">
                📋 <?= e(__('req_summary_heading')) ?>
              </h4>

              <div style="display:flex; flex-direction:column; gap:1.25rem; margin-bottom:1.5rem;">
                <!-- Section 1: Requester Information Summary -->
                <div style="background:var(--bg-muted, #F8FAF9); border:1px solid var(--border-color, #DEE6E2); border-radius:10px; padding:1.25rem;">
                  <h5 style="font-size:0.95rem; font-weight:700; color:var(--primary, #0E4D34); margin:0 0 1rem 0; display:flex; align-items:center; gap:0.5rem;">
                    <span>👤</span>
                    <span><?= e(__('req_section_requester')) ?></span>
                  </h5>
                  <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(220px, 1fr)); gap:1rem;">
                    <div>
                      <span style="font-size:0.8rem; color:var(--text-muted); display:block;"><?= e(__('auth_full_name_label')) ?></span>
                      <strong id="summary_req_name" style="font-size:0.95rem; color:var(--text-main);"><?= e($authUser['full_name'] ?? '—') ?></strong>
                    </div>
                    <div>
                      <span style="font-size:0.8rem; color:var(--text-muted); display:block;"><?= e(__('auth_email_label')) ?></span>
                      <strong id="summary_req_email" style="font-size:0.95rem; color:var(--text-main);"><?= e($authUser['email'] ?? '—') ?></strong>
                    </div>
                    <div>
                      <span style="font-size:0.8rem; color:var(--text-muted); display:block;"><?= e(__('auth_phone_label')) ?></span>
                      <strong id="summary_req_phone" style="font-size:0.95rem; color:var(--text-main);"><?= e($authUser['phone_number'] ?? '—') ?></strong>
                    </div>
                    <div>
                      <span style="font-size:0.8rem; color:var(--text-muted); display:block;"><?= e(__('auth_identity_number_label')) ?></span>
                      <strong id="summary_req_identity" style="font-size:0.95rem; color:var(--text-main);"><?= e($authUser['identity_number'] ?? '—') ?> (<?= e($authUser['identity_issuing_country_code'] ?? '') ?>)</strong>
                    </div>
                  </div>
                </div>

                <!-- Section 2: Beneficiary Information Summary -->
                <div style="background:var(--bg-muted, #F8FAF9); border:1px solid var(--border-color, #DEE6E2); border-radius:10px; padding:1.25rem;">
                  <h5 style="font-size:0.95rem; font-weight:700; color:var(--primary, #0E4D34); margin:0 0 1rem 0; display:flex; align-items:center; gap:0.5rem;">
                    <span>👥</span>
                    <span><?= e(__('req_section_beneficiary')) ?></span>
                  </h5>
                  <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(220px, 1fr)); gap:1rem;">
                    <div>
                      <span style="font-size:0.8rem; color:var(--text-muted); display:block;"><?= e(__('req_beneficiary_name_label')) ?></span>
                      <strong id="summary_b_name" style="font-size:1rem; color:var(--primary, #0E4D34);">—</strong>
                    </div>
                    <div>
                      <span style="font-size:0.8rem; color:var(--text-muted); display:block;"><?= e(__('req_beneficiary_condition_label')) ?></span>
                      <strong id="summary_b_condition" style="font-size:0.95rem; color:var(--text-main);">—</strong>
                    </div>
                    <div>
                      <span style="font-size:0.8rem; color:var(--text-muted); display:block;"><?= e(__('req_beneficiary_country_label')) ?></span>
                      <strong id="summary_b_country" style="font-size:0.95rem; color:var(--text-main);">—</strong>
                    </div>
                  </div>
                </div>

                <!-- Section 3: Request & Proxy Details Summary -->
                <div style="background:var(--bg-muted, #F8FAF9); border:1px solid var(--border-color, #DEE6E2); border-radius:10px; padding:1.25rem;">
                  <h5 style="font-size:0.95rem; font-weight:700; color:var(--primary, #0E4D34); margin:0 0 1rem 0; display:flex; align-items:center; gap:0.5rem;">
                    <span>📝</span>
                    <span><?= e(__('req_section_request_details')) ?></span>
                  </h5>
                  <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(220px, 1fr)); gap:1rem; margin-bottom:1rem;">
                    <div>
                      <span style="font-size:0.8rem; color:var(--text-muted); display:block;"><?= e(__('req_rel_label')) ?></span>
                      <strong id="summary_relationship" style="font-size:0.95rem; color:var(--text-main);">—</strong>
                    </div>
                    <div>
                      <span style="font-size:0.8rem; color:var(--text-muted); display:block;"><?= e(__('req_preferred_date_label')) ?></span>
                      <strong id="summary_period" style="font-size:0.95rem; color:var(--text-main);"><?= e($old['preferred_date'] ?? date('Y-m-d')) ?></strong>
                    </div>
                  </div>

                  <div style="margin-bottom:0.75rem;">
                    <span style="font-size:0.8rem; color:var(--text-muted); display:block;"><?= e(__('req_reason_label')) ?></span>
                    <p id="summary_reason" style="margin:0.25rem 0 0; font-size:0.92rem; color:var(--text-main); line-height:1.6;">—</p>
                  </div>

                  <div>
                    <span style="font-size:0.8rem; color:var(--text-muted); display:block;"><?= e(__('req_supplications_label')) ?></span>
                    <p id="summary_supplications" style="margin:0.25rem 0 0; font-size:0.92rem; color:var(--text-main); line-height:1.6;">—</p>
                  </div>
                </div>

                <!-- Section 4: Supporting Documents Summary -->
                <div style="background:var(--bg-muted, #F8FAF9); border:1px solid var(--border-color, #DEE6E2); border-radius:10px; padding:1.25rem;">
                  <h5 style="font-size:0.95rem; font-weight:700; color:var(--primary, #0E4D34); margin:0 0 0.85rem 0; display:flex; align-items:center; gap:0.5rem;">
                    <span>📁</span>
                    <span><?= e(__('req_section_documents')) ?></span>
                  </h5>
                  <div id="summary_documents_list" style="display:flex; flex-direction:column; gap:0.65rem;">
                    <!-- Dynamically populated by requester.js -->
                  </div>
                </div>
              </div>
            </div>

            <!-- Wizard Navigation Buttons -->
            <div class="req-wizard-nav">
              <button type="button" class="btn btn-outline btn-md" id="wizardPrevBtn" style="display:none;">
                <span style="display:inline-block; <?= current_direction() === 'ltr' ? 'transform:scaleX(-1);' : '' ?>">←</span> <?= e(__('req_btn_prev')) ?>
              </button>
              <div></div>
              <button type="button" class="btn btn-primary btn-md" id="wizardNextBtn">
                <?= e(__('req_btn_next')) ?> <span style="display:inline-block; <?= current_direction() === 'ltr' ? 'transform:scaleX(-1);' : '' ?>">→</span>
              </button>
              <button type="submit" class="btn btn-gold btn-md" id="wizardSubmitBtn" style="display:none; font-weight:700;" data-submitting-text="<?= e(__('req_submitting_btn')) ?>">
                ✅ <?= e(__('req_btn_submit')) ?>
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
