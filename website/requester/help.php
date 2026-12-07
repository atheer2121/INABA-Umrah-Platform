<?php
/**
 * INABA (إنابة) — Requester Help Center (مركز مساعدة طالب الخدمة)
 * Phase R11 — Help Center & Support Experience.
 * Provides self-service guidance, FAQs, request-status information, and available contact resources.
 * Strictly scoped within Requester Portal shell (sidebar.php + topbar.php).
 */

require_once __DIR__ . '/../bootstrap.php';

// Enforce requester role
RequireRole::handle('requester');

$pageTitle = __('req_help_center_title');
$dir = current_direction();
$lang = current_locale();

// 10 Canonical Statuses for Request Status Guide
$canonicalStatuses = [
    'new',
    'under_review',
    'approved',
    'performer_assigned',
    'in_progress',
    'documentation_review',
    'completed',
    'needs_update',
    'rejected',
    'cancelled',
];

// 12 Quick Help Categories
$categories = [
    [
        'id'    => 'new_request',
        'icon'  => '<svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"></circle><line x1="12" y1="8" x2="12" y2="16"></line><line x1="8" y1="12" x2="16" y2="12"></line></svg>',
        'title' => __('req_cat_new_request'),
        'desc'  => __('req_cat_new_request_desc'),
        'link'  => '#faq-1',
    ],
    [
        'id'    => 'beneficiaries',
        'icon'  => '<svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path><circle cx="9" cy="7" r="4"></circle><path d="M23 21v-2a4 4 0 0 0-3-3.87"></path><path d="M16 3.13a4 4 0 0 1 0 7.75"></path></svg>',
        'title' => __('req_cat_beneficiaries'),
        'desc'  => __('req_cat_beneficiaries_desc'),
        'link'  => '#faq-2',
    ],
    [
        'id'    => 'documents',
        'icon'  => '<svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path><polyline points="14 2 14 8 20 8"></polyline><line x1="16" y1="13" x2="8" y2="13"></line><line x1="16" y1="17" x2="8" y2="17"></line><polyline points="10 9 9 9 8 9"></polyline></svg>',
        'title' => __('req_cat_documents'),
        'desc'  => __('req_cat_documents_desc'),
        'link'  => '#faq-3',
    ],
    [
        'id'    => 'payment',
        'icon'  => '<svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="1" y="4" width="22" height="16" rx="2" ry="2"></rect><line x1="1" y1="10" x2="23" y2="10"></line></svg>',
        'title' => __('req_cat_payment'),
        'desc'  => __('req_cat_payment_desc'),
        'link'  => '#faq-4',
    ],
    [
        'id'    => 'assignment',
        'icon'  => '<svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M16 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path><circle cx="8.5" cy="7" r="4"></circle><polyline points="17 11 19 13 23 9"></polyline></svg>',
        'title' => __('req_cat_assignment'),
        'desc'  => __('req_cat_assignment_desc'),
        'link'  => '#faq-6',
    ],
    [
        'id'    => 'execution',
        'icon'  => '<svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="18" height="18" rx="2"></rect><path d="M3 9h18"></path><path d="M9 21V9"></path></svg>',
        'title' => __('req_cat_execution'),
        'desc'  => __('req_cat_execution_desc'),
        'link'  => '#faq-8',
    ],
    [
        'id'    => 'evidence',
        'icon'  => '<svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M23 19a2 2 0 0 1-2 2H3a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h4l2-3h6l2 3h4a2 2 0 0 1 2 2z"></path><circle cx="12" cy="13" r="4"></circle></svg>',
        'title' => __('req_cat_evidence'),
        'desc'  => __('req_cat_evidence_desc'),
        'link'  => '#faq-7',
    ],
    [
        'id'    => 'correction',
        'icon'  => '<svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 20h9"></path><path d="M16.5 3.5a2.121 2.121 0 0 1 3 3L7 19l-4 1 1-4L16.5 3.5z"></path></svg>',
        'title' => __('req_cat_correction'),
        'desc'  => __('req_cat_correction_desc'),
        'link'  => '#faq-11',
    ],
    [
        'id'    => 'cancellation',
        'icon'  => '<svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"></circle><line x1="15" y1="9" x2="9" y2="15"></line><line x1="9" y1="9" x2="15" y2="15"></line></svg>',
        'title' => __('req_cat_cancellation'),
        'desc'  => __('req_cat_cancellation_desc'),
        'link'  => '#faq-12',
    ],
    [
        'id'    => 'certificate',
        'icon'  => '<svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="8" r="7"></circle><polyline points="8.21 13.89 7 23 12 20 17 23 15.79 13.88"></polyline></svg>',
        'title' => __('req_cat_certificate'),
        'desc'  => __('req_cat_certificate_desc'),
        'link'  => '#faq-10',
    ],
    [
        'id'    => 'notifications',
        'icon'  => '<svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"></path><path d="M13.73 21a2 2 0 0 1-3.46 0"></path></svg>',
        'title' => __('req_cat_notifications'),
        'desc'  => __('req_cat_notifications_desc'),
        'link'  => '#faq-13',
    ],
    [
        'id'    => 'privacy',
        'icon'  => '<svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"></path><path d="m9 12 2 2 4-4"></path></svg>',
        'title' => __('req_cat_privacy'),
        'desc'  => __('req_cat_privacy_desc'),
        'link'  => '#faq-14',
    ],
];

// 14 Canonical FAQ Items Matching System Realities
$faqs = [
    [
        'id'       => 1,
        'category' => 'new_request',
        'question' => __('req_faq_q1'),
        'answer'   => __('req_faq_a1'),
    ],
    [
        'id'       => 2,
        'category' => 'beneficiaries',
        'question' => __('req_faq_q2'),
        'answer'   => __('req_faq_a2'),
    ],
    [
        'id'       => 3,
        'category' => 'documents',
        'question' => __('req_faq_q3'),
        'answer'   => __('req_faq_a3'),
    ],
    [
        'id'       => 4,
        'category' => 'payment',
        'question' => __('req_faq_q4'),
        'answer'   => __('req_faq_a4'),
    ],
    [
        'id'       => 5,
        'category' => 'payment',
        'question' => __('req_faq_q5'),
        'answer'   => __('req_faq_a5'),
    ],
    [
        'id'       => 6,
        'category' => 'assignment',
        'question' => __('req_faq_q6'),
        'answer'   => __('req_faq_a6'),
    ],
    [
        'id'       => 7,
        'category' => 'evidence',
        'question' => __('req_faq_q7'),
        'answer'   => __('req_faq_a7'),
    ],
    [
        'id'       => 8,
        'category' => 'execution',
        'question' => __('req_faq_q8'),
        'answer'   => __('req_faq_a8'),
    ],
    [
        'id'       => 9,
        'category' => 'evidence',
        'question' => __('req_faq_q9'),
        'answer'   => __('req_faq_a9'),
    ],
    [
        'id'       => 10,
        'category' => 'certificate',
        'question' => __('req_faq_q10'),
        'answer'   => __('req_faq_a10'),
    ],
    [
        'id'       => 11,
        'category' => 'correction',
        'question' => __('req_faq_q11'),
        'answer'   => __('req_faq_a11'),
    ],
    [
        'id'       => 12,
        'category' => 'cancellation',
        'question' => __('req_faq_q12'),
        'answer'   => __('req_faq_a12'),
    ],
    [
        'id'       => 13,
        'category' => 'notifications',
        'question' => __('req_faq_q13'),
        'answer'   => __('req_faq_a13'),
    ],
    [
        'id'       => 14,
        'category' => 'privacy',
        'question' => __('req_faq_q14'),
        'answer'   => __('req_faq_a14'),
    ],
];
?>
<!DOCTYPE html>
<html lang="<?= e($lang) ?>" dir="<?= e($dir) ?>" data-theme="light">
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
  <link rel="stylesheet" href="<?= asset_url('css/requester.css') ?>">
  <style>
    /* Scoped Help Center Component Styles */
    .req-help-hero {
      background: linear-gradient(135deg, var(--primary, #0E4D34) 0%, #072C1E 100%);
      color: #FFFFFF;
      border-radius: 14px;
      padding: 2.25rem 2rem;
      margin-bottom: 2rem;
      position: relative;
      overflow: hidden;
      border: 1px solid rgba(197, 168, 105, 0.35);
    }
    .req-help-hero-bg {
      position: absolute;
      inset-inline-end: -20px;
      bottom: -30px;
      width: 260px;
      height: 260px;
      opacity: 0.12;
      pointer-events: none;
    }
    .req-help-hero-content {
      position: relative;
      z-index: 2;
      max-width: 680px;
    }
    .req-help-badge {
      display: inline-flex;
      align-items: center;
      gap: 0.45rem;
      padding: 0.35rem 0.85rem;
      border-radius: 999px;
      background: rgba(197, 168, 105, 0.2);
      border: 1px solid rgba(197, 168, 105, 0.45);
      color: #E6C875;
      font-size: 0.82rem;
      font-weight: 700;
      margin-bottom: 0.75rem;
    }
    .req-help-hero h1 {
      font-size: 1.85rem;
      font-weight: 800;
      color: #FFFFFF;
      margin: 0 0 0.65rem 0;
      line-height: 1.3;
    }
    .req-help-hero p {
      font-size: 0.98rem;
      color: rgba(255, 255, 255, 0.88);
      line-height: 1.65;
      margin: 0 0 1.25rem 0;
    }
    .req-help-disclaimer-box {
      background: rgba(255, 255, 255, 0.08);
      border: 1px solid rgba(255, 255, 255, 0.15);
      border-radius: 8px;
      padding: 0.75rem 1rem;
      font-size: 0.84rem;
      color: rgba(255, 255, 255, 0.85);
      line-height: 1.55;
    }
    .req-help-search-wrap {
      margin-top: 1.5rem;
      position: relative;
    }
    .req-help-search-input {
      width: 100%;
      padding: 0.95rem 1.25rem;
      padding-inline-start: 3rem;
      background: var(--bg-surface, #FFFFFF);
      color: var(--text-main, #14201B);
      border: 2px solid transparent;
      border-radius: 10px;
      font-size: 0.95rem;
      box-shadow: 0 8px 24px rgba(0, 0, 0, 0.12);
      transition: all 0.2s ease;
    }
    .req-help-search-input:focus {
      outline: none;
      border-color: var(--gold, #C59B27);
    }
    .req-help-search-icon {
      position: absolute;
      inset-inline-start: 1rem;
      top: 50%;
      transform: translateY(-50%);
      color: var(--text-muted, #8DA59B);
      pointer-events: none;
    }

    /* Categories Grid */
    .req-help-categories-grid {
      display: grid;
      grid-template-columns: repeat(4, minmax(0, 1fr));
      gap: 1.15rem;
      margin-bottom: 2.5rem;
    }
    .req-help-cat-card {
      background: var(--bg-surface, #FFFFFF);
      border: 1px solid var(--border-color, #E2EAE6);
      border-radius: 12px;
      padding: 1.5rem 1.25rem;
      display: flex;
      flex-direction: column;
      align-items: center;
      text-align: center;
      text-decoration: none;
      color: inherit;
      transition: all 0.2s ease;
      box-shadow: 0 2px 6px rgba(0,0,0,0.02);
      height: 100%;
      box-sizing: border-box;
    }
    .req-help-cat-card:hover {
      border-color: var(--primary, #0E4D34);
      transform: translateY(-2px);
      box-shadow: 0 6px 18px rgba(14, 77, 52, 0.08);
    }
    .req-help-cat-icon {
      width: 48px;
      height: 48px;
      border-radius: 12px;
      background: rgba(14, 77, 52, 0.08);
      color: var(--primary, #0E4D34);
      display: flex;
      align-items: center;
      justify-content: center;
      margin-bottom: 0.85rem;
      transition: all 0.2s ease;
      flex-shrink: 0;
    }
    .req-help-cat-card:hover .req-help-cat-icon {
      background: var(--primary, #0E4D34);
      color: #FFFFFF;
    }
    .req-help-cat-title {
      font-size: 1.02rem;
      font-weight: 700;
      color: var(--primary, #0E4D34);
      margin: 0 0 0.45rem 0;
      text-align: center;
    }
    .req-help-cat-desc {
      font-size: 0.85rem;
      color: var(--text-secondary, #4B5563);
      line-height: 1.5;
      margin: 0;
      flex-grow: 1;
      text-align: center;
    }

    @media (max-width: 1024px) {
      .req-help-categories-grid {
        grid-template-columns: repeat(3, minmax(0, 1fr));
      }
    }
    @media (max-width: 768px) {
      .req-help-categories-grid {
        grid-template-columns: repeat(2, minmax(0, 1fr)) !important;
        gap: 0.75rem !important;
      }
      .req-help-cat-card {
        padding: 1.15rem 0.85rem !important;
      }
      .req-help-cat-icon {
        width: 40px !important;
        height: 40px !important;
        margin-bottom: 0.65rem !important;
      }
      .req-help-cat-title {
        font-size: 0.92rem !important;
      }
      .req-help-cat-desc {
        font-size: 0.78rem !important;
      }
    }

    /* Status Guide Section */
    .req-status-guide-grid {
      display: grid;
      grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
      gap: 1.15rem;
      margin-top: 1.25rem;
    }
    .req-status-guide-card {
      background: var(--bg-surface, #FFFFFF);
      border: 1px solid var(--border-color, #E2EAE6);
      border-radius: 10px;
      padding: 1.15rem;
      display: flex;
      flex-direction: column;
      gap: 0.5rem;
    }
    .req-status-guide-top {
      display: flex;
      justify-content: space-between;
      align-items: center;
      gap: 0.5rem;
    }

    /* FAQ Accordion */
    .req-faq-list {
      display: flex;
      flex-direction: column;
      gap: 0.85rem;
      margin-top: 1.25rem;
    }
    .req-faq-item {
      background: var(--bg-surface, #FFFFFF);
      border: 1px solid var(--border-color, #E2EAE6);
      border-radius: 10px;
      overflow: hidden;
      transition: border-color 0.2s ease;
    }
    .req-faq-item.active {
      border-color: var(--primary, #0E4D34);
    }
    .req-faq-question {
      width: 100%;
      text-align: inherit;
      padding: 1.15rem 1.25rem;
      background: transparent;
      border: none;
      font-size: 1rem;
      font-weight: 700;
      color: var(--text-main, #14201B);
      cursor: pointer;
      display: flex;
      justify-content: space-between;
      align-items: center;
      gap: 1rem;
    }
    .req-faq-chevron {
      flex-shrink: 0;
      transition: transform 0.25s ease;
      color: var(--primary, #0E4D34);
    }
    .req-faq-item.active .req-faq-chevron {
      transform: rotate(180deg);
    }
    .req-faq-answer {
      display: none;
      padding: 0 1.25rem 1.25rem 1.25rem;
      font-size: 0.92rem;
      color: var(--text-secondary, #374151);
      line-height: 1.65;
      border-top: 1px solid var(--border-color, #F3F4F6);
    }
    .req-faq-item.active .req-faq-answer {
      display: block;
    }

    /* Resources Links Grid */
    .req-resources-grid {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
      gap: 1rem;
      margin-top: 1.25rem;
    }
    .req-resource-link {
      background: var(--bg-surface, #FFFFFF);
      border: 1px solid var(--border-color, #E2EAE6);
      border-radius: 10px;
      padding: 1.15rem;
      display: flex;
      align-items: center;
      gap: 0.85rem;
      text-decoration: none;
      color: inherit;
      transition: all 0.2s ease;
      font-weight: 600;
      font-size: 0.92rem;
    }
    .req-resource-link:hover {
      border-color: var(--gold, #C59B27);
      background: var(--bg-muted, #FBF9F5);
    }
    .req-resource-icon {
      font-size: 1.35rem;
    }
  </style>
</head>
<body>

<div class="req-app-layout">
  <!-- Reusable Requester Sidebar Component -->
  <?php require __DIR__ . '/includes/sidebar.php'; ?>

  <!-- Main Viewport -->
  <div class="req-main-viewport">
    <!-- Reusable Topbar Component -->
    <?php require __DIR__ . '/includes/topbar.php'; ?>

    <main class="req-content-canvas" id="mainContent">

      <!-- ======================================================================
           1. HERO SECTION & CLIENT-SIDE SEARCH
           ====================================================================== -->
      <section class="req-help-hero" aria-labelledby="helpHeroTitle">
        <img src="<?= asset_url('images/kaaba-mecca.svg') ?>" class="req-help-hero-bg" alt="" aria-hidden="true" />
        <div class="req-help-hero-content">
          <div class="req-help-badge">
            <span>🛡️</span>
            <span><?= e(__('req_nav_help')) ?></span>
          </div>
          <h1 id="helpHeroTitle"><?= e(__('req_help_center_title')) ?></h1>
          <p><?= e(__('req_help_center_subtitle')) ?></p>
          
          <div class="req-help-disclaimer-box" role="note">
            ℹ️ <?= e(__('req_help_disclaimer')) ?>
          </div>

          <div class="req-help-search-wrap">
            <span class="req-help-search-icon" aria-hidden="true">
              <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <circle cx="11" cy="11" r="8"></circle>
                <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
              </svg>
            </span>
            <input 
              type="text" 
              id="reqHelpSearchInput" 
              class="req-help-search-input" 
              placeholder="<?= e(__('req_help_search_placeholder')) ?>" 
              aria-label="<?= e(__('req_help_search_placeholder')) ?>" 
              autocomplete="off"
            />
          </div>
        </div>
      </section>

      <!-- Search No Results Alert -->
      <div id="reqHelpNoResults" class="req-empty-state" style="display:none; margin-bottom:2rem; padding:2rem 1rem;">
        <div class="req-empty-icon" aria-hidden="true">🔍</div>
        <h4 class="req-empty-title"><?= e(__('req_help_no_results')) ?></h4>
      </div>

      <!-- ======================================================================
           2. QUICK HELP CATEGORIES (12 CANONICAL TOPICS)
           ====================================================================== -->
      <section class="req-section" aria-labelledby="catSectionTitle" style="margin-bottom:2.5rem;">
        <div class="req-card-header" style="margin-bottom:1rem;">
          <div class="req-card-title-wrap">
            <span class="req-card-icon" aria-hidden="true">📁</span>
            <h2 id="catSectionTitle" class="req-card-title"><?= e(__('req_help_categories_title')) ?></h2>
          </div>
        </div>

        <div class="req-help-categories-grid" id="reqCategoriesGrid">
          <?php foreach ($categories as $cat): ?>
            <a href="<?= e($cat['link']) ?>" class="req-help-cat-card" data-cat="<?= e($cat['id']) ?>">
              <span class="req-help-cat-icon" aria-hidden="true"><?= $cat['icon'] ?></span>
              <h3 class="req-help-cat-title"><?= e($cat['title']) ?></h3>
              <p class="req-help-cat-desc"><?= e($cat['desc']) ?></p>
            </a>
          <?php endforeach; ?>
        </div>
      </section>

      <!-- ======================================================================
           3. REQUEST STATUS GUIDE (10 CANONICAL STATUSES)
           ====================================================================== -->
      <section class="req-section" id="statuses" aria-labelledby="statusGuideTitle" style="margin-bottom:2.5rem;">
        <div class="req-card" style="padding:1.5rem;">
          <div class="req-card-header" style="margin-bottom:0.75rem;">
            <div class="req-card-title-wrap">
              <span class="req-card-icon" aria-hidden="true">⏱️</span>
              <h2 id="statusGuideTitle" class="req-card-title"><?= e(__('req_help_status_guide_title')) ?></h2>
            </div>
          </div>
          <p style="color:var(--text-secondary, #4B5563); font-size:0.92rem; margin:0 0 1rem 0;">
            <?= e(__('req_help_status_guide_sub')) ?>
          </p>

          <div class="req-status-guide-grid" id="reqStatusGuideGrid">
            <?php foreach ($canonicalStatuses as $st): ?>
              <div class="req-status-guide-card" data-status="<?= e($st) ?>">
                <div class="req-status-guide-top">
                  <span class="req-status-chip req-status-chip--<?= e($st) ?>">
                    <span><?= e(request_status_name($st)) ?></span>
                  </span>
                </div>
                <p style="font-size:0.88rem; color:var(--text-main, #14201B); margin:0; line-height:1.55;">
                  <?= e(request_status_explanation($st)) ?>
                </p>
                <div style="font-size:0.8rem; color:var(--primary, #0E4D34); font-weight:600; margin-top:auto; padding-top:0.4rem; border-top:1px dashed var(--border-color, #E2EAE6);">
                  <span>← <?= e(__('req_col_stage_status')) ?>: <?= e(request_next_stage_label($st)) ?></span>
                </div>
              </div>
            <?php endforeach; ?>
          </div>
        </div>
      </section>

      <!-- ======================================================================
           4. FREQUENTLY ASKED QUESTIONS (14 ACCORDION ITEMS)
           ====================================================================== -->
      <section class="req-section" id="faq" aria-labelledby="faqTitle" style="margin-bottom:2.5rem;">
        <div class="req-card" style="padding:1.5rem;">
          <div class="req-card-header" style="margin-bottom:0.5rem;">
            <div class="req-card-title-wrap">
              <span class="req-card-icon" aria-hidden="true">❓</span>
              <h2 id="faqTitle" class="req-card-title"><?= e(__('req_help_faq_title')) ?></h2>
            </div>
          </div>

          <div class="req-faq-list" id="reqFaqList" role="region" aria-label="<?= e(__('req_help_faq_title')) ?>">
            <?php foreach ($faqs as $f): ?>
              <div class="req-faq-item" id="faq-<?= (int)$f['id'] ?>" data-cat="<?= e($f['category']) ?>">
                <button 
                  type="button" 
                  class="req-faq-question" 
                  aria-expanded="false" 
                  aria-controls="faq-ans-<?= (int)$f['id'] ?>"
                >
                  <span><?= e($f['question']) ?></span>
                  <span class="req-faq-chevron" aria-hidden="true">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                      <polyline points="6 9 12 15 18 9"></polyline>
                    </svg>
                  </span>
                </button>
                <div class="req-faq-answer" id="faq-ans-<?= (int)$f['id'] ?>">
                  <p style="margin:0.75rem 0 0 0;"><?= e($f['answer']) ?></p>
                </div>
              </div>
            <?php endforeach; ?>
          </div>
        </div>
      </section>

      <!-- ======================================================================
           5. PUBLIC RESOURCES & SUPPORT LINKS
           ====================================================================== -->
      <section class="req-section" id="support" aria-labelledby="resourcesTitle" style="margin-bottom:2rem;">
        <div class="req-card" style="padding:1.5rem;">
          <div class="req-card-header" style="margin-bottom:0.5rem;">
            <div class="req-card-title-wrap">
              <span class="req-card-icon" aria-hidden="true">🔗</span>
              <h2 id="resourcesTitle" class="req-card-title"><?= e(__('req_help_support_links_title')) ?></h2>
            </div>
          </div>
          <p style="color:var(--text-secondary, #4B5563); font-size:0.92rem; margin:0 0 1rem 0;">
            <?= e(__('req_help_support_links_sub')) ?>
          </p>

          <div class="req-resources-grid">
            <a href="<?= url('contact.php') ?>" class="req-resource-link">
              <span class="req-resource-icon" aria-hidden="true">✉️</span>
              <span><?= e(__('req_help_public_contact')) ?></span>
            </a>
            <a href="<?= url('faq.php') ?>" class="req-resource-link">
              <span class="req-resource-icon" aria-hidden="true">💬</span>
              <span><?= e(__('req_help_public_faq')) ?></span>
            </a>
            <a href="<?= url('verify-certificate.php') ?>" class="req-resource-link">
              <span class="req-resource-icon" aria-hidden="true">🛡️</span>
              <span><?= e(__('req_help_verify_cert')) ?></span>
            </a>
            <a href="<?= url('terms.php') ?>" class="req-resource-link">
              <span class="req-resource-icon" aria-hidden="true">📜</span>
              <span><?= e(__('req_help_terms')) ?></span>
            </a>
            <a href="<?= url('privacy.php') ?>" class="req-resource-link">
              <span class="req-resource-icon" aria-hidden="true">🔒</span>
              <span><?= e(__('req_help_privacy')) ?></span>
            </a>
          </div>
        </div>
      </section>

    </main>
  </div>
</div>

<script src="<?= asset_url('js/requester.js') ?>"></script>
<script>
  // Client-Side Interactive FAQ Accordion and Search Filter
  document.addEventListener('DOMContentLoaded', function () {
    // 1. FAQ Accordion Click Handler
    var faqQuestions = document.querySelectorAll('.req-faq-question');
    faqQuestions.forEach(function (btn) {
      btn.addEventListener('click', function () {
        var parentItem = btn.closest('.req-faq-item');
        var isExpanded = btn.getAttribute('aria-expanded') === 'true';
        
        // Toggle current
        btn.setAttribute('aria-expanded', !isExpanded);
        if (parentItem) {
          parentItem.classList.toggle('active', !isExpanded);
        }
      });
    });

    // 2. Client-Side Instant Live Search
    var searchInput = document.getElementById('reqHelpSearchInput');
    var faqItems = document.querySelectorAll('.req-faq-item');
    var statusCards = document.querySelectorAll('.req-status-guide-card');
    var noResultsBox = document.getElementById('reqHelpNoResults');

    if (searchInput) {
      searchInput.addEventListener('input', function () {
        var term = searchInput.value.trim().toLowerCase();
        var visibleFaqs = 0;
        var visibleStatuses = 0;

        // Filter FAQs
        faqItems.forEach(function (item) {
          var text = item.textContent.toLowerCase();
          if (!term || text.indexOf(term) !== -1) {
            item.style.display = '';
            visibleFaqs++;
            if (term && term.length > 1) {
              // Auto-expand matching questions
              var btn = item.querySelector('.req-faq-question');
              if (btn) btn.setAttribute('aria-expanded', 'true');
              item.classList.add('active');
            }
          } else {
            item.style.display = 'none';
          }
        });

        // Filter Status Cards
        statusCards.forEach(function (card) {
          var cardText = card.textContent.toLowerCase();
          if (!term || cardText.indexOf(term) !== -1) {
            card.style.display = '';
            visibleStatuses++;
          } else {
            card.style.display = 'none';
          }
        });

        // Toggle No Results Notice
        if (noResultsBox) {
          if (term && visibleFaqs === 0 && visibleStatuses === 0) {
            noResultsBox.style.display = 'block';
          } else {
            noResultsBox.style.display = 'none';
          }
        }
      });
    }

    // 3. Anchor Hash Auto-Scroll & Open
    if (window.location.hash) {
      var target = document.querySelector(window.location.hash);
      if (target) {
        if (target.classList.contains('req-faq-item')) {
          var trigger = target.querySelector('.req-faq-question');
          if (trigger) trigger.setAttribute('aria-expanded', 'true');
          target.classList.add('active');
        }
        setTimeout(function () {
          target.scrollIntoView({ behavior: 'smooth', block: 'center' });
        }, 150);
      }
    }
  });
</script>
</body>
</html>
