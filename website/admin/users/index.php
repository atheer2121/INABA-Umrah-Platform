<?php
/**
 * INABA (إنابة) — Admin Users Management
 * Phase A2: Real Data + Search + Role Filter + Status Filter + Pagination
 * Authoritative Visual Reference: Approved Users Management Mockup
 */

require_once __DIR__ . '/../../bootstrap.php';

// Strict Admin-only Access Guard
RequireRole::handle('admin');

$userService = new AdminUserService();
$currentAdminId = (int)Auth::id();

// POST Actions Handler (PRG Pattern)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        Session::flash('error', __('auth_csrf_failed', 'انتهت صلاحية الجلسة، يرجى المحاولة مجدداً.'));
        header('Location: ' . url('admin/users/index.php'));
        exit;
    }

    $action = trim((string)($_POST['admin_action'] ?? ''));

    if ($action === 'delete_user') {
        $targetUserId  = (int)($_POST['target_user_id'] ?? 0);
        $confirmPhrase = trim((string)($_POST['confirm_phrase'] ?? ''));
        $adminPassword = (string)($_POST['admin_password'] ?? '');

        $result = $userService->permanentlyDeleteUser($targetUserId, $currentAdminId, $confirmPhrase, $adminPassword);
        if ($result['success']) {
            Session::flash('success', __('admin_user_delete_success'));
        } else {
            Session::flash('error', __($result['error'] ?? 'admin_user_delete_failed'));
        }
        header('Location: ' . url('admin/users/index.php'));
        exit;
    }
}

// Flash Notifications
$flashSuccess = Session::getFlash('success');
$flashError   = Session::getFlash('error');

// Extract Sanitized Filter Parameters
$filters = [
    'q'      => trim((string)($_GET['q'] ?? '')),
    'role'   => trim((string)($_GET['role'] ?? '')),
    'status' => trim((string)($_GET['status'] ?? '')),
    'sort'   => trim((string)($_GET['sort'] ?? 'newest')),
];
$currentPageNum = max(1, (int)($_GET['page'] ?? 1));
$perPage = 20;

$overview = $userService->getUsersOverview($filters, $currentPageNum, $perPage);
$metrics  = $overview['metrics'];
$paged    = $overview['pagination'];
$users    = $paged['users'];
$total    = $paged['total'];
$page     = $paged['page'];
$totalPages = $paged['total_pages'];

$adminName = Auth::name() ?? __('admin_role_administrator');
$pageTitle = __('admin_users_title');
$topbarTitle = __('admin_users_title');
$locale = current_locale();
$dir = current_direction();

// Helper to preserve active query parameters in pagination and resets
function build_filter_url(array $overrides = []): string
{
    $current = $_GET;
    foreach ($overrides as $k => $v) {
        if ($v === null || $v === '') {
            unset($current[$k]);
        } else {
            $current[$k] = $v;
        }
    }
    $query = http_build_query($current);
    return url('admin/users/index.php') . ($query ? '?' . $query : '');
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
  <!-- Shared Admin Sidebar (Active: إدارة المستخدمين) -->
  <?php require dirname(__DIR__) . '/includes/sidebar.php'; ?>

  <!-- Main Viewport -->
  <div class="admin-main-viewport">
    <!-- Shared Admin Topbar -->
    <?php require dirname(__DIR__) . '/includes/topbar.php'; ?>

    <!-- Main Content Canvas -->
    <main class="admin-content-canvas" id="mainContent">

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

      <!-- 1. Role Summary Metrics Cards (5 Genuine Distinct Cards) -->
      <section class="admin-metrics-grid admin-users-metrics-grid" aria-label="<?= e(__('admin_users_title')) ?>">
        <!-- Card 1: Total Users -->
        <div class="admin-metric-card metric-users">
          <div class="admin-metric-header">
            <span class="admin-metric-label"><?= e(__('admin_users_total')) ?></span>
            <div class="admin-metric-icon-wrap" aria-hidden="true">
              <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path>
                <circle cx="9" cy="7" r="4"></circle>
                <path d="M23 21v-2a4 4 0 0 0-3-3.87"></path>
                <path d="M16 3.13a4 4 0 0 1 0 7.75"></path>
              </svg>
            </div>
          </div>
          <div class="admin-metric-body">
            <div class="admin-metric-value"><?= number_format($metrics['total']) ?></div>
            <div class="admin-metric-note"><?= e(__('admin_users_total_sub')) ?></div>
          </div>
        </div>

        <!-- Card 2: Requesters -->
        <div class="admin-metric-card metric-requester">
          <div class="admin-metric-header">
            <span class="admin-metric-label"><?= e(role_display_name('requester')) ?></span>
            <div class="admin-metric-icon-wrap" aria-hidden="true">
              <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path>
                <circle cx="12" cy="7" r="4"></circle>
              </svg>
            </div>
          </div>
          <div class="admin-metric-body">
            <div class="admin-metric-value"><?= number_format($metrics['requester']) ?></div>
            <div class="admin-metric-note"><?= e(__('admin_users_role_users')) ?></div>
          </div>
        </div>

        <!-- Card 3: Performers -->
        <div class="admin-metric-card metric-performer">
          <div class="admin-metric-header">
            <span class="admin-metric-label"><?= e(role_display_name('performer')) ?></span>
            <div class="admin-metric-icon-wrap" aria-hidden="true">
              <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <path d="M16 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path>
                <circle cx="8.5" cy="7" r="4"></circle>
                <polyline points="17 11 19 13 23 9"></polyline>
              </svg>
            </div>
          </div>
          <div class="admin-metric-body">
            <div class="admin-metric-value"><?= number_format($metrics['performer']) ?></div>
            <div class="admin-metric-note"><?= e(__('admin_users_role_users')) ?></div>
          </div>
        </div>

        <!-- Card 4: Supervisors -->
        <div class="admin-metric-card metric-supervisor">
          <div class="admin-metric-header">
            <span class="admin-metric-label"><?= e(role_display_name('supervisor')) ?></span>
            <div class="admin-metric-icon-wrap" aria-hidden="true">
              <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"></path>
              </svg>
            </div>
          </div>
          <div class="admin-metric-body">
            <div class="admin-metric-value"><?= number_format($metrics['supervisor']) ?></div>
            <div class="admin-metric-note"><?= e(__('admin_users_role_users')) ?></div>
          </div>
        </div>

        <!-- Card 5: Administrators -->
        <div class="admin-metric-card metric-admin">
          <div class="admin-metric-header">
            <span class="admin-metric-label"><?= e(role_display_name('admin')) ?></span>
            <div class="admin-metric-icon-wrap" aria-hidden="true">
              <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <circle cx="12" cy="12" r="3"></circle>
                <path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 0 1 0 2.83 2 2 0 0 1-2.83 0l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-2 2 2 2 0 0 1-2-2v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 0 1-2.83 0 2 2 0 0 1 0-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1-2-2 2 2 0 0 1 2-2h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 0 1 0-2.83 2 2 0 0 1 2.83 0l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 2-2 2 2 0 0 1 2 2v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 0 1 2.83 0 2 2 0 0 1 0 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 2 2 2 2 0 0 1-2 2h-.09a1.65 1.65 0 0 0-1.51 1z"></path>
              </svg>
            </div>
          </div>
          <div class="admin-metric-body">
            <div class="admin-metric-value"><?= number_format($metrics['admin']) ?></div>
            <div class="admin-metric-note"><?= e(__('admin_users_role_users')) ?></div>
          </div>
        </div>
      </section>

      <!-- 3. Server-Side Filter Bar -->
      <section class="admin-filter-card" aria-label="Filter Controls">
        <form method="GET" action="<?= url('admin/users/index.php') ?>" class="admin-filter-form">
          <!-- Search Field -->
          <div class="admin-filter-field admin-filter-search">
            <label for="filterQ" class="admin-filter-label"><?= e(__('admin_users_btn_search')) ?></label>
            <div class="admin-search-input-wrap">
              <svg class="admin-search-icon" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <circle cx="11" cy="11" r="8"></circle>
                <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
              </svg>
              <input 
                type="text" 
                id="filterQ" 
                name="q" 
                class="admin-input-control" 
                placeholder="<?= e(__('admin_users_search_placeholder')) ?>" 
                value="<?= e($filters['q']) ?>"
              >
            </div>
          </div>

          <!-- Role Filter Dropdown -->
          <div class="admin-filter-field">
            <label for="filterRole" class="admin-filter-label"><?= e(__('admin_users_th_roles')) ?></label>
            <select id="filterRole" name="role" class="admin-select-control">
              <option value=""><?= e(__('admin_users_filter_all_roles')) ?></option>
              <option value="requester" <?= ($filters['role'] === 'requester') ? 'selected' : '' ?>><?= e(role_display_name('requester')) ?></option>
              <option value="performer" <?= ($filters['role'] === 'performer') ? 'selected' : '' ?>><?= e(role_display_name('performer')) ?></option>
              <option value="supervisor" <?= ($filters['role'] === 'supervisor') ? 'selected' : '' ?>><?= e(role_display_name('supervisor')) ?></option>
              <option value="admin" <?= ($filters['role'] === 'admin') ? 'selected' : '' ?>><?= e(role_display_name('admin')) ?></option>
            </select>
          </div>

          <!-- Status Filter Dropdown -->
          <div class="admin-filter-field">
            <label for="filterStatus" class="admin-filter-label"><?= e(__('admin_users_th_status')) ?></label>
            <select id="filterStatus" name="status" class="admin-select-control">
              <option value=""><?= e(__('admin_users_filter_all_statuses')) ?></option>
              <option value="active" <?= ($filters['status'] === 'active') ? 'selected' : '' ?>><?= e(__('account_status_active')) ?></option>
              <option value="suspended" <?= ($filters['status'] === 'suspended') ? 'selected' : '' ?>><?= e(__('account_status_suspended')) ?></option>
              <option value="pending" <?= ($filters['status'] === 'pending') ? 'selected' : '' ?>><?= e(__('account_status_pending')) ?></option>
            </select>
          </div>

          <!-- Sort Dropdown -->
          <div class="admin-filter-field">
            <label for="filterSort" class="admin-filter-label"><?= e(__('admin_th_created_at')) ?></label>
            <select id="filterSort" name="sort" class="admin-select-control">
              <option value="newest" <?= ($filters['sort'] === 'newest') ? 'selected' : '' ?>><?= e(__('admin_users_sort_newest')) ?></option>
              <option value="oldest" <?= ($filters['sort'] === 'oldest') ? 'selected' : '' ?>><?= e(__('admin_users_sort_oldest')) ?></option>
              <option value="name_asc" <?= ($filters['sort'] === 'name_asc') ? 'selected' : '' ?>><?= e(__('admin_users_sort_name_asc')) ?></option>
              <option value="name_desc" <?= ($filters['sort'] === 'name_desc') ? 'selected' : '' ?>><?= e(__('admin_users_sort_name_desc')) ?></option>
            </select>
          </div>

          <!-- Actions: Search & Reset -->
          <div class="admin-filter-actions">
            <button type="submit" class="btn btn-gold btn-md admin-btn-filter">
              <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <circle cx="11" cy="11" r="8"></circle>
                <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
              </svg>
              <span><?= e(__('admin_users_btn_search')) ?></span>
            </button>
            <a href="<?= url('admin/users/index.php') ?>" class="btn btn-outline btn-md admin-btn-reset">
              <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <polyline points="1 4 1 10 7 10"></polyline>
                <path d="M3.51 15a9 9 0 1 0 2.13-9.36L1 10"></path>
              </svg>
              <span><?= e(__('admin_users_btn_reset')) ?></span>
            </a>
          </div>
        </form>
      </section>

      <!-- 4. Users Data Card & Table -->
      <section class="admin-table-card">
        <div class="admin-table-header">
          <div class="admin-table-header-start">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
              <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path>
              <circle cx="9" cy="7" r="4"></circle>
              <path d="M23 21v-2a4 4 0 0 0-3-3.87"></path>
              <path d="M16 3.13a4 4 0 0 1 0 7.75"></path>
            </svg>
            <h3 class="admin-table-title"><?= e(str_replace(':count', number_format($total), __('admin_users_table_count'))) ?></h3>
          </div>
        </div>

        <div class="admin-table-body">
          <?php if (!empty($users)): ?>
            <!-- Desktop Table View -->
            <div class="admin-table-responsive">
              <table class="admin-table">
                <thead>
                  <tr>
                    <th scope="col" style="width: 4%;"><?= e(__('admin_users_th_num')) ?></th>
                    <th scope="col" style="width: 25%;"><?= e(__('admin_users_th_user')) ?></th>
                    <th scope="col" style="width: 23%;"><?= e(__('admin_users_th_email')) ?></th>
                    <th scope="col" style="width: 20%;"><?= e(__('admin_users_th_roles')) ?></th>
                    <th scope="col" style="width: 10%;"><?= e(__('admin_users_th_status')) ?></th>
                    <th scope="col" style="width: 11%;"><?= e(__('admin_users_th_registered')) ?></th>
                    <th scope="col" style="width: 7%; text-align: center;"><?= e(__('admin_users_th_actions')) ?></th>
                  </tr>
                </thead>
                <tbody>
                  <?php 
                  $offset = ($page - 1) * $perPage;
                  foreach ($users as $idx => $u): 
                    $uAvatar = resolve_user_avatar($u['profile_image_path'], $u['full_name']);

                    $statusClass = match ($u['account_status']) {
                        'active'    => 'badge-success',
                        'suspended' => 'badge-danger',
                        default     => 'badge-warning',
                    };
                    $statusLabel = match ($u['account_status']) {
                        'active'    => __('account_status_active'),
                        'suspended' => __('account_status_suspended'),
                        default     => __('account_status_pending'),
                    };
                  ?>
                    <tr>
                      <td class="admin-td-index"><?= $offset + $idx + 1 ?></td>
                      <td>
                        <div class="admin-user-cell">
                          <div class="admin-user-avatar" aria-hidden="true">
                            <?php if ($uAvatar['has_photo']): ?>
                              <img src="<?= e($uAvatar['photo_url']) ?>" alt="" class="admin-avatar-img">
                            <?php else: ?>
                              <span class="admin-avatar-initials"><?= e($uAvatar['initials']) ?></span>
                            <?php endif; ?>
                          </div>
                          <div class="admin-user-name-meta">
                            <strong class="admin-user-name"><?= e($u['full_name']) ?></strong>
                          </div>
                        </div>
                      </td>
                      <td class="admin-td-email">
                        <span dir="ltr"><?= e($u['email']) ?></span>
                      </td>
                      <td>
                        <div class="admin-roles-chips-wrap">
                          <?php if (!empty($u['roles'])): ?>
                            <?php foreach ($u['roles'] as $r): 
                              $roleBadgeClass = match ($r['role_name']) {
                                  'admin'      => 'role-chip-admin',
                                  'requester'  => 'role-chip-requester',
                                  'performer'  => 'role-chip-performer',
                                  'supervisor' => 'role-chip-supervisor',
                                  default      => 'role-chip-default',
                              };
                            ?>
                              <span class="admin-role-chip <?= e($roleBadgeClass) ?>">
                                <?= e(role_display_name($r['role_name'])) ?>
                              </span>
                            <?php endforeach; ?>
                          <?php else: ?>
                            <span class="admin-text-subtle">—</span>
                          <?php endif; ?>
                        </div>
                      </td>
                      <td>
                        <span class="badge <?= e($statusClass) ?>">
                          <?= e($statusLabel) ?>
                        </span>
                      </td>
                      <td class="admin-td-date">
                        <?= e(format_datetime($u['created_at'])) ?>
                      </td>
                      <td style="text-align: center;">
                        <div class="admin-table-actions-cluster">
                          <a href="<?= url('admin/users/show.php?id=' . $u['id']) ?>" class="admin-action-btn" title="<?= e(__('admin_users_action_details')) ?>" aria-label="<?= e(__('admin_users_action_details')) ?>">
                            <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                              <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path>
                              <circle cx="12" cy="12" r="3"></circle>
                            </svg>
                          </a>
                          <?php if ((int)$u['id'] !== $currentAdminId): ?>
                            <button type="button" 
                                    class="admin-action-btn admin-action-btn-danger open-delete-modal-btn" 
                                    data-user-id="<?= (int)$u['id'] ?>" 
                                    data-user-name="<?= e($u['full_name']) ?>" 
                                    data-user-email="<?= e($u['email']) ?>"
                                    title="<?= e(__('admin_user_delete_action')) ?>" 
                                    aria-label="<?= e(__('admin_user_delete_action')) ?>">
                              <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <polyline points="3 6 5 6 21 6"></polyline>
                                <path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path>
                                <line x1="10" y1="11" x2="10" y2="17"></line>
                                <line x1="14" y1="11" x2="14" y2="17"></line>
                              </svg>
                            </button>
                          <?php endif; ?>
                        </div>
                      </td>
                    </tr>
                  <?php endforeach; ?>
                </tbody>
              </table>
            </div>

            <!-- Mobile Stacked User Cards View (<= 768px) -->
            <div class="admin-mobile-cards-list">
              <?php foreach ($users as $u): 
                $uAvatar = resolve_user_avatar($u['profile_image_path'], $u['full_name']);
                $statusClass = match ($u['account_status']) {
                    'active'    => 'badge-success',
                    'suspended' => 'badge-danger',
                    default     => 'badge-warning',
                };
                $statusLabel = match ($u['account_status']) {
                    'active'    => __('account_status_active'),
                    'suspended' => __('account_status_suspended'),
                    default     => __('account_status_pending'),
                };
              ?>
                <div class="admin-mobile-item-card">
                  <div class="admin-mobile-card-top">
                    <div class="admin-user-cell">
                      <div class="admin-user-avatar sm" aria-hidden="true">
                        <?php if ($uAvatar['has_photo']): ?>
                          <img src="<?= e($uAvatar['photo_url']) ?>" alt="" class="admin-avatar-img">
                        <?php else: ?>
                          <span class="admin-avatar-initials"><?= e($uAvatar['initials']) ?></span>
                        <?php endif; ?>
                      </div>
                      <strong class="admin-user-name"><?= e($u['full_name']) ?></strong>
                    </div>
                    <span class="badge <?= e($statusClass) ?>"><?= e($statusLabel) ?></span>
                  </div>

                  <div class="admin-mobile-card-row">
                    <span class="admin-mobile-label"><?= e(__('admin_users_th_email')) ?>:</span>
                    <span class="admin-mobile-value" dir="ltr"><?= e($u['email']) ?></span>
                  </div>

                  <div class="admin-mobile-card-row">
                    <span class="admin-mobile-label"><?= e(__('admin_users_th_roles')) ?>:</span>
                    <div class="admin-roles-chips-wrap">
                      <?php if (!empty($u['roles'])): ?>
                        <?php foreach ($u['roles'] as $r): 
                          $roleBadgeClass = match ($r['role_name']) {
                              'admin'      => 'role-chip-admin',
                              'requester'  => 'role-chip-requester',
                              'performer'  => 'role-chip-performer',
                              'supervisor' => 'role-chip-supervisor',
                              default      => 'role-chip-default',
                          };
                        ?>
                          <span class="admin-role-chip <?= e($roleBadgeClass) ?>">
                            <?= e(role_display_name($r['role_name'])) ?>
                          </span>
                        <?php endforeach; ?>
                      <?php else: ?>
                        <span class="admin-text-subtle">—</span>
                      <?php endif; ?>
                    </div>
                  </div>

                  <div class="admin-mobile-card-row">
                    <span class="admin-mobile-label"><?= e(__('admin_users_th_registered')) ?>:</span>
                    <span class="admin-mobile-value"><?= e(format_datetime($u['created_at'])) ?></span>
                  </div>

                  <div class="admin-mobile-card-actions">
                    <a href="<?= url('admin/users/show.php?id=' . $u['id']) ?>" class="btn btn-outline btn-sm" style="flex: 1; justify-content: center;">
                      <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path>
                        <circle cx="12" cy="12" r="3"></circle>
                      </svg>
                      <span><?= e(__('admin_users_action_details')) ?></span>
                    </a>
                    <?php if ((int)$u['id'] !== $currentAdminId): ?>
                      <button type="button" 
                              class="btn btn-danger-outline btn-sm open-delete-modal-btn" 
                              data-user-id="<?= (int)$u['id'] ?>" 
                              data-user-name="<?= e($u['full_name']) ?>" 
                              data-user-email="<?= e($u['email']) ?>"
                              style="justify-content: center;"
                              title="<?= e(__('admin_user_delete_action')) ?>"
                              aria-label="<?= e(__('admin_user_delete_action')) ?>">
                        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                          <polyline points="3 6 5 6 21 6"></polyline>
                          <path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path>
                        </svg>
                        <span><?= e(__('admin_user_delete_action')) ?></span>
                      </button>
                    <?php endif; ?>
                  </div>
                </div>
              <?php endforeach; ?>
            </div>

            <!-- 5. Server-Side Pagination Bar -->
            <?php if ($totalPages > 1): ?>
              <div class="admin-pagination-bar">
                <div class="admin-pagination-info">
                  <?= e(str_replace(
                      [':from', ':to', ':total'],
                      [number_format($offset + 1), number_format(min($offset + $perPage, $total)), number_format($total)],
                      __('admin_users_pagination_showing')
                  )) ?>
                </div>

                <div class="admin-pagination-controls">
                  <!-- Previous Button -->
                  <?php if ($page > 1): ?>
                    <a href="<?= build_filter_url(['page' => $page - 1]) ?>" class="admin-page-btn" aria-label="<?= e(__('admin_users_prev_page')) ?>">
                      &laquo;
                    </a>
                  <?php else: ?>
                    <span class="admin-page-btn disabled" aria-disabled="true">&laquo;</span>
                  <?php endif; ?>

                  <!-- Page Number Buttons -->
                  <?php 
                  $startP = max(1, $page - 2);
                  $endP   = min($totalPages, $page + 2);
                  for ($p = $startP; $p <= $endP; $p++): 
                  ?>
                    <?php if ($p === $page): ?>
                      <span class="admin-page-btn active" aria-current="page"><?= $p ?></span>
                    <?php else: ?>
                      <a href="<?= build_filter_url(['page' => $p]) ?>" class="admin-page-btn"><?= $p ?></a>
                    <?php endif; ?>
                  <?php endfor; ?>

                  <!-- Next Button -->
                  <?php if ($page < $totalPages): ?>
                    <a href="<?= build_filter_url(['page' => $page + 1]) ?>" class="admin-page-btn" aria-label="<?= e(__('admin_users_next_page')) ?>">
                      &raquo;
                    </a>
                  <?php else: ?>
                    <span class="admin-page-btn disabled" aria-disabled="true">&raquo;</span>
                  <?php endif; ?>
                </div>
              </div>
            <?php endif; ?>

          <?php else: ?>
            <!-- Empty Results State -->
            <div class="admin-empty-table-state">
              <svg width="40" height="40" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <circle cx="11" cy="11" r="8"></circle>
                <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
              </svg>
              <h4><?= e(__('admin_users_empty_title')) ?></h4>
              <p><?= e(__('admin_users_empty_desc')) ?></p>
              <a href="<?= url('admin/users/index.php') ?>" class="btn btn-outline btn-sm">
                <?= e(__('admin_users_btn_reset')) ?>
              </a>
            </div>
          <?php endif; ?>
        </div>
      </section>

    </main>
  </div>
</div>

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

    <form method="POST" action="<?= url('admin/users/index.php') ?>" id="permanentDeleteForm">
      <?= csrf_field() ?>
      <input type="hidden" name="admin_action" value="delete_user">
      <input type="hidden" name="target_user_id" id="modalTargetUserId" value="">

      <div class="admin-modal-body">
        <div class="admin-modal-warning-box">
          <?= e(__('admin_user_delete_warning')) ?>
        </div>

        <div class="admin-modal-user-summary">
          <strong id="modalTargetUserName"></strong>
          <span id="modalTargetUserEmail" dir="ltr"></span>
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

<script src="<?= asset_url('js/admin.js') ?>"></script>
<script>
document.addEventListener('DOMContentLoaded', function() {
  const modal = document.getElementById('deleteConfirmModal');
  if (!modal) return;

  const targetIdInput = document.getElementById('modalTargetUserId');
  const targetNameEl = document.getElementById('modalTargetUserName');
  const targetEmailEl = document.getElementById('modalTargetUserEmail');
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

  function openModal(id, name, email) {
    targetIdInput.value = id;
    targetNameEl.textContent = name;
    targetEmailEl.textContent = email;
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
      const id = this.getAttribute('data-user-id');
      const name = this.getAttribute('data-user-name');
      const email = this.getAttribute('data-user-email');
      openModal(id, name, email);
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
</body>
</html>
