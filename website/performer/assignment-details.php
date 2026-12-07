<?php
/**
 * INABA (إنابة) — Performer Portal: Assignment Details & Ritual Execution Workspace
 * Modernized Enterprise-Grade Ritual Execution Workspace
 * Palette: Deep Emerald #0E4D34 | Forest #07291B | Gold #D4AF37 | Warm Ivory #FBF7EE
 * Strictly scoped to the authenticated approved performer (Auth::id()).
 */

require_once __DIR__ . '/../bootstrap.php';

// Strict Performer Authorization
$performerProfile = RequirePerformer::handle();
$userId = Auth::id();

$assignmentService = new PerformerAssignmentService();

// Resolve Assignment ID
$assignmentId = (int)($_POST['assignment_id'] ?? $_POST['id'] ?? $_GET['id'] ?? 0);
if ($assignmentId <= 0) {
    Session::flash('error', __('perf_err_not_owned'));
    header('Location: ' . url('performer/assignments.php'));
    exit;
}

// Check for AJAX/JSON request
$isAjax = (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest')
    || (!empty($_SERVER['HTTP_ACCEPT']) && str_contains(strtolower($_SERVER['HTTP_ACCEPT']), 'application/json'))
    || isset($_POST['ajax']);

// Handle POST Mutations (Accept / Decline / Start Execution / Steps / Evidences / Review)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        if ($isAjax) {
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(['success' => false, 'error' => __('auth_csrf_invalid')]);
            exit;
        }
        Session::flash('error', __('auth_csrf_invalid'));
        header('Location: ' . url('performer/assignment-details.php?id=' . $assignmentId));
        exit;
    }

    $action = trim((string)($_POST['performer_action'] ?? $_POST['action'] ?? ''));

    if ($action === 'accept') {
        $result = $assignmentService->acceptAssignment($assignmentId, $userId);
        if ($result['success']) {
            Session::flash('success', __('perf_msg_accept_success'));
        } else {
            Session::flash('error', __($result['error'] ?? 'perf_err_action_failed'));
        }
        header('Location: ' . url('performer/assignment-details.php?id=' . $assignmentId));
        exit;
    }

    if ($action === 'decline') {
        $result = $assignmentService->declineAssignment($assignmentId, $userId);
        if ($result['success']) {
            Session::flash('success', __('perf_msg_decline_success'));
        } else {
            Session::flash('error', __($result['error'] ?? 'perf_err_action_failed'));
        }
        header('Location: ' . url('performer/assignment-details.php?id=' . $assignmentId));
        exit;
    }

    if ($action === 'start_execution') {
        $result = $assignmentService->startExecution($assignmentId, $userId);
        if ($result['success']) {
            Session::flash('success', __('perf_msg_start_execution_success'));
        } else {
            $errCode = $result['error'] ?? 'perf_err_action_failed';
            $errMsg = __($errCode, $errCode);
            if ($errCode === 'perf_err_execution_date_not_reached' && !empty($result['approved_date'])) {
                $formattedDate = format_localized_date($result['approved_date'], current_locale());
                $errMsg = strtr(__('perf_err_execution_date_not_reached'), [':date' => $formattedDate]);
            }
            Session::flash('error', $errMsg);
        }
        header('Location: ' . url('performer/assignment-details.php?id=' . $assignmentId));
        exit;
    }

    if ($action === 'start_step') {
        $stepId = (int)($_POST['step_id'] ?? 0);
        $result = $assignmentService->startStep($assignmentId, $userId, $stepId);
        if ($result['success']) {
            Session::flash('success', __('perf_msg_start_step_success'));
        } else {
            Session::flash('error', __($result['error'] ?? 'perf_err_action_failed'));
        }
        header('Location: ' . url('performer/assignment-details.php?id=' . $assignmentId));
        exit;
    }

    if ($action === 'complete_step') {
        $stepId = (int)($_POST['step_id'] ?? 0);
        $notes  = trim((string)($_POST['performer_notes'] ?? ''));
        $file   = $_FILES['evidence_file'] ?? [];

        // If an evidence file was attached with step completion, upload and verify it first
        $hasFile = isset($file['error']) && $file['error'] !== UPLOAD_ERR_NO_FILE;
        if ($hasFile) {
            $caption = trim((string)($_POST['caption'] ?? ''));
            $uploadResult = $assignmentService->uploadEvidence($assignmentId, $userId, $stepId, $file, $caption);
            if (!$uploadResult['success']) {
                if ($isAjax) {
                    header('Content-Type: application/json; charset=utf-8');
                    echo json_encode(['success' => false, 'error' => __($uploadResult['error'] ?? 'perf_err_upload_failed')]);
                    exit;
                }
                Session::flash('error', __($uploadResult['error'] ?? 'perf_err_upload_failed'));
                header('Location: ' . url('performer/assignment-details.php?id=' . $assignmentId));
                exit;
            }
        }

        $result = $assignmentService->completeStep($assignmentId, $userId, $stepId, $notes);
        if ($isAjax) {
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode([
                'success' => $result['success'],
                'message' => $result['success'] ? __('perf_msg_complete_step_success') : __($result['error'] ?? 'perf_err_action_failed'),
                'reload'  => true,
            ]);
            exit;
        }

        if ($result['success']) {
            Session::flash('success', __('perf_msg_complete_step_success'));
        } else {
            Session::flash('error', __($result['error'] ?? 'perf_err_action_failed'));
        }
        header('Location: ' . url('performer/assignment-details.php?id=' . $assignmentId));
        exit;
    }

    if ($action === 'upload_evidence') {
        $stepId  = (int)($_POST['step_id'] ?? 0);
        $caption = trim((string)($_POST['caption'] ?? ''));
        $file    = $_FILES['evidence_file'] ?? [];

        if ($stepId <= 0) {
            if ($isAjax) {
                header('Content-Type: application/json; charset=utf-8');
                echo json_encode(['success' => false, 'error' => __('perf_err_step_not_found')]);
                exit;
            }
            Session::flash('error', __('perf_err_step_not_found'));
            header('Location: ' . url('performer/assignment-details.php?id=' . $assignmentId));
            exit;
        }

        if (!isset($file['error']) || $file['error'] === UPLOAD_ERR_NO_FILE) {
            if ($isAjax) {
                header('Content-Type: application/json; charset=utf-8');
                echo json_encode(['success' => false, 'error' => __('perf_err_no_file_selected')]);
                exit;
            }
            Session::flash('error', __('perf_err_no_file_selected'));
            header('Location: ' . url('performer/assignment-details.php?id=' . $assignmentId));
            exit;
        }

        $result = $assignmentService->uploadEvidence($assignmentId, $userId, $stepId, $file, $caption);
        if ($isAjax) {
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode([
                'success' => $result['success'],
                'message' => $result['success'] ? __('perf_msg_evidence_upload_success') : __($result['error'] ?? 'perf_err_action_failed'),
                'data'    => $result,
            ]);
            exit;
        }

        if ($result['success']) {
            Session::flash('success', __('perf_msg_evidence_upload_success'));
        } else {
            Session::flash('error', __($result['error'] ?? 'perf_err_action_failed'));
        }
        header('Location: ' . url('performer/assignment-details.php?id=' . $assignmentId));
        exit;
    }

    if ($action === 'submit_for_review') {
        $result = $assignmentService->submitExecutionForReview($assignmentId, $userId);
        if ($result['success']) {
            Session::flash('success', __('perf_msg_submit_review_success'));
        } else {
            Session::flash('error', __($result['error'] ?? 'perf_err_action_failed'));
        }
        header('Location: ' . url('performer/assignment-details.php?id=' . $assignmentId));
        exit;
    }

    if ($action === 'replace_rejected_evidence') {
        $evidenceId = (int)($_POST['evidence_id'] ?? 0);
        $caption    = trim((string)($_POST['caption'] ?? ''));
        $file       = $_FILES['evidence_file'] ?? $_FILES['replacement_file'] ?? [];

        if ($evidenceId <= 0) {
            Session::flash('error', __('perf_err_replacement_not_allowed'));
            header('Location: ' . url('performer/assignment-details.php?id=' . $assignmentId));
            exit;
        }

        $result = $assignmentService->replaceRejectedEvidence($assignmentId, $userId, $evidenceId, $file, $caption);
        if ($result['success']) {
            Session::flash('success', __('perf_msg_replacement_success'));
        } else {
            Session::flash('error', __($result['error'] ?? 'perf_err_replacement_failed'));
        }
        header('Location: ' . url('performer/assignment-details.php?id=' . $assignmentId));
        exit;
    }

    Session::flash('error', __('perf_err_invalid_action'));
    header('Location: ' . url('performer/assignment-details.php?id=' . $assignmentId));
    exit;
}

// Fetch Details for Authenticated Performer
$detailsData = $assignmentService->getAssignmentDetails($assignmentId, $userId);
if (!$detailsData) {
    Session::flash('error', __('perf_err_not_owned'));
    header('Location: ' . url('performer/assignments.php'));
    exit;
}

$assignment   = $detailsData['assignment'];
$stepProgress = $detailsData['step_progress'];
$executionGate = $detailsData['execution_gate'] ?? $assignmentService->evaluateExecutionGate($assignment);
$isExecutionUnlocked = !empty($executionGate['allowed']);
$executionWaitingReason = $executionGate['reason'] ?? '';
$approvedExecutionDate = $executionGate['approved_date'] ?? ($assignment['approved_execution_date'] ?? null);
$effectiveExecutionDate = $executionGate['effective_date'] ?? $approvedExecutionDate;
$daysRemaining = $executionGate['days_remaining'] ?? null;

$locale = current_locale();
$dir    = current_direction();

$pageTitle   = __('perf_details_title', 'تفاصيل الإسناد') . ' — ' . $assignment['request_number'];
$topbarTitle = __('perf_details_title', 'تفاصيل الإسناد');

$flashSuccess = Session::getFlash('success');
$flashError   = Session::getFlash('error');

$assignStatus = $assignment['assignment_status'];
$requestStatus = $assignment['request_status'];
$assignStatusLabel = assignment_status_name($assignStatus);
$assignStatusClass = 'perf-status-' . e($assignStatus);
$reqStatusLabel    = request_status_name($requestStatus);
$condLabel         = beneficiary_condition_name($assignment['beneficiary_condition'] ?? '');
$relLabel          = relationship_name($assignment['relationship_to_beneficiary'] ?? '');
$periodLabel       = preferred_execution_display($assignment['preferred_date'] ?? null, $assignment['preferred_period'] ?? null);

$beneficiaryCity        = !empty($assignment['beneficiary_city']) ? trim((string)$assignment['beneficiary_city']) : null;
$beneficiaryCountryCode = !empty($assignment['beneficiary_country']) ? trim((string)$assignment['beneficiary_country']) : null;
$beneficiaryCountryName = $beneficiaryCountryCode ? country_name_by_code($beneficiaryCountryCode) : null;

if ($beneficiaryCity && $beneficiaryCountryName) {
    $beneficiaryLocation = $beneficiaryCity . '، ' . $beneficiaryCountryName;
} elseif ($beneficiaryCity) {
    $beneficiaryLocation = $beneficiaryCity;
} elseif ($beneficiaryCountryName) {
    $beneficiaryLocation = $beneficiaryCountryName;
} else {
    $beneficiaryLocation = '—';
}

$allStepsCompleted = !empty($stepProgress) && count($stepProgress) >= 4;
$completedStepsCount = 0;
$hasRejectedEvidence = false;
$activeStep = null;
$nextStep = null;

// Determine step states, counts, and active step
foreach ($stepProgress as $idx => $sp) {
    $spStatus = $sp['step_status'] ?? 'pending';
    if ($spStatus === 'completed') {
        $completedStepsCount++;
    } else {
        $allStepsCompleted = false;
    }
    if ($spStatus === 'active' && $activeStep === null) {
        $activeStep = $sp;
        if (isset($stepProgress[$idx + 1])) {
            $nextStep = $stepProgress[$idx + 1];
        }
    }
    if (!empty($sp['evidences'])) {
        foreach ($sp['evidences'] as $ev) {
            if (($ev['verification_status'] ?? '') === 'rejected') {
                $hasRejectedEvidence = true;
            }
        }
    }
}

// If no step is active yet but execution is in progress, the first pending step is active
if ($activeStep === null && $assignStatus === 'in_progress') {
    foreach ($stepProgress as $idx => $sp) {
        if (($sp['step_status'] ?? '') === 'pending') {
            $activeStep = $sp;
            if (isset($stepProgress[$idx + 1])) {
                $nextStep = $stepProgress[$idx + 1];
            }
            break;
        }
    }
}

// Calculate progress percentage
$progressPercent = min(100, max(0, round(($completedStepsCount / 4) * 100)));

// Selected stage tab (default to active step or first step)
$selectedStageOrder = (int)($_GET['stage'] ?? ($activeStep ? $activeStep['step_order'] : 1));
if ($selectedStageOrder < 1 || $selectedStageOrder > 4) {
    $selectedStageOrder = 1;
}

// Resolve selected working step from step progress
$currentWorkingStep = null;
foreach ($stepProgress as $sp) {
    if ((int)($sp['step_order'] ?? 0) === $selectedStageOrder) {
        $currentWorkingStep = $sp;
        break;
    }
}
if (!$currentWorkingStep) {
    $currentWorkingStep = $activeStep ?: ($stepProgress[0] ?? null);
}

$currentWorkingOrder = (int)($currentWorkingStep['step_order'] ?? 1);
$currentWorkingId = (int)($currentWorkingStep['step_id'] ?? 1);
$currentWorkingName = canonical_umrah_step_name($currentWorkingOrder) ?: (($locale === 'ar') ? ($currentWorkingStep['step_name_ar'] ?? '') : ($currentWorkingStep['step_name_en'] ?? ''));
$currentWorkingDesc = $currentWorkingStep['step_description'] ?? '';
$currentWorkingEvidences = $currentWorkingStep['evidences'] ?? [];
$isCurrentWorkingActive = (($currentWorkingStep['step_status'] ?? '') === 'active');
$isCurrentWorkingCompleted = (($currentWorkingStep['step_status'] ?? '') === 'completed');

// Can performer upload / execute on current working step?
$canUploadCurrent = ($isCurrentWorkingActive && $assignStatus === 'in_progress' && $requestStatus === 'in_progress');

// Canonical instructions list
$canonicalStepInstructions = [
    1 => [
        __('perf_step1_inst_1', 'الحضور الفعلي في الميقات المكاني المحدد قبل التلفظ بالنية.'),
        __('perf_step1_inst_2', 'التلفظ بالنية بصوت مسموع: "لبيك اللهم عمرة عن ' . e($assignment['beneficiary_name']) . '".'),
        __('perf_step1_inst_3', 'ارتداء ملابس الإحرام والتلبية ورفع توثيق مرئي أو صوتي واضح يثبت ذلك من الميقات.')
    ],
    2 => [
        __('perf_step2_inst_1', 'بدء الطواف بمحاذاة الحجر الأسود واستقبال الكعبة المشرفة مع استمرار الطهارة.'),
        __('perf_step2_inst_2', 'إتمام سبعة أشواط متتالية والدعاء للمستفيد بالأدعية الموصى بها طوال الطواف.'),
        __('perf_step2_inst_3', 'رفع دليل التوثيق الميداني من صحن المطاف بعد الفراغ من الطواف وصلاة الركعتين.')
    ],
    3 => [
        __('perf_step3_inst_1', 'الصعود إلى الصفا وبدء السعي لسبعة أشواط تنتهي عند المروة وفق السنة النبوية.'),
        __('perf_step3_inst_2', 'الدعاء بالأدعية المأثورة على الصفا والمروة والتضرع للمستفيد بالاسم.'),
        __('perf_step3_inst_3', 'رفع إثبات التوثيق المرئي في المسعى فور الانتهاء من الأشواط السبعة.')
    ],
    4 => [
        __('perf_step4_inst_1', 'حلق شعر الرأس أو تقصيره بالكامل للرجال، أو أخذ قيد أنملة للنساء للتحلل الكامل.'),
        __('perf_step4_inst_2', 'إتمام نسك العمرة كاملاً وسؤال الله القبول وإهداء الثواب للمستفيد.'),
        __('perf_step4_inst_3', 'رفع التوثيق الختامي المؤكد للتحلل لإرسال كامل الملف للمراجعة الإدارية والاعتماد.')
    ]
];

$instructionsList = $canonicalStepInstructions[$currentWorkingOrder] ?? [];
?>
<!DOCTYPE html>
<html lang="<?= e($locale) ?>" dir="<?= e($dir) ?>" data-theme="light">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= e($pageTitle) ?></title>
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
  <link rel="stylesheet" href="<?= asset_url('css/performer.css') ?>">
</head>

<body class="perf-body">
  <div class="perf-layout">
    <!-- Dedicated Performer Sidebar -->
    <?php require __DIR__ . '/includes/sidebar.php'; ?>

    <div class="perf-main">
      <!-- Dedicated Performer Topbar -->
      <?php require __DIR__ . '/includes/topbar.php'; ?>

      <main class="perf-content" id="mainContent">
        <!-- Breadcrumb Navigation Bar -->
        <nav class="perf-breadcrumb-bar" aria-label="<?= e(__('breadcrumb', 'مسار التنقل')) ?>" style="margin-bottom: 1.25rem;">
          <div class="perf-breadcrumb-list">
            <a href="<?= url('performer/dashboard.php') ?>" class="perf-breadcrumb-link" title="<?= e(__('nav_dashboard', 'الرئيسية')) ?>">
              <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"></path>
                <polyline points="9 22 9 12 15 12 15 22"></polyline>
              </svg>
            </a>
            <span class="perf-breadcrumb-sep"><?= ($dir === 'rtl') ? '‹' : '›' ?></span>
            <a href="<?= url('performer/assignments.php') ?>" class="perf-breadcrumb-link">
              <?= e(__('nav_assignments', 'إسناداتي')) ?>
            </a>
            <span class="perf-breadcrumb-sep"><?= ($dir === 'rtl') ? '‹' : '›' ?></span>
            <span class="perf-breadcrumb-link" style="color: var(--perf-text-muted);">
              <?= e($assignment['request_number']) ?>
            </span>
            <span class="perf-breadcrumb-sep"><?= ($dir === 'rtl') ? '‹' : '›' ?></span>
            <span class="perf-breadcrumb-current" aria-current="page">
              <?= e(__('nav_umrah_stages', 'مراحل ومناسك العمرة')) ?>
            </span>
          </div>
        </nav>

        <!-- Flash Feedback Notifications -->
        <?php if ($flashSuccess): ?>
          <div class="perf-alert perf-alert-success" role="alert" style="margin-bottom: 1.5rem;">
            <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
              <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path>
              <polyline points="22 4 12 14.01 9 11.01"></polyline>
            </svg>
            <span><?= e(__($flashSuccess, $flashSuccess)) ?></span>
          </div>
        <?php endif; ?>

        <?php if ($flashError): ?>
          <div class="perf-alert perf-alert-error" role="alert" style="margin-bottom: 1.5rem;">
            <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
              <circle cx="12" cy="12" r="10"></circle>
              <line x1="12" y1="8" x2="12" y2="12"></line>
              <line x1="12" y1="16" x2="12.01" y2="16"></line>
            </svg>
            <span><?= e(__($flashError, $flashError)) ?></span>
          </div>
        <?php endif; ?>

        <!-- 1. REFINED EXECUTIVE OVERVIEW CARD -->
        <header class="perf-exec-header-card" aria-label="<?= e(__('perf_sec_overview', 'بيانات الإسناد')) ?>">
          <!-- Top Row: Tracking & Status Metadata + Back Navigation Link -->
          <div class="perf-exec-top-bar">
            <div class="perf-exec-header-meta-row">
              <span class="perf-exec-req-badge">
                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                  <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
                  <polyline points="14 2 14 8 20 8"></polyline>
                </svg>
                <span><?= e($assignment['request_number']) ?></span>
              </span>

              <span class="perf-status-pill <?= $assignStatusClass ?>">
                <?php if ($assignStatus === 'in_progress'): ?>
                  <span class="perf-pulse-dot" aria-hidden="true" style="display:inline-block; width:8px; height:8px; border-radius:50%; background:#10B981; animation:perfPulseDot 1.5s infinite;"></span>
                <?php elseif ($assignStatus === 'completed'): ?>
                  <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="20 6 9 17 4 12"></polyline></svg>
                <?php endif; ?>
                <span><?= e($assignStatusLabel) ?></span>
              </span>

              <?php if ($assignStatus === 'accepted' && !$isExecutionUnlocked): ?>
                <span class="perf-status-pill" style="background: rgba(217, 119, 6, 0.12); color: #B45309; border: 1px solid rgba(217, 119, 6, 0.3);">
                  <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="4" width="18" height="18" rx="2" ry="2"></rect><line x1="16" y1="2" x2="16" y2="6"></line><line x1="8" y1="2" x2="8" y2="6"></line><line x1="3" y1="10" x2="21" y2="10"></line></svg>
                  <span><?= !empty($effectiveExecutionDate) ? e(__('perf_waiting_for_execution_date', 'بانتظار موعد التنفيذ')) : e(__('perf_awaiting_admin_date_confirmation', 'بانتظار اعتماد موعد التنفيذ')) ?></span>
                </span>
              <?php endif; ?>

              <?php if (!empty($effectiveExecutionDate)): ?>
                <?php $formattedExecDate = format_localized_date($effectiveExecutionDate, $locale); ?>
                <span style="font-size: 0.8rem; font-weight: 700; color: #065F46; background: rgba(16, 185, 129, 0.12); border: 1px solid rgba(16, 185, 129, 0.3); border-radius: 6px; padding: 2px 10px; display: inline-flex; align-items: center; gap: 4px;">
                  <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="4" width="18" height="18" rx="2" ry="2"></rect><line x1="16" y1="2" x2="16" y2="6"></line><line x1="8" y1="2" x2="8" y2="6"></line><line x1="3" y1="10" x2="21" y2="10"></line></svg>
                  <span><?= e(__('perf_approved_execution_date', 'موعد التنفيذ المعتمد')) ?>: <?= e($formattedExecDate) ?></span>
                </span>
              <?php elseif (!empty($assignment['preferred_date'])): ?>
                <?php $formattedPrefDate = format_localized_date($assignment['preferred_date'], $locale); ?>
                <span style="font-size: 0.8rem; font-weight: 600; color: #92400E; background: rgba(245, 158, 11, 0.12); border: 1px solid rgba(245, 158, 11, 0.3); border-radius: 6px; padding: 2px 10px; display: inline-flex; align-items: center; gap: 4px;">
                  <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"></circle><polyline points="12 6 12 12 16 14"></polyline></svg>
                  <span><?= e(__('perf_awaiting_admin_date_confirmation', 'بانتظار اعتماد موعد التنفيذ')) ?>: <?= e($formattedPrefDate) ?></span>
                </span>
              <?php elseif (!empty($assignment['preferred_period'])): ?>
                <span style="font-size: 0.8rem; font-weight: 600; color: var(--perf-text-muted); background: var(--perf-surface-subtle); border: 1px solid var(--perf-border-card); border-radius: 6px; padding: 2px 8px;">
                  <?= e(preferred_period_name($assignment['preferred_period'])) ?>
                </span>
              <?php endif; ?>
            </div>

            <a href="<?= url('performer/assignments.php') ?>" class="perf-btn-reset perf-btn-back-link">
              <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <?php if ($dir === 'rtl'): ?>
                  <polyline points="9 18 15 12 9 6"></polyline>
                <?php else: ?>
                  <polyline points="15 18 9 12 15 6"></polyline>
                <?php endif; ?>
              </svg>
              <span><?= e(__('perf_btn_back_to_list', 'العودة للإسنادات')) ?></span>
            </a>
          </div>

          <!-- Middle: Beneficiary Title & Guidelines -->
          <div class="perf-exec-main-info">
            <h1 class="perf-exec-title">
              <span><?= e(__('perf_lbl_umrah_execution_for', 'تنفيذ مناسك العمرة بالإنابة عن')) ?>:</span>
              <span style="color: var(--perf-emerald-primary); font-weight: 900;"><?= e($assignment['beneficiary_name']) ?></span>
              <?php if (!empty($condLabel)): ?>
                <span style="font-size: 0.82rem; font-weight: 700; color: #9F8246; background: rgba(197, 168, 105, 0.15); border: 1px solid rgba(197, 168, 105, 0.3); border-radius: 6px; padding: 2px 8px;">
                  <?= e($condLabel) ?>
                </span>
              <?php endif; ?>
            </h1>

            <p class="perf-exec-guideline-desc">
              <?= e(__('perf_execution_guideline_desc', 'قم بتنفيذ مراحل مناسك العمرة بالترتيب الشرعي، وارفع أدلة التوثيق الميدانية لكل مرحلة بدقة لضمان الاعتماد السريع.')) ?>
            </p>
          </div>

          <!-- Bottom: Structured 4-Metric Grid (Eliminates Empty Space) -->
          <div class="perf-exec-meta-grid">
            <div class="perf-exec-stat-chip">
              <div class="perf-exec-stat-icon">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                  <rect x="3" y="4" width="18" height="18" rx="2" ry="2"></rect>
                  <line x1="16" y1="2" x2="16" y2="6"></line>
                  <line x1="8" y1="2" x2="8" y2="6"></line>
                  <line x1="3" y1="10" x2="21" y2="10"></line>
                </svg>
              </div>
              <div class="perf-exec-stat-texts">
                <span class="perf-exec-stat-lbl"><?= e(__('perf_th_assigned_date', 'تاريخ الإسناد')) ?></span>
                <span class="perf-exec-stat-val"><?= e(format_date($assignment['assigned_at'])) ?></span>
              </div>
            </div>

            <div class="perf-exec-stat-chip">
              <div class="perf-exec-stat-icon">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                  <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path>
                  <circle cx="9" cy="7" r="4"></circle>
                  <path d="M23 21v-2a4 4 0 0 0-3-3.87"></path>
                  <path d="M16 3.13a4 4 0 0 1 0 7.75"></path>
                </svg>
              </div>
              <div class="perf-exec-stat-texts">
                <span class="perf-exec-stat-lbl"><?= e(__('relationship_label', 'صلة القرابة')) ?></span>
                <span class="perf-exec-stat-val"><?= e($relLabel ?: '—') ?></span>
              </div>
            </div>

            <div class="perf-exec-stat-chip">
              <div class="perf-exec-stat-icon">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                  <path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"></path>
                  <circle cx="12" cy="10" r="3"></circle>
                </svg>
              </div>
              <div class="perf-exec-stat-texts">
                <span class="perf-exec-stat-lbl"><?= e(__('perf_lbl_city_country', 'المدينة والدولة')) ?></span>
                <span class="perf-exec-stat-val"><?= e($beneficiaryLocation) ?></span>
              </div>
            </div>

            <div class="perf-exec-stat-chip">
              <div class="perf-exec-stat-icon">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                  <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path>
                  <circle cx="12" cy="7" r="4"></circle>
                </svg>
              </div>
              <div class="perf-exec-stat-texts">
                <span class="perf-exec-stat-lbl"><?= e(__('perf_sec_requester', 'مقدم الطلب')) ?></span>
                <span class="perf-exec-stat-val"><?= e($assignment['requester_name'] ?? '—') ?></span>
              </div>
            </div>
          </div>
        </header>

        <!-- 2. STAGE PROGRESS STEPPER (4 Canonical Stages) -->
        <section class="perf-exec-stepper-card" aria-label="<?= e(__('perf_lbl_umrah_steps', 'مناسك العمرة')) ?>">
          <div class="perf-stepper-header-row">
            <div class="perf-stepper-title-wrap">
              <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="var(--perf-emerald-primary)" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <circle cx="12" cy="12" r="10"></circle>
                <polyline points="12 6 12 12 16 14"></polyline>
              </svg>
              <h2><?= e(__('perf_lbl_stages_stepper_title', 'المراحل الشرعية لمناسك العمرة')) ?></h2>
            </div>

            <div class="perf-progress-summary-badge">
              <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path>
                <polyline points="22 4 12 14.01 9 11.01"></polyline>
              </svg>
              <span><?= $completedStepsCount ?> / 4 <?= e(__('perf_lbl_steps_completed_text', 'مراحل مكتملة')) ?> (<?= $progressPercent ?>%)</span>
            </div>
          </div>

          <!-- Overall Continuous Progress Bar -->
          <div class="perf-overall-progress-bar-wrap" role="progressbar" aria-valuenow="<?= $progressPercent ?>" aria-valuemin="0" aria-valuemax="100">
            <div class="perf-overall-progress-bar-fill" style="width: <?= $progressPercent ?>%;"></div>
          </div>

          <!-- The 4 Stage Interactive Tabs -->
          <div class="perf-stages-stepper">
            <?php for ($i = 0; $i < 4; $i++): ?>
              <?php
                $st = $stepProgress[$i] ?? null;
                $stOrder = $i + 1;
                $stStatus = (string)($st['step_status'] ?? 'pending');
                $stVerified = !empty($st['supervisor_verified_at']);
                $stName = canonical_umrah_step_name($stOrder);
                $stEvidencesCount = !empty($st['evidences']) ? count($st['evidences']) : 0;

                $isStCompleted = ($stStatus === 'completed');
                $isStActive = ($stStatus === 'active');
                $isStPending = ($stStatus === 'pending');
                $isTabSelected = ($stOrder === $currentWorkingOrder);

                $tabClass = '';
                if ($isStCompleted) {
                    $tabClass .= ' is-completed';
                } elseif ($isStActive) {
                    $tabClass .= ' is-active-execution';
                } else {
                    $tabClass .= ' is-pending';
                }
                if ($isTabSelected) {
                    $tabClass .= ' is-active-tab';
                }
              ?>
              <a href="<?= url('performer/assignment-details.php?id=' . $assignmentId . '&stage=' . $stOrder) ?>" class="perf-stage-tab-btn <?= $tabClass ?>" aria-current="<?= $isTabSelected ? 'step' : 'false' ?>">
                <div class="perf-stage-tab-top">
                  <div class="perf-stage-num-badge">
                    <?php if ($isStCompleted): ?>
                      <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <polyline points="20 6 9 17 4 12"></polyline>
                      </svg>
                    <?php else: ?>
                      <?= $stOrder ?>
                    <?php endif; ?>
                  </div>

                  <span style="font-size: 0.74rem; font-weight: 700; padding: 2px 7px; border-radius: 4px; <?= $isStCompleted ? 'background:rgba(16,185,129,0.1); color:#059669;' : ($isStActive ? 'background:rgba(212,175,55,0.18); color:#9F8246;' : 'background:var(--perf-surface-card); color:var(--perf-text-muted);') ?>">
                    <?php if ($isStCompleted): ?>
                      <?= e(__('status_completed', 'مكتملة')) ?>
                    <?php elseif ($isStActive): ?>
                      <?= e(__('status_in_progress', 'قيد التنفيذ')) ?>
                    <?php else: ?>
                      <?= e(__('status_pending', 'بانتظار التنفيذ')) ?>
                    <?php endif; ?>
                  </span>
                </div>

                <div class="perf-stage-tab-name"><?= e($stName) ?></div>

                <div class="perf-stage-tab-sub">
                  <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <rect x="3" y="3" width="18" height="18" rx="2" ry="2"></rect>
                    <circle cx="8.5" cy="8.5" r="1.5"></circle>
                    <polyline points="21 15 16 10 5 21"></polyline>
                  </svg>
                  <span><?= $stEvidencesCount ?> <?= e(__('perf_lbl_evidences_count', 'أدلة مرفوعة')) ?></span>
                </div>
              </a>
            <?php endfor; ?>
          </div>
        </section>

        <!-- PRE-EXECUTION CALLOUTS (Assigned / Accepted) -->
        <?php if ($assignStatus === 'assigned'): ?>
          <section class="perf-card" style="margin-bottom: 1.75rem; text-align: center; padding: 2.5rem 1.5rem; border: 2px dashed #C5A869; border-radius: 18px;">
            <div style="width: 56px; height: 56px; border-radius: 50%; background: rgba(197, 168, 105, 0.15); color: #9F8246; display: flex; align-items: center; justify-content: center; margin: 0 auto 1rem;">
              <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
                <polyline points="14 2 14 8 20 8"></polyline>
              </svg>
            </div>
            <h3 style="margin: 0 0 0.5rem; font-size: 1.35rem; font-weight: 800; color: var(--perf-text-main);">
              <?= e(__('perf_assigned_callout_title', 'طلب إسناد جديد بانتظار استجابتك')) ?>
            </h3>
            <p style="margin: 0 auto 1.5rem; font-size: 0.95rem; color: var(--perf-text-muted); max-width: 600px; line-height: 1.6;">
              <?= e(__('perf_assigned_callout_desc', 'يرجى مراجعة تفاصيل الطلب والمستفيد والأدعية المخصصة، ثم تأكيد قبول التكليف لبدء تنفيذ مناسك العمرة أو الاعتذار عن التنفيذ.')) ?>
            </p>
            <div style="display: flex; gap: 1rem; justify-content: center; flex-wrap: wrap;">
              <form method="POST" action="<?= url('performer/assignment-details.php') ?>">
                <?= csrf_field() ?>
                <input type="hidden" name="id" value="<?= (int)$assignment['assignment_id'] ?>">
                <input type="hidden" name="action" value="accept">
                <button type="submit" class="perf-btn-action-accept perf-action-trigger" data-confirm-title="<?= e(__('perf_confirm_accept_title')) ?>" data-confirm-msg="<?= e(__('perf_confirm_accept_msg')) ?>" data-is-danger="false" style="padding: 0.85rem 2.25rem; font-size: 1rem; font-weight: 800;">
                  <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="20 6 9 17 4 12"></polyline></svg>
                  <span><?= e(__('perf_btn_accept', 'قبول التكليف الميداني')) ?></span>
                </button>
              </form>
              <form method="POST" action="<?= url('performer/assignment-details.php') ?>">
                <?= csrf_field() ?>
                <input type="hidden" name="id" value="<?= (int)$assignment['assignment_id'] ?>">
                <input type="hidden" name="action" value="decline">
                <button type="submit" class="perf-btn-action-decline perf-action-trigger" data-confirm-title="<?= e(__('perf_confirm_decline_title')) ?>" data-confirm-msg="<?= e(__('perf_confirm_decline_msg')) ?>" data-is-danger="true" style="padding: 0.85rem 2.25rem; font-size: 1rem; font-weight: 800;">
                  <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><line x1="18" y1="6" x2="6" y2="18"></line><line x1="6" y1="6" x2="18" y2="18"></line></svg>
                  <span><?= e(__('perf_btn_decline', 'الاعتذار عن التكليف')) ?></span>
                </button>
              </form>
            </div>
          </section>

        <?php elseif ($assignStatus === 'accepted' && $requestStatus === 'performer_assigned'): ?>
          <?php if (!$isExecutionUnlocked): ?>
            <?php if (!empty($effectiveExecutionDate)): ?>
              <?php 
                $formattedExecDate = format_localized_date($effectiveExecutionDate, $locale);
                $countdownText = match (true) {
                    $daysRemaining === 1 => __('perf_days_remaining_one', 'متبقي يوم واحد (غداً)'),
                    $daysRemaining > 1   => strtr(__('perf_days_remaining', 'متبقي :count أيام'), [':count' => (string)$daysRemaining]),
                    default              => __('perf_days_remaining_today', 'اليوم موعد التنفيذ'),
                };
              ?>
              <section class="perf-card" style="margin-bottom: 1.75rem; text-align: center; padding: 2.5rem 1.5rem; border: 2px solid #D97706; border-radius: 18px; background: rgba(217, 119, 6, 0.04);">
                <div style="width: 56px; height: 56px; border-radius: 50%; background: rgba(217, 119, 6, 0.12); color: #D97706; display: flex; align-items: center; justify-content: center; margin: 0 auto 1rem;">
                  <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <rect x="3" y="4" width="18" height="18" rx="2" ry="2"></rect>
                    <line x1="16" y1="2" x2="16" y2="6"></line>
                    <line x1="8" y1="2" x2="8" y2="6"></line>
                    <line x1="3" y1="10" x2="21" y2="10"></line>
                  </svg>
                </div>
                <div style="display: inline-flex; align-items: center; gap: 0.5rem; background: rgba(217, 119, 6, 0.12); color: #B45309; padding: 4px 14px; border-radius: 20px; font-weight: 700; font-size: 0.85rem; margin-bottom: 0.75rem;">
                  <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"></circle><polyline points="12 6 12 12 16 14"></polyline></svg>
                  <span><?= e(__('perf_waiting_for_execution_date', 'بانتظار موعد التنفيذ')) ?></span>
                  <span>•</span>
                  <span><?= e($countdownText) ?></span>
                </div>
                <h3 style="margin: 0 0 0.5rem; font-size: 1.35rem; font-weight: 800; color: var(--perf-text-main);">
                  <?= e(__('perf_execution_locked_banner_title', 'مناسك العمرة مقفلة حتى حلول موعد التنفيذ المعتمد')) ?>
                </h3>
                <p style="margin: 0 auto 1.5rem; font-size: 0.95rem; color: var(--perf-text-muted); max-width: 650px; line-height: 1.6;">
                  <?= e(strtr(__('perf_execution_locked_banner_desc', 'تم قبول الإسناد بنجاح. موعد التنفيذ المعتمد هو :date (بتوقيت مكة المكرمة). يمكنك مراجعة تفاصيل التكليف وأدعية المستفيد، وسيُتاح تفعيل مسار المناسك وبدء المرحلة الأولى فور حلول هذا التاريخ.'), [':date' => $formattedExecDate])) ?>
                </p>
                <div style="display: inline-flex; flex-direction: column; align-items: center; gap: 0.5rem;">
                  <button type="button" class="perf-btn-action-start" disabled style="opacity: 0.55; cursor: not-allowed; filter: grayscale(1); padding: 0.95rem 2.75rem; font-size: 1.05rem; font-weight: 800; margin: 0 auto; pointer-events: none;">
                    <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                      <rect x="3" y="11" width="18" height="11" rx="2" ry="2"></rect>
                      <path d="M7 11V7a5 5 0 0 1 10 0v4"></path>
                    </svg>
                    <span><?= e(__('perf_waiting_for_execution_date', 'بانتظار موعد التنفيذ')) ?></span>
                  </button>
                  <span style="font-size: 0.8rem; color: var(--perf-text-muted);">
                    يتم تفعيل وإتاحة التنفيذ تلقائياً عند حلول موعد العمرة بتوقيت مكة المكرمة (Asia/Riyadh).
                  </span>
                </div>
              </section>
            <?php else: ?>
              <section class="perf-card" style="margin-bottom: 1.75rem; text-align: center; padding: 2.5rem 1.5rem; border: 2px solid #6B7280; border-radius: 18px; background: rgba(107, 114, 128, 0.04);">
                <div style="width: 56px; height: 56px; border-radius: 50%; background: rgba(107, 114, 128, 0.12); color: #4B5563; display: flex; align-items: center; justify-content: center; margin: 0 auto 1rem;">
                  <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <circle cx="12" cy="12" r="10"></circle>
                    <polyline points="12 6 12 12 16 14"></polyline>
                  </svg>
                </div>
                <div style="display: inline-flex; align-items: center; gap: 0.5rem; background: rgba(107, 114, 128, 0.12); color: #374151; padding: 4px 14px; border-radius: 20px; font-weight: 700; font-size: 0.85rem; margin-bottom: 0.75rem;">
                  <span><?= e(__('perf_awaiting_admin_date_confirmation', 'بانتظار اعتماد موعد التنفيذ')) ?></span>
                </div>
                <h3 style="margin: 0 0 0.5rem; font-size: 1.35rem; font-weight: 800; color: var(--perf-text-main);">
                  <?= e(__('perf_awaiting_admin_date_confirmation', 'بانتظار اعتماد موعد التنفيذ من الإدارة')) ?>
                </h3>
                <p style="margin: 0 auto 1.5rem; font-size: 0.95rem; color: var(--perf-text-muted); max-width: 650px; line-height: 1.6;">
                  <?= e(__('perf_execution_awaiting_conf_banner_desc', 'تم قبول الإسناد بنجاح. موعد التنفيذ قيد الاعتماد الإداري من قِبل إدارة إنابة. سيتم إشعارك وتفعيل زر بدء التنفيذ فور اعتماد الموعد.')) ?>
                </p>
                <button type="button" class="perf-btn-action-start" disabled style="opacity: 0.55; cursor: not-allowed; filter: grayscale(1); padding: 0.95rem 2.75rem; font-size: 1.05rem; font-weight: 800; margin: 0 auto; pointer-events: none;">
                  <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <rect x="3" y="11" width="18" height="11" rx="2" ry="2"></rect>
                    <path d="M7 11V7a5 5 0 0 1 10 0v4"></path>
                  </svg>
                  <span><?= e(__('perf_awaiting_admin_date_confirmation', 'بانتظار اعتماد الموعد')) ?></span>
                </button>
              </section>
            <?php endif; ?>
          <?php else: ?>
            <section class="perf-card" style="margin-bottom: 1.75rem; text-align: center; padding: 2.5rem 1.5rem; border: 2px solid #059669; border-radius: 18px; background: rgba(5, 150, 105, 0.03);">
              <div style="width: 56px; height: 56px; border-radius: 50%; background: rgba(5, 150, 105, 0.12); color: #059669; display: flex; align-items: center; justify-content: center; margin: 0 auto 1rem;">
                <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                  <polyline points="20 6 9 17 4 12"></polyline>
                </svg>
              </div>
              <h3 style="margin: 0 0 0.5rem; font-size: 1.35rem; font-weight: 800; color: var(--perf-text-main);">
                <?= !empty($effectiveExecutionDate) ? e(strtr(__('perf_execution_unlocked_banner_title', 'حل موعد التنفيذ المعتمد (:date)'), [':date' => format_localized_date($effectiveExecutionDate, $locale)])) : e(__('perf_status_notice_accepted', 'لقد قبلت هذا التكليف بنجاح')) ?>
              </h3>
              <p style="margin: 0 auto 1.5rem; font-size: 0.95rem; color: var(--perf-text-muted); max-width: 600px; line-height: 1.6;">
                <?= e(__('perf_lbl_ready_to_start_desc', 'عند وصولك إلى الميقات وبدء الاستعداد للإحرام، اضغط على الزر أدناه لبدء تفعيل مسار المناسك وتوثيق المرحلة الأولى.')) ?>
              </p>
              <form method="POST" action="<?= url('performer/assignment-details.php') ?>">
                <?= csrf_field() ?>
                <input type="hidden" name="id" value="<?= (int)$assignment['assignment_id'] ?>">
                <input type="hidden" name="action" value="start_execution">
                <button type="submit" class="perf-btn-action-start perf-action-trigger" data-confirm-title="<?= e(__('perf_btn_start_execution')) ?>" data-confirm-msg="<?= e(__('perf_msg_start_execution_success')) ?>" data-is-danger="false" style="padding: 0.95rem 2.75rem; font-size: 1.05rem; font-weight: 800; margin: 0 auto;">
                  <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <polygon points="5 3 19 12 5 21 5 3"></polygon>
                  </svg>
                  <span><?= e(__('perf_btn_start_execution', 'بدء تنفيذ مناسك العمرة')) ?></span>
                </button>
              </form>
            </section>
          <?php endif; ?>
        <?php endif; ?>

        <!-- ALL STEPS COMPLETED BANNER (4/4 Completed) -->
        <?php if ($allStepsCompleted && $requestStatus === 'in_progress' && $assignStatus === 'in_progress'): ?>
          <div class="perf-all-completed-banner" role="status" style="margin-bottom: 1.75rem;">
            <div class="perf-all-completed-icon">
              <svg width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path>
                <polyline points="22 4 12 14.01 9 11.01"></polyline>
              </svg>
            </div>
            <div style="flex: 1;">
              <h3 style="margin: 0; font-size: 1.2rem; font-weight: 900; color: #065F46;">
                <?= e(__('perf_lbl_all_steps_done_banner', 'تم إكمال جميع مناسك وأركان العمرة بنجاح.')) ?>
              </h3>
              <p style="margin: 0.35rem 0 0; font-size: 0.9rem; color: #047857; line-height: 1.5;">
                <?= e(__('perf_lbl_submit_for_review_hint', 'يرجى مراجعة كافة الأدلة المرفوعة أدناه، ثم الضغط على زر إرسال التوثيق للمراجعة الإدارية لبدء اعتماد التوثيق والشهادة.')) ?>
              </p>
            </div>
            <form method="POST" action="<?= url('performer/assignment-details.php?id=' . (int)$assignment['assignment_id']) ?>">
              <?= csrf_field() ?>
              <input type="hidden" name="id" value="<?= (int)$assignment['assignment_id'] ?>">
              <input type="hidden" name="assignment_id" value="<?= (int)$assignment['assignment_id'] ?>">
              <input type="hidden" name="action" value="submit_for_review">
              <input type="hidden" name="performer_action" value="submit_for_review">
              <button type="submit" class="perf-btn-action-submit perf-action-trigger" data-confirm-title="<?= e(__('perf_btn_submit_for_review')) ?>" data-confirm-msg="<?= e(__('perf_msg_submit_review_success')) ?>" data-is-danger="false" style="padding: 0.85rem 2rem; font-size: 1rem; font-weight: 800;">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                  <line x1="22" y1="2" x2="11" y2="13"></line>
                  <polygon points="22 2 15 22 11 13 2 9 22 2"></polygon>
                </svg>
                <span><?= e(__('perf_btn_submit_for_review', 'إرسال التوثيق للمراجعة الإدارية')) ?></span>
              </button>
            </form>
          </div>
        <?php endif; ?>

        <!-- DOCUMENTATION REVIEW READ-ONLY BANNER -->
        <?php if ($requestStatus === 'documentation_review'): ?>
          <div class="perf-notice-box" style="margin-bottom: 1.75rem; padding: 1.5rem; border-color: rgba(212, 175, 55, 0.45); background: rgba(212, 175, 55, 0.08); border-radius: 16px;">
            <svg class="perf-notice-icon" width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="#D4AF37" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
              <circle cx="12" cy="12" r="10"></circle>
              <line x1="12" y1="8" x2="12" y2="12"></line>
              <line x1="12" y1="16" x2="12.01" y2="16"></line>
            </svg>
            <div style="flex: 1;">
              <strong style="display: block; font-size: 1.05rem; font-weight: 800; color: #9F8246; margin-bottom: 0.3rem;">
                <?= e(__('perf_status_notice_doc_review', 'تم إرسال كامل توثيقات العمرة للمراجعة الإدارية.')) ?>
              </strong>
              <span style="font-size: 0.9rem; color: var(--perf-text-muted); line-height: 1.6;">
                <?= $hasRejectedEvidence ? e(__('perf_lbl_rejected_evidence_banner', 'يوجد أدلة توثيق مرفوضة تتطلب إعادة الرفع من قبلك أدناه.')) : e(__('perf_lbl_doc_review_readonly_desc', 'جميع مراحل المناسك مكتملة وحالياً قيد التدقيق النهائي من المشرف الإداري. سيتم إشعارك فور اعتماد شهادة الإنجاز.')) ?>
              </span>
            </div>
          </div>
        <?php endif; ?>

        <!-- 3. MAIN RITUAL WORKSPACE GRID (3 Columns: Info | Upload Panel | Evidence Gallery) -->
        <div class="perf-workspace-grid-v2">

          <!-- COLUMN 1: STAGE INFO & INSTRUCTIONS -->
          <div class="perf-card-v2">
            <div class="perf-card-v2-header">
              <div style="display: flex; align-items: center; gap: 0.5rem; flex-wrap: wrap;">
                <div class="perf-stage-current-pill" style="margin: 0;">
                  <span class="perf-stage-current-num"><?= $currentWorkingOrder ?></span>
                  <span><?= e(__('step_label', 'مرحلة')) ?> <?= $currentWorkingOrder ?> <?= e(__('perf_lbl_step_of', 'من 4')) ?></span>
                </div>
              </div>

              <?php
                $cwStatus = (string)($currentWorkingStep['step_status'] ?? 'pending');
                $isCwCompleted = ($cwStatus === 'completed');
                $isCwActive = ($cwStatus === 'active');
              ?>
              <span style="font-size: 0.78rem; font-weight: 800; padding: 3px 10px; border-radius: 6px; <?= $isCwCompleted ? 'background:rgba(16,185,129,0.12); color:#059669; border:1px solid rgba(16,185,129,0.3);' : ($isCwActive ? 'background:rgba(212,175,55,0.18); color:#9F8246; border:1px solid rgba(212,175,55,0.35);' : 'background:var(--perf-surface-subtle); color:var(--perf-text-muted); border:1px solid var(--perf-border-card);') ?>">
                <?= $isCwCompleted ? e(__('status_completed', 'مكتملة')) : ($isCwActive ? e(__('status_in_progress', 'قيد التنفيذ')) : e(__('status_pending', 'بانتظار التنفيذ'))) ?>
              </span>
            </div>

            <h2 style="margin: 0 0 0.5rem; font-size: 1.35rem; font-weight: 900; color: var(--perf-text-main); line-height: 1.3;">
              <?= e($currentWorkingName) ?>
            </h2>
            <p style="margin: 0 0 1.25rem; font-size: 0.88rem; color: var(--perf-text-muted); line-height: 1.6;">
              <?= e($currentWorkingDesc) ?>
            </p>

            <!-- Execution Instructions Checklist -->
            <div class="perf-info-box-blue" style="margin-bottom: 1.25rem;">
              <div class="perf-info-box-header" style="margin-bottom: 0.6rem;">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                  <circle cx="12" cy="12" r="10"></circle>
                  <line x1="12" y1="16" x2="12" y2="12"></line>
                  <line x1="12" y1="8" x2="12.01" y2="8"></line>
                </svg>
                <span style="font-size: 0.9rem; font-weight: 800;"><?= e(__('perf_lbl_stage_instructions', 'تعليمات وضوابط المرحلة')) ?></span>
              </div>
              <ul class="perf-info-box-list" style="margin: 0; padding-inline-start: 1.25rem; font-size: 0.85rem; line-height: 1.7;">
                <?php foreach ($instructionsList as $instItem): ?>
                  <li><?= e($instItem) ?></li>
                <?php endforeach; ?>
              </ul>
            </div>

            <!-- Beneficiary Special Supplications Highlight for this Stage -->
            <?php if (!empty($assignment['special_supplications'])): ?>
              <div style="background: rgba(197, 168, 105, 0.08); border: 1px solid rgba(197, 168, 105, 0.3); border-radius: 10px; padding: 0.85rem 1rem; margin-bottom: 1.25rem;">
                <div style="display: flex; align-items: center; gap: 0.45rem; font-size: 0.85rem; font-weight: 800; color: #9F8246; margin-bottom: 0.4rem;">
                  <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"></path>
                  </svg>
                  <span><?= e(__('perf_modal_special_supplications', 'الأدعية الموصى بها للمستفيد')) ?></span>
                </div>
                <p style="margin: 0; font-size: 0.85rem; line-height: 1.6; color: var(--perf-text-main); font-style: italic;">
                  "<?= e($assignment['special_supplications']) ?>"
                </p>
              </div>
            <?php endif; ?>

            <!-- Supervisor Notes Box -->
            <div class="perf-info-box-notes">
              <div class="perf-info-box-notes-header">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                  <path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"></path>
                </svg>
                <span><?= e(__('perf_lbl_supervisor_notes', 'ملاحظات المشرف الشرعي')) ?></span>
              </div>
              <?php
                $hasAnySupervisorNote = false;
                foreach ($currentWorkingEvidences as $chkEv) {
                    if (!empty($chkEv['rejection_notes'])) {
                        $hasAnySupervisorNote = true;
                        echo '<p class="perf-info-box-notes-text" style="color:#DC2626; font-weight:700; margin:0 0 0.4rem;"><strong>' . e(__('perf_lbl_rejection_reason', 'سبب الرفض')) . ':</strong> ' . e($chkEv['rejection_notes']) . '</p>';
                    }
                }
                if (!$hasAnySupervisorNote):
              ?>
                <p class="perf-info-box-notes-text" style="margin: 0;">
                  <?= e(__('perf_lbl_no_supervisor_notes', 'لا توجد ملاحظات حالياً لهذه المرحلة.')) ?>
                </p>
              <?php endif; ?>
            </div>
          </div>

          <!-- COLUMN 2: EVIDENCE UPLOAD PANEL (Standalone Form without Nested Tags) -->
          <div class="perf-card-v2">
            <div class="perf-card-v2-header">
              <h3 class="perf-card-v2-title">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                  <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path>
                  <polyline points="17 8 12 3 7 8"></polyline>
                  <line x1="12" y1="3" x2="12" y2="15"></line>
                </svg>
                <span><?= e(__('perf_lbl_upload_stage_evidence', 'رفع دليل إثبات المرحلة')) ?></span>
              </h3>
              <span style="font-size: 0.74rem; font-weight: 700; color: #9F8246; background: rgba(197, 168, 105, 0.15); padding: 2px 7px; border-radius: 4px;">
                20 MB <?= e(__('max_limit', 'كحد أقصى')) ?>
              </span>
            </div>

            <?php if ($canUploadCurrent): ?>
              <!-- Standalone Upload Form (clean, un-nested) -->
              <form id="evidenceUploadForm" method="POST" action="<?= url('performer/assignment-details.php?id=' . (int)$assignment['assignment_id']) ?>" enctype="multipart/form-data">
                <?= csrf_field() ?>
                <input type="hidden" name="id" value="<?= (int)$assignment['assignment_id'] ?>">
                <input type="hidden" name="assignment_id" value="<?= (int)$assignment['assignment_id'] ?>">
                <input type="hidden" name="step_id" value="<?= $currentWorkingId ?>">
                <input type="hidden" name="action" value="upload_evidence">
                <input type="hidden" name="performer_action" value="upload_evidence">

                <!-- Modern Drag-and-Drop Area -->
                <div class="perf-dropzone-v2" id="perfDropzoneBox" onclick="document.getElementById('evidence_file_main').click();" role="button" tabindex="0" aria-label="<?= e(__('perf_lbl_dropzone_title', 'اختر ملفاً أو اسحبه هنا')) ?>">
                  <div class="perf-dropzone-icon-v2">
                    <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                      <path d="M17.5 19H9a7 7 0 1 1 6.71-9h1.79a4.5 4.5 0 1 1 0 9Z"></path>
                      <polyline points="12 13 12 7 9 10"></polyline>
                      <polyline points="12 7 15 10"></polyline>
                    </svg>
                  </div>
                  <strong class="perf-dropzone-title" id="dropzoneLabel" style="font-size: 1rem;">
                    <?= e(__('perf_lbl_dropzone_title', 'اختر ملفاً أو اسحبه هنا')) ?>
                  </strong>
                  <span class="perf-dropzone-hint" style="font-size: 0.8rem; color: var(--perf-text-muted);">
                    <?= e(__('perf_lbl_dropzone_formats', 'الصيغ المدعومة: صور (JPG, PNG) أو فيديو (MP4, MOV) أو صوت (MP3, WAV)')) ?>
                  </span>
                </div>

                <!-- Hidden Single File Picker Input -->
                <input type="file" name="evidence_file" id="evidence_file_main" accept="image/jpeg,image/png,image/webp,video/mp4,video/webm,video/quicktime,audio/mpeg,audio/mp3,audio/wav,audio/x-m4a" style="display:none;" onchange="handleFileSelected(this)">

                <!-- Interactive Media Preview Card (Dynamically populated on selection) -->
                <div class="perf-file-preview-card" id="filePreviewCard">
                  <div class="perf-preview-media-container" id="previewMediaContainer">
                    <!-- Populated by JS -->
                  </div>
                  <div class="perf-preview-meta">
                    <div style="display: flex; flex-direction: column; min-width: 0;">
                      <span id="previewFileName" style="font-size: 0.85rem; font-weight: 700; color: var(--perf-text-main); word-break: break-all;"></span>
                      <span id="previewFileSize" style="font-size: 0.75rem; color: var(--perf-text-muted);"></span>
                    </div>
                    <button type="button" onclick="clearSelectedFile()" class="perf-btn-reset" style="color: #DC2626; font-size: 0.78rem; font-weight: 700; padding: 4px 8px; border-radius: 6px; background: rgba(220, 38, 38, 0.08); border: 1px solid rgba(220, 38, 38, 0.2); cursor: pointer;">
                      ✕ <?= e(__('cancel', 'إلغاء')) ?>
                    </button>
                  </div>
                </div>

                <!-- Real-time Upload Progress Bar -->
                <div class="perf-upload-progress-container" id="uploadProgressContainer">
                  <div class="perf-upload-progress-meta">
                    <span id="uploadProgressStatusText"><?= e(__('perf_upload_progress', 'جاري رفع الملف...')) ?></span>
                    <span id="uploadProgressPercentText">0%</span>
                  </div>
                  <div class="perf-upload-progress-track">
                    <div class="perf-upload-progress-fill" id="uploadProgressFill"></div>
                  </div>
                </div>

                <!-- Evidence Caption -->
                <div style="margin-top: 1rem; display: flex; flex-direction: column; gap: 0.35rem;">
                  <label for="evidence_caption_input" style="font-size: 0.82rem; font-weight: 700; color: var(--perf-text-muted);">
                    <?= e(__('perf_lbl_evidence_caption', 'وصف دليل التوثيق (اختياري)')) ?>
                  </label>
                  <input type="text" id="evidence_caption_input" name="caption" maxlength="255" placeholder="<?= e(__('perf_lbl_caption_example', 'مثال: التلفظ بنية العمرة والتلبية عند الميقات...')) ?>" class="perf-input-field">
                </div>

                <!-- Performer Execution Notes -->
                <div style="margin-top: 0.85rem; display: flex; flex-direction: column; gap: 0.35rem;">
                  <label for="performer_notes_input" style="font-size: 0.82rem; font-weight: 700; color: var(--perf-text-muted);">
                    <?= e(__('perf_lbl_performer_notes', 'ملاحظات المؤدي الميدانية (اختياري)')) ?>
                  </label>
                  <textarea id="performer_notes_input" name="performer_notes" rows="2" placeholder="<?= e(__('perf_lbl_performer_notes_placeholder', 'سجل أي ملاحظات خاصة بالتنفيذ أو الدعاء...')) ?>" class="perf-input-field" style="resize: vertical;"></textarea>
                </div>

                <!-- Upload Submit Action -->
                <button type="submit" id="btnUploadEvidenceSubmit" class="perf-btn-upload-cta">
                  <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path>
                    <polyline points="17 8 12 3 7 8"></polyline>
                    <line x1="12" y1="3" x2="12" y2="15"></line>
                  </svg>
                  <span><?= e(__('perf_btn_upload_evidence', 'رفع وحفظ دليل التوثيق')) ?></span>
                </button>
              </form>

            <?php else: ?>
              <!-- Read-only or locked notice when stage is completed or awaiting predecessor -->
              <div class="perf-evidence-empty-box" style="padding: 3rem 1.5rem;">
                <div style="width: 52px; height: 52px; border-radius: 50%; background: var(--perf-surface-subtle); display: flex; align-items: center; justify-content: center; margin-bottom: 0.75rem;">
                  <svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" style="color: var(--perf-text-muted);">
                    <rect x="3" y="11" width="18" height="11" rx="2" ry="2"></rect>
                    <path d="M7 11V7a5 5 0 0 1 10 0v4"></path>
                  </svg>
                </div>
                <strong style="font-size: 1rem; color: var(--perf-text-main); margin-bottom: 0.35rem;">
                  <?= $isCurrentWorkingCompleted ? e(__('perf_lbl_stage_completed_title', 'تم إكمال هذه المرحلة بنجاح')) : (($requestStatus === 'documentation_review') ? e(__('perf_lbl_doc_review_locked', 'المرحلة قيد المراجعة الإدارية')) : e(__('perf_lbl_stage_locked', 'المرحلة غير متاحة للرفع حالياً'))) ?>
                </strong>
                <p style="margin: 0; font-size: 0.82rem; color: var(--perf-text-muted); line-height: 1.5; max-width: 280px; text-align: center;">
                  <?= $isCurrentWorkingCompleted ? e(__('perf_lbl_stage_completed_desc', 'تم إنهاء المرحلة الأركانية بنجاح، ويمكنك استعراض أدلة التوثيق المرفوعة لها في القائمة المجاورة.')) : (($requestStatus === 'documentation_review') ? e(__('perf_lbl_doc_review_locked_desc', 'تم إرسال كافة الأدلة للمشرف، ولا يمكن رفع أدلة إضافية إلا في حال وجود دليل مرفوض.')) : e(__('perf_lbl_stage_locked_desc', 'يتم تفعيل منطقة الرفع عند بدء هذه المرحلة وترتيبها الشرعي.'))) ?>
                </p>
              </div>
            <?php endif; ?>
          </div>

          <!-- COLUMN 3: UPLOADED EVIDENCES GALLERY -->
          <div class="perf-card-v2">
            <div class="perf-card-v2-header">
              <h3 class="perf-card-v2-title">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                  <rect x="3" y="3" width="18" height="18" rx="2" ry="2"></rect>
                  <circle cx="8.5" cy="8.5" r="1.5"></circle>
                  <polyline points="21 15 16 10 5 21"></polyline>
                </svg>
                <span><?= e(__('perf_lbl_uploaded_evidences_title', 'أدلة المرحلة')) ?></span>
              </h3>
              <span id="evidenceGalleryCountBadge" style="font-size: 0.78rem; font-weight: 800; color: #059669; background: rgba(5, 150, 105, 0.1); border: 1px solid rgba(5, 150, 105, 0.25); padding: 2px 8px; border-radius: 999px;">
                <?= count($currentWorkingEvidences) ?> <?= e(__('perf_lbl_files', 'ملفات')) ?>
              </span>
            </div>

            <div id="evidenceGalleryList" style="display: flex; flex-direction: column; gap: 0.75rem; max-height: 480px; overflow-y: auto; padding-inline-end: 4px;">
              <?php if (empty($currentWorkingEvidences)): ?>
                <!-- Empty State -->
                <div class="perf-evidence-empty-box" id="evidenceEmptyStateBox" style="padding: 3rem 1rem;">
                  <div class="perf-evidence-empty-icon" aria-hidden="true">
                    <svg width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round">
                      <rect x="3" y="3" width="18" height="18" rx="2" ry="2"></rect>
                      <circle cx="8.5" cy="8.5" r="1.5"></circle>
                      <polyline points="21 15 16 10 5 21"></polyline>
                    </svg>
                  </div>
                  <strong class="perf-evidence-empty-title">
                    <?= e(__('perf_lbl_no_evidence_yet', 'لا توجد أدلة توثيق مرفوعة لهذه المرحلة حتى الآن.')) ?>
                  </strong>
                  <p class="perf-evidence-empty-desc">
                    <?= e(__('perf_lbl_no_evidences_hint', 'يمكنك رفع صورة أو فيديو أو تسجيل صوتي لتوثيق تنفيذ هذه المرحلة.')) ?>
                  </p>
                </div>
              <?php else: ?>
                <!-- List of Uploaded Evidences -->
                <?php foreach ($currentWorkingEvidences as $evItem): ?>
                  <?php
                    $evId = (int)($evItem['id'] ?? 0);
                    $fileType = $evItem['file_type'] ?? 'image';
                    $verStatus = (string)($evItem['verification_status'] ?? 'pending');
                    $rejectionNotes = trim((string)($evItem['rejection_notes'] ?? ''));
                    $isRejected = ($verStatus === 'rejected');
                    $isVerified = ($verStatus === 'verified');
                    $filePath = $evItem['file_path'] ?? '';
                    $fileUrl = url('performer/evidence.php?id=' . $evId);
                  ?>
                  <div class="perf-gallery-card-item" id="ev_card_<?= $evId ?>" style="<?= $isRejected ? 'border-color: rgba(239, 68, 68, 0.45); background: rgba(239, 68, 68, 0.03);' : '' ?>">
                    <div style="display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 0.5rem;">
                      <!-- File Type Badge -->
                      <div style="display: flex; align-items: center; gap: 0.45rem;">
                        <span class="perf-evidence-badge">
                          <?php if ($fileType === 'image'): ?>
                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="3" width="18" height="18" rx="2" ry="2"></rect><circle cx="8.5" cy="8.5" r="1.5"></circle><polyline points="21 15 16 10 5 21"></polyline></svg>
                            <span><?= e(__('evidence_type_photo', 'صورة')) ?></span>
                          <?php elseif ($fileType === 'video'): ?>
                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polygon points="23 7 16 12 23 17 23 7"></polygon><rect x="1" y="5" width="15" height="14" rx="2" ry="2"></rect></svg>
                            <span><?= e(__('evidence_type_video', 'فيديو')) ?></span>
                          <?php else: ?>
                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 1a3 3 0 0 0-3 3v8a3 3 0 0 0 6 0V4a3 3 0 0 0-3-3z"></path><path d="M19 10v2a7 7 0 0 1-14 0v-2"></path><line x1="12" y1="19" x2="12" y2="23"></line><line x1="8" y1="23" x2="16" y2="23"></line></svg>
                            <span><?= e(__('evidence_type_audio', 'تسجيل صوتي')) ?></span>
                          <?php endif; ?>
                        </span>

                        <!-- Caption or View link -->
                        <button type="button" onclick="openMediaModal('<?= e($fileUrl) ?>', '<?= e($fileType) ?>', '<?= e($evItem['caption'] ?? '') ?>')" class="perf-evidence-link perf-btn-reset" style="background: none; border: none; cursor: pointer; text-align: start; font-weight: 700;">
                          <span><?= !empty($evItem['caption']) ? e($evItem['caption']) : e(__('perf_lbl_view_evidence', 'معاينة الدليل')) ?></span>
                        </button>
                      </div>

                      <!-- Verification Status Badge -->
                      <div style="display: flex; align-items: center; gap: 0.5rem;">
                        <?php if ($isVerified): ?>
                          <span style="font-size: 0.72rem; font-weight: 800; color: #059669; background: rgba(16, 185, 129, 0.12); border: 1px solid rgba(16, 185, 129, 0.3); border-radius: 4px; padding: 2px 6px;">
                            ✓ <?= e(__('status_verified', 'معتمد')) ?>
                          </span>
                        <?php elseif ($isRejected): ?>
                          <span style="font-size: 0.72rem; font-weight: 800; color: #DC2626; background: rgba(239, 68, 68, 0.12); border: 1px solid rgba(239, 68, 68, 0.3); border-radius: 4px; padding: 2px 6px;">
                            ✕ <?= e(__('status_rejected', 'مرفوض')) ?>
                          </span>
                        <?php else: ?>
                          <span style="font-size: 0.72rem; font-weight: 700; color: #D97706; background: rgba(245, 158, 11, 0.12); border: 1px solid rgba(245, 158, 11, 0.3); border-radius: 4px; padding: 2px 6px;">
                            ⏳ <?= e(__('status_pending', 'قيد المراجعة')) ?>
                          </span>
                        <?php endif; ?>

                        <span style="font-size: 0.72rem; color: var(--perf-text-muted);">
                          <?= e(format_time($evItem['uploaded_at'] ?? 'now')) ?>
                        </span>
                      </div>
                    </div>

                    <!-- If rejected: show reason & dedicated replacement button -->
                    <?php if ($isRejected): ?>
                      <div style="padding: 0.6rem 0.75rem; background: rgba(239, 68, 68, 0.06); border-radius: 6px; border: 1px dashed rgba(239, 68, 68, 0.35); margin-top: 0.25rem;">
                        <?php if (!empty($rejectionNotes)): ?>
                          <div style="font-size: 0.78rem; color: #DC2626; margin-bottom: 0.4rem;">
                            <strong><?= e(__('perf_lbl_rejection_reason', 'سبب الرفض')) ?>:</strong> <?= e($rejectionNotes) ?>
                          </div>
                        <?php endif; ?>
                        <button type="button" onclick="openReplacementModal(<?= $evId ?>)" class="perf-btn-reset" style="background: #DC2626; color: #FFFFFF; font-size: 0.76rem; font-weight: 800; padding: 0.35rem 0.75rem; border-radius: 6px; cursor: pointer; display: inline-flex; align-items: center; gap: 0.35rem;">
                          <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="23 4 23 10 17 10"></polyline><path d="M20.49 15a9 9 0 1 1-2.12-9.36L23 10"></path></svg>
                          <span><?= e(__('perf_btn_reupload_evidence', 'استبدال الدليل المرفوض')) ?></span>
                        </button>
                      </div>
                    <?php endif; ?>
                  </div>
                <?php endforeach; ?>
              <?php endif; ?>
            </div>
          </div>

        </div>

        <!-- 4. SMART STAGE ACTIONS (Bottom Bar) -->
        <section class="perf-bottom-bar" aria-label="<?= e(__('perf_th_actions', 'إجراءات المرحلة')) ?>">
          <!-- Left: Return to list -->
          <a href="<?= url('performer/assignments.php') ?>" class="perf-btn-reset perf-btn-back-link">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
              <?php if ($dir === 'rtl'): ?>
                <polyline points="9 18 15 12 9 6"></polyline>
              <?php else: ?>
                <polyline points="15 18 9 12 15 6"></polyline>
              <?php endif; ?>
            </svg>
            <span><?= e(__('perf_btn_back_to_list', 'العودة إلى قائمة الإسنادات')) ?></span>
          </a>

          <!-- Right Group: Next Stage Info + Primary Advance CTA -->
          <div style="display: flex; align-items: center; gap: 1rem; flex-wrap: wrap;">
            <?php if ($nextStep && $canUploadCurrent): ?>
              <?php
                $nextOrder = (int)($nextStep['step_order'] ?? 0);
                $nextName = canonical_umrah_step_name($nextOrder);
              ?>
              <div class="perf-next-stage-tag">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                  <?php if ($dir === 'rtl'): ?>
                    <polyline points="15 18 9 12 15 6"></polyline>
                  <?php else: ?>
                    <polyline points="9 18 15 12 9 6"></polyline>
                  <?php endif; ?>
                </svg>
                <span><?= e(__('perf_lbl_next_stage', 'المرحلة التالية')) ?>: <?= e($nextName) ?> (<?= $nextOrder ?>)</span>
              </div>
            <?php endif; ?>

            <?php if ($canUploadCurrent): ?>
              <!-- Complete Step Form -->
              <form method="POST" action="<?= url('performer/assignment-details.php?id=' . (int)$assignment['assignment_id']) ?>" id="completeStepForm">
                <?= csrf_field() ?>
                <input type="hidden" name="id" value="<?= (int)$assignment['assignment_id'] ?>">
                <input type="hidden" name="assignment_id" value="<?= (int)$assignment['assignment_id'] ?>">
                <input type="hidden" name="step_id" value="<?= $currentWorkingId ?>">
                <input type="hidden" name="action" value="complete_step">
                <input type="hidden" name="performer_action" value="complete_step">

                <button type="submit" class="perf-btn-complete-cta perf-action-trigger" data-confirm-title="<?= e(__('perf_btn_complete_step', 'إنهاء المرحلة وتأكيدها')) ?>" data-confirm-msg="<?= e(__('perf_confirm_complete_step_msg', 'هل أنت متأكد من إنهاء وتأكيد هذه المرحلة؟ سيتم الانتقال تلقائياً إلى المرحلة التالية.')) ?>" data-is-danger="false">
                  <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <polyline points="20 6 9 17 4 12"></polyline>
                  </svg>
                  <span><?= e(__('perf_btn_complete_step', 'إتمام هذه المرحلة والانتقال للتالية')) ?></span>
                </button>
              </form>
            <?php elseif ($allStepsCompleted && $requestStatus === 'in_progress' && $assignStatus === 'in_progress'): ?>
              <!-- Final Review Submission Form -->
              <form method="POST" action="<?= url('performer/assignment-details.php?id=' . (int)$assignment['assignment_id']) ?>" id="submitForReviewForm">
                <?= csrf_field() ?>
                <input type="hidden" name="id" value="<?= (int)$assignment['assignment_id'] ?>">
                <input type="hidden" name="assignment_id" value="<?= (int)$assignment['assignment_id'] ?>">
                <input type="hidden" name="action" value="submit_for_review">
                <input type="hidden" name="performer_action" value="submit_for_review">

                <button type="submit" class="perf-btn-complete-cta perf-action-trigger" data-confirm-title="<?= e(__('perf_btn_submit_for_review', 'رفع العمرة للتدقيق')) ?>" data-confirm-msg="<?= e(__('perf_confirm_submit_review_msg', 'هل أنت متأكد من إرسال كامل التوثيق والمراحل الأربع للاعتماد النهائي من المشرف الشرعي؟')) ?>" data-is-danger="false">
                  <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <line x1="22" y1="2" x2="11" y2="13"></line>
                    <polygon points="22 2 15 22 11 13 2 9 22 2"></polygon>
                  </svg>
                  <span><?= e(__('perf_btn_submit_for_review', 'إرسال التوثيق للمراجعة الإدارية')) ?></span>
                </button>
              </form>
            <?php endif; ?>
          </div>
        </section>

        <!-- 5. BENEFICIARY DETAILS & CONTEXT (Collapsible Accordion) -->
        <details class="perf-card" style="margin-top: 2rem; border-radius: 18px; cursor: pointer;">
          <summary style="font-weight: 800; font-size: 1rem; color: var(--perf-text-main); display: flex; align-items: center; justify-content: space-between; list-style: none; padding: 0.5rem 0;">
            <div style="display: flex; align-items: center; gap: 0.6rem;">
              <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="var(--perf-emerald-primary)" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"></path>
              </svg>
              <span><?= e(__('perf_sec_beneficiary_details', 'تفاصيل المستفيد والأدعية والوصايا المخصصة')) ?></span>
            </div>
            <span style="font-size: 0.82rem; font-weight: 700; color: var(--perf-emerald-primary);"><?= e(__('perf_lbl_expand_details', 'عرض / إخفاء')) ?> ▾</span>
          </summary>

          <div style="margin-top: 1.25rem; padding-top: 1.25rem; border-top: 1px solid var(--perf-border-card); display: grid; grid-template-columns: repeat(auto-fit, minmax(240px, 1fr)); gap: 1.25rem;">
            <div class="perf-modal-field">
              <span class="perf-modal-lbl"><?= e(__('beneficiary_condition_label', 'حالة المستفيد')) ?></span>
              <span class="perf-modal-val" style="font-weight: 700;"><?= e($condLabel ?: '—') ?></span>
            </div>
            <div class="perf-modal-field">
              <span class="perf-modal-lbl"><?= e(__('perf_lbl_city_country', 'المدينة والدولة')) ?></span>
              <span class="perf-modal-val"><?= e($beneficiaryLocation) ?></span>
            </div>
            <div class="perf-modal-field">
              <span class="perf-modal-lbl"><?= e(__('relationship_label', 'صلة القرابة بالمستفيد')) ?></span>
              <span class="perf-modal-val"><?= e($relLabel ?: '—') ?></span>
            </div>
            <div class="perf-modal-field">
              <span class="perf-modal-lbl"><?= !empty($assignment['preferred_date']) ? e(__('req_preferred_date_label', 'التاريخ المفضل لتنفيذ العمرة')) : e(__('perf_modal_preferred_period', 'الفترة المفضلة للتنفيذ')) ?></span>
              <span class="perf-modal-val"><?= e($periodLabel ?: '—') ?></span>
            </div>
            <div class="perf-modal-field" style="grid-column: 1 / -1;">
              <span class="perf-modal-lbl"><?= e(__('perf_modal_proxy_reason', 'سبب الإنابة')) ?></span>
              <span class="perf-modal-val"><?= e($assignment['proxy_reason'] ?: '—') ?></span>
            </div>
            <?php if (!empty($assignment['special_supplications'])): ?>
              <div class="perf-modal-field" style="grid-column: 1 / -1;">
                <span class="perf-modal-lbl"><?= e(__('perf_modal_special_supplications', 'الأدعية والوصايا المخصصة')) ?></span>
                <p style="margin: 0.35rem 0 0; font-size: 0.95rem; line-height: 1.7; color: var(--perf-text-main); background: var(--perf-surface-subtle); padding: 1rem 1.25rem; border-radius: 12px; border: 1px solid var(--perf-border-card);">
                  <?= e($assignment['special_supplications']) ?>
                </p>
              </div>
            <?php endif; ?>
          </div>
        </details>
      </main>
    </div>
  </div>

  <!-- Accessible Action Confirmation Modal -->
  <div class="perf-modal-backdrop" id="perfConfirmModal" role="dialog" aria-modal="true" aria-labelledby="perfConfirmModalTitle">
    <div class="perf-modal-card" style="max-width: 480px; border-radius: 18px;">
      <div class="perf-modal-header">
        <h3 class="perf-modal-title" id="perfConfirmModalTitle"><?= e(__('perf_confirm_modal_title', 'تأكيد الإجراء')) ?></h3>
        <button type="button" class="perf-modal-close-btn" id="perfConfirmCloseBtn" aria-label="<?= e(__('perf_modal_close', 'إغلاق')) ?>">
          <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <line x1="18" y1="6" x2="6" y2="18"></line>
            <line x1="6" y1="6" x2="18" y2="18"></line>
          </svg>
        </button>
      </div>

      <div class="perf-modal-body" style="padding: 1.5rem;">
        <p id="perfConfirmModalMsg" style="margin: 0; font-size: 1rem; line-height: 1.6; color: var(--perf-text-main);">
          <?= e(__('perf_confirm_generic_msg', 'هل أنت متأكد من تنفيذ هذا الإجراء؟')) ?>
        </p>
      </div>

      <div class="perf-modal-footer" style="gap: 0.75rem; padding: 1.25rem 1.5rem;">
        <button type="button" class="perf-btn-reset" id="perfConfirmCancelBtn" style="padding: 0.65rem 1.35rem; border-radius: 8px; font-weight: 700; border: 1px solid var(--perf-border-card);">
          <?= e(__('perf_btn_cancel', 'إلغاء')) ?>
        </button>
        <button type="button" class="perf-btn-gold" id="perfConfirmProceedBtn" style="padding: 0.65rem 1.75rem; border-radius: 8px; font-weight: 800;">
          <?= e(__('perf_btn_confirm', 'تأكيد')) ?>
        </button>
      </div>
    </div>
  </div>

  <!-- Dedicated Media Preview Modal -->
  <div class="perf-modal-backdrop" id="perfMediaPreviewModal" role="dialog" aria-modal="true" aria-labelledby="perfMediaModalTitle">
    <div class="perf-modal-card" style="max-width: 720px; border-radius: 18px;">
      <div class="perf-modal-header">
        <h3 class="perf-modal-title" id="perfMediaModalTitle"><?= e(__('perf_lbl_view_evidence', 'معاينة دليل التوثيق')) ?></h3>
        <button type="button" class="perf-modal-close-btn" onclick="closeMediaModal()" aria-label="<?= e(__('perf_modal_close', 'إغلاق')) ?>">
          <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <line x1="18" y1="6" x2="6" y2="18"></line>
            <line x1="6" y1="6" x2="18" y2="18"></line>
          </svg>
        </button>
      </div>
      <div class="perf-modal-body" style="padding: 1.5rem; text-align: center;">
        <div id="perfModalMediaContainer" style="max-height: 440px; overflow: hidden; display: flex; align-items: center; justify-content: center; background: #000; border-radius: 12px;"></div>
        <p id="perfModalCaption" style="margin: 1rem 0 0; font-size: 0.95rem; font-weight: 700; color: var(--perf-text-main);"></p>
      </div>
    </div>
  </div>

  <!-- Dedicated Replacement Modal for Rejected Evidence (Completely Outside Main Form) -->
  <div class="perf-modal-backdrop" id="perfReplacementModal" role="dialog" aria-modal="true" aria-labelledby="perfRepModalTitle">
    <div class="perf-modal-card" style="max-width: 520px; border-radius: 18px;">
      <div class="perf-modal-header">
        <h3 class="perf-modal-title" id="perfRepModalTitle"><?= e(__('perf_btn_reupload_evidence', 'استبدال دليل التوثيق المرفوض')) ?></h3>
        <button type="button" class="perf-modal-close-btn" onclick="closeReplacementModal()" aria-label="<?= e(__('perf_modal_close', 'إغلاق')) ?>">
          <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <line x1="18" y1="6" x2="6" y2="18"></line>
            <line x1="6" y1="6" x2="18" y2="18"></line>
          </svg>
        </button>
      </div>
      <form method="POST" action="<?= url('performer/assignment-details.php?id=' . (int)$assignment['assignment_id']) ?>" enctype="multipart/form-data">
        <?= csrf_field() ?>
        <input type="hidden" name="id" value="<?= (int)$assignment['assignment_id'] ?>">
        <input type="hidden" name="assignment_id" value="<?= (int)$assignment['assignment_id'] ?>">
        <input type="hidden" name="action" value="replace_rejected_evidence">
        <input type="hidden" name="performer_action" value="replace_rejected_evidence">
        <input type="hidden" name="evidence_id" id="repModalEvidenceId" value="">

        <div class="perf-modal-body" style="padding: 1.5rem; display: flex; flex-direction: column; gap: 1rem;">
          <p style="margin: 0; font-size: 0.88rem; color: var(--perf-text-muted); line-height: 1.5;">
            <?= e(__('perf_lbl_rep_modal_desc', 'اختر ملف إثبات بديل مستوفٍ للشروط ليتم استبدال الدليل المرفوض فوراً وإرساله لإعادة التدقيق.')) ?>
          </p>

          <div>
            <label style="display: block; font-size: 0.82rem; font-weight: 700; margin-bottom: 0.35rem; color: var(--perf-text-muted);">
              <?= e(__('perf_lbl_choose_replacement_file', 'الملف البديل')) ?> *
            </label>
            <input type="file" name="evidence_file" accept="image/*,video/*,audio/*" required class="perf-input-field" style="padding: 0.45rem;">
          </div>

          <div>
            <label style="display: block; font-size: 0.82rem; font-weight: 700; margin-bottom: 0.35rem; color: var(--perf-text-muted);">
              <?= e(__('perf_lbl_evidence_caption', 'تسمية الدليل (اختياري)')) ?>
            </label>
            <input type="text" name="caption" maxlength="255" placeholder="<?= e(__('perf_lbl_caption_example', 'مثال: إعادة توثيق التلبية...')) ?>" class="perf-input-field">
          </div>
        </div>

        <div class="perf-modal-footer" style="padding: 1rem 1.5rem; gap: 0.75rem;">
          <button type="button" class="perf-btn-reset" onclick="closeReplacementModal()" style="padding: 0.65rem 1.25rem; border-radius: 8px; border: 1px solid var(--perf-border-card); font-weight: 700;">
            <?= e(__('perf_btn_cancel', 'إلغاء')) ?>
          </button>
          <button type="submit" class="perf-btn-reset" style="background: #DC2626; color: #FFFFFF; padding: 0.65rem 1.5rem; border-radius: 8px; font-weight: 800; border: none; cursor: pointer;">
            <?= e(__('perf_btn_confirm', 'تأكيد الاستبدال')) ?>
          </button>
        </div>
      </form>
    </div>
  </div>

  <script src="<?= asset_url('js/performer.js') ?>"></script>

  <!-- Dedicated Ritual Execution Client Logic -->
  <script>
    // 1. Client-Side File Selection & Media Preview
    function handleFileSelected(input) {
      if (!input || !input.files || input.files.length === 0) return;
      var file = input.files[0];

      // File size validation (20 MB maximum)
      var maxSizeBytes = 20 * 1024 * 1024;
      if (file.size > maxSizeBytes) {
        alert("<?= e(__('perf_err_file_too_large', 'حجم الملف يتجاوز الحد المسموح به (20 ميجابايت).')) ?>");
        input.value = '';
        clearSelectedFile();
        return;
      }

      var dropzoneLabel = document.getElementById('dropzoneLabel');
      var dropzoneBox = document.getElementById('perfDropzoneBox');
      var previewCard = document.getElementById('filePreviewCard');
      var previewContainer = document.getElementById('previewMediaContainer');
      var previewFileName = document.getElementById('previewFileName');
      var previewFileSize = document.getElementById('previewFileSize');

      var sizeMB = (file.size / (1024 * 1024)).toFixed(2);
      if (previewFileName) previewFileName.textContent = file.name;
      if (previewFileSize) previewFileSize.textContent = sizeMB + ' MB (' + file.type + ')';

      if (dropzoneLabel) {
        dropzoneLabel.textContent = '✓ ' + file.name;
      }
      if (dropzoneBox) {
        dropzoneBox.style.borderColor = 'var(--perf-emerald-primary)';
        dropzoneBox.style.background = 'rgba(14, 77, 52, 0.05)';
      }

      if (previewContainer) {
        previewContainer.innerHTML = '';
        var fileType = file.type || '';

        if (fileType.startsWith('image/')) {
          var img = document.createElement('img');
          img.src = URL.createObjectURL(file);
          img.alt = file.name;
          img.onload = function() { URL.revokeObjectURL(this.src); };
          previewContainer.appendChild(img);
        } else if (fileType.startsWith('video/')) {
          var video = document.createElement('video');
          video.src = URL.createObjectURL(file);
          video.controls = true;
          video.style.maxWidth = '100%';
          video.style.maxHeight = '200px';
          previewContainer.appendChild(video);
        } else if (fileType.startsWith('audio/')) {
          var audio = document.createElement('audio');
          audio.src = URL.createObjectURL(file);
          audio.controls = true;
          audio.style.width = '100%';
          previewContainer.appendChild(audio);
        } else {
          previewContainer.innerHTML = '<div style="color:#fff; padding:1.5rem; font-size:0.9rem;">' + file.name + '</div>';
        }
      }

      if (previewCard) previewCard.style.display = 'block';
    }

    function clearSelectedFile() {
      var input = document.getElementById('evidence_file_main');
      if (input) input.value = '';
      var previewCard = document.getElementById('filePreviewCard');
      if (previewCard) previewCard.style.display = 'none';
      var dropzoneLabel = document.getElementById('dropzoneLabel');
      if (dropzoneLabel) dropzoneLabel.textContent = "<?= e(__('perf_lbl_dropzone_title', 'اختر ملفاً أو اسحبه هنا')) ?>";
      var dropzoneBox = document.getElementById('perfDropzoneBox');
      if (dropzoneBox) {
        dropzoneBox.style.borderColor = '';
        dropzoneBox.style.background = '';
      }
    }

    // 2. Drag & Drop Visual Handling
    var dropBox = document.getElementById('perfDropzoneBox');
    if (dropBox) {
      ['dragenter', 'dragover'].forEach(eventName => {
        dropBox.addEventListener(eventName, function(e) {
          e.preventDefault();
          e.stopPropagation();
          dropBox.classList.add('dragover');
        }, false);
      });

      ['dragleave', 'drop'].forEach(eventName => {
        dropBox.addEventListener(eventName, function(e) {
          e.preventDefault();
          e.stopPropagation();
          dropBox.classList.remove('dragover');
        }, false);
      });

      dropBox.addEventListener('drop', function(e) {
        var dt = e.dataTransfer;
        var files = dt.files;
        if (files && files.length > 0) {
          var input = document.getElementById('evidence_file_main');
          if (input) {
            input.files = files;
            handleFileSelected(input);
          }
        }
      }, false);
    }

    // 3. Asynchronous AJAX Upload with Progress Indicator
    var uploadForm = document.getElementById('evidenceUploadForm');
    if (uploadForm) {
      uploadForm.addEventListener('submit', function(e) {
        var fileInput = document.getElementById('evidence_file_main');
        if (!fileInput || !fileInput.files || fileInput.files.length === 0) {
          e.preventDefault();
          alert("<?= e(__('perf_err_no_file_selected', 'يرجى اختيار ملف الدليل لرفعه.')) ?>");
          return;
        }

        // Use standard XMLHttpRequest for real progress tracking
        e.preventDefault();
        var formData = new FormData(uploadForm);
        formData.append('ajax', '1');

        var submitBtn = document.getElementById('btnUploadEvidenceSubmit');
        var progressContainer = document.getElementById('uploadProgressContainer');
        var progressFill = document.getElementById('uploadProgressFill');
        var progressPercent = document.getElementById('uploadProgressPercentText');
        var progressStatus = document.getElementById('uploadProgressStatusText');

        if (submitBtn) {
          submitBtn.disabled = true;
          submitBtn.style.opacity = '0.6';
          submitBtn.innerHTML = '<span><?= e(__('perf_upload_progress', 'جاري رفع الملف...')) ?></span>';
        }

        if (progressContainer) progressContainer.style.display = 'block';

        var xhr = new XMLHttpRequest();
        xhr.open('POST', uploadForm.getAttribute('action'), true);
        xhr.setRequestHeader('X-Requested-With', 'XMLHttpRequest');

        xhr.upload.onprogress = function(pe) {
          if (pe.lengthComputable) {
            var percent = Math.round((pe.loaded / pe.total) * 100);
            if (progressFill) progressFill.style.width = percent + '%';
            if (progressPercent) progressPercent.textContent = percent + '%';
            if (percent >= 100 && progressStatus) {
              progressStatus.textContent = "<?= e(__('perf_upload_processing', 'اكتمل الرفع.. جاري التحقق والحفظ...')) ?>";
            }
          }
        };

        xhr.onload = function() {
          if (xhr.status >= 200 && xhr.status < 300) {
            try {
              var resp = JSON.parse(xhr.responseText);
              if (resp.success) {
                // Successful upload! Reload to refresh evidence gallery and stage states authoritative data
                window.location.reload();
                return;
              } else {
                alert(resp.error || resp.message || "<?= e(__('perf_err_upload_failed')) ?>");
              }
            } catch (ex) {
              // Non-JSON response, reload cleanly
              window.location.reload();
              return;
            }
          } else {
            alert("<?= e(__('perf_err_upload_failed', 'فشل رفع ملف الدليل. يرجى التأكد من صلاحية الملف والمحاولة مجدداً.')) ?>");
          }

          if (submitBtn) {
            submitBtn.disabled = false;
            submitBtn.style.opacity = '1';
            submitBtn.innerHTML = '<span><?= e(__('perf_btn_upload_evidence', 'رفع وحفظ دليل التوثيق')) ?></span>';
          }
          if (progressContainer) progressContainer.style.display = 'none';
        };

        xhr.onerror = function() {
          alert("<?= e(__('perf_err_upload_failed', 'فشل الاتصال بالخادم. يرجى التحقق من اتصالك والمحاولة مرة أخرى.')) ?>");
          if (submitBtn) {
            submitBtn.disabled = false;
            submitBtn.style.opacity = '1';
            submitBtn.innerHTML = '<span><?= e(__('perf_btn_upload_evidence', 'رفع وحفظ دليل التوثيق')) ?></span>';
          }
          if (progressContainer) progressContainer.style.display = 'none';
        };

        xhr.send(formData);
      });
    }

    // 4. Media Modal Functions
    function openMediaModal(url, type, caption) {
      var modal = document.getElementById('perfMediaPreviewModal');
      var container = document.getElementById('perfModalMediaContainer');
      var capEl = document.getElementById('perfModalCaption');
      if (!modal || !container) return;

      container.innerHTML = '';
      if (type === 'image') {
        var img = document.createElement('img');
        img.src = url;
        img.style.maxWidth = '100%';
        img.style.maxHeight = '420px';
        img.style.objectFit = 'contain';
        container.appendChild(img);
      } else if (type === 'video') {
        var vid = document.createElement('video');
        vid.src = url;
        vid.controls = true;
        vid.autoplay = true;
        vid.style.maxWidth = '100%';
        vid.style.maxHeight = '420px';
        container.appendChild(vid);
      } else if (type === 'audio') {
        var aud = document.createElement('audio');
        aud.src = url;
        aud.controls = true;
        aud.autoplay = true;
        aud.style.width = '100%';
        container.appendChild(aud);
      }

      if (capEl) capEl.textContent = caption || '';
      modal.classList.add('active');
      document.body.style.overflow = 'hidden';
    }

    function closeMediaModal() {
      var modal = document.getElementById('perfMediaPreviewModal');
      var container = document.getElementById('perfModalMediaContainer');
      if (modal) modal.classList.remove('active');
      if (container) container.innerHTML = '';
      document.body.style.overflow = '';
    }

    // 5. Replacement Modal for Rejected Evidences
    function openReplacementModal(evidenceId) {
      var modal = document.getElementById('perfReplacementModal');
      var idInput = document.getElementById('repModalEvidenceId');
      if (idInput) idInput.value = evidenceId;
      if (modal) {
        modal.classList.add('active');
        document.body.style.overflow = 'hidden';
      }
    }

    function closeReplacementModal() {
      var modal = document.getElementById('perfReplacementModal');
      if (modal) {
        modal.classList.remove('active');
        document.body.style.overflow = '';
      }
    }

    // Close modals on escape key or clicking backdrop
    window.addEventListener('keydown', function(e) {
      if (e.key === 'Escape') {
        closeMediaModal();
        closeReplacementModal();
      }
    });

    ['perfMediaPreviewModal', 'perfReplacementModal'].forEach(id => {
      var el = document.getElementById(id);
      if (el) {
        el.addEventListener('click', function(e) {
          if (e.target === el) {
            closeMediaModal();
            closeReplacementModal();
          }
        });
      }
    });
  </script>
</body>
</html>
