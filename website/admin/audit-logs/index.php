<?php
/**
 * INABA (إنابة) — Admin Audit Log Center
 * Phase A9: Immutable Security & Administrative Activity History
 * Authoritative Visual Reference: Approved Requests, Assignments, Certificates & Notifications
 *
 * CRITICAL SEMANTICS:
 * - Read-only immutable audit trail. NO delete, purge, or update operations.
 * - audit_logs.user_id = NULL indicates an unlinked actor (deleted user or system/unauthenticated).
 * - actor_role_snapshot is historical snapshot truth and must NOT be recomputed.
 * - Browsing and viewing NEVER generates recursive audit records.
 */

require_once __DIR__ . '/../../bootstrap.php';

// Strict Admin-only Access Guard
RequireRole::handle('admin');

$auditService = new AdminAuditLogService();

// Extract Sanitized Filter Parameters
$rawFilters = [
    'q'      => trim((string)($_GET['q'] ?? '')),
    'actor'  => trim((string)($_GET['actor'] ?? '')),
    'role'   => trim((string)($_GET['role'] ?? '')),
    'action' => trim((string)($_GET['action'] ?? '')),
    'entity' => trim((string)($_GET['entity'] ?? '')),
    'date'   => trim((string)($_GET['date'] ?? '')),
    'sort'   => trim((string)($_GET['sort'] ?? 'newest')),
];
$currentPageNum = max(1, (int)($_GET['page'] ?? 1));
$perPage = 20;

$overview   = $auditService->getAuditLogsOverview($rawFilters, $currentPageNum, $perPage);
$metrics    = $overview['metrics'];
$paged      = $overview['pagination'];
$items      = $paged['items'];
$total      = $paged['total'];
$page       = $paged['page'];
$totalPages = $paged['total_pages'];
$filters    = $overview['filters'];
$options    = $overview['filter_options'];

$adminName   = Auth::name() ?? __('admin_role_administrator');
$pageTitle   = __('admin_audit_page_title');
$topbarTitle = __('admin_audit_page_title');
$locale      = current_locale();
$dir         = current_direction();

/**
 * Helper to preserve active query parameters in pagination and resets
 */
function build_audit_filter_url(array $overrides = []): string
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
    return url('admin/audit-logs/index.php') . ($query ? '?' . $query : '');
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
  <!-- Shared Admin Sidebar (Active: سجل التدقيق) -->
  <?php require dirname(__DIR__) . '/includes/sidebar.php'; ?>

  <!-- Main Viewport -->
  <div class="admin-main-viewport">
    <!-- Shared Admin Topbar -->
    <?php require dirname(__DIR__) . '/includes/topbar.php'; ?>

    <!-- Main Content Canvas -->
    <main class="admin-content-canvas" id="mainContent">

      <!-- 1. Summary Metrics Cards (4 Balanced Cards in One Responsive Row) -->
      <section class="admin-metrics-grid admin-audit-metrics-grid" aria-label="<?= e(__('admin_audit_page_title')) ?>">
        <!-- Card 1: Total Audit Events -->
        <div class="admin-metric-card metric-audit-total">
          <div class="admin-metric-header">
            <span class="admin-metric-label"><?= e(__('admin_audit_metric_total')) ?></span>
            <div class="admin-metric-icon-wrap" aria-hidden="true">
              <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
                <polyline points="14 2 14 8 20 8"></polyline>
                <line x1="16" y1="13" x2="8" y2="13"></line>
                <line x1="16" y1="17" x2="8" y2="17"></line>
                <polyline points="10 9 9 9 8 9"></polyline>
              </svg>
            </div>
          </div>
          <div class="admin-metric-body">
            <div class="admin-metric-value"><?= number_format($metrics['total']) ?></div>
          </div>
        </div>

        <!-- Card 2: Events Today -->
        <div class="admin-metric-card metric-audit-today">
          <div class="admin-metric-header">
            <span class="admin-metric-label"><?= e(__('admin_audit_metric_today')) ?></span>
            <div class="admin-metric-icon-wrap" aria-hidden="true">
              <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <rect x="3" y="4" width="18" height="18" rx="2" ry="2"></rect>
                <line x1="16" y1="2" x2="16" y2="6"></line>
                <line x1="8" y1="2" x2="8" y2="6"></line>
                <line x1="3" y1="10" x2="21" y2="10"></line>
              </svg>
            </div>
          </div>
          <div class="admin-metric-body">
            <div class="admin-metric-value"><?= number_format($metrics['today']) ?></div>
          </div>
        </div>

        <!-- Card 3: Linked-Actor Events -->
        <div class="admin-metric-card metric-audit-linked">
          <div class="admin-metric-header">
            <span class="admin-metric-label"><?= e(__('admin_audit_metric_linked_actor')) ?></span>
            <div class="admin-metric-icon-wrap" aria-hidden="true">
              <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path>
                <circle cx="12" cy="7" r="4"></circle>
              </svg>
            </div>
          </div>
          <div class="admin-metric-body">
            <div class="admin-metric-value"><?= number_format($metrics['linked_actor']) ?></div>
          </div>
        </div>

        <!-- Card 4: Unlinked-Actor Events (Truthful Neutral Label) -->
        <div class="admin-metric-card metric-audit-unlinked">
          <div class="admin-metric-header">
            <span class="admin-metric-label"><?= e(__('admin_audit_metric_unlinked_actor')) ?></span>
            <div class="admin-metric-icon-wrap" aria-hidden="true">
              <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <path d="M16 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path>
                <circle cx="8.5" cy="7" r="4"></circle>
                <line x1="18" y1="8" x2="23" y2="13"></line>
                <line x1="23" y1="8" x2="18" y2="13"></line>
              </svg>
            </div>
          </div>
          <div class="admin-metric-body">
            <div class="admin-metric-value"><?= number_format($metrics['unlinked_actor']) ?></div>
          </div>
        </div>
      </section>

      <!-- 3. Filter & Search Toolbar (Matches Approved Admin System) -->
      <section class="admin-filter-card" aria-label="<?= e(__('admin_audit_btn_filter')) ?>">
        <form method="GET" action="<?= url('admin/audit-logs/index.php') ?>" class="admin-filter-form">
          <!-- Search Input -->
          <div class="admin-filter-field admin-filter-search" style="min-width:240px;">
            <label for="filterSearch" class="admin-filter-label"><?= e(__('admin_audit_search_label')) ?></label>
            <div class="admin-search-input-wrap">
              <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="admin-search-icon" aria-hidden="true">
                <circle cx="11" cy="11" r="8"></circle>
                <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
              </svg>
              <input type="text" id="filterSearch" name="q" value="<?= e($filters['q']) ?>" class="admin-input-control" placeholder="<?= e(__('admin_audit_search_placeholder')) ?>">
            </div>
          </div>

          <!-- Actor Filter -->
          <div class="admin-filter-field">
            <label for="filterActor" class="admin-filter-label"><?= e(__('admin_audit_filter_actor')) ?></label>
            <select id="filterActor" name="actor" class="admin-select-control">
              <option value=""><?= e(__('admin_audit_all_actors')) ?></option>
              <option value="unlinked" <?= $filters['actor'] === 'unlinked' ? 'selected' : '' ?>><?= e(__('admin_audit_unlinked_actor')) ?></option>
              <?php foreach ($options['actors'] as $act): ?>
                <option value="<?= (int)$act['id'] ?>" <?= $filters['actor'] === (string)$act['id'] ? 'selected' : '' ?>>
                  <?= e($act['full_name']) ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>

          <!-- Role Snapshot Filter -->
          <div class="admin-filter-field">
            <label for="filterRole" class="admin-filter-label"><?= e(__('admin_audit_filter_role')) ?></label>
            <select id="filterRole" name="role" class="admin-select-control">
              <option value=""><?= e(__('admin_audit_all_roles')) ?></option>
              <?php foreach ($options['role_snapshots'] as $r): ?>
                <option value="<?= e($r) ?>" <?= $filters['role'] === $r ? 'selected' : '' ?>>
                  <?= e(audit_role_snapshot_name($r)) ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>

          <!-- Action Type Filter -->
          <div class="admin-filter-field">
            <label for="filterAction" class="admin-filter-label"><?= e(__('admin_audit_filter_action')) ?></label>
            <select id="filterAction" name="action" class="admin-select-control">
              <option value=""><?= e(__('admin_audit_all_actions')) ?></option>
              <?php foreach ($options['action_types'] as $actType): ?>
                <option value="<?= e($actType) ?>" <?= $filters['action'] === $actType ? 'selected' : '' ?>>
                  <?= e(audit_action_name($actType)) ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>

          <!-- Target Entity Filter -->
          <div class="admin-filter-field">
            <label for="filterEntity" class="admin-filter-label"><?= e(__('admin_audit_filter_entity')) ?></label>
            <select id="filterEntity" name="entity" class="admin-select-control">
              <option value=""><?= e(__('admin_audit_all_entities')) ?></option>
              <?php foreach ($options['target_entities'] as $ent): ?>
                <option value="<?= e($ent) ?>" <?= $filters['entity'] === $ent ? 'selected' : '' ?>>
                  <?= e(audit_target_entity_name($ent)) ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>

          <!-- Date Filter -->
          <div class="admin-filter-field">
            <label for="filterDate" class="admin-filter-label"><?= e(__('admin_audit_filter_date')) ?></label>
            <select id="filterDate" name="date" class="admin-select-control">
              <option value=""><?= e(__('admin_audit_filter_date_all')) ?></option>
              <option value="today" <?= $filters['date'] === 'today' ? 'selected' : '' ?>><?= e(__('admin_audit_filter_date_today')) ?></option>
              <option value="last_7_days" <?= $filters['date'] === 'last_7_days' ? 'selected' : '' ?>><?= e(__('admin_audit_filter_date_7days')) ?></option>
              <option value="last_30_days" <?= $filters['date'] === 'last_30_days' ? 'selected' : '' ?>><?= e(__('admin_audit_filter_date_30days')) ?></option>
              <option value="this_month" <?= $filters['date'] === 'this_month' ? 'selected' : '' ?>><?= e(__('admin_audit_filter_date_this_month')) ?></option>
            </select>
          </div>

          <!-- Sort Filter -->
          <div class="admin-filter-field">
            <label for="filterSort" class="admin-filter-label"><?= e(__('admin_audit_sort')) ?></label>
            <select id="filterSort" name="sort" class="admin-select-control">
              <option value="newest" <?= $filters['sort'] === 'newest' ? 'selected' : '' ?>><?= e(__('admin_audit_sort_newest')) ?></option>
              <option value="oldest" <?= $filters['sort'] === 'oldest' ? 'selected' : '' ?>><?= e(__('admin_audit_sort_oldest')) ?></option>
            </select>
          </div>

          <!-- Action Buttons -->
          <div class="admin-filter-actions">
            <button type="submit" class="btn btn-gold admin-btn-filter">
              <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <circle cx="11" cy="11" r="8"></circle>
                <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
              </svg>
              <span><?= e(__('admin_audit_btn_filter')) ?></span>
            </button>
            <a href="<?= url('admin/audit-logs/index.php') ?>" class="btn btn-outline admin-btn-reset" title="<?= e(__('admin_audit_btn_reset')) ?>">
              <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M23 4v6h-6"></path>
                <path d="M1 20v-6h6"></path>
                <path d="M3.51 9a9 9 0 0 1 14.85-3.36L23 10M1 14l4.64 4.36A9 9 0 0 0 20.49 15"></path>
              </svg>
              <span><?= e(__('admin_audit_btn_reset')) ?></span>
            </a>
          </div>
        </form>
      </section>

      <!-- 4. Table Header Title & Live Counter -->
      <div class="admin-table-section-title">
        <div style="display:flex; align-items:center; gap:0.5rem;">
          <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="color:var(--admin-emerald-primary);" aria-hidden="true">
            <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
            <polyline points="14 2 14 8 20 8"></polyline>
            <line x1="16" y1="13" x2="8" y2="13"></line>
            <line x1="16" y1="17" x2="8" y2="17"></line>
            <polyline points="10 9 9 9 8 9"></polyline>
          </svg>
          <h3 class="admin-table-title" style="margin:0; font-size:1.15rem; font-weight:800;">
            <?= e(str_replace(':count', number_format($total), __('admin_audit_page_title') . ' (:count)')) ?>
          </h3>
        </div>
      </div>

      <!-- 5. Audit Log Table Card -->
      <div class="admin-table-card">
        <?php if (empty($items)): ?>
          <!-- Clean Polished Empty State -->
          <div class="admin-empty-state">
            <div class="admin-empty-icon" aria-hidden="true">
              <svg width="40" height="40" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round">
                <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
                <polyline points="14 2 14 8 20 8"></polyline>
                <line x1="16" y1="13" x2="8" y2="13"></line>
                <line x1="16" y1="17" x2="8" y2="17"></line>
                <polyline points="10 9 9 9 8 9"></polyline>
              </svg>
            </div>
            <h4 class="admin-empty-title">
              <?= (!empty($filters['q']) || !empty($filters['actor']) || !empty($filters['role']) || !empty($filters['action']) || !empty($filters['entity']) || !empty($filters['date']))
                ? e(__('admin_audit_no_results'))
                : e(__('admin_audit_empty')) ?>
            </h4>
            <p class="admin-empty-desc">
              <?= (!empty($filters['q']) || !empty($filters['actor']) || !empty($filters['role']) || !empty($filters['action']) || !empty($filters['entity']) || !empty($filters['date']))
                ? e(__('admin_audit_no_results_desc'))
                : e(__('admin_audit_empty_desc')) ?>
            </p>
            <?php if (!empty($filters['q']) || !empty($filters['actor']) || !empty($filters['role']) || !empty($filters['action']) || !empty($filters['entity']) || !empty($filters['date'])): ?>
              <a href="<?= url('admin/audit-logs/index.php') ?>" class="btn btn-outline btn-sm" style="margin-top:0.75rem;">
                <?= e(__('admin_audit_btn_reset')) ?>
              </a>
            <?php endif; ?>
          </div>
        <?php else: ?>

          <!-- Desktop Table (Hidden on Mobile) -->
          <div class="admin-table-responsive admin-desktop-only">
            <table class="admin-data-table admin-audit-table">
              <thead>
                <tr>
                  <th class="col-audit-index"><?= e(__('admin_audit_th_index')) ?></th>
                  <th class="col-audit-time"><?= e(__('admin_audit_date')) ?></th>
                  <th class="col-audit-actor"><?= e(__('admin_audit_actor')) ?></th>
                  <th class="col-audit-role"><?= e(__('admin_audit_role_snapshot')) ?></th>
                  <th class="col-audit-action"><?= e(__('admin_audit_action')) ?></th>
                  <th class="col-audit-entity"><?= e(__('admin_audit_target_entity')) ?></th>
                  <th class="col-audit-target-id"><?= e(__('admin_audit_target_id')) ?></th>
                  <th class="col-audit-ip"><?= e(__('admin_audit_ip')) ?></th>
                  <th class="col-audit-actions"><?= e(__('admin_audit_actions')) ?></th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($items as $idx => $row): ?>
                  <?php
                    $rowNum = ($page - 1) * $perPage + $idx + 1;
                    $actionLabel = audit_action_name($row['action_type']);
                    $entityLabel = audit_target_entity_name($row['target_entity']);
                    $roleLabel = audit_role_snapshot_name($row['actor_role_snapshot']);
                  ?>
                  <tr>
                    <!-- 1. Row Index -->
                    <td class="col-audit-index"><?= $rowNum ?></td>

                    <!-- 2. Date & Time -->
                    <td class="col-audit-time">
                      <span class="admin-date-text" dir="ltr">
                        <?= e(format_datetime($row['created_at'], 'Y-m-d H:i:s')) ?>
                      </span>
                    </td>

                    <!-- 3. Actor (Full Name + Email or Unlinked) -->
                    <td class="col-audit-actor">
                      <?php if (!empty($row['user_id']) && !empty($row['actor_name'])): ?>
                        <div class="admin-req-requester-cell">
                          <strong style="color:var(--admin-text-main); font-size:0.92rem; font-weight:700;">
                            <?= e($row['actor_name']) ?>
                          </strong>
                          <span class="admin-req-email-text" dir="ltr" title="<?= e($row['actor_email']) ?>">
                            <?= e($row['actor_email']) ?>
                          </span>
                        </div>
                      <?php else: ?>
                        <span class="admin-text-subtle" style="font-size:0.85rem; font-style:italic;">
                          <?= e(__('admin_audit_unlinked_actor')) ?>
                        </span>
                      <?php endif; ?>
                    </td>

                    <!-- 4. Historical Role Snapshot (NOT current user role) -->
                    <td class="col-audit-role">
                      <span class="badge badge-secondary" style="font-size:0.78rem;">
                        <?= e($roleLabel) ?>
                      </span>
                    </td>

                    <!-- 5. Action (Human Label + Technical Code) -->
                    <td class="col-audit-action">
                      <strong style="color:var(--admin-text-main); font-size:0.9rem; display:block;">
                        <?= e($actionLabel) ?>
                      </strong>
                      <span class="admin-audit-code-sub"><?= e($row['action_type']) ?></span>
                    </td>

                    <!-- 6. Target Entity -->
                    <td class="col-audit-entity">
                      <span style="font-weight:600; color:var(--admin-text-main); font-size:0.88rem; display:block;">
                        <?= e($entityLabel) ?>
                      </span>
                      <span class="admin-audit-code-sub"><?= e($row['target_entity']) ?></span>
                    </td>

                    <!-- 7. Target ID -->
                    <td class="col-audit-target-id">
                      <?php if ($row['target_id'] !== null): ?>
                        <span class="admin-audit-target-pill" dir="ltr">
                          #<?= (int)$row['target_id'] ?>
                        </span>
                      <?php else: ?>
                        <span class="admin-text-subtle" style="font-size:0.8rem;">
                          <?= e(__('admin_audit_not_available')) ?>
                        </span>
                      <?php endif; ?>
                    </td>

                    <!-- 8. IP Address -->
                    <td class="col-audit-ip">
                      <?php if (!empty($row['ip_address'])): ?>
                        <span dir="ltr" style="font-family:ui-monospace, monospace; font-size:0.82rem; color:var(--admin-text-subtle);">
                          <?= e($row['ip_address']) ?>
                        </span>
                      <?php else: ?>
                        <span class="admin-text-subtle" style="font-size:0.8rem;">
                          <?= e(__('admin_audit_not_available')) ?>
                        </span>
                      <?php endif; ?>
                    </td>

                    <!-- 9. Actions -->
                    <td class="col-audit-actions">
                      <a href="<?= url('admin/audit-logs/show.php?id=' . (int)$row['id']) ?>" class="admin-action-btn" title="<?= e(__('admin_audit_view_details')) ?>" aria-label="<?= e(__('admin_audit_view_details')) ?>">
                        <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                          <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path>
                          <circle cx="12" cy="12" r="3"></circle>
                        </svg>
                      </a>
                    </td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>

          <!-- Mobile Cards (< 768px) -->
          <div class="admin-mobile-only" style="flex-direction:column; gap:1rem; padding:1rem;">
            <?php foreach ($items as $idx => $row): ?>
              <?php
                $actionLabel = audit_action_name($row['action_type']);
                $entityLabel = audit_target_entity_name($row['target_entity']);
                $roleLabel = audit_role_snapshot_name($row['actor_role_snapshot']);
              ?>
              <div style="background:var(--admin-surface-card); border:1px solid var(--admin-border-card); border-radius:10px; padding:1.15rem; display:flex; flex-direction:column; gap:0.75rem;">
                <div style="display:flex; justify-content:space-between; align-items:flex-start; gap:0.5rem;">
                  <div>
                    <?php if (!empty($row['user_id']) && !empty($row['actor_name'])): ?>
                      <strong style="color:var(--admin-text-main); font-size:0.95rem; display:block;">
                        <?= e($row['actor_name']) ?>
                      </strong>
                      <span dir="ltr" style="font-size:0.82rem; color:var(--admin-text-subtle);">
                        <?= e($row['actor_email']) ?>
                      </span>
                    <?php else: ?>
                      <span class="admin-text-subtle" style="font-size:0.85rem; font-style:italic;">
                        <?= e(__('admin_audit_unlinked_actor')) ?>
                      </span>
                    <?php endif; ?>
                  </div>
                  <span class="badge badge-secondary" style="font-size:0.78rem;">
                    <?= e($roleLabel) ?>
                  </span>
                </div>

                <div style="border-top:1px solid var(--admin-border-subtle); padding-top:0.6rem;">
                  <strong style="color:var(--admin-text-main); font-size:0.92rem; display:block;">
                    <?= e($actionLabel) ?>
                  </strong>
                  <span class="admin-audit-code-sub"><?= e($row['action_type']) ?></span>
                </div>

                <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:0.5rem; font-size:0.83rem; border-top:1px solid var(--admin-border-subtle); padding-top:0.6rem;">
                  <div>
                    <span style="font-weight:600; color:var(--admin-text-main);"><?= e($entityLabel) ?></span>
                    <?php if ($row['target_id'] !== null): ?>
                      <span class="admin-audit-target-pill" dir="ltr" style="margin-inline-start:0.35rem;">
                        #<?= (int)$row['target_id'] ?>
                      </span>
                    <?php endif; ?>
                  </div>
                  <span class="admin-date-text" dir="ltr">
                    <?= e(format_datetime($row['created_at'], 'Y-m-d H:i')) ?>
                  </span>
                </div>

                <div style="margin-top:0.25rem;">
                  <a href="<?= url('admin/audit-logs/show.php?id=' . (int)$row['id']) ?>" class="btn btn-outline" style="width:100%; justify-content:center; font-size:0.86rem; padding:0.45rem;">
                    <?= e(__('admin_audit_view_details')) ?>
                  </a>
                </div>
              </div>
            <?php endforeach; ?>
          </div>

          <!-- Pagination Bar -->
          <?php if ($totalPages > 1): ?>
            <div class="admin-pagination-card">
              <div class="admin-pagination-info">
                <?= e(sprintf(
                  __('admin_pagination_showing', 'عرض %d إلى %d من إجمالي %d'),
                  ($page - 1) * $perPage + 1,
                  min($page * $perPage, $total),
                  $total
                )) ?>
              </div>
              <div class="admin-pagination-controls">
                <?php if ($page > 1): ?>
                  <a href="<?= build_audit_filter_url(['page' => $page - 1]) ?>" class="admin-page-btn" aria-label="<?= e(__('admin_pagination_prev', 'السابق')) ?>">
                    <?= $dir === 'rtl' ? '→' : '←' ?>
                  </a>
                <?php endif; ?>

                <?php
                  $startP = max(1, $page - 2);
                  $endP = min($totalPages, $page + 2);
                  for ($p = $startP; $p <= $endP; $p++):
                ?>
                  <a href="<?= build_audit_filter_url(['page' => $p]) ?>" class="admin-page-btn <?= $p === $page ? 'active' : '' ?>">
                    <?= $p ?>
                  </a>
                <?php endfor; ?>

                <?php if ($page < $totalPages): ?>
                  <a href="<?= build_audit_filter_url(['page' => $page + 1]) ?>" class="admin-page-btn" aria-label="<?= e(__('admin_pagination_next', 'التالي')) ?>">
                    <?= $dir === 'rtl' ? '←' : '→' ?>
                  </a>
                <?php endif; ?>
              </div>
            </div>
          <?php endif; ?>

        <?php endif; ?>
      </div>

    </main>
  </div>
</div>

<script src="<?= asset_url('js/admin.js') ?>"></script>
</body>
</html>
