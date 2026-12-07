<?php
/**
 * INABA (إنابة) — Public Website Homepage
 * Approved UX/UI: Translated from the authoritative Desktop and Mobile design references.
 * Production-quality, fully responsive (360px up to 1920px), dynamic RTL/LTR, dark mode ready.
 */

require_once __DIR__ . '/bootstrap.php';

$activeNav = 'home';
require __DIR__ . '/includes/header.php';
?>

  <main id="mainContent">

    <!-- ======================================================================
         1. HERO SECTION (Desktop & Mobile-Optimized Composition)
         ====================================================================== -->
    <section class="hero-section" id="hero">
      <div class="container">
        <div class="hero-grid">

          <!-- Hero Content (Text & Actions) -->
          <div class="hero-content">
            <div class="hero-eyebrow">
              <svg class="hero-eyebrow-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"></polygon>
              </svg>
              <span><?= e(__('hero_eyebrow')) ?></span>
            </div>

            <h1 class="hero-title">
              <?= e(__('hero_headline_main')) ?><br>
              <span class="title-accent"><?= e(__('hero_headline_sub')) ?></span>
            </h1>

            <p class="hero-desc">
              <?= e(__('hero_desc_approved')) ?>
            </p>

            <div class="hero-actions">
              <?php if (auth_check()): ?>
                <a href="<?= url('requester/new-request.php') ?>" class="btn btn-primary btn-lg">
                  <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
                    <polyline points="14 2 14 8 20 8"></polyline>
                  </svg>
                  <span><?= e(__('hero_btn_request')) ?></span>
                </a>
              <?php else: ?>
                <a href="<?= url('auth/login.php') ?>" class="btn btn-primary btn-lg">
                  <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path>
                    <circle cx="12" cy="7" r="4"></circle>
                  </svg>
                  <span><?= e(__('hero_btn_login')) ?></span>
                </a>
              <?php endif; ?>

              <a href="#how-it-works" class="btn btn-outline btn-lg">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                  <circle cx="12" cy="12" r="10"></circle>
                  <polygon points="10 8 16 12 10 16 10 8"></polygon>
                </svg>
                <span><?= e(__('hero_btn_explore')) ?></span>
              </a>
            </div>
          </div>

          <!-- Hero Visual Composition (Kaaba & Live Status Tracking Card) -->
          <div class="hero-visual">
            <div class="hero-image-wrapper">
              <img src="<?= asset_url('images/kaaba-mecca.svg') ?>" alt="المسجد الحرام والكعبة المشرفة — منصة إنابة" loading="eager" width="800" height="600">
            </div>

            <!-- Floating Umrah Status Tracking Card (Illustrative & Data-Neutral) -->
            <div class="hero-floating-card">
              <div class="floating-card-header">
                <div class="floating-card-title">
                  <span style="color:var(--accent-gold);">✦</span>
                  <span><?= e(__('preview_card_title')) ?></span>
                </div>
                <span class="status-pill"><?= e(__('preview_card_status')) ?></span>
              </div>

              <!-- 4 Stages Progress Micro Stepper -->
              <div class="card-stepper">
                <div class="stepper-step completed" title="<?= e(__('preview_stage1')) ?>">
                  <div class="step-bubble">✓</div>
                </div>
                <div class="stepper-step completed" title="<?= e(__('preview_stage2')) ?>">
                  <div class="step-bubble">✓</div>
                </div>
                <div class="stepper-step active" title="<?= e(__('preview_stage3')) ?>">
                  <div class="step-bubble">3</div>
                </div>
                <div class="stepper-step" title="<?= e(__('preview_stage4')) ?>">
                  <div class="step-bubble">4</div>
                </div>
              </div>

              <!-- Data-Neutral Model Details Box -->
              <div class="card-details-box">
                <div class="details-thumb">
                  <img src="<?= asset_url('images/kaaba-mecca.svg') ?>" alt="معاينة مسار النسك" width="44" height="44">
                </div>
                <div class="details-meta">
                  <div class="details-name"><?= e(__('preview_card_model_title')) ?></div>
                  <div class="details-sub"><?= e(__('preview_card_model_sub')) ?></div>
                  <div class="details-badge-row">
                    <span class="progress-text"><?= e(__('preview_card_progress')) ?></span>
                    <a href="<?= url('how-it-works.php') ?>" style="font-size:0.7rem; color:var(--primary); font-weight:700;">
                      <?= e(__('preview_card_details')) ?> ←
                    </a>
                  </div>
                </div>
              </div>
            </div>

          </div>

        </div>
      </div>
    </section>

    <!-- ======================================================================
         2. TRUST / VALUE HIGHLIGHTS (4 Concise Restrained Cards)
         ====================================================================== -->
    <section class="highlights-section" id="highlights">
      <div class="container">
        <div class="highlights-grid">

          <!-- Pillar 1: Trusted & Verified -->
          <div class="highlight-card">
            <div class="highlight-icon-box">
              <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"></path>
                <path d="m9 12 2 2 4-4"></path>
              </svg>
            </div>
            <h3 class="highlight-title"><?= e(__('highlight_trusted_title')) ?></h3>
            <p class="highlight-desc"><?= e(__('highlight_trusted_desc')) ?></p>
          </div>

          <!-- Pillar 2: Transparent Tracking -->
          <div class="highlight-card">
            <div class="highlight-icon-box">
              <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path>
                <circle cx="9" cy="7" r="4"></circle>
                <path d="M23 21v-2a4 4 0 0 0-3-3.87"></path>
                <path d="M16 3.13a4 4 0 0 1 0 7.75"></path>
              </svg>
            </div>
            <h3 class="highlight-title"><?= e(__('highlight_tracking_title')) ?></h3>
            <p class="highlight-desc"><?= e(__('highlight_tracking_desc')) ?></p>
          </div>

          <!-- Pillar 3: Full Documentation -->
          <div class="highlight-card">
            <div class="highlight-icon-box">
              <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
                <polyline points="14 2 14 8 20 8"></polyline>
                <line x1="16" y1="13" x2="8" y2="13"></line>
                <line x1="16" y1="17" x2="8" y2="17"></line>
                <polyline points="10 9 9 9 8 9"></polyline>
              </svg>
            </div>
            <h3 class="highlight-title"><?= e(__('highlight_docs_title')) ?></h3>
            <p class="highlight-desc"><?= e(__('highlight_docs_desc')) ?></p>
          </div>

          <!-- Pillar 4: For Your Loved Ones -->
          <div class="highlight-card">
            <div class="highlight-icon-box">
              <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"></path>
              </svg>
            </div>
            <h3 class="highlight-title"><?= e(__('highlight_loved_title')) ?></h3>
            <p class="highlight-desc"><?= e(__('highlight_loved_desc')) ?></p>
          </div>

        </div>
      </div>
    </section>

    <!-- ======================================================================
         3. ABOUT INABA (عن إنابة — Mihrab Pointed Arch Visual + Core Values)
         ====================================================================== -->
    <section class="about-section" id="about">
      <div class="container">
        <div class="about-grid">

          <!-- Architectural Mihrab Visual -->
          <div class="about-visual">
            <div class="mihrab-arch-frame">
              <img src="<?= asset_url('images/kaaba-mecca.svg') ?>" alt="عن منصة إنابة" loading="lazy" width="440" height="500">
            </div>
          </div>

          <!-- Description & Mission / Vision / Values -->
          <div class="about-content">
            <span class="section-tag">✦ <?= e(__('about_section_tag')) ?></span>
            <h2 class="section-title"><?= e(__('about_section_subtitle')) ?></h2>
            <p class="section-desc" style="margin-bottom:1.5rem;">
              <?= e(__('about_section_desc')) ?>
            </p>

            <div class="about-pillars-grid">
              <!-- Mission -->
              <div class="about-pillar-item">
                <div class="about-pillar-header">
                  <div class="about-pillar-icon" aria-hidden="true">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                      <circle cx="12" cy="12" r="10"></circle>
                      <polyline points="12 6 12 12 14 14"></polyline>
                    </svg>
                  </div>
                  <h4 class="about-pillar-title"><?= e(__('about_mission_title')) ?></h4>
                </div>
                <div class="about-pillar-body">
                  <p class="about-pillar-desc"><?= e(__('about_mission_desc')) ?></p>
                </div>
              </div>

              <!-- Vision -->
              <div class="about-pillar-item">
                <div class="about-pillar-header">
                  <div class="about-pillar-icon" aria-hidden="true">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                      <path d="M2 12s3-7 10-7 10 7 10 7-3 7-10 7-10-7-10-7Z"></path>
                      <circle cx="12" cy="12" r="3"></circle>
                    </svg>
                  </div>
                  <h4 class="about-pillar-title"><?= e(__('about_vision_title')) ?></h4>
                </div>
                <div class="about-pillar-body">
                  <p class="about-pillar-desc"><?= e(__('about_vision_desc')) ?></p>
                </div>
              </div>

              <!-- Values -->
              <div class="about-pillar-item">
                <div class="about-pillar-header">
                  <div class="about-pillar-icon" aria-hidden="true">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                      <path d="M6 3h12l4 6-10 13L2 9Z"></path>
                      <path d="M11 3 8 9l4 13 4-13-3-6"></path>
                      <path d="M2 9h20"></path>
                    </svg>
                  </div>
                  <h4 class="about-pillar-title"><?= e(__('about_values_title')) ?></h4>
                </div>
                <div class="about-pillar-body">
                  <p class="about-pillar-desc"><?= e(__('about_values_desc')) ?></p>
                </div>
              </div>
            </div>

            <div style="margin-top:2.25rem;">
              <a href="<?= url('about.php') ?>" class="btn btn-outline">
                <span><?= e(__('about_learn_more')) ?></span>
                <span>←</span>
              </a>
            </div>

          </div>

        </div>
      </div>
    </section>

    <!-- ======================================================================
         4. HOW IT WORKS (كيف تعمل — 4 Canonical Stages)
         ====================================================================== -->
    <section class="how-section" id="how-it-works">
      <div class="container">
        <div class="section-header">
          <span class="section-tag">✦ <?= e(__('how_section_tag')) ?></span>
          <h2 class="section-title"><?= e(__('how_section_title')) ?></h2>
          <p class="section-desc"><?= e(__('how_desc')) ?></p>
        </div>

        <div class="steps-progression-grid">

          <!-- Step 1: Submit Request -->
          <div class="step-card">
            <span class="step-badge-number">1</span>
            <div class="step-icon-wrap">
              <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
                <polyline points="14 2 14 8 20 8"></polyline>
                <line x1="16" y1="13" x2="8" y2="13"></line>
                <line x1="16" y1="17" x2="8" y2="17"></line>
              </svg>
            </div>
            <h3 class="step-title"><?= e(__('how_step1_name')) ?></h3>
            <p class="step-desc"><?= e(__('how_step1_detail')) ?></p>
          </div>

          <!-- Step 2: Review & Approval -->
          <div class="step-card">
            <span class="step-badge-number">2</span>
            <span class="step-connector-arrow" aria-hidden="true">
              <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="9 18 15 12 9 6"></polyline></svg>
            </span>
            <div class="step-icon-wrap">
              <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"></path>
                <circle cx="9" cy="7" r="4"></circle>
                <polyline points="16 11 18 13 22 9"></polyline>
              </svg>
            </div>
            <h3 class="step-title"><?= e(__('how_step2_name')) ?></h3>
            <p class="step-desc"><?= e(__('how_step2_detail')) ?></p>
          </div>

          <!-- Step 3: Perform Umrah -->
          <div class="step-card">
            <span class="step-badge-number">3</span>
            <span class="step-connector-arrow" aria-hidden="true">
              <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="9 18 15 12 9 6"></polyline></svg>
            </span>
            <div class="step-icon-wrap">
              <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"></path>
                <polyline points="3.27 6.96 12 12.01 20.73 6.96"></polyline>
                <line x1="12" y1="22.08" x2="12" y2="12"></line>
              </svg>
            </div>
            <h3 class="step-title"><?= e(__('how_step3_name')) ?></h3>
            <p class="step-desc"><?= e(__('how_step3_detail')) ?></p>
          </div>

          <!-- Step 4: Documentation & Tracking -->
          <div class="step-card">
            <span class="step-badge-number">4</span>
            <span class="step-connector-arrow" aria-hidden="true">
              <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="9 18 15 12 9 6"></polyline></svg>
            </span>
            <div class="step-icon-wrap">
              <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <rect x="3" y="3" width="18" height="18" rx="2" ry="2"></rect>
                <circle cx="8.5" cy="8.5" r="1.5"></circle>
                <polyline points="21 15 16 10 5 21"></polyline>
              </svg>
            </div>
            <h3 class="step-title"><?= e(__('how_step4_name')) ?></h3>
            <p class="step-desc"><?= e(__('how_step4_detail')) ?></p>
          </div>

        </div>

        <div style="text-align:center; margin-top:2.5rem;">
          <a href="<?= url('how-it-works.php') ?>" class="btn btn-outline">
            <?= e(__('how_details_link')) ?>
          </a>
        </div>
      </div>
    </section>

    <!-- ======================================================================
         5. WHY INABA & QUALITATIVE TRUST BANNER (No Fake Statistics!)
         ====================================================================== -->
    <section class="why-section" id="why-inaba">
      <div class="container">

        <!-- Qualitative Trust Banner (Replacing Demonstrative Placeholder Figures) -->
        <div class="trust-banner-card">
          <div class="trust-banner-badge">
            <span>✦</span> <?= e(__('why_inaba_tag')) ?>
          </div>
          <h2 class="trust-banner-quote"><?= e(__('trust_banner_quote')) ?></h2>
          <p class="trust-banner-sub"><?= e(__('trust_banner_sub')) ?></p>
        </div>

        <div class="section-header" style="margin-bottom:2.5rem;">
          <h3 class="section-title"><?= e(__('why_inaba_title')) ?></h3>
          <p class="section-desc"><?= e(__('principles_desc')) ?></p>
        </div>

        <!-- 6 Core Differentiation Pillars -->
        <div class="why-grid">
          <div class="why-card">
            <div class="why-icon-box">
              <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"></path></svg>
            </div>
            <h4 class="why-card-title"><?= e(__('why_card1_title')) ?></h4>
            <p class="why-card-desc"><?= e(__('why_card1_desc')) ?></p>
          </div>

          <div class="why-card">
            <div class="why-icon-box">
              <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="18" y1="20" x2="18" y2="10"></line><line x1="12" y1="20" x2="12" y2="4"></line><line x1="6" y1="20" x2="6" y2="14"></line></svg>
            </div>
            <h4 class="why-card-title"><?= e(__('why_card2_title')) ?></h4>
            <p class="why-card-desc"><?= e(__('why_card2_desc')) ?></p>
          </div>

          <div class="why-card">
            <div class="why-icon-box">
              <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="18" height="18" rx="2" ry="2"></rect><circle cx="8.5" cy="8.5" r="1.5"></circle><polyline points="21 15 16 10 5 21"></polyline></svg>
            </div>
            <h4 class="why-card-title"><?= e(__('why_card3_title')) ?></h4>
            <p class="why-card-desc"><?= e(__('why_card3_desc')) ?></p>
          </div>

          <div class="why-card">
            <div class="why-icon-box">
              <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="4" width="18" height="18" rx="2" ry="2"></rect><line x1="16" y1="2" x2="16" y2="6"></line><line x1="8" y1="2" x2="8" y2="6"></line><line x1="3" y1="10" x2="21" y2="10"></line></svg>
            </div>
            <h4 class="why-card-title"><?= e(__('why_card4_title')) ?></h4>
            <p class="why-card-desc"><?= e(__('why_card4_desc')) ?></p>
          </div>

          <div class="why-card">
            <div class="why-icon-box">
              <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="11" width="18" height="11" rx="2" ry="2"></rect><path d="M7 11V7a5 5 0 0 1 10 0v4"></path></svg>
            </div>
            <h4 class="why-card-title"><?= e(__('why_card5_title')) ?></h4>
            <p class="why-card-desc"><?= e(__('why_card5_desc')) ?></p>
          </div>

          <div class="why-card">
            <div class="why-icon-box">
              <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"></circle><line x1="2" y1="12" x2="22" y2="12"></line><path d="M12 2a15.3 15.3 0 0 1 4 10 15.3 15.3 0 0 1-4 10 15.3 15.3 0 0 1-4-10 15.3 15.3 0 0 1 4-10z"></path></svg>
            </div>
            <h4 class="why-card-title"><?= e(__('why_card6_title')) ?></h4>
            <p class="why-card-desc"><?= e(__('why_card6_desc')) ?></p>
          </div>
        </div>

      </div>
    </section>

    <!-- ======================================================================
         6. FAQ SECTION (الأسئلة الشائعة — Clean Accordion)
         ====================================================================== -->
    <section class="faq-section" id="faq">
      <div class="container">
        <div class="section-header">
          <span class="section-tag">✦ <?= e(__('nav_faq')) ?></span>
          <h2 class="section-title"><?= e(__('faq_section_title')) ?></h2>
          <p class="section-desc"><?= e(__('faq_section_desc')) ?></p>
        </div>

        <div class="faq-container">
          <div class="accordion" id="faqAccordion">

            <!-- Question 1 -->
            <div class="accordion-item active">
              <button type="button" class="accordion-button" aria-expanded="true">
                <span><?= e(__('faq_q1')) ?></span>
                <svg class="accordion-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                  <polyline points="6 9 12 15 18 9"></polyline>
                </svg>
              </button>
              <div class="accordion-body">
                <?= nl2br(e(__('faq_a1'))) ?>
              </div>
            </div>

            <!-- Question 4: Beneficiaries -->
            <div class="accordion-item">
              <button type="button" class="accordion-button" aria-expanded="false">
                <span><?= e(__('faq_q4')) ?></span>
                <svg class="accordion-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                  <polyline points="6 9 12 15 18 9"></polyline>
                </svg>
              </button>
              <div class="accordion-body">
                <?= nl2br(e(__('faq_a4'))) ?>
              </div>
            </div>

            <!-- Question 8: Status tracking -->
            <div class="accordion-item">
              <button type="button" class="accordion-button" aria-expanded="false">
                <span><?= e(__('faq_q8')) ?></span>
                <svg class="accordion-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                  <polyline points="6 9 12 15 18 9"></polyline>
                </svg>
              </button>
              <div class="accordion-body">
                <?= nl2br(e(__('faq_a8'))) ?>
              </div>
            </div>

            <!-- Question 10: Documentation of stages -->
            <div class="accordion-item">
              <button type="button" class="accordion-button" aria-expanded="false">
                <span><?= e(__('faq_q10')) ?></span>
                <svg class="accordion-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                  <polyline points="6 9 12 15 18 9"></polyline>
                </svg>
              </button>
              <div class="accordion-body">
                <?= nl2br(e(__('faq_a10'))) ?>
              </div>
            </div>

            <!-- Question 12: Certificate -->
            <div class="accordion-item">
              <button type="button" class="accordion-button" aria-expanded="false">
                <span><?= e(__('faq_q12')) ?></span>
                <svg class="accordion-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                  <polyline points="6 9 12 15 18 9"></polyline>
                </svg>
              </button>
              <div class="accordion-body">
                <?= nl2br(e(__('faq_a12'))) ?>
              </div>
            </div>

          </div>

          <div style="text-align:center; margin-top:2.25rem;">
            <a href="<?= url('faq.php') ?>" class="btn btn-outline">
              <?= e(__('nav_faq')) ?> (12) ←
            </a>
          </div>

        </div>
      </div>
    </section>

  </main>

<?php
require __DIR__ . '/includes/footer.php';
?>
