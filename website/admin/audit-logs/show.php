<?php
/**
 * INABA (إنابة) — Admin Audit Event Details
 * Phase A9: Immutable Security & Administrative Activity History
 *
 * CRITICAL SEMANTICS:
 * - Read-only immutable record. NO mutation, edit, or delete controls.
 * - Sensitive keys (passwords, tokens, sessions, identity numbers) are recursively redacted.
 * - actor_role_snapshot is historical truth and must NOT be replaced by current role.
 * - Missing/deleted target records are handled safely without errors.
 */

require_once __DIR__ . '/../../bootstrap.php';

// Strict Admin-only Access Guard
RequireRole::handle('admin');

$auditId = (int)($_GET['id'] ?? 0);
$auditService = new AdminAuditLogService();
$audit = $auditService->getAuditLogDetails($auditId);

$pageTitle = $audit ? ('#' . $audit['id'] . ' — ' . __('admin_audit_details_title')) : __('admin_audit_not_found');
$topbarTitle = __('admin_audit_details_title');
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
  <!-- Shared Admin Sidebar -->
  <?php require __DIR__ . '/../includes/sidebar.php'; ?>

  <!-- Main Viewport -->
  <div class="admin-main-viewport">
    <!-- Shared Admin Topbar -->
    <?php require __DIR__ . '/../includes/topbar.php'; ?>

    <main class="admin-content-canvas" id="mainContent">

      <?php if (!$audit): ?>
        <!-- Event Not Found State -->
        <div class="admin-table-card">
          <div class="admin-empty-state">
            <div class="admin-empty-icon" aria-hidden="true">
              <svg width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round">
                <circle cx="12" cy="12" r="10"></circle>
                <line x1="12" y1="8" x2="12" y2="12"></line>
                <line x1="12" y1="16" x2="12.01" y2="16"></line>
              </svg>
            </div>
            <h3 class="admin-empty-title"><?= e(__('admin_audit_not_found')) ?></h3>
            <p class="admin-empty-desc"><?= e(__('admin_audit_not_found_desc')) ?></p>
            <a href="<?= url('admin/audit-logs/index.php') ?>" class="btn btn-gold" style="margin-top:1.25rem;">
              <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <line x1="19" y1="12" x2="5" y2="12"></line>
                <polyline points="<?= $dir === 'rtl' ? '12 19 19 12 12 5' : '12 5 5 12 12 19' ?>"></polyline>
              </svg>
              <?= e(__('admin_audit_back_to_list')) ?>
            </a>
          </div>
        </div>

      <?php else: ?>
        <?php
          $actionLabel = audit_action_name($audit['action_type']);
          $entityLabel = audit_target_entity_name($audit['target_entity']);
          $roleLabel   = audit_role_snapshot_name($audit['actor_role_snapshot']);
        ?>

        <!-- Header Action Bar -->
        <div style="display:flex; align-items:center; justify-content:space-between; flex-wrap:wrap; gap:1rem; margin-bottom:1.5rem;">
          <div style="display:flex; align-items:center; flex-wrap:wrap; gap:0.75rem;">
            <a href="<?= url('admin/audit-logs/index.php') ?>" class="btn btn-outline" title="<?= e(__('admin_audit_back_to_list')) ?>">
              <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <line x1="19" y1="12" x2="5" y2="12"></line>
                <polyline points="<?= $dir === 'rtl' ? '12 19 19 12 12 5' : '12 5 5 12 12 19' ?>"></polyline>
              </svg>
              <?= e(__('admin_audit_back_to_list')) ?>
            </a>
            <span class="badge-cert-num" dir="ltr" style="font-size:0.95rem; padding:0.35rem 0.85rem;">
              #<?= (int)$audit['id'] ?>
            </span>
            <span class="badge badge-secondary" style="font-size:0.85rem; padding:0.35rem 0.75rem;">
              <?= e($roleLabel) ?>
            </span>
            <span style="font-weight:700; color:var(--admin-text-main); font-size:1.05rem;">
              <?= e($actionLabel) ?>
            </span>
          </div>

          <div style="display:flex; align-items:center; gap:0.65rem;">
            <?php if (!empty($audit['target_exists']) && !empty($audit['target_route'])): ?>
              <a href="<?= e($audit['target_route']) ?>" class="btn btn-outline">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                  <path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6"></path>
                  <polyline points="15 3 21 3 21 9"></polyline>
                  <line x1="10" y1="14" x2="21" y2="3"></line>
                </svg>
                <?= e(__('admin_audit_view_target')) ?>
              </a>
            <?php endif; ?>
          </div>
        </div>

        <!-- Observational Read-Only Banner -->
        <div class="alert alert-info" style="margin-bottom:1.5rem; display:flex; align-items:flex-start; gap:0.75rem; border-radius:10px;">
          <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="flex-shrink:0; margin-top:0.15rem;" aria-hidden="true">
            <rect x="3" y="11" width="18" height="11" rx="2" ry="2"></rect>
            <path d="M7 11V7a5 5 0 0 1 10 0v4"></path>
          </svg>
          <div style="font-size:0.86rem; line-height:1.5;">
            <?= e(__('admin_audit_readonly_notice')) ?>
          </div>
        </div>

        <!-- Section 1 & 2: Overview and Actor Snapshot Grid -->
        <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(340px, 1fr)); gap:1.5rem; margin-bottom:1.5rem;">

          <!-- Section 1: Event Overview -->
          <div class="admin-table-card">
            <div class="admin-table-header">
              <h2 class="admin-table-title" style="display:flex; align-items:center; gap:0.5rem;">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="color:var(--admin-gold-primary);" aria-hidden="true">
                  <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
                  <polyline points="14 2 14 8 20 8"></polyline>
                  <line x1="16" y1="13" x2="8" y2="13"></line>
                  <line x1="16" y1="17" x2="8" y2="17"></line>
                </svg>
                <?= e(__('admin_audit_sec_overview')) ?>
              </h2>
            </div>

            <div style="display:flex; flex-direction:column; gap:0.85rem; font-size:0.9rem;">
              <div>
                <span class="admin-text-muted" style="display:block; font-size:0.8rem; margin-bottom:0.25rem;"><?= e(__('admin_audit_id_label')) ?></span>
                <span dir="ltr" style="font-weight:700; color:var(--admin-text-main); font-size:0.95rem;">
                  #<?= (int)$audit['id'] ?>
                </span>
              </div>

              <div>
                <span class="admin-text-muted" style="display:block; font-size:0.8rem; margin-bottom:0.25rem;"><?= e(__('admin_audit_action')) ?></span>
                <strong style="color:var(--admin-text-main); font-size:1rem; display:block;">
                  <?= e($actionLabel) ?>
                </strong>
                <span class="admin-audit-code-sub"><?= e($audit['action_type']) ?></span>
              </div>

              <div>
                <span class="admin-text-muted" style="display:block; font-size:0.8rem; margin-bottom:0.25rem;"><?= e(__('admin_audit_target_entity')) ?></span>
                <span style="font-weight:600; color:var(--admin-text-main); font-size:0.92rem; display:block;">
                  <?= e($entityLabel) ?>
                </span>
                <span class="admin-audit-code-sub"><?= e($audit['target_entity']) ?></span>
              </div>

              <div>
                <span class="admin-text-muted" style="display:block; font-size:0.8rem; margin-bottom:0.25rem;"><?= e(__('admin_audit_target_id')) ?></span>
                <?php if ($audit['target_id'] !== null): ?>
                  <span class="admin-audit-target-pill" dir="ltr">
                    #<?= (int)$audit['target_id'] ?>
                  </span>
                <?php else: ?>
                  <span class="admin-text-subtle" style="font-size:0.85rem;">
                    <?= e(__('admin_audit_not_available')) ?>
                  </span>
                <?php endif; ?>
              </div>

              <div>
                <span class="admin-text-muted" style="display:block; font-size:0.8rem; margin-bottom:0.25rem;"><?= e(__('admin_audit_date')) ?></span>
                <span class="admin-date-text" dir="ltr" style="font-size:0.92rem; font-weight:600; color:var(--admin-text-main);">
                  <?= e(format_datetime($audit['created_at'], 'Y-m-d H:i:s')) ?>
                </span>
              </div>
            </div>
          </div>

          <!-- Section 2: Actor Snapshot & Context -->
          <div class="admin-table-card">
            <div class="admin-table-header">
              <h2 class="admin-table-title" style="display:flex; align-items:center; gap:0.5rem;">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="color:var(--admin-emerald-primary);" aria-hidden="true">
                  <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path>
                  <circle cx="12" cy="7" r="4"></circle>
                </svg>
                <?= e(__('admin_audit_sec_actor')) ?>
              </h2>
              <?php if (!empty($audit['user_id'])): ?>
                <a href="<?= url('admin/users/show.php?id=' . (int)$audit['user_id']) ?>" class="btn btn-outline btn-sm">
                  <?= e(__('admin_users_view_details', 'الملف الشخصي')) ?>
                </a>
              <?php endif; ?>
            </div>

            <div style="display:flex; flex-direction:column; gap:0.85rem; font-size:0.9rem;">
              <div>
                <span class="admin-text-muted" style="display:block; font-size:0.8rem; margin-bottom:0.25rem;"><?= e(__('admin_audit_role_snapshot')) ?></span>
                <span class="badge badge-secondary" style="font-size:0.82rem;">
                  <?= e($roleLabel) ?>
                </span>
                <span style="display:block; font-size:0.75rem; color:var(--admin-text-subtle); margin-top:0.25rem;">
                  <?= e(__('admin_audit_role_snapshot')) ?>: <code><?= e($audit['actor_role_snapshot'] ?? 'NULL') ?></code>
                </span>
              </div>

              <?php if (!empty($audit['user_id']) && !empty($audit['actor_name'])): ?>
                <div>
                  <span class="admin-text-muted" style="display:block; font-size:0.8rem; margin-bottom:0.25rem;"><?= e(__('admin_audit_actor')) ?></span>
                  <strong style="font-size:1.05rem; color:var(--admin-text-main); display:block;">
                    <?= e($audit['actor_name']) ?>
                  </strong>
                </div>

                <div>
                  <span class="admin-text-muted" style="display:block; font-size:0.8rem; margin-bottom:0.25rem;"><?= e(__('auth_email_label', 'البريد الإلكتروني')) ?></span>
                  <span dir="ltr" style="font-weight:600; color:var(--admin-text-main); display:block;">
                    <?= e($audit['actor_email']) ?>
                  </span>
                </div>

                <?php if (!empty($audit['actor_account_status'])): ?>
                  <div>
                    <span class="admin-text-muted" style="display:block; font-size:0.8rem; margin-bottom:0.25rem;"><?= e(__('admin_user_status_label', 'حالة الحساب الحالية')) ?></span>
                    <span class="badge <?= $audit['actor_account_status'] === 'active' ? 'badge-success' : 'badge-warning' ?>">
                      <?= e($audit['actor_account_status']) ?>
                    </span>
                  </div>
                <?php endif; ?>

              <?php else: ?>
                <div style="padding:0.75rem 0; color:var(--admin-text-subtle);">
                  <span style="font-weight:600; color:var(--admin-text-main); display:block;">
                    <?= e(__('admin_audit_unlinked_actor')) ?>
                  </span>
                  <span style="font-size:0.82rem; line-height:1.4; display:block; margin-top:0.25rem;">
                    (user_id = NULL — حساب محذوف سابقاً أو عملية نظامية/غير مصادقة)
                  </span>
                </div>
              <?php endif; ?>
            </div>
          </div>

        </div>

        <!-- Section 3 & 4: Target Record Context and Network/Client Context Grid -->
        <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(340px, 1fr)); gap:1.5rem; margin-bottom:1.5rem;">

          <!-- Section 3: Target Entity & Record Context -->
          <div class="admin-table-card">
            <div class="admin-table-header">
              <h2 class="admin-table-title" style="display:flex; align-items:center; gap:0.5rem;">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                  <circle cx="12" cy="12" r="10"></circle>
                  <line x1="12" y1="16" x2="12" y2="12"></line>
                  <line x1="12" y1="8" x2="12.01" y2="8"></line>
                </svg>
                <?= e(__('admin_audit_sec_target')) ?>
              </h2>
            </div>

            <div style="display:flex; flex-direction:column; gap:0.85rem; font-size:0.9rem;">
              <div>
                <span class="admin-text-muted" style="display:block; font-size:0.8rem; margin-bottom:0.25rem;"><?= e(__('admin_audit_target_entity')) ?></span>
                <span style="font-weight:700; color:var(--admin-text-main);">
                  <?= e($entityLabel) ?>
                </span>
                <code style="margin-inline-start:0.5rem;"><?= e($audit['target_entity']) ?></code>
              </div>

              <div>
                <span class="admin-text-muted" style="display:block; font-size:0.8rem; margin-bottom:0.25rem;"><?= e(__('admin_audit_target_id')) ?></span>
                <?php if ($audit['target_id'] !== null): ?>
                  <span class="admin-audit-target-pill" dir="ltr">
                    #<?= (int)$audit['target_id'] ?>
                  </span>
                <?php else: ?>
                  <span class="admin-text-subtle"><?= e(__('admin_audit_not_available')) ?></span>
                <?php endif; ?>
              </div>

              <!-- Live Record Verification Status -->
              <div style="border-top:1px solid var(--admin-border-subtle); padding-top:0.75rem; margin-top:0.25rem;">
                <?php if (!empty($audit['target_exists']) && !empty($audit['target_route'])): ?>
                  <div style="display:flex; align-items:center; justify-content:space-between; flex-wrap:wrap; gap:0.5rem;">
                    <span class="badge badge-success" style="font-size:0.78rem;">
                      <?= e(__('admin_audit_live_target', 'السجل متاح حالياً')) ?>
                    </span>
                    <a href="<?= e($audit['target_route']) ?>" class="btn btn-outline btn-sm">
                      <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6"></path>
                        <polyline points="15 3 21 3 21 9"></polyline>
                        <line x1="10" y1="14" x2="21" y2="3"></line>
                      </svg>
                      <?= e(__('admin_audit_view_target')) ?>
                    </a>
                  </div>
                <?php else: ?>
                  <div style="color:var(--admin-text-subtle); font-size:0.85rem; line-height:1.4;">
                    <?= e(__('admin_audit_deleted_target')) ?>
                  </div>
                <?php endif; ?>
              </div>
            </div>
          </div>

          <!-- Section 4: Network & Client Context -->
          <div class="admin-table-card">
            <div class="admin-table-header">
              <h2 class="admin-table-title" style="display:flex; align-items:center; gap:0.5rem;">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                  <rect x="2" y="2" width="20" height="8" rx="2" ry="2"></rect>
                  <rect x="2" y="14" width="20" height="8" rx="2" ry="2"></rect>
                  <line x1="6" y1="6" x2="6.01" y2="6"></line>
                  <line x1="6" y1="18" x2="6.01" y2="18"></line>
                </svg>
                <?= e(__('admin_audit_sec_client')) ?>
              </h2>
            </div>

            <div style="display:flex; flex-direction:column; gap:0.85rem; font-size:0.9rem;">
              <div>
                <span class="admin-text-muted" style="display:block; font-size:0.8rem; margin-bottom:0.25rem;"><?= e(__('admin_audit_ip')) ?></span>
                <?php if (!empty($audit['ip_address'])): ?>
                  <span dir="ltr" style="font-family:ui-monospace, monospace; font-size:0.95rem; font-weight:700; color:var(--admin-text-main);">
                    <?= e($audit['ip_address']) ?>
                  </span>
                <?php else: ?>
                  <span class="admin-text-subtle"><?= e(__('admin_audit_not_available')) ?></span>
                <?php endif; ?>
              </div>

              <div>
                <span class="admin-text-muted" style="display:block; font-size:0.8rem; margin-bottom:0.25rem;"><?= e(__('admin_audit_user_agent')) ?></span>
                <?php if (!empty($audit['user_agent'])): ?>
                  <div style="background:var(--admin-surface-subtle); border:1px solid var(--admin-border-subtle); border-radius:6px; padding:0.6rem 0.8rem; font-family:ui-monospace, monospace; font-size:0.8rem; line-height:1.45; color:var(--admin-text-subtle); word-break:break-word;" dir="ltr">
                    <?= e($audit['user_agent']) ?>
                  </div>
                <?php else: ?>
                  <span class="admin-text-subtle"><?= e(__('admin_audit_not_available')) ?></span>
                <?php endif; ?>
              </div>
            </div>
          </div>

        </div>

        <!-- Section 5: Safe Event Metadata (JSON) with Recursive Redaction -->
        <div class="admin-table-card" style="margin-bottom:1.5rem;">
          <div class="admin-table-header" style="display:flex; align-items:center; justify-content:space-between; flex-wrap:wrap; gap:0.5rem;">
            <h2 class="admin-table-title" style="display:flex; align-items:center; gap:0.5rem;">
              <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <polyline points="16 18 22 12 16 6"></polyline>
                <polyline points="8 6 2 12 8 18"></polyline>
              </svg>
              <?= e(__('admin_audit_sec_metadata')) ?>
            </h2>

            <?php if (!empty($audit['safe_json_string'])): ?>
              <button type="button" class="btn btn-outline btn-sm admin-copy-btn" id="copyMetadataBtn" onclick="copySafeMetadata()">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                  <rect x="9" y="9" width="13" height="13" rx="2" ry="2"></rect>
                  <path d="M5 15H4a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h9a2 2 0 0 1 2 2v1"></path>
                </svg>
                <span id="copyMetadataText"><?= e(__('admin_audit_copy_json')) ?></span>
              </button>
            <?php endif; ?>
          </div>

          <?php if (!empty($audit['safe_json_string'])): ?>
            <pre class="admin-audit-json-box" id="safeMetadataContent"><?= e($audit['safe_json_string']) ?></pre>
          <?php else: ?>
            <div style="padding:1.5rem; text-align:center; color:var(--admin-text-muted); font-size:0.9rem;">
              <?= e(__('admin_audit_metadata_none')) ?>
            </div>
          <?php endif; ?>
        </div>

      <?php endif; ?>

    </main>
  </div>
</div>

<script>
function copySafeMetadata() {
  var content = document.getElementById('safeMetadataContent');
  if (!content) return;
  var text = content.innerText || content.textContent;
  if (!text) return;

  navigator.clipboard.writeText(text).then(function() {
    var btnText = document.getElementById('copyMetadataText');
    if (btnText) {
      var original = btnText.innerText;
      btnText.innerText = "<?= e(__('admin_audit_copied')) ?>";
      setTimeout(function() {
        btnText.innerText = original;
      }, 2000);
    }
  }).catch(function(err) {
    console.error('Could not copy metadata', err);
  });
}
</script>

<script src="<?= asset_url('js/admin.js') ?>"></script>
</body>
</html>
