<?php
/**
 * INABA (إنابة) — Admin Performer Application Review Details
 * Phase A3: Real Profile Inspection, Secure Document Access, and Atomic Decision Workflow
 */

require_once __DIR__ . '/../../bootstrap.php';

// Enforce Admin or Supervisor access to Performer Review Details
RequireRole::handle(['admin', 'supervisor']);

$performerService = new AdminPerformerService();
$currentAdminId   = (int)Auth::id();

$profileId = (int)($_GET['id'] ?? 0);

// POST Actions Handler (PRG Pattern)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        Session::flash('error', __('auth_csrf_failed', 'انتهت صلاحية الجلسة، يرجى المحاولة مجدداً.'));
        header('Location: ' . url('admin/performers/show.php?id=' . $profileId));
        exit;
    }

    $action = trim((string)($_POST['admin_action'] ?? ''));

    // Suspend and reactivate are strict administrative user-lifecycle mutations
    if ($action === 'suspend' || $action === 'reactivate') {
        if (!function_exists('auth_has_role') || !auth_has_role('admin')) {
            Session::flash('error', __('auth_access_denied'));
            header('Location: ' . url('admin/performers/show.php?id=' . $profileId));
            exit;
        }
    }

    if ($action === 'approve') {
        $notes = trim((string)($_POST['approval_notes'] ?? ''));
        $result = $performerService->approveApplication($profileId, $currentAdminId, $notes ?: null);
        if ($result['success']) {
            Session::flash('success', __('admin_perf_approved_success'));
        } else {
            Session::flash('error', __($result['error'] ?? 'admin_err_status_update_failed'));
        }
        header('Location: ' . url('admin/performers/show.php?id=' . $profileId));
        exit;
    }

    if ($action === 'reject') {
        $reason = trim((string)($_POST['rejection_reason'] ?? ''));
        $result = $performerService->rejectApplication($profileId, $currentAdminId, $reason ?: null);
        if ($result['success']) {
            Session::flash('success', __('admin_perf_rejected_success'));
        } else {
            Session::flash('error', __($result['error'] ?? 'admin_err_status_update_failed'));
        }
        header('Location: ' . url('admin/performers/show.php?id=' . $profileId));
        exit;
    }

    if ($action === 'suspend') {
        $reason = trim((string)($_POST['suspension_reason'] ?? ''));
        $result = $performerService->suspendPerformer($profileId, $currentAdminId, $reason ?: null);
        if ($result['success']) {
            Session::flash('success', __('admin_perf_suspended_success'));
        } else {
            Session::flash('error', __($result['error'] ?? 'admin_err_status_update_failed'));
        }
        header('Location: ' . url('admin/performers/show.php?id=' . $profileId));
        exit;
    }

    if ($action === 'reactivate') {
        $notes = trim((string)($_POST['approval_notes'] ?? ''));
        $result = $performerService->reactivatePerformer($profileId, $currentAdminId, $notes ?: null);
        if ($result['success']) {
            Session::flash('success', __('admin_perf_reactivated_success'));
        } else {
            Session::flash('error', __($result['error'] ?? 'admin_err_status_update_failed'));
        }
        header('Location: ' . url('admin/performers/show.php?id=' . $profileId));
        exit;
    }
}

// Fetch Application Details
$app = ($profileId > 0) ? $performerService->getApplicationDetails($profileId) : null;

$pageTitle   = __('admin_perf_details_title');
$topbarTitle = __('admin_perf_details_title');
$locale      = current_locale();
$dir         = current_direction();

$flashSuccess = Session::getFlash('success');
$flashError   = Session::getFlash('error');

$isAdmin = function_exists('auth_has_role') && auth_has_role('admin');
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
  <!-- Shared Admin Sidebar -->
  <?php require dirname(__DIR__) . '/includes/sidebar.php'; ?>

  <!-- Main Viewport -->
  <div class="admin-main-viewport">
    <!-- Shared Admin Topbar -->
    <?php require dirname(__DIR__) . '/includes/topbar.php'; ?>

    <!-- Main Content Canvas -->
    <main class="admin-content-canvas" id="mainContent">

      <!-- Breadcrumbs & Back Navigation -->
      <div class="admin-details-top-nav">
        <a href="<?= url('admin/performers/index.php') ?>" class="admin-back-link">
          <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <?php if ($dir === 'rtl'): ?>
              <line x1="5" y1="12" x2="19" y2="12"></line>
              <polyline points="12 5 19 12 12 19"></polyline>
            <?php else: ?>
              <line x1="19" y1="12" x2="5" y2="12"></line>
              <polyline points="12 19 5 12 12 5"></polyline>
            <?php endif; ?>
          </svg>
          <span><?= e(__('admin_perf_back_to_list')) ?></span>
        </a>
      </div>

      <!-- Flash Notifications -->
      <?php if (!empty($flashSuccess)): ?>
        <div class="admin-alert admin-alert-success" role="alert">
          <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path>
            <polyline points="22 4 12 14.01 9 11.01"></polyline>
          </svg>
          <span><?= e($flashSuccess) ?></span>
        </div>
      <?php endif; ?>

      <?php if (!empty($flashError)): ?>
        <div class="admin-alert admin-alert-danger" role="alert">
          <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <circle cx="12" cy="12" r="10"></circle>
            <line x1="12" y1="8" x2="12" y2="12"></line>
            <line x1="12" y1="16" x2="12.01" y2="16"></line>
          </svg>
          <span><?= e($flashError) ?></span>
        </div>
      <?php endif; ?>

      <?php if ($app === null): ?>
        <!-- Application Not Found State -->
        <div class="admin-empty-table-state admin-details-not-found">
          <svg width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <circle cx="12" cy="12" r="10"></circle>
            <line x1="12" y1="8" x2="12" y2="12"></line>
            <line x1="12" y1="16" x2="12.01" y2="16"></line>
          </svg>
          <h3><?= e(__('admin_err_perf_not_found')) ?></h3>
          <p><?= e(__('admin_perf_empty_desc')) ?></p>
          <a href="<?= url('admin/performers/index.php') ?>" class="btn btn-gold btn-md">
            <?= e(__('admin_perf_back_to_list')) ?>
          </a>
        </div>

      <?php else: ?>
        <?php
          $uAvatar = resolve_user_avatar($app['profile_image_path'], $app['full_name']);

          $statusClass = performer_application_status_badge_class($app['application_status']);
          $statusLabel = performer_application_status_name($app['application_status']);
          $countryName = country_name_by_code($app['identity_issuing_country_code']);

          // Masked identity number (Strict Privacy: e.g. ******1234)
          $rawIdNum = trim((string)($app['identity_number'] ?? ''));
          $maskedId = '';
          if ($rawIdNum !== '') {
              $idLen = strlen($rawIdNum);
              if ($idLen <= 4) {
                  $maskedId = '****';
              } else {
                  $maskedId = str_repeat('*', max(4, $idLen - 4)) . substr($rawIdNum, -4);
              }
          }
        ?>

        <!-- Hero Card: Performer Application Overview -->
        <section class="admin-details-hero-card">
          <div class="admin-details-hero-start">
            <div class="admin-user-avatar lg" aria-hidden="true">
              <?php if ($uAvatar['has_photo']): ?>
                <img src="<?= e($uAvatar['photo_url']) ?>" alt="" class="admin-avatar-img">
              <?php else: ?>
                <span class="admin-avatar-initials"><?= e($uAvatar['initials']) ?></span>
              <?php endif; ?>
            </div>
            <div class="admin-details-hero-info">
              <div class="admin-hero-title-row">
                <h2 class="admin-details-user-name"><?= e($app['full_name']) ?></h2>
                <span class="badge <?= e($statusClass) ?>"><?= e($statusLabel) ?></span>
              </div>
              <div class="admin-details-meta-row">
                <span class="admin-hero-meta-item" dir="ltr"><?= e($app['email']) ?></span>
                <span class="admin-hero-meta-sep">•</span>
                <span class="admin-hero-meta-item" dir="ltr"><?= e($app['phone_number']) ?></span>
                <span class="admin-hero-meta-sep">•</span>
                <span class="admin-hero-meta-item">
                  <?= e(__('admin_perf_th_submitted')) ?>: <?= e(format_datetime($app['created_at'])) ?>
                </span>
              </div>
            </div>
          </div>
        </section>

        <!-- Details Grid Layout -->
        <div class="admin-details-grid">

          <!-- 1. Applicant Account & Identity Card -->
          <div class="admin-details-card">
            <div class="admin-details-card-header">
              <div class="admin-card-icon" aria-hidden="true">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                  <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path>
                  <circle cx="12" cy="7" r="4"></circle>
                </svg>
              </div>
              <h3 class="admin-details-card-title"><?= e(__('admin_perf_section_account')) ?></h3>
            </div>
            <div class="admin-details-card-body">
              <dl class="admin-info-dl">
                <div class="admin-info-row">
                  <dt class="admin-info-dt"><?= e(__('admin_perf_th_applicant')) ?></dt>
                  <dd class="admin-info-dd"><strong><?= e($app['full_name']) ?></strong></dd>
                </div>
                <div class="admin-info-row">
                  <dt class="admin-info-dt"><?= e(__('admin_perf_th_email')) ?></dt>
                  <dd class="admin-info-dd"><span dir="ltr"><?= e($app['email']) ?></span></dd>
                </div>
                <div class="admin-info-row">
                  <dt class="admin-info-dt"><?= e(__('admin_users_th_phone')) ?></dt>
                  <dd class="admin-info-dd"><span dir="ltr"><?= e($app['phone_number']) ?></span></dd>
                </div>
                <div class="admin-info-row">
                  <dt class="admin-info-dt"><?= e(__('admin_user_identity_type')) ?></dt>
                  <dd class="admin-info-dd"><?= e(__('id_type_' . $app['identity_type'], $app['identity_type'])) ?></dd>
                </div>
                <div class="admin-info-row">
                  <dt class="admin-info-dt"><?= e(__('admin_perf_th_identity')) ?></dt>
                  <dd class="admin-info-dd">
                    <span class="admin-masked-pill" dir="ltr"><?= e($maskedId) ?></span>
                  </dd>
                </div>
                <div class="admin-info-row">
                  <dt class="admin-info-dt"><?= e(__('admin_perf_th_country')) ?></dt>
                  <dd class="admin-info-dd"><span><?= e($countryName) ?></span> (<code><?= e($app['identity_issuing_country_code']) ?></code>)</dd>
                </div>
                <div class="admin-info-row">
                  <dt class="admin-info-dt"><?= e(__('admin_users_th_status')) ?></dt>
                  <dd class="admin-info-dd">
                    <span class="badge <?= ($app['account_status'] === 'active') ? 'badge-success' : 'badge-danger' ?>">
                      <?= e(__('account_status_' . $app['account_status'], $app['account_status'])) ?>
                    </span>
                  </dd>
                </div>
                <div class="admin-info-row">
                  <dt class="admin-info-dt"><?= e(__('admin_user_registered_at')) ?></dt>
                  <dd class="admin-info-dd"><?= e(format_datetime($app['user_registered_at'])) ?></dd>
                </div>
              </dl>
            </div>
          </div>

          <!-- 2. Performer Profile & Vetting Details Card -->
          <div class="admin-details-card">
            <div class="admin-details-card-header">
              <div class="admin-card-icon" aria-hidden="true">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                  <path d="M16 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path>
                  <circle cx="8.5" cy="7" r="4"></circle>
                  <polyline points="17 11 19 13 23 9"></polyline>
                </svg>
              </div>
              <h3 class="admin-details-card-title"><?= e(__('admin_perf_section_profile')) ?></h3>
            </div>
            <div class="admin-details-card-body">
              <dl class="admin-info-dl">
                <div class="admin-info-row">
                  <dt class="admin-info-dt"><?= e(__('admin_perf_exp_years')) ?></dt>
                  <dd class="admin-info-dd">
                    <strong><?= e(str_replace(':years', (string)$app['experience_years'], __('admin_perf_exp_years_val'))) ?></strong>
                  </dd>
                </div>
                <div class="admin-info-row">
                  <dt class="admin-info-dt"><?= e(__('admin_perf_emergency_phone')) ?></dt>
                  <dd class="admin-info-dd">
                    <span dir="ltr"><?= e($app['emergency_phone'] ?: '—') ?></span>
                  </dd>
                </div>
                <div class="admin-info-row">
                  <dt class="admin-info-dt"><?= e(__('admin_perf_reviewed_by')) ?></dt>
                  <dd class="admin-info-dd">
                    <?= e($app['reviewer_name'] ? $app['reviewer_name'] . ' (' . $app['reviewer_email'] . ')' : __('admin_perf_no_reviewer')) ?>
                  </dd>
                </div>
                <div class="admin-info-row">
                  <dt class="admin-info-dt"><?= e(__('admin_perf_reviewed_at')) ?></dt>
                  <dd class="admin-info-dd">
                    <?= e($app['reviewed_at'] ? format_datetime($app['reviewed_at']) : __('admin_perf_no_reviewer')) ?>
                  </dd>
                </div>
                <div class="admin-info-row">
                  <dt class="admin-info-dt"><?= e(__('admin_perf_review_notes')) ?></dt>
                  <dd class="admin-info-dd">
                    <span class="admin-text-subtle"><?= e($app['review_notes'] ?: __('admin_perf_no_notes')) ?></span>
                  </dd>
                </div>
              </dl>
            </div>
          </div>

          <!-- 3. Uploaded Verification Documents Card -->
          <div class="admin-details-card" style="grid-column: 1 / -1;">
            <div class="admin-details-card-header">
              <div class="admin-card-icon" aria-hidden="true">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                  <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
                  <polyline points="14 2 14 8 20 8"></polyline>
                  <line x1="16" y1="13" x2="8" y2="13"></line>
                  <line x1="16" y1="17" x2="8" y2="17"></line>
                  <polyline points="10 9 9 9 8 9"></polyline>
                </svg>
              </div>
              <h3 class="admin-details-card-title"><?= e(__('admin_perf_section_documents')) ?></h3>
            </div>
            <div class="admin-details-card-body">
              <?php if (!empty($app['documents'])): ?>
                <div class="admin-docs-grid">
                  <?php foreach ($app['documents'] as $doc): ?>
                    <div class="admin-doc-card">
                      <div class="admin-doc-icon" aria-hidden="true">
                        <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                          <path d="M13 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V9z"></path>
                          <polyline points="13 2 13 9 20 9"></polyline>
                        </svg>
                      </div>
                      <div class="admin-doc-content">
                        <strong class="admin-doc-type"><?= e(performer_document_type_name($doc['document_type'])) ?></strong>
                        <span class="admin-doc-name" title="<?= e($doc['file_name']) ?>"><?= e($doc['file_name']) ?></span>
                        <div class="admin-doc-meta">
                          <span><?= number_format($doc['file_size_kb']) ?> KB</span>
                          <span>•</span>
                          <span><?= e(format_datetime($doc['uploaded_at'])) ?></span>
                        </div>
                      </div>
                      <div class="admin-doc-action">
                        <a href="<?= url('admin/performers/document.php?id=' . $doc['id']) ?>" target="_blank" rel="noopener" class="btn btn-outline btn-sm">
                          <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path>
                            <circle cx="12" cy="12" r="3"></circle>
                          </svg>
                          <span><?= e(__('admin_perf_doc_view_btn')) ?></span>
                        </a>
                      </div>
                    </div>
                  <?php endforeach; ?>
                </div>
              <?php else: ?>
                <div class="admin-text-subtle" style="padding: 1rem 0;">
                  <?= e(__('admin_perf_doc_empty')) ?>
                </div>
              <?php endif; ?>
            </div>
          </div>

          <!-- 4. Administrative Decision Panel Card -->
          <div class="admin-details-card">
            <div class="admin-details-card-header">
              <div class="admin-card-icon" aria-hidden="true">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                  <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"></path>
                </svg>
              </div>
              <h3 class="admin-details-card-title"><?= e(__('admin_perf_section_decisions')) ?></h3>
            </div>
            <div class="admin-details-card-body">
              <div class="admin-current-status-row" style="margin-bottom: 1.25rem;">
                <span class="admin-status-label"><?= e(__('admin_perf_th_status')) ?>:</span>
                <span class="badge <?= e($statusClass) ?>"><?= e($statusLabel) ?></span>
              </div>

              <?php if ($app['application_status'] === 'pending_review'): ?>
                <!-- Pending Review Decisions: Approve or Reject -->
                <div class="admin-decision-forms-stack">
                  <!-- Approve Form -->
                  <form method="POST" action="<?= url('admin/performers/show.php?id=' . $app['profile_id']) ?>" class="admin-decision-form" onsubmit="return confirm('<?= e(__('admin_perf_confirm_approve')) ?>');">
                    <?= csrf_field() ?>
                    <input type="hidden" name="admin_action" value="approve">
                    
                    <div class="admin-form-group">
                      <label for="approvalNotes" class="admin-filter-label"><?= e(__('admin_perf_approval_notes_label')) ?></label>
                      <input type="text" id="approvalNotes" name="approval_notes" class="admin-input-control" placeholder="<?= e(__('admin_perf_approval_notes_placeholder')) ?>">
                    </div>

                    <button type="submit" class="btn btn-gold btn-md" style="width: 100%; justify-content: center;">
                      <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <polyline points="20 6 9 17 4 12"></polyline>
                      </svg>
                      <span><?= e(__('admin_perf_btn_approve')) ?></span>
                    </button>
                  </form>

                  <div class="admin-form-divider"></div>

                  <!-- Reject Form -->
                  <form method="POST" action="<?= url('admin/performers/show.php?id=' . $app['profile_id']) ?>" class="admin-decision-form" onsubmit="return confirm('<?= e(__('admin_perf_confirm_reject')) ?>');">
                    <?= csrf_field() ?>
                    <input type="hidden" name="admin_action" value="reject">

                    <div class="admin-form-group">
                      <label for="rejectionReason" class="admin-filter-label"><?= e(__('admin_perf_rejection_reason_label')) ?> <span style="color: #dc2626;">*</span></label>
                      <input type="text" id="rejectionReason" name="rejection_reason" class="admin-input-control" placeholder="<?= e(__('admin_perf_rejection_reason_placeholder')) ?>" required>
                    </div>

                    <button type="submit" class="btn btn-outline btn-md admin-btn-danger-outline" style="width: 100%; justify-content: center;">
                      <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <circle cx="12" cy="12" r="10"></circle>
                        <line x1="15" y1="9" x2="9" y2="15"></line>
                        <line x1="9" y1="9" x2="15" y2="15"></line>
                      </svg>
                      <span><?= e(__('admin_perf_btn_reject')) ?></span>
                    </button>
                  </form>
                </div>

              <?php elseif ($app['application_status'] === 'approved'): ?>
                <?php if ($isAdmin): ?>
                <!-- Approved State: Admin Can Suspend -->
                <form method="POST" action="<?= url('admin/performers/show.php?id=' . $app['profile_id']) ?>" class="admin-decision-form" onsubmit="return confirm('<?= e(__('admin_perf_confirm_suspend')) ?>');">
                  <?= csrf_field() ?>
                  <input type="hidden" name="admin_action" value="suspend">

                  <div class="admin-form-group">
                    <label for="suspensionReason" class="admin-filter-label"><?= e(__('admin_perf_suspension_reason_label')) ?> <span style="color: #dc2626;">*</span></label>
                    <input type="text" id="suspensionReason" name="suspension_reason" class="admin-input-control" placeholder="<?= e(__('admin_perf_suspension_reason_placeholder')) ?>" required>
                  </div>

                  <button type="submit" class="btn btn-outline btn-md admin-btn-danger-outline" style="width: 100%; justify-content: center;">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                      <circle cx="12" cy="12" r="10"></circle>
                      <line x1="10" y1="15" x2="10" y2="9"></line>
                      <line x1="14" y1="15" x2="14" y2="9"></line>
                    </svg>
                    <span><?= e(__('admin_perf_btn_suspend')) ?></span>
                  </button>
                </form>
                <?php else: ?>
                <!-- Approved State: Supervisor Read-Only Overview -->
                <div class="admin-protection-note">
                  <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path>
                    <polyline points="22 4 12 14.01 9 11.01"></polyline>
                  </svg>
                  <span><?= e(__('admin_perf_metric_approved')) ?> — <?= e(__('admin_perf_verified_active', 'مؤدٍ معتمد ومتاح للمهام الميدانية')) ?></span>
                </div>
                <?php endif; ?>

              <?php elseif ($app['application_status'] === 'suspended'): ?>
                <?php if ($isAdmin): ?>
                <!-- Suspended State: Admin Can Reactivate & Re-approve -->
                <form method="POST" action="<?= url('admin/performers/show.php?id=' . $app['profile_id']) ?>" class="admin-decision-form" onsubmit="return confirm('<?= e(__('admin_perf_confirm_reactivate')) ?>');">
                  <?= csrf_field() ?>
                  <input type="hidden" name="admin_action" value="reactivate">

                  <div class="admin-form-group">
                    <label for="reactivateNotes" class="admin-filter-label"><?= e(__('admin_perf_approval_notes_label')) ?></label>
                    <input type="text" id="reactivateNotes" name="approval_notes" class="admin-input-control" placeholder="<?= e(__('admin_perf_approval_notes_placeholder')) ?>">
                  </div>

                  <button type="submit" class="btn btn-gold btn-md" style="width: 100%; justify-content: center;">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                      <polyline points="20 6 9 17 4 12"></polyline>
                    </svg>
                    <span><?= e(__('admin_perf_btn_reactivate')) ?></span>
                  </button>
                </form>
                <?php else: ?>
                <!-- Suspended State: Supervisor Read-Only Notice -->
                <div class="admin-protection-note">
                  <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <circle cx="12" cy="12" r="10"></circle>
                    <line x1="12" y1="8" x2="12" y2="12"></line>
                    <line x1="12" y1="16" x2="12.01" y2="16"></line>
                  </svg>
                  <span><?= e(__('admin_perf_metric_suspended_sub')) ?></span>
                </div>
                <?php endif; ?>

              <?php else: ?>
                <!-- Rejected Terminal State -->
                <div class="admin-protection-note">
                  <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <circle cx="12" cy="12" r="10"></circle>
                    <line x1="12" y1="8" x2="12" y2="12"></line>
                    <line x1="12" y1="16" x2="12.01" y2="16"></line>
                  </svg>
                  <span><?= e(__('admin_perf_metric_rejected_sub')) ?> — <?= e($app['review_notes'] ?: __('admin_perf_no_notes')) ?></span>
                </div>
              <?php endif; ?>
            </div>
          </div>

          <!-- 5. Field Assignments Record Card -->
          <div class="admin-details-card">
            <div class="admin-details-card-header">
              <div class="admin-card-icon" aria-hidden="true">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                  <path d="M10 13a5 5 0 0 0 7.54.54l3-3a5 5 0 0 0-7.07-7.07l-1.72 1.71"></path>
                  <path d="M14 11a5 5 0 0 0-7.54-.54l-3 3a5 5 0 0 0 7.07 7.07l1.71-1.71"></path>
                </svg>
              </div>
              <h3 class="admin-details-card-title"><?= e(__('admin_perf_section_assignments')) ?></h3>
            </div>
            <div class="admin-details-card-body">
              <div class="admin-activity-stats-row">
                <div class="admin-activity-stat-box">
                  <span class="admin-stat-num"><?= number_format($app['assignments_summary']['total']) ?></span>
                  <span class="admin-stat-text"><?= e(__('admin_perf_act_total_assignments')) ?></span>
                </div>
                <div class="admin-activity-stat-box">
                  <span class="admin-stat-num"><?= number_format($app['assignments_summary']['active']) ?></span>
                  <span class="admin-stat-text"><?= e(__('admin_perf_act_active_assignments')) ?></span>
                </div>
                <div class="admin-activity-stat-box">
                  <span class="admin-stat-num"><?= number_format($app['assignments_summary']['completed']) ?></span>
                  <span class="admin-stat-text"><?= e(__('admin_perf_act_completed_assignments')) ?></span>
                </div>
              </div>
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
