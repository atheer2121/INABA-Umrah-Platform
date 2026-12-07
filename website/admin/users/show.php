<?php
/**
 * INABA (إنابة) — Admin User Details & Safe Account Management
 * Phase A2: Comprehensive Details, Safe Role & Status Mutations, Dependency Protection
 */

require_once __DIR__ . '/../../bootstrap.php';

// Strict Admin-only Access Guard
RequireRole::handle('admin');

$userService = new AdminUserService();
$currentAdminId = (int)Auth::id();

$userId = (int)($_GET['id'] ?? 0);

// POST Actions Handler (PRG Pattern)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        Session::flash('error', __('auth_csrf_failed', 'انتهت صلاحية الجلسة، يرجى المحاولة مجدداً.'));
        header('Location: ' . url('admin/users/show.php?id=' . $userId));
        exit;
    }

    $action = trim((string)($_POST['admin_action'] ?? ''));

    if ($action === 'update_status') {
        $newStatus = trim((string)($_POST['new_status'] ?? ''));
        $result = $userService->updateAccountStatus($userId, $newStatus, $currentAdminId);
        if ($result['success']) {
            Session::flash('success', __('admin_status_updated_success'));
        } else {
            Session::flash('error', __($result['error'] ?? 'admin_err_status_update_failed'));
        }
        header('Location: ' . url('admin/users/show.php?id=' . $userId));
        exit;
    }

    if ($action === 'add_role') {
        $roleCode = trim((string)($_POST['role_code'] ?? ''));
        $result = $userService->assignRole($userId, $roleCode, $currentAdminId);
        if ($result['success']) {
            Session::flash('success', __('admin_role_added_success'));
        } else {
            Session::flash('error', __($result['error'] ?? 'admin_err_role_add_failed'));
        }
        header('Location: ' . url('admin/users/show.php?id=' . $userId));
        exit;
    }

    if ($action === 'remove_role') {
        $roleCode = trim((string)($_POST['role_code'] ?? ''));
        $result = $userService->removeRole($userId, $roleCode, $currentAdminId);
        if ($result['success']) {
            Session::flash('success', __('admin_role_removed_success'));
        } else {
            Session::flash('error', __($result['error'] ?? 'admin_err_role_remove_failed'));
        }
        header('Location: ' . url('admin/users/show.php?id=' . $userId));
        exit;
    }

    if ($action === 'delete_user') {
        $confirmPhrase = trim((string)($_POST['confirm_phrase'] ?? ''));
        $adminPassword = (string)($_POST['admin_password'] ?? '');

        $result = $userService->permanentlyDeleteUser($userId, $currentAdminId, $confirmPhrase, $adminPassword);
        if ($result['success']) {
            Session::flash('success', __('admin_user_delete_success'));
            header('Location: ' . url('admin/users/index.php'));
            exit;
        } else {
            Session::flash('error', __($result['error'] ?? 'admin_user_delete_failed'));
            header('Location: ' . url('admin/users/show.php?id=' . $userId));
            exit;
        }
    }
}

// Fetch User Details
$user = ($userId > 0) ? $userService->getUserDetails($userId) : null;
$deletionEligibility = ($user !== null) 
    ? $userService->getPermanentDeletionEligibility($userId, $currentAdminId) 
    : null;

$pageTitle = __('admin_user_details_title');
$topbarTitle = __('admin_user_details_title');
$locale = current_locale();
$dir = current_direction();

$flashSuccess = Session::getFlash('success');
$flashError   = Session::getFlash('error');

$isSelf = ($user !== null && (int)$user['id'] === $currentAdminId);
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
        <a href="<?= url('admin/users/index.php') ?>" class="admin-back-link">
          <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <?php if ($dir === 'rtl'): ?>
              <line x1="5" y1="12" x2="19" y2="12"></line>
              <polyline points="12 5 19 12 12 19"></polyline>
            <?php else: ?>
              <line x1="19" y1="12" x2="5" y2="12"></line>
              <polyline points="12 19 5 12 12 5"></polyline>
            <?php endif; ?>
          </svg>
          <span><?= e(__('admin_user_back_to_list')) ?></span>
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

      <?php if ($user === null): ?>
        <!-- User Not Found State -->
        <div class="admin-empty-table-state admin-details-not-found">
          <svg width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <circle cx="12" cy="12" r="10"></circle>
            <line x1="12" y1="8" x2="12" y2="12"></line>
            <line x1="12" y1="16" x2="12.01" y2="16"></line>
          </svg>
          <h3><?= e(__('admin_err_user_not_found')) ?></h3>
          <p><?= e(__('admin_users_empty_desc')) ?></p>
          <a href="<?= url('admin/users/index.php') ?>" class="btn btn-gold btn-md">
            <?= e(__('admin_user_back_to_list')) ?>
          </a>
        </div>

      <?php else: ?>
        <?php
          $uAvatar = resolve_user_avatar($user['profile_image_path'], $user['full_name']);

          $statusBadgeClass = match ($user['account_status']) {
              'active'    => 'badge-success',
              'suspended' => 'badge-danger',
              default     => 'badge-warning',
          };
          $statusLabel = match ($user['account_status']) {
              'active'    => __('account_status_active'),
              'suspended' => __('account_status_suspended'),
              default     => __('account_status_pending'),
          };

          // Masked identity number (Strict Privacy: e.g. ******1234)
          $rawIdNum = trim((string)($user['identity_number'] ?? ''));
          $maskedId = '';
          if ($rawIdNum !== '') {
              $idLen = strlen($rawIdNum);
              if ($idLen <= 4) {
                  $maskedId = '****';
              } else {
                  $maskedId = str_repeat('*', max(4, $idLen - 4)) . substr($rawIdNum, -4);
              }
          }

          // Gather assigned role codes and determine available roles to add
          $assignedRoleCodes = array_map(fn($r) => $r['role_name'], $user['roles']);
          $allSystemRoles = ['requester', 'performer', 'supervisor', 'admin'];
          $availableRolesToAdd = array_values(array_diff($allSystemRoles, $assignedRoleCodes));
        ?>

        <!-- Hero Card: Profile Summary -->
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
                <h2 class="admin-details-user-name"><?= e($user['full_name']) ?></h2>
                <span class="badge <?= e($statusBadgeClass) ?>"><?= e($statusLabel) ?></span>
                <?php if ($isSelf): ?>
                  <span class="admin-role-chip role-chip-admin">
                    <?= e(__('admin_nav_dashboard')) ?> (<?= e(__('admin_users_th_num')) ?> <?= $user['id'] ?> — <?= e(__('app_name')) ?>)
                  </span>
                <?php endif; ?>
              </div>
              <div class="admin-details-meta-row">
                <span class="admin-hero-meta-item" dir="ltr"><?= e($user['email']) ?></span>
                <span class="admin-hero-meta-sep">•</span>
                <span class="admin-hero-meta-item" dir="ltr"><?= e($user['phone_number']) ?></span>
                <span class="admin-hero-meta-sep">•</span>
                <span class="admin-hero-meta-item">
                  <?= e(__('admin_user_registered_at')) ?>: <?= e(format_datetime($user['created_at'])) ?>
                </span>
              </div>
            </div>
          </div>
        </section>

        <!-- Details Grid Layout -->
        <div class="admin-details-grid">

          <!-- 1. Basic Information Card -->
          <div class="admin-details-card">
            <div class="admin-details-card-header">
              <div class="admin-card-icon" aria-hidden="true">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                  <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path>
                  <circle cx="12" cy="7" r="4"></circle>
                </svg>
              </div>
              <h3 class="admin-details-card-title"><?= e(__('admin_user_basic_info')) ?></h3>
            </div>
            <div class="admin-details-card-body">
              <dl class="admin-info-dl">
                <div class="admin-info-row">
                  <dt class="admin-info-dt"><?= e(__('admin_user_id_label')) ?></dt>
                  <dd class="admin-info-dd"><code>#<?= e($user['id']) ?></code></dd>
                </div>
                <div class="admin-info-row">
                  <dt class="admin-info-dt"><?= e(__('admin_users_th_user')) ?></dt>
                  <dd class="admin-info-dd"><strong><?= e($user['full_name']) ?></strong></dd>
                </div>
                <div class="admin-info-row">
                  <dt class="admin-info-dt"><?= e(__('admin_users_th_email')) ?></dt>
                  <dd class="admin-info-dd"><span dir="ltr"><?= e($user['email']) ?></span></dd>
                </div>
                <div class="admin-info-row">
                  <dt class="admin-info-dt"><?= e(__('admin_users_th_phone')) ?></dt>
                  <dd class="admin-info-dd"><span dir="ltr"><?= e($user['phone_number']) ?></span></dd>
                </div>
                <div class="admin-info-row">
                  <dt class="admin-info-dt"><?= e(__('admin_user_identity_type')) ?></dt>
                  <dd class="admin-info-dd"><?= e(__('id_type_' . $user['identity_type'], $user['identity_type'])) ?></dd>
                </div>
                <div class="admin-info-row">
                  <dt class="admin-info-dt"><?= e(__('admin_user_identity_masked')) ?></dt>
                  <dd class="admin-info-dd">
                    <span class="admin-masked-pill" dir="ltr"><?= e($maskedId) ?></span>
                  </dd>
                </div>
                <div class="admin-info-row">
                  <dt class="admin-info-dt"><?= e(__('admin_user_country')) ?></dt>
                  <dd class="admin-info-dd"><code><?= e($user['identity_issuing_country_code']) ?></code></dd>
                </div>
                <div class="admin-info-row">
                  <dt class="admin-info-dt"><?= e(__('admin_user_registered_at')) ?></dt>
                  <dd class="admin-info-dd"><?= e(format_datetime($user['created_at'])) ?></dd>
                </div>
                <div class="admin-info-row">
                  <dt class="admin-info-dt"><?= e(__('admin_user_updated_at')) ?></dt>
                  <dd class="admin-info-dd"><?= e(format_datetime($user['updated_at'])) ?></dd>
                </div>
              </dl>
            </div>
          </div>

          <!-- 2. Account Status Management Card -->
          <div class="admin-details-card">
            <div class="admin-details-card-header">
              <div class="admin-card-icon" aria-hidden="true">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                  <circle cx="12" cy="12" r="10"></circle>
                  <path d="M12 6v6l4 2"></path>
                </svg>
              </div>
              <h3 class="admin-details-card-title"><?= e(__('admin_user_status_management')) ?></h3>
            </div>
            <div class="admin-details-card-body">
              <div class="admin-status-control-box">
                <div class="admin-current-status-row">
                  <span class="admin-status-label"><?= e(__('admin_users_th_status')) ?>:</span>
                  <span class="badge <?= e($statusBadgeClass) ?>"><?= e($statusLabel) ?></span>
                </div>

                <?php if ($isSelf): ?>
                  <div class="admin-protection-note">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                      <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"></path>
                    </svg>
                    <span><?= e(__('admin_err_self_status')) ?></span>
                  </div>
                <?php else: ?>
                  <form method="POST" action="<?= url('admin/users/show.php?id=' . $user['id']) ?>" class="admin-status-form" onsubmit="return confirm('<?= e(__('admin_user_confirm_status')) ?>');">
                    <?= csrf_field() ?>
                    <input type="hidden" name="admin_action" value="update_status">
                    
                    <div class="admin-form-group">
                      <label for="newStatusSelect" class="admin-filter-label"><?= e(__('admin_user_status_management')) ?></label>
                      <select id="newStatusSelect" name="new_status" class="admin-select-control" required>
                        <option value="active" <?= ($user['account_status'] === 'active') ? 'selected' : '' ?>><?= e(__('account_status_active')) ?></option>
                        <option value="suspended" <?= ($user['account_status'] === 'suspended') ? 'selected' : '' ?>><?= e(__('account_status_suspended')) ?></option>
                        <option value="pending" <?= ($user['account_status'] === 'pending') ? 'selected' : '' ?>><?= e(__('account_status_pending')) ?></option>
                      </select>
                    </div>

                    <button type="submit" class="btn btn-gold btn-md admin-btn-submit">
                      <?= e(__('admin_user_status_change_btn')) ?>
                    </button>
                  </form>
                <?php endif; ?>
              </div>
            </div>
          </div>

          <!-- 3. Roles Management Card -->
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
              <h3 class="admin-details-card-title"><?= e(__('admin_user_roles_management')) ?></h3>
            </div>
            <div class="admin-details-card-body">
              <!-- Current Roles List -->
              <div class="admin-roles-list">
                <?php foreach ($user['roles'] as $r): 
                  $roleBadgeClass = match ($r['role_name']) {
                      'admin'      => 'role-chip-admin',
                      'requester'  => 'role-chip-requester',
                      'performer'  => 'role-chip-performer',
                      'supervisor' => 'role-chip-supervisor',
                      default      => 'role-chip-default',
                  };
                  $canRemove = !($isSelf && $r['role_name'] === 'admin');
                ?>
                  <div class="admin-role-item-row">
                    <div class="admin-role-item-info">
                      <span class="admin-role-chip <?= e($roleBadgeClass) ?>">
                        <?= e(role_display_name($r['role_name'])) ?>
                      </span>
                      <?php if (!empty($r['assigned_at'])): ?>
                        <span class="admin-role-assigned-date">
                          <?= e(format_datetime($r['assigned_at'])) ?>
                        </span>
                      <?php endif; ?>
                    </div>

                    <?php if ($canRemove): ?>
                      <form method="POST" action="<?= url('admin/users/show.php?id=' . $user['id']) ?>" class="admin-role-remove-form" onsubmit="return confirm('<?= e(__('admin_user_confirm_remove_role')) ?>');">
                        <?= csrf_field() ?>
                        <input type="hidden" name="admin_action" value="remove_role">
                        <input type="hidden" name="role_code" value="<?= e($r['role_name']) ?>">
                        <button type="submit" class="admin-btn-remove-role" title="<?= e(__('admin_user_role_remove_btn')) ?>" aria-label="<?= e(__('admin_user_role_remove_btn')) ?>">
                          <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <line x1="18" y1="6" x2="6" y2="18"></line>
                            <line x1="6" y1="6" x2="18" y2="18"></line>
                          </svg>
                          <span><?= e(__('admin_user_role_remove_btn')) ?></span>
                        </button>
                      </form>
                    <?php else: ?>
                      <span class="admin-text-subtle" title="<?= e(__('admin_err_self_role')) ?>">
                        <?= e(__('admin_role_administrator')) ?>
                      </span>
                    <?php endif; ?>
                  </div>
                <?php endforeach; ?>
              </div>

              <!-- Add New Role Section -->
              <?php if (!empty($availableRolesToAdd)): ?>
                <div class="admin-add-role-box">
                  <h4 class="admin-add-role-title"><?= e(__('admin_user_role_add_btn')) ?></h4>
                  <form method="POST" action="<?= url('admin/users/show.php?id=' . $user['id']) ?>" class="admin-add-role-form">
                    <?= csrf_field() ?>
                    <input type="hidden" name="admin_action" value="add_role">

                    <div class="admin-add-role-fields">
                      <select name="role_code" class="admin-select-control" required>
                        <option value=""><?= e(__('admin_user_select_role')) ?></option>
                        <?php foreach ($availableRolesToAdd as $availRole): 
                          $isPerfDisabled = ($availRole === 'performer' && (empty($user['activity_performer']['has_profile']) || ($user['activity_performer']['application_status'] ?? '') !== 'approved'));
                        ?>
                          <?php if ($isPerfDisabled): ?>
                            <option value="performer" disabled>
                              <?= e(role_display_name('performer')) ?> (<?= e(__('admin_user_performer_not_approved_hint')) ?>)
                            </option>
                          <?php else: ?>
                            <option value="<?= e($availRole) ?>"><?= e(role_display_name($availRole)) ?></option>
                          <?php endif; ?>
                        <?php endforeach; ?>
                      </select>
                      <button type="submit" class="btn btn-outline btn-md">
                        <?= e(__('admin_user_role_add_btn')) ?>
                      </button>
                    </div>
                  </form>
                </div>
              <?php endif; ?>
            </div>
          </div>

          <!-- 4. Related Platform Activity Summary Card -->
          <div class="admin-details-card">
            <div class="admin-details-card-header">
              <div class="admin-card-icon" aria-hidden="true">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                  <polyline points="22 12 18 12 15 21 9 3 6 12 2 12"></polyline>
                </svg>
              </div>
              <h3 class="admin-details-card-title"><?= e(__('admin_user_related_activity')) ?></h3>
            </div>
            <div class="admin-details-card-body">
              <div class="admin-activity-blocks">
                <!-- Requester Section -->
                <div class="admin-activity-block">
                  <h4 class="admin-activity-heading"><?= e(role_display_name('requester')) ?></h4>
                  <div class="admin-activity-stats-row">
                    <div class="admin-activity-stat-box">
                      <span class="admin-stat-num"><?= number_format($user['activity_requester']['beneficiaries_count'] ?? 0) ?></span>
                      <span class="admin-stat-text"><?= e(__('admin_user_act_beneficiaries')) ?></span>
                    </div>
                    <div class="admin-activity-stat-box">
                      <span class="admin-stat-num"><?= number_format($user['activity_requester']['requests_count'] ?? 0) ?></span>
                      <span class="admin-stat-text"><?= e(__('admin_user_act_requests')) ?></span>
                    </div>
                  </div>
                </div>

                <!-- Performer Section -->
                <div class="admin-activity-block">
                  <h4 class="admin-activity-heading"><?= e(role_display_name('performer')) ?></h4>
                  <?php if (!empty($user['activity_performer']['has_profile'])): ?>
                    <div class="admin-activity-stats-row">
                      <div class="admin-activity-stat-box">
                        <span class="badge <?= e(performer_application_status_badge_class($user['activity_performer']['application_status'] ?? '')) ?>">
                          <?= e(performer_application_status_name($user['activity_performer']['application_status'] ?? '')) ?>
                        </span>
                        <span class="admin-stat-text"><?= e(__('admin_user_act_perf_status')) ?></span>
                      </div>
                      <div class="admin-activity-stat-box">
                        <span class="admin-stat-num"><?= number_format($user['activity_performer']['assignments_count'] ?? 0) ?></span>
                        <span class="admin-stat-text"><?= e(__('admin_user_act_assignments')) ?></span>
                      </div>
                    </div>
                  <?php else: ?>
                    <p class="admin-text-subtle"><?= e(__('admin_user_no_perf_profile')) ?></p>
                  <?php endif; ?>
                </div>

                <!-- Supervisor Section -->
                <div class="admin-activity-block">
                  <h4 class="admin-activity-heading"><?= e(role_display_name('supervisor')) ?></h4>
                  <div class="admin-activity-stats-row">
                    <div class="admin-activity-stat-box">
                      <span class="admin-stat-num"><?= number_format($user['activity_supervisor']['assigned_count'] ?? 0) ?></span>
                      <span class="admin-stat-text"><?= e(__('admin_user_act_supervised')) ?></span>
                    </div>
                  </div>
                </div>
              </div>
            </div>
          </div>

          <!-- 5. Danger Zone: Permanent Account Deletion Card -->
          <div class="admin-danger-zone">
            <div class="admin-danger-zone-header">
              <div class="admin-danger-zone-icon" aria-hidden="true">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                  <path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"></path>
                  <line x1="12" y1="9" x2="12" y2="13"></line>
                  <line x1="12" y1="17" x2="12.01" y2="17"></line>
                </svg>
              </div>
              <h3 class="admin-danger-zone-title"><?= e(__('admin_user_delete_danger_zone')) ?></h3>
            </div>
            <div class="admin-danger-zone-body">
              <div class="admin-danger-zone-item">
                <div class="admin-danger-zone-text">
                  <h4><?= e(__('admin_user_delete_action')) ?></h4>
                  <p><?= e(__('admin_user_delete_danger_zone_desc')) ?></p>
                </div>

                <div class="admin-danger-zone-action">
                  <?php if (!empty($deletionEligibility['eligible'])): ?>
                    <button type="button" class="btn btn-danger btn-md open-delete-modal-btn" data-user-id="<?= (int)$user['id'] ?>" data-user-name="<?= e($user['full_name']) ?>" data-user-email="<?= e($user['email']) ?>">
                      <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <polyline points="3 6 5 6 21 6"></polyline>
                        <path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path>
                        <line x1="10" y1="11" x2="10" y2="17"></line>
                        <line x1="14" y1="11" x2="14" y2="17"></line>
                      </svg>
                      <span><?= e(__('admin_user_delete_action')) ?></span>
                    </button>
                  <?php else: ?>
                    <button type="button" class="btn btn-danger btn-md" disabled title="<?= e(__('admin_user_delete_blocked')) ?>">
                      <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <polyline points="3 6 5 6 21 6"></polyline>
                        <path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path>
                      </svg>
                      <span><?= e(__('admin_user_delete_action')) ?></span>
                    </button>
                  <?php endif; ?>
                </div>
              </div>

              <!-- Eligibility Status Details -->
              <?php if (!empty($deletionEligibility['eligible'])): ?>
                <div class="admin-alert admin-alert-success" style="margin: 0;">
                  <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <polyline points="20 6 9 17 4 12"></polyline>
                  </svg>
                  <span><?= e(__('admin_user_delete_eligible_badge')) ?></span>
                </div>
              <?php else: ?>
                <div class="admin-blockers-list">
                  <div class="admin-blockers-title">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                      <circle cx="12" cy="12" r="10"></circle>
                      <line x1="4.93" y1="4.93" x2="19.07" y2="19.07"></line>
                    </svg>
                    <span><?= e(__($deletionEligibility['error'] ?? 'admin_user_delete_blocked_badge')) ?></span>
                  </div>

                  <?php 
                  $activeBlockers = array_filter($deletionEligibility['blocking_counts'] ?? [], fn($cnt) => $cnt > 0);
                  if (!empty($activeBlockers)): 
                    $depLabels = [
                      'requests_owned'          => 'admin_user_delete_dep_requests',
                      'assignments_performed'   => 'admin_user_delete_dep_assignments',
                      'assignments_supervised'  => 'admin_user_delete_dep_supervised',
                      'step_verifications'      => 'admin_user_delete_dep_step_verifs',
                      'evidence_verifications'  => 'admin_user_delete_dep_evidence_verifs',
                      'document_reviews'        => 'admin_user_delete_dep_doc_reviews',
                      'status_history_changes'  => 'admin_user_delete_dep_status_history',
                      'certificates_issued'     => 'admin_user_delete_dep_certificates',
                      'performer_reviews'       => 'admin_user_delete_dep_perf_reviews',
                      'performer_doc_reviews'   => 'admin_user_delete_dep_perf_doc_reviews',
                      'audit_logs_actor'        => 'admin_user_delete_dep_audit_logs',
                      'roles_assigned'          => 'admin_user_delete_dep_roles_assigned',
                      'payments_linked'         => 'admin_user_delete_dep_payments',
                    ];
                  ?>
                    <div class="admin-blockers-grid">
                      <?php foreach ($activeBlockers as $depKey => $depCount): ?>
                        <div class="admin-blocker-chip">
                          <span><?= e(__($depLabels[$depKey] ?? $depKey)) ?></span>
                          <span class="admin-blocker-count"><?= number_format($depCount) ?></span>
                        </div>
                      <?php endforeach; ?>
                    </div>
                  <?php endif; ?>
                </div>
              <?php endif; ?>

            </div>
          </div>

        </div>
      <?php endif; ?>

    </main>
  </div>
</div>

<?php if ($user !== null && !empty($deletionEligibility['eligible'])): ?>
<!-- Permanent Deletion Confirmation Modal -->
<div class="admin-modal-backdrop" id="deleteConfirmModal" aria-hidden="true">
  <div class="admin-modal-dialog" role="dialog" aria-modal="true" aria-labelledby="modalTitle">
    <div class="admin-modal-header">
      <h3 id="modalTitle" class="admin-modal-title">
        <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
          <path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"></path>
          <line x1="12" y1="9" x2="12" y2="13"></line>
          <line x1="12" y1="17" x2="12.01" y2="17"></line>
        </svg>
        <span><?= e(__('admin_user_delete_modal_title')) ?></span>
      </h3>
      <button type="button" class="admin-modal-close-btn" id="closeDeleteModalBtn" aria-label="<?= e(__('admin_user_delete_btn_cancel')) ?>">
        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
          <line x1="18" y1="6" x2="6" y2="18"></line>
          <line x1="6" y1="6" x2="18" y2="18"></line>
        </svg>
      </button>
    </div>

    <form method="POST" action="<?= url('admin/users/show.php?id=' . $user['id']) ?>" id="permanentDeleteForm">
      <?= csrf_field() ?>
      <input type="hidden" name="admin_action" value="delete_user">

      <div class="admin-modal-body">
        <div class="admin-modal-warning-box">
          <?= e(__('admin_user_delete_warning')) ?>
        </div>

        <div class="admin-modal-user-summary">
          <strong><?= e($user['full_name']) ?></strong>
          <span dir="ltr"><?= e($user['email']) ?></span>
        </div>

        <div class="admin-modal-field-group">
          <label for="confirmPhraseInput" class="admin-modal-label">
            <?= e(__('admin_user_delete_phrase_label')) ?>
          </label>
          <input type="text" 
                 id="confirmPhraseInput" 
                 name="confirm_phrase" 
                 class="admin-modal-input" 
                 required 
                 autocomplete="off" 
                 placeholder="DELETE"
                 dir="ltr">
          <span class="admin-modal-help">
            <?= e(__('admin_user_delete_err_phrase_mismatch')) ?> (<code>DELETE</code>)
          </span>
        </div>

        <div class="admin-modal-field-group">
          <label for="adminPasswordInput" class="admin-modal-label">
            <?= e(__('admin_user_delete_password_label')) ?>
          </label>
          <input type="password" 
                 id="adminPasswordInput" 
                 name="admin_password" 
                 class="admin-modal-input" 
                 required 
                 autocomplete="current-password"
                 placeholder="<?= e(__('admin_user_delete_password_placeholder')) ?>">
        </div>
      </div>

      <div class="admin-modal-footer">
        <button type="button" class="btn btn-outline btn-md" id="cancelDeleteModalBtn">
          <?= e(__('admin_user_delete_btn_cancel')) ?>
        </button>
        <button type="submit" class="btn btn-danger btn-md" id="submitDeleteBtn" disabled>
          <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <polyline points="3 6 5 6 21 6"></polyline>
            <path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path>
          </svg>
          <span><?= e(__('admin_user_delete_btn_submit')) ?></span>
        </button>
      </div>
    </form>
  </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
  const modal = document.getElementById('deleteConfirmModal');
  if (!modal) return;

  const phraseInput = document.getElementById('confirmPhraseInput');
  const passwordInput = document.getElementById('adminPasswordInput');
  const submitBtn = document.getElementById('submitDeleteBtn');
  const closeBtn = document.getElementById('closeDeleteModalBtn');
  const cancelBtn = document.getElementById('cancelDeleteModalBtn');

  function checkValidity() {
    const phraseMatches = (phraseInput.value.trim() === 'DELETE');
    const hasPassword = (passwordInput.value.length > 0);
    submitBtn.disabled = !(phraseMatches && hasPassword);
  }

  phraseInput.addEventListener('input', checkValidity);
  passwordInput.addEventListener('input', checkValidity);

  function openModal() {
    phraseInput.value = '';
    passwordInput.value = '';
    submitBtn.disabled = true;
    modal.classList.add('open');
    modal.setAttribute('aria-hidden', 'false');
    phraseInput.focus();
  }

  function closeModal() {
    modal.classList.remove('open');
    modal.setAttribute('aria-hidden', 'true');
    phraseInput.value = '';
    passwordInput.value = '';
    submitBtn.disabled = true;
  }

  document.querySelectorAll('.open-delete-modal-btn').forEach(function(btn) {
    btn.addEventListener('click', function(e) {
      e.preventDefault();
      openModal();
    });
  });

  if (closeBtn) closeBtn.addEventListener('click', closeModal);
  if (cancelBtn) cancelBtn.addEventListener('click', closeModal);

  modal.addEventListener('click', function(e) {
    if (e.target === modal) {
      closeModal();
    }
  });

  document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape' && modal.classList.contains('open')) {
      closeModal();
    }
  });
});
</script>
<?php endif; ?>

<script src="<?= asset_url('js/admin.js') ?>"></script>
</body>
</html>
