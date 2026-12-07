<?php
/**
 * INABA (إنابة) — Admin Assignment Creation Workspace
 * Phase A5: Assign Eligible Performer to Eligible Umrah Request
 */

require_once __DIR__ . '/../../bootstrap.php';

// Enforce Admin or Supervisor access to Assignment Creation Workspace
RequireRole::handle(['admin', 'supervisor']);

$assignmentService = new AdminAssignmentService();
$presetRequestId   = (int)($_GET['request_id'] ?? 0);

// Handle Assignment Creation Submission (POST + CSRF + PRG)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        Session::flash('error', 'csrf_invalid');
        header('Location: ' . url('admin/assignments/create.php' . ($presetRequestId > 0 ? '?request_id=' . $presetRequestId : '')));
        exit;
    }

    $requestId   = (int)($_POST['request_id'] ?? 0);
    $performerId = (int)($_POST['performer_id'] ?? 0);
    $notes       = trim((string)($_POST['assignment_notes'] ?? ''));
    $execDate    = trim((string)($_POST['approved_execution_date'] ?? ''));
    $adminId     = (int)Auth::id();

    $result = $assignmentService->createAssignment($requestId, $performerId, $adminId, $notes, $execDate !== '' ? $execDate : null);

    if (!empty($result['success'])) {
        Session::flash('success', 'admin_assign_success_created');
        $newId = (int)($result['assignment_id'] ?? 0);
        header('Location: ' . url('admin/assignments/show.php?id=' . $newId));
        exit;
    } else {
        Session::flash('error', $result['error'] ?? 'admin_assign_err_transaction_failed');
        header('Location: ' . url('admin/assignments/create.php' . ($requestId > 0 ? '?request_id=' . $requestId : '')));
        exit;
    }
}

// GET: Retrieve eligible requests and performers
$formData           = $assignmentService->getCreationFormData($presetRequestId > 0 ? $presetRequestId : null);
$eligibleRequests   = $formData['eligible_requests'];
$eligiblePerformers = $formData['eligible_performers'];

$presetRequestIneligibleReason = null;
if ($presetRequestId > 0) {
    $foundPreset = false;
    foreach ($eligibleRequests as $er) {
        if ((int)$er['id'] === $presetRequestId) {
            $foundPreset = true;
            break;
        }
    }
    if (!$foundPreset) {
        try {
            $pdo = Database::getConnection();
            $stmtChk = $pdo->prepare("
                SELECT ur.id, ur.request_number, ur.current_status, p.payment_status,
                       (SELECT COUNT(*) FROM request_assignments ra WHERE ra.request_id = ur.id AND ra.assignment_status IN ('assigned', 'accepted', 'in_progress')) AS active_assign_count
                FROM umrah_requests ur
                LEFT JOIN payments p ON ur.id = p.request_id
                WHERE ur.id = :id
                LIMIT 1
            ");
            $stmtChk->execute([':id' => $presetRequestId]);
            $chkReq = $stmtChk->fetch(PDO::FETCH_ASSOC);

            if (!$chkReq) {
                $presetRequestIneligibleReason = __('admin_assign_err_req_not_found', 'طلب العمرة المحدد غير موجود.');
            } elseif ($chkReq['current_status'] !== 'approved') {
                $presetRequestIneligibleReason = __('admin_assign_err_req_not_approved', 'طلب العمرة المحدد غير معتمد رقابياً بعد ولا يمكن إسناده.');
            } elseif (($chkReq['payment_status'] ?? '') !== 'paid_held_in_escrow') {
                $presetRequestIneligibleReason = __('admin_assign_err_payment_escrow_required');
            } elseif ((int)$chkReq['active_assign_count'] > 0) {
                $presetRequestIneligibleReason = __('admin_assign_err_already_has_active');
            } else {
                $presetRequestIneligibleReason = __('admin_assign_err_req_not_eligible');
            }
        } catch (Throwable $e) {
            $presetRequestIneligibleReason = __('admin_assign_err_req_not_eligible');
        }
    }
}

$adminName   = Auth::name() ?? __('admin_role_administrator');
$pageTitle   = __('admin_assign_create_title');
$topbarTitle = __('admin_assign_create_title');
$locale      = current_locale();
$dir         = current_direction();

$flashSuccess = Session::getFlash('success');
$flashError   = Session::getFlash('error');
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
  <!-- Shared Admin Sidebar (Active: الإسنادات) -->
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

      <!-- 1. Header Row -->
      <section class="admin-header-row" aria-label="<?= e(__('admin_assign_create_title')) ?>">
        <div>
          <div style="display:flex; align-items:center; gap:0.5rem; margin-bottom:0.35rem;">
            <a href="<?= url('admin/assignments/index.php') ?>" class="btn btn-outline btn-sm" style="padding:0.35rem 0.65rem;">
              <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <line x1="<?= $dir === 'rtl' ? '5' : '19' ?>" y1="12" x2="<?= $dir === 'rtl' ? '19' : '5' ?>" y2="12"></line>
                <polyline points="<?= $dir === 'rtl' ? '12 5 19 12 12 19' : '12 19 5 12 12 5' ?>"></polyline>
              </svg>
              <span><?= e(__('admin_assign_back_to_list')) ?></span>
            </a>
          </div>
          <h2 class="admin-greeting-heading"><?= e(__('admin_assign_create_title')) ?></h2>
          <p class="admin-greeting-sub"><?= e(__('admin_assign_create_subtitle')) ?></p>
        </div>
      </section>

      <!-- 2. Creation Form Card -->
      <div style="max-width:800px; margin:0 auto;">
        <div class="admin-details-card">
          <div class="admin-details-card-header">
            <div class="admin-card-icon" aria-hidden="true">
              <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <path d="M16 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path>
                <circle cx="8.5" cy="7" r="4"></circle>
                <polyline points="17 11 19 13 23 9"></polyline>
              </svg>
            </div>
            <h3 class="admin-details-card-title"><?= e(__('admin_assign_create_title')) ?></h3>
          </div>
          <div class="admin-details-card-body">

            <?php if (empty($eligibleRequests)): ?>
              <div class="admin-flash-alert admin-flash-warning" style="margin-bottom:1.5rem;">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                  <circle cx="12" cy="12" r="10"></circle>
                  <line x1="12" y1="8" x2="12" y2="12"></line>
                  <line x1="12" y1="16" x2="12.01" y2="16"></line>
                </svg>
                <span><?= e(__('admin_assign_no_eligible_requests')) ?></span>
              </div>
            <?php endif; ?>

            <?php if (empty($eligiblePerformers)): ?>
              <div class="admin-flash-alert admin-flash-warning" style="margin-bottom:1.5rem;">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                  <circle cx="12" cy="12" r="10"></circle>
                  <line x1="12" y1="8" x2="12" y2="12"></line>
                  <line x1="12" y1="16" x2="12.01" y2="16"></line>
                </svg>
                <span><?= e(__('admin_assign_no_eligible_performers')) ?></span>
              </div>
            <?php endif; ?>

            <?php if (!empty($presetRequestIneligibleReason)): ?>
              <div class="admin-flash-alert admin-flash-danger" style="margin-bottom:1.5rem;">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                  <circle cx="12" cy="12" r="10"></circle>
                  <line x1="12" y1="8" x2="12" y2="12"></line>
                  <line x1="12" y1="16" x2="12.01" y2="16"></line>
                </svg>
                <span><?= e($presetRequestIneligibleReason) ?></span>
              </div>
            <?php endif; ?>

            <form method="POST" action="<?= url('admin/assignments/create.php') ?>" class="admin-decision-form">
              <?= csrf_field() ?>

              <!-- Request Selection Field -->
              <div class="admin-form-group" style="margin-bottom:1.25rem;">
                <label for="assignRequestId" class="admin-filter-label" style="font-size:0.95rem; font-weight:700;">
                  <?= e(__('admin_assign_select_req_label')) ?> <span style="color:#dc2626;">*</span>
                </label>
                <select id="assignRequestId" name="request_id" class="admin-select-control" required <?= empty($eligibleRequests) ? 'disabled' : '' ?>>
                  <option value=""><?= e(__('admin_assign_select_req_label')) ?>...</option>
                  <?php foreach ($eligibleRequests as $er): ?>
                    <?php 
                      $optPrefDate = !empty($er['preferred_date']) ? (string)$er['preferred_date'] : ''; 
                      $optPeriodText = preferred_execution_display($er['preferred_date'] ?? null, $er['preferred_period'] ?? null);
                    ?>
                    <option value="<?= (int)$er['id'] ?>" data-preferred-date="<?= e($optPrefDate) ?>" <?= ($presetRequestId === (int)$er['id']) ? 'selected' : '' ?>>
                      <?= e($er['request_number']) ?> — المستفيد: <?= e($er['beneficiary_name']) ?> (<?= e(beneficiary_condition_name($er['beneficiary_condition'] ?? '')) ?>)<?= !empty($optPeriodText) ? ' [' . e($optPeriodText) . ']' : '' ?>
                    </option>
                  <?php endforeach; ?>
                </select>
                <span class="admin-text-subtle" style="font-size:0.8rem; margin-top:0.25rem;">
                  تظهر هنا فقط طلبات العمرة المعتمدة التي لا ترتبط بأي إسناد نشط حالياً.
                </span>
              </div>

              <!-- Performer Selection Field -->
              <div class="admin-form-group" style="margin-bottom:1.25rem;">
                <label for="assignPerformerId" class="admin-filter-label" style="font-size:0.95rem; font-weight:700;">
                  <?= e(__('admin_assign_select_perf_label')) ?> <span style="color:#dc2626;">*</span>
                </label>
                <select id="assignPerformerId" name="performer_id" class="admin-select-control" required <?= empty($eligiblePerformers) ? 'disabled' : '' ?>>
                  <option value=""><?= e(__('admin_assign_select_perf_label')) ?>...</option>
                  <?php foreach ($eligiblePerformers as $ep): ?>
                    <option value="<?= (int)$ep['id'] ?>">
                      <?= e($ep['full_name']) ?> — <?= strtr(__('admin_assign_active_tasks_count'), [':count' => (string)$ep['active_assignments_count']]) ?><?= !empty($ep['experience_years']) ? ' | خبرة ' . (int)$ep['experience_years'] . ' سنين' : '' ?>
                    </option>
                  <?php endforeach; ?>
                </select>
                <span class="admin-text-subtle" style="font-size:0.8rem; margin-top:0.25rem;">
                  المؤدون المؤهلون: حساب نشط + طلب معتمد + دور مؤدٍ معتمد. يتم عرض عدد المهام النشطة لكل مؤدٍ لمساعدتك في التوزيع المتوازن.
                </span>
              </div>

              <!-- Approved Execution Date Field (Admin Gate) -->
              <div class="admin-form-group" style="margin-bottom:1.25rem;">
                <label for="assignExecDate" class="admin-filter-label" style="font-size:0.95rem; font-weight:700;">
                  <?= e(__('admin_assign_approved_date_label', 'موعد التنفيذ المعتمد')) ?>
                </label>
                <input type="date" id="assignExecDate" name="approved_execution_date" class="admin-input-control" value="<?= e($_POST['approved_execution_date'] ?? '') ?>" min="<?= date('Y-m-d') ?>">
                <span class="admin-text-subtle" style="font-size:0.8rem; margin-top:0.25rem; display:block;">
                  حدد التاريخ المعتمد لتنفيذ مناسك العمرة بتوقيت مكة المكرمة. تظل أزرار بدء ومراحل التنفيذ مقفلة لدى المؤدي حتى حلول هذا التاريخ.
                </span>
              </div>

              <!-- Administrative Notes Field (Optional) -->
              <div class="admin-form-group" style="margin-bottom:1.5rem;">
                <label for="assignNotes" class="admin-filter-label" style="font-size:0.95rem; font-weight:700;">
                  <?= e(__('admin_assign_notes_label')) ?>
                </label>
                <textarea id="assignNotes" name="assignment_notes" class="admin-input-control" rows="3" placeholder="<?= e(__('admin_assign_notes_placeholder')) ?>" style="resize:vertical;"></textarea>
              </div>

              <!-- Action Buttons -->
              <div style="display:flex; gap:1rem; align-items:center; border-top:1px solid var(--admin-border-subtle); padding-top:1.25rem;">
                <button type="submit" class="btn btn-gold btn-md" <?= (empty($eligibleRequests) || empty($eligiblePerformers)) ? 'disabled' : '' ?>>
                  <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <polyline points="20 6 9 17 4 12"></polyline>
                  </svg>
                  <span><?= e(__('admin_assign_submit_create')) ?></span>
                </button>
                <a href="<?= url('admin/assignments/index.php') ?>" class="btn btn-outline btn-md">
                  <?= e(__('admin_assign_cancel_modal_btn')) ?>
                </a>
              </div>

            </form>
          </div>
        </div>
      </div>

    </main>
  </div>
</div>

<script src="<?= asset_url('js/admin.js') ?>"></script>
<script>
document.addEventListener('DOMContentLoaded', function() {
  var reqSelect = document.getElementById('assignRequestId');
  var dateInput = document.getElementById('assignExecDate');
  if (reqSelect && dateInput) {
    function syncDate() {
      var opt = reqSelect.options[reqSelect.selectedIndex];
      if (opt && opt.getAttribute('data-preferred-date') && !dateInput.value) {
        dateInput.value = opt.getAttribute('data-preferred-date');
      }
    }
    reqSelect.addEventListener('change', syncDate);
    if (!dateInput.value) {
      syncDate();
    }
  }
});
</script>
</body>
</html>
