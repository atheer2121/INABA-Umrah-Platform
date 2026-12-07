<?php
/**
 * INABA (إنابة) — How It Works (كيف تعمل)
 * Approved UX/UI: Translated from the authoritative How It Works visual reference and design system.
 * 4 Canonical Stages (No payment step), fully responsive (360px up to 1920px), dynamic RTL/LTR, dark mode ready.
 */

require_once __DIR__ . '/bootstrap.php';

$customTitle = __('nav_how_it_works');
$activeNav   = 'how-it-works';
require __DIR__ . '/includes/header.php';
?>

  <main id="mainContent">

    <!-- ======================================================================
         1. HOW IT WORKS HERO (Desktop & Mobile-Optimized Composition)
         ====================================================================== -->
    <section class="how-hero-section" id="how-hero">
      <div class="container">
        <div class="how-hero-grid">

          <!-- Hero Content (Text & Actions) -->
          <div class="how-hero-content">
            <div class="hero-eyebrow">
              <svg class="hero-eyebrow-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"></polygon>
              </svg>
              <span><?= e(__('how_hero_eyebrow')) ?></span>
            </div>

            <h1 class="hero-title">
              <?= e(__('how_hero_title_1')) ?><br>
              <span class="title-accent"><?= e(__('how_hero_title_2')) ?></span>
            </h1>

            <p class="hero-desc">
              <?= e(__('how_hero_desc')) ?>
            </p>

            <div class="hero-actions">
              <a href="#summary-flow" class="btn btn-primary btn-lg">
                <span><?= e(__('how_hero_btn_explore')) ?></span>
                <span>↓</span>
              </a>
              <?php if (auth_check()): ?>
                <a href="<?= url('requester/new-request.php') ?>" class="btn btn-outline btn-lg">
                  <span><?= e(__('how_cta_btn_request')) ?></span>
                  <span>←</span>
                </a>
              <?php else: ?>
                <a href="<?= url('auth/login.php') ?>" class="btn btn-outline btn-lg">
                  <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="margin-inline-end:4px;"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path><circle cx="12" cy="7" r="4"></circle></svg>
                  <span><?= e(__('how_hero_btn_start')) ?></span>
                </a>
              <?php endif; ?>
            </div>
          </div>

          <!-- Hero Visual Composition (Kaaba & Haram Architectural Visual) -->
          <div class="how-hero-visual">
            <div class="how-hero-frame">
              <img src="<?= asset_url('images/kaaba-mecca.svg') ?>" alt="<?= e(__('nav_how_it_works')) ?>" width="520" height="390" loading="eager">
            </div>
          </div>

        </div>
      </div>
    </section>

    <!-- ======================================================================
         2. FOUR-STEP SUMMARY FLOW (Canonical 4 Steps with Progression Connectors)
         ====================================================================== -->
    <section class="how-summary-section" id="summary-flow">
      <div class="container">
        <div class="section-header">
          <span class="section-tag">✦ <?= e(__('how_summary_tag')) ?></span>
          <h2 class="section-title"><?= e(__('how_summary_title')) ?></h2>
          <p class="section-desc"><?= e(__('how_summary_desc')) ?></p>
        </div>

        <div class="steps-progression-grid">

          <!-- Step 1: Submit Request -->
          <div class="step-card">
            <span class="step-badge-number">1</span>
            <div class="step-icon-wrap" aria-hidden="true">
              <svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
                <polyline points="14 2 14 8 20 8"></polyline>
                <line x1="16" y1="13" x2="8" y2="13"></line>
                <line x1="16" y1="17" x2="8" y2="17"></line>
              </svg>
            </div>
            <h3 class="step-title"><?= e(__('how_flow_step1_title')) ?></h3>
            <p class="step-desc"><?= e(__('how_flow_step1_desc')) ?></p>
          </div>

          <!-- Step 2: Review & Approval -->
          <div class="step-card">
            <span class="step-badge-number">2</span>
            <span class="step-connector-arrow" aria-hidden="true">
              <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="9 18 15 12 9 6"></polyline></svg>
            </span>
            <div class="step-icon-wrap" aria-hidden="true">
              <svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"></path>
                <circle cx="9" cy="7" r="4"></circle>
                <polyline points="16 11 18 13 22 9"></polyline>
              </svg>
            </div>
            <h3 class="step-title"><?= e(__('how_flow_step2_title')) ?></h3>
            <p class="step-desc"><?= e(__('how_flow_step2_desc')) ?></p>
          </div>

          <!-- Step 3: Perform Umrah -->
          <div class="step-card">
            <span class="step-badge-number">3</span>
            <span class="step-connector-arrow" aria-hidden="true">
              <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="9 18 15 12 9 6"></polyline></svg>
            </span>
            <div class="step-icon-wrap" aria-hidden="true">
              <svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"></path>
                <polyline points="3.27 6.96 12 12.01 20.73 6.96"></polyline>
                <line x1="12" y1="22.08" x2="12" y2="12"></line>
              </svg>
            </div>
            <h3 class="step-title"><?= e(__('how_flow_step3_title')) ?></h3>
            <p class="step-desc"><?= e(__('how_flow_step3_desc')) ?></p>
          </div>

          <!-- Step 4: Documentation & Tracking -->
          <div class="step-card">
            <span class="step-badge-number">4</span>
            <span class="step-connector-arrow" aria-hidden="true">
              <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="9 18 15 12 9 6"></polyline></svg>
            </span>
            <div class="step-icon-wrap" aria-hidden="true">
              <svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <rect x="3" y="3" width="18" height="18" rx="2" ry="2"></rect>
                <circle cx="8.5" cy="8.5" r="1.5"></circle>
                <polyline points="21 15 16 10 5 21"></polyline>
              </svg>
            </div>
            <h3 class="step-title"><?= e(__('how_flow_step4_title')) ?></h3>
            <p class="step-desc"><?= e(__('how_flow_step4_desc')) ?></p>
          </div>

        </div>
      </div>
    </section>

    <!-- ======================================================================
         3. DETAILED JOURNEY SECTION (4 Comprehensive Stage Cards)
         ====================================================================== -->
    <section class="journey-section" id="detailed-journey">
      <div class="container">
        <div class="section-header">
          <span class="section-tag">✦ <?= e(__('how_journey_tag')) ?></span>
          <h2 class="section-title"><?= e(__('how_journey_title')) ?></h2>
          <p class="section-desc"><?= e(__('how_journey_desc')) ?></p>
        </div>

        <div class="journey-grid">

          <!-- Detail Card 1: تقديم الطلب -->
          <div class="journey-card">
            <div class="journey-card-top">
              <div class="journey-icon-wrap" aria-hidden="true">
                <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                  <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
                  <polyline points="14 2 14 8 20 8"></polyline>
                  <line x1="16" y1="13" x2="8" y2="13"></line>
                  <line x1="16" y1="17" x2="8" y2="17"></line>
                </svg>
              </div>
              <span class="journey-stage-badge"><?= e(__('how_j1_badge')) ?></span>
            </div>
            <h3 class="journey-card-title"><?= e(__('how_j1_title')) ?></h3>
            <p class="journey-card-lead"><?= e(__('how_j1_lead')) ?></p>
            <ul class="journey-checklist">
              <li class="journey-check-item">
                <svg class="journey-check-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="20 6 9 17 4 12"></polyline></svg>
                <span><?= e(__('how_j1_f1')) ?></span>
              </li>
              <li class="journey-check-item">
                <svg class="journey-check-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="20 6 9 17 4 12"></polyline></svg>
                <span><?= e(__('how_j1_f2')) ?></span>
              </li>
              <li class="journey-check-item">
                <svg class="journey-check-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="20 6 9 17 4 12"></polyline></svg>
                <span><?= e(__('how_j1_f3')) ?></span>
              </li>
              <li class="journey-check-item">
                <svg class="journey-check-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="20 6 9 17 4 12"></polyline></svg>
                <span><?= e(__('how_j1_f4')) ?></span>
              </li>
              <li class="journey-check-item">
                <svg class="journey-check-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="20 6 9 17 4 12"></polyline></svg>
                <span><?= e(__('how_j1_f5')) ?></span>
              </li>
            </ul>
          </div>

          <!-- Detail Card 2: مراجعة واعتماد -->
          <div class="journey-card">
            <div class="journey-card-top">
              <div class="journey-icon-wrap" aria-hidden="true">
                <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                  <path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"></path>
                  <circle cx="9" cy="7" r="4"></circle>
                  <polyline points="16 11 18 13 22 9"></polyline>
                </svg>
              </div>
              <span class="journey-stage-badge"><?= e(__('how_j2_badge')) ?></span>
            </div>
            <h3 class="journey-card-title"><?= e(__('how_j2_title')) ?></h3>
            <p class="journey-card-lead"><?= e(__('how_j2_lead')) ?></p>
            <ul class="journey-checklist">
              <li class="journey-check-item">
                <svg class="journey-check-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="20 6 9 17 4 12"></polyline></svg>
                <span><?= e(__('how_j2_f1')) ?></span>
              </li>
              <li class="journey-check-item">
                <svg class="journey-check-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="20 6 9 17 4 12"></polyline></svg>
                <span><?= e(__('how_j2_f2')) ?></span>
              </li>
              <li class="journey-check-item">
                <svg class="journey-check-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="20 6 9 17 4 12"></polyline></svg>
                <span><?= e(__('how_j2_f3')) ?></span>
              </li>
              <li class="journey-check-item">
                <svg class="journey-check-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="20 6 9 17 4 12"></polyline></svg>
                <span><?= e(__('how_j2_f4')) ?></span>
              </li>
              <li class="journey-check-item">
                <svg class="journey-check-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="20 6 9 17 4 12"></polyline></svg>
                <span><?= e(__('how_j2_f5')) ?></span>
              </li>
            </ul>
          </div>

          <!-- Detail Card 3: تنفيذ العمرة -->
          <div class="journey-card">
            <div class="journey-card-top">
              <div class="journey-icon-wrap" aria-hidden="true">
                <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                  <path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"></path>
                  <polyline points="3.27 6.96 12 12.01 20.73 6.96"></polyline>
                  <line x1="12" y1="22.08" x2="12" y2="12"></line>
                </svg>
              </div>
              <span class="journey-stage-badge"><?= e(__('how_j3_badge')) ?></span>
            </div>
            <h3 class="journey-card-title"><?= e(__('how_j3_title')) ?></h3>
            <p class="journey-card-lead"><?= e(__('how_j3_lead')) ?></p>
            <ul class="journey-checklist">
              <li class="journey-check-item">
                <svg class="journey-check-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="20 6 9 17 4 12"></polyline></svg>
                <span><?= e(__('how_j3_f1')) ?></span>
              </li>
              <li class="journey-check-item">
                <svg class="journey-check-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="20 6 9 17 4 12"></polyline></svg>
                <span><?= e(__('how_j3_f2')) ?></span>
              </li>
              <li class="journey-check-item">
                <svg class="journey-check-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="20 6 9 17 4 12"></polyline></svg>
                <span><?= e(__('how_j3_f3')) ?></span>
              </li>
              <li class="journey-check-item">
                <svg class="journey-check-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="20 6 9 17 4 12"></polyline></svg>
                <span><?= e(__('how_j3_f4')) ?></span>
              </li>
              <li class="journey-check-item">
                <svg class="journey-check-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="20 6 9 17 4 12"></polyline></svg>
                <span><?= e(__('how_j3_f5')) ?></span>
              </li>
            </ul>
          </div>

          <!-- Detail Card 4: التوثيق والمتابعة -->
          <div class="journey-card">
            <div class="journey-card-top">
              <div class="journey-icon-wrap" aria-hidden="true">
                <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                  <rect x="3" y="3" width="18" height="18" rx="2" ry="2"></rect>
                  <circle cx="8.5" cy="8.5" r="1.5"></circle>
                  <polyline points="21 15 16 10 5 21"></polyline>
                </svg>
              </div>
              <span class="journey-stage-badge"><?= e(__('how_j4_badge')) ?></span>
            </div>
            <h3 class="journey-card-title"><?= e(__('how_j4_title')) ?></h3>
            <p class="journey-card-lead"><?= e(__('how_j4_lead')) ?></p>
            <ul class="journey-checklist">
              <li class="journey-check-item">
                <svg class="journey-check-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="20 6 9 17 4 12"></polyline></svg>
                <span><?= e(__('how_j4_f1')) ?></span>
              </li>
              <li class="journey-check-item">
                <svg class="journey-check-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="20 6 9 17 4 12"></polyline></svg>
                <span><?= e(__('how_j4_f2')) ?></span>
              </li>
              <li class="journey-check-item">
                <svg class="journey-check-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="20 6 9 17 4 12"></polyline></svg>
                <span><?= e(__('how_j4_f3')) ?></span>
              </li>
              <li class="journey-check-item">
                <svg class="journey-check-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="20 6 9 17 4 12"></polyline></svg>
                <span><?= e(__('how_j4_f4')) ?></span>
              </li>
              <li class="journey-check-item">
                <svg class="journey-check-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="20 6 9 17 4 12"></polyline></svg>
                <span><?= e(__('how_j4_f5')) ?></span>
              </li>
            </ul>
          </div>

        </div>
      </div>
    </section>

    <!-- ======================================================================
         4. TRUST & TRANSPARENCY SECTION (Governance & Reliability Pillars)
         ====================================================================== -->
    <section class="how-trust-section" id="trust-transparency">
      <div class="container">
        <div class="section-header">
          <span class="section-tag">✦ <?= e(__('how_trust_tag')) ?></span>
          <h2 class="section-title"><?= e(__('how_trust_title')) ?></h2>
          <p class="section-desc"><?= e(__('how_trust_desc')) ?></p>
        </div>

        <div class="how-trust-grid">

          <!-- Pillar 1: Clear States -->
          <div class="how-trust-card">
            <div class="how-trust-icon-box" aria-hidden="true">
              <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <circle cx="12" cy="12" r="10"></circle>
                <polyline points="12 6 12 12 14 14"></polyline>
              </svg>
            </div>
            <h3 class="how-trust-card-title"><?= e(__('how_t1_title')) ?></h3>
            <p class="how-trust-card-desc"><?= e(__('how_t1_desc')) ?></p>
          </div>

          <!-- Pillar 2: Role Governance -->
          <div class="how-trust-card">
            <div class="how-trust-icon-box" aria-hidden="true">
              <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <path d="M16 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path>
                <circle cx="8.5" cy="7" r="4"></circle>
                <polyline points="17 11 19 13 23 9"></polyline>
              </svg>
            </div>
            <h3 class="how-trust-card-title"><?= e(__('how_t2_title')) ?></h3>
            <p class="how-trust-card-desc"><?= e(__('how_t2_desc')) ?></p>
          </div>

          <!-- Pillar 3: Verified Documentation -->
          <div class="how-trust-card">
            <div class="how-trust-icon-box" aria-hidden="true">
              <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
                <polyline points="14 2 14 8 20 8"></polyline>
                <line x1="16" y1="13" x2="8" y2="13"></line>
                <line x1="16" y1="17" x2="8" y2="17"></line>
              </svg>
            </div>
            <h3 class="how-trust-card-title"><?= e(__('how_t3_title')) ?></h3>
            <p class="how-trust-card-desc"><?= e(__('how_t3_desc')) ?></p>
          </div>

          <!-- Pillar 4: Data Privacy & Security -->
          <div class="how-trust-card">
            <div class="how-trust-icon-box" aria-hidden="true">
              <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <rect x="3" y="11" width="18" height="11" rx="2" ry="2"></rect>
                <path d="M7 11V7a5 5 0 0 1 10 0v4"></path>
              </svg>
            </div>
            <h3 class="how-trust-card-title"><?= e(__('how_t4_title')) ?></h3>
            <p class="how-trust-card-desc"><?= e(__('how_t4_desc')) ?></p>
          </div>

        </div>

      </div>
    </section>

    <!-- ======================================================================
         5. FINAL CALL TO ACTION (ابدأ رحلتك الآن)
         ====================================================================== -->
    <section class="final-cta-section" id="final-cta">
      <div class="container">
        <div class="final-cta-card">
          <h2 class="final-cta-title"><?= e(__('how_cta_title')) ?></h2>
          <p class="final-cta-desc"><?= e(__('how_cta_desc')) ?></p>
          <div class="final-cta-actions">
            <?php if (auth_check()): ?>
              <a href="<?= url('requester/new-request.php') ?>" class="btn btn-gold btn-lg">
                <span><?= e(__('how_cta_btn_request')) ?></span>
                <span>←</span>
              </a>
            <?php else: ?>
              <a href="<?= url('auth/login.php') ?>" class="btn btn-gold btn-lg">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="margin-inline-end:4px;"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path><circle cx="12" cy="7" r="4"></circle></svg>
                <span><?= e(__('how_cta_btn_login')) ?></span>
              </a>
            <?php endif; ?>

            <a href="<?= url('about.php') ?>" class="btn btn-outline" style="color:#FFFFFF; border-color:rgba(255,255,255,0.7);">
              <?= e(__('how_cta_btn_about')) ?>
            </a>
          </div>
        </div>
      </div>
    </section>

  </main>

<?php require __DIR__ . '/includes/footer.php'; ?>
