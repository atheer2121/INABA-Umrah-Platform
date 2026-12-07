<?php
/**
 * INABA (إنابة) — Requester Beneficiaries Workspace
 * Comprehensive management view for saved beneficiaries scoped strictly to the authenticated requester.
 * Phase R1: Reusable Beneficiaries Workspace (Zero Cross-Portal Leaks, Strict IDOR Scoping).
 */

require_once __DIR__ . '/../bootstrap.php';

// Enforce requester authorization
RequireRole::handle('requester');

$requesterId = Auth::id();
$authUser = Auth::user();

$requesterService = new RequesterService();
$beneficiaries = $requesterService->getBeneficiaries($requesterId);

$flashSuccess = Session::getFlash('success');
$flashError = Session::getFlash('error');

$pageTitle = __('beneficiaries_title');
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
    <main class="req-content-canvas req-beneficiaries-page" id="mainContent">

      <!-- 1. Architectural Page Banner -->
      <header class="req-requests-banner" aria-label="<?= e(__('beneficiaries_title')) ?>">
        <div class="req-requests-banner-content">
          <div class="req-requests-banner-icon" aria-hidden="true">
            <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
              <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path>
              <circle cx="9" cy="7" r="4"></circle>
              <path d="M23 21v-2a4 4 0 0 0-3-3.87"></path>
              <path d="M16 3.13a4 4 0 0 1 0 7.75"></path>
            </svg>
          </div>
          <div class="req-requests-banner-text">
            <h1 class="req-requests-banner-title"><?= e(__('beneficiaries_title')) ?></h1>
            <p class="req-requests-banner-subtitle"><?= e(__('beneficiaries_subtitle')) ?></p>
          </div>
        </div>
        <div class="req-banner-actions" style="display:flex; align-items:center; gap:0.75rem; z-index:2;">
          <a href="<?= url('requester/beneficiary-form.php') ?>" class="btn btn-gold btn-md" style="font-weight:700;">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
              <line x1="12" y1="5" x2="12" y2="19"></line>
              <line x1="5" y1="12" x2="19" y2="12"></line>
            </svg>
            <span><?= e(__('beneficiaries_btn_add')) ?></span>
          </a>
        </div>
      </header>

      <!-- 2. Flash Messages -->
      <?php if (!empty($flashSuccess)): ?>
        <div class="alert alert-success" role="alert" style="margin-bottom:1.5rem; display:flex; align-items:center; gap:0.65rem; border-radius:8px; padding:0.9rem 1.25rem;">
          <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path>
            <polyline points="22 4 12 14.01 9 11.01"></polyline>
          </svg>
          <span><?= e($flashSuccess) ?></span>
        </div>
      <?php endif; ?>

      <?php if (!empty($flashError)): ?>
        <div class="alert alert-danger" role="alert" style="margin-bottom:1.5rem; display:flex; align-items:center; gap:0.65rem; border-radius:8px; padding:0.9rem 1.25rem;">
          <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <circle cx="12" cy="12" r="10"></circle>
            <line x1="12" y1="8" x2="12" y2="12"></line>
            <line x1="12" y1="16" x2="12.01" y2="16"></line>
          </svg>
          <span><?= e($flashError) ?></span>
        </div>
      <?php endif; ?>

      <!-- 3. Beneficiaries List Card -->
      <div class="req-card req-requests-table-card">
        <div class="req-card-header">
          <div class="req-card-title-wrap">
            <span class="req-card-icon" aria-hidden="true">
              <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path>
                <circle cx="9" cy="7" r="4"></circle>
                <path d="M23 21v-2a4 4 0 0 0-3-3.87"></path>
                <path d="M16 3.13a4 4 0 0 1 0 7.75"></path>
              </svg>
            </span>
            <h2 class="req-card-title"><?= e(__('beneficiaries_title')) ?></h2>
          </div>
          <span class="req-count-badge">
            <?= count($beneficiaries) ?> <?= count($beneficiaries) === 1 ? e(__('req_count_unit')) : e(__('req_counts_unit')) ?>
          </span>
        </div>

        <?php if (empty($beneficiaries)): ?>
          <!-- Polished Empty State -->
          <div class="req-empty-state">
            <div class="req-empty-icon" aria-hidden="true">
              <svg width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path>
                <circle cx="9" cy="7" r="4"></circle>
                <path d="M23 21v-2a4 4 0 0 0-3-3.87"></path>
                <path d="M16 3.13a4 4 0 0 1 0 7.75"></path>
              </svg>
            </div>
            <h3 class="req-empty-title"><?= e(__('beneficiaries_empty_title')) ?></h3>
            <p class="req-empty-desc"><?= e(__('beneficiaries_empty_desc')) ?></p>
            <a href="<?= url('requester/beneficiary-form.php') ?>" class="btn btn-gold btn-md req-empty-cta">
              <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <line x1="12" y1="5" x2="12" y2="19"></line>
                <line x1="5" y1="12" x2="19" y2="12"></line>
              </svg>
              <span><?= e(__('beneficiaries_btn_add')) ?></span>
            </a>
          </div>
        <?php else: ?>
          <!-- Desktop Table View (Hidden on <= 768px) -->
          <div class="table-responsive req-desktop-table-wrap">
            <table class="req-table req-beneficiaries-table">
              <thead>
                <tr>
                  <th class="col-index">#</th>
                  <th><?= e(__('beneficiaries_col_name')) ?></th>
                  <th><?= e(__('beneficiaries_col_condition')) ?></th>
                  <th><?= e(__('beneficiaries_col_location')) ?></th>
                  <th><?= e(__('beneficiaries_col_requests_count')) ?></th>
                  <th><?= e(__('beneficiaries_col_created')) ?></th>
                  <th class="col-actions"><?= e(__('beneficiaries_col_actions')) ?></th>
                </tr>
              </thead>
              <tbody>
                <?php $seq = 1; foreach ($beneficiaries as $b): ?>
                  <?php 
                    $requestCount = (int)($b['request_count'] ?? 0);
                    $conditionKey = 'beneficiary_condition_' . trim($b['condition_type']);
                    $isDeceased = ($b['condition_type'] === 'deceased');
                  ?>
                  <tr class="req-table-row">
                    <td class="col-index"><?= $seq++ ?></td>
                    <td>
                      <div class="req-beneficiary-cell">
                        <strong class="req-beneficiary-name" style="font-size:0.95rem; color:var(--text-main);">
                          <?= e($b['full_name']) ?>
                        </strong>
                      </div>
                    </td>
                    <td>
                      <span class="badge <?= $isDeceased ? 'badge-primary' : 'badge-gold' ?>" style="display:inline-flex; align-items:center; gap:0.35rem; padding:0.3rem 0.65rem; font-size:0.8rem; border-radius:6px; font-weight:600;">
                        <span><?= $isDeceased ? '🕌' : '♿' ?></span>
                        <span><?= e(beneficiary_condition_name($b['condition_type'])) ?></span>
                      </span>
                    </td>
                    <td>
                      <span style="font-size:0.88rem; color:var(--text-secondary);">
                        <?= e($b['country']) ?><?= !empty($b['city']) ? ' / ' . e($b['city']) : '' ?>
                      </span>
                    </td>
                    <td>
                      <?php if ($requestCount > 0): ?>
                        <span class="badge badge-info" style="font-size:0.8rem; font-weight:600; padding:0.25rem 0.6rem; border-radius:6px; background:var(--primary-light, #EBF4F0); color:var(--primary, #0E4D34);">
                          <?= e(str_replace(':count', (string)$requestCount, __('beneficiaries_badge_requests'))) ?>
                        </span>
                      <?php else: ?>
                        <span style="font-size:0.82rem; color:var(--text-muted);">
                          <?= e(__('beneficiaries_badge_no_requests')) ?>
                        </span>
                      <?php endif; ?>
                    </td>
                    <td>
                      <span class="req-date-text" style="font-size:0.85rem; color:var(--text-muted);">
                        <?= e(format_date($b['created_at'], 'Y/m/d')) ?>
                      </span>
                    </td>
                    <td class="col-actions">
                      <div style="display:inline-flex; align-items:center; gap:0.45rem; justify-content:flex-end;">
                        <!-- Edit Beneficiary -->
                        <a href="<?= url('requester/beneficiary-form.php?id=' . (int)$b['id']) ?>"
                           class="btn btn-outline btn-sm"
                           title="<?= e(__('beneficiaries_action_edit')) ?>"
                           aria-label="<?= e(__('beneficiaries_action_edit')) ?>: <?= e($b['full_name']) ?>">
                          <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"></path>
                            <path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"></path>
                          </svg>
                          <span><?= e(__('beneficiaries_action_edit')) ?></span>
                        </a>

                        <!-- Create Request for This Beneficiary (Ownership-Safe Preselection) -->
                        <a href="<?= url('requester/new-request.php?beneficiary_id=' . (int)$b['id']) ?>"
                           class="btn btn-gold btn-sm"
                           title="<?= e(__('beneficiaries_action_create_request')) ?>"
                           aria-label="<?= e(__('beneficiaries_action_create_request')) ?>: <?= e($b['full_name']) ?>">
                          <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <circle cx="12" cy="12" r="10"></circle>
                            <line x1="12" y1="8" x2="12" y2="16"></line>
                            <line x1="8" y1="12" x2="16" y2="12"></line>
                          </svg>
                          <span><?= e(__('beneficiaries_action_create_request')) ?></span>
                        </a>
                      </div>
                    </td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>

          <!-- Mobile Cards View (Hidden on desktop, shown on <= 768px via .req-mobile-cards) -->
          <div class="req-mobile-cards" style="display:none; flex-direction:column; gap:0.9rem; padding:1rem;">
            <?php foreach ($beneficiaries as $b): ?>
              <?php 
                $requestCount = (int)($b['request_count'] ?? 0);
                $conditionKey = 'beneficiary_condition_' . trim($b['condition_type']);
                $isDeceased = ($b['condition_type'] === 'deceased');
              ?>
              <div class="req-mobile-card" style="background:var(--bg-surface); border:1px solid var(--border-color); border-radius:10px; padding:1.1rem; display:flex; flex-direction:column; gap:0.75rem;">
                <div style="display:flex; align-items:flex-start; justify-content:space-between; gap:0.5rem;">
                  <strong style="font-size:1rem; color:var(--text-main); font-weight:700;">
                    <?= e($b['full_name']) ?>
                  </strong>
                  <span class="badge <?= $isDeceased ? 'badge-primary' : 'badge-gold' ?>" style="display:inline-flex; align-items:center; gap:0.3rem; padding:0.25rem 0.55rem; font-size:0.78rem; border-radius:6px; font-weight:600; flex-shrink:0;">
                    <span><?= $isDeceased ? '🕌' : '♿' ?></span>
                    <span><?= e(beneficiary_condition_name($b['condition_type'])) ?></span>
                  </span>
                </div>

                <div style="display:grid; grid-template-columns:1fr 1fr; gap:0.6rem; font-size:0.85rem; padding-top:0.4rem; border-top:1px solid var(--border-light, #EDF3F0);">
                  <div>
                    <span style="color:var(--text-muted); display:block; font-size:0.75rem; margin-bottom:2px;"><?= e(__('beneficiaries_col_location')) ?></span>
                    <span style="color:var(--text-secondary); font-weight:500;">
                      <?= e($b['country']) ?><?= !empty($b['city']) ? ' / ' . e($b['city']) : '' ?>
                    </span>
                  </div>
                  <div>
                    <span style="color:var(--text-muted); display:block; font-size:0.75rem; margin-bottom:2px;"><?= e(__('beneficiaries_col_requests_count')) ?></span>
                    <?php if ($requestCount > 0): ?>
                      <span style="color:var(--primary); font-weight:600;">
                        <?= e(str_replace(':count', (string)$requestCount, __('beneficiaries_badge_requests'))) ?>
                      </span>
                    <?php else: ?>
                      <span style="color:var(--text-muted);"><?= e(__('beneficiaries_badge_no_requests')) ?></span>
                    <?php endif; ?>
                  </div>
                  <div style="grid-column:1 / -1;">
                    <span style="color:var(--text-muted); display:block; font-size:0.75rem; margin-bottom:2px;"><?= e(__('beneficiaries_col_created')) ?></span>
                    <span style="color:var(--text-secondary); font-size:0.8rem;">
                      <?= e(format_date($b['created_at'], 'Y/m/d')) ?>
                    </span>
                  </div>
                </div>

                <div style="display:flex; gap:0.5rem; margin-top:0.35rem; padding-top:0.65rem; border-top:1px solid var(--border-light, #EDF3F0);">
                  <a href="<?= url('requester/beneficiary-form.php?id=' . (int)$b['id']) ?>"
                     class="btn btn-outline btn-sm"
                     style="flex:1; justify-content:center;">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                      <path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"></path>
                      <path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"></path>
                    </svg>
                    <span><?= e(__('beneficiaries_action_edit')) ?></span>
                  </a>
                  <a href="<?= url('requester/new-request.php?beneficiary_id=' . (int)$b['id']) ?>"
                     class="btn btn-gold btn-sm"
                     style="flex:1; justify-content:center;">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                      <circle cx="12" cy="12" r="10"></circle>
                      <line x1="12" y1="8" x2="12" y2="16"></line>
                      <line x1="8" y1="12" x2="16" y2="12"></line>
                    </svg>
                    <span><?= e(__('beneficiaries_action_create_request')) ?></span>
                  </a>
                </div>
              </div>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>
      </div>

    </main>
  </div>
</div>

<script src="<?= asset_url('js/requester.js') ?>"></script>
</body>
</html>
