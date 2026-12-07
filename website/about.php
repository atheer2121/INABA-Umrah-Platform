<?php
/**
 * INABA (إنابة) — About Platform Page
 * Approved UX/UI: Translated from the authoritative About INABA visual reference and design system.
 * Production-quality, fully responsive (360px up to 1920px), dynamic RTL/LTR, dark mode ready.
 */

require_once __DIR__ . '/bootstrap.php';

$customTitle = __('about_title');
$activeNav   = 'about';
require __DIR__ . '/includes/header.php';
?>

  <main id="mainContent">

    <!-- ======================================================================
         1. ABOUT HERO (Desktop & Mobile-Optimized Composition)
         ====================================================================== -->
    <section class="about-hero-section" id="about-hero">
      <div class="container">
        <div class="about-hero-grid">

          <!-- Hero Content (Text & Actions) -->
          <div class="about-hero-content">
            <div class="hero-eyebrow">
              <svg class="hero-eyebrow-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"></polygon>
              </svg>
              <span><?= e(__('about_hero_eyebrow')) ?></span>
            </div>

            <h1 class="hero-title">
              <?= e(__('about_hero_headline_1')) ?><br>
              <span class="title-accent"><?= e(__('about_hero_headline_2')) ?></span>
            </h1>

            <p class="hero-desc">
              <?= e(__('about_hero_desc')) ?>
            </p>

            <div class="hero-actions">
              <a href="<?= url('how-it-works.php') ?>" class="btn btn-primary btn-lg">
                <span><?= e(__('about_hero_btn_how')) ?></span>
                <span>←</span>
              </a>
              <a href="#about-detail" class="btn btn-outline btn-lg">
                <span><?= e(__('about_detail_tag')) ?></span>
                <span>↓</span>
              </a>
            </div>
          </div>

          <!-- Hero Visual Composition (Kaaba & Haram Architectural Visual) -->
          <div class="about-hero-visual">
            <div class="about-hero-frame">
              <img src="<?= asset_url('images/kaaba-mecca.svg') ?>" alt="<?= e(__('about_title')) ?>" width="520" height="390" loading="eager">
            </div>
          </div>

        </div>
      </div>
    </section>

    <!-- ======================================================================
         2. MISSION / VISION / VALUES (3 Structured Cards)
         ====================================================================== -->
    <section class="mvv-section" id="mission-vision-values">
      <div class="container">
        <div class="section-header">
          <span class="section-tag">✦ <?= e(__('about_mvv_tag')) ?></span>
          <h2 class="section-title"><?= e(__('about_mvv_title')) ?></h2>
          <p class="section-desc"><?= e(__('about_mvv_desc')) ?></p>
        </div>

        <div class="mvv-grid">

          <!-- Card 1: Mission (مهمتنا) -->
          <div class="mvv-card">
            <div class="mvv-card-header">
              <div class="mvv-icon-box" aria-hidden="true">
                <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                  <circle cx="12" cy="12" r="10"></circle>
                  <polygon points="12 8 8 12 12 16 16 12 12 8"></polygon>
                </svg>
              </div>
              <h3 class="mvv-card-title"><?= e(__('about_mission_title')) ?></h3>
            </div>
            <div class="mvv-card-body">
              <p class="mvv-card-desc"><?= e(__('about_mission_card_desc')) ?></p>
            </div>
          </div>

          <!-- Card 2: Vision (رؤيتنا) -->
          <div class="mvv-card">
            <div class="mvv-card-header">
              <div class="mvv-icon-box" aria-hidden="true">
                <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                  <path d="M2 12s3-7 10-7 10 7 10 7-3 7-10 7-10-7-10-7Z"></path>
                  <circle cx="12" cy="12" r="3"></circle>
                </svg>
              </div>
              <h3 class="mvv-card-title"><?= e(__('about_vision_title')) ?></h3>
            </div>
            <div class="mvv-card-body">
              <p class="mvv-card-desc"><?= e(__('about_vision_card_desc')) ?></p>
            </div>
          </div>

          <!-- Card 3: Values (قيمنا) -->
          <div class="mvv-card">
            <div class="mvv-card-header">
              <div class="mvv-icon-box" aria-hidden="true">
                <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                  <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"></path>
                </svg>
              </div>
              <h3 class="mvv-card-title"><?= e(__('about_values_title')) ?></h3>
            </div>
            <div class="mvv-card-body">
              <p class="mvv-card-desc"><?= e(__('about_values_card_desc')) ?></p>
              <div class="mvv-pills-wrap">
                <span class="mvv-pill"><?= e(__('about_val_integrity')) ?></span>
                <span class="mvv-pill"><?= e(__('about_val_credibility')) ?></span>
                <span class="mvv-pill"><?= e(__('about_val_respect')) ?></span>
                <span class="mvv-pill"><?= e(__('about_val_transparency')) ?></span>
                <span class="mvv-pill"><?= e(__('about_val_beneficiary')) ?></span>
                <span class="mvv-pill"><?= e(__('about_val_privacy')) ?></span>
                <span class="mvv-pill"><?= e(__('about_val_commitment')) ?></span>
              </div>
            </div>
          </div>

        </div>
      </div>
    </section>

    <!-- ======================================================================
         3. ABOUT INABA DETAIL (نبذة عن إنابة — Mihrab Arch + Purpose Copy)
         ====================================================================== -->
    <section class="about-detail-section" id="about-detail">
      <div class="container">
        <div class="about-detail-grid">

          <!-- Architectural Mihrab Visual -->
          <div class="about-detail-visual">
            <div class="mihrab-arch-frame">
              <img src="<?= asset_url('images/kaaba-mecca.svg') ?>" alt="عن منصة إنابة" loading="lazy" width="440" height="500">
            </div>
          </div>

          <!-- Purpose Copy & Structured Features -->
          <div class="about-detail-content">
            <span class="section-tag">✦ <?= e(__('about_detail_tag')) ?></span>
            <h2 class="section-title"><?= e(__('about_detail_title')) ?></h2>
            <p class="section-desc" style="margin-bottom:1.25rem;">
              <?= e(__('about_detail_p1')) ?>
            </p>
            <p class="section-desc" style="margin-bottom:1.5rem;">
              <?= e(__('about_detail_p2')) ?>
            </p>

            <div class="about-detail-highlights">
              <!-- Feature 1: Structured Workflow -->
              <div class="about-detail-highlight-item">
                <div class="about-detail-highlight-icon" aria-hidden="true">
                  <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <polyline points="9 11 12 14 22 4"></polyline>
                    <path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"></path>
                  </svg>
                </div>
                <h4 class="about-detail-highlight-title"><?= e(__('about_feat_workflow_title')) ?></h4>
                <p class="about-detail-highlight-desc"><?= e(__('about_feat_workflow_desc')) ?></p>
              </div>

              <!-- Feature 2: Tracking & Documentation -->
              <div class="about-detail-highlight-item">
                <div class="about-detail-highlight-icon" aria-hidden="true">
                  <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
                    <polyline points="14 2 14 8 20 8"></polyline>
                    <line x1="16" y1="13" x2="8" y2="13"></line>
                    <line x1="16" y1="17" x2="8" y2="17"></line>
                  </svg>
                </div>
                <h4 class="about-detail-highlight-title"><?= e(__('about_feat_tracking_title')) ?></h4>
                <p class="about-detail-highlight-desc"><?= e(__('about_feat_tracking_desc')) ?></p>
              </div>

              <!-- Feature 3: Role Governance -->
              <div class="about-detail-highlight-item">
                <div class="about-detail-highlight-icon" aria-hidden="true">
                  <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M16 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path>
                    <circle cx="8.5" cy="7" r="4"></circle>
                    <polyline points="17 11 19 13 23 9"></polyline>
                  </svg>
                </div>
                <h4 class="about-detail-highlight-title"><?= e(__('about_feat_governance_title')) ?></h4>
                <p class="about-detail-highlight-desc"><?= e(__('about_feat_governance_desc')) ?></p>
              </div>

              <!-- Feature 4: Privacy & Bilingual Experience -->
              <div class="about-detail-highlight-item">
                <div class="about-detail-highlight-icon" aria-hidden="true">
                  <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <circle cx="12" cy="12" r="10"></circle>
                    <line x1="2" y1="12" x2="22" y2="12"></line>
                    <path d="M12 2a15.3 15.3 0 0 1 4 10 15.3 15.3 0 0 1-4 10 15.3 15.3 0 0 1-4-10 15.3 15.3 0 0 1 4-10z"></path>
                  </svg>
                </div>
                <h4 class="about-detail-highlight-title"><?= e(__('about_feat_privacy_title')) ?></h4>
                <p class="about-detail-highlight-desc"><?= e(__('about_feat_privacy_desc')) ?></p>
              </div>
            </div>

          </div>

        </div>
      </div>
    </section>

    <!-- ======================================================================
         4. CORE OPERATING PRINCIPLES (3 Trust / Operational Pillars)
         ====================================================================== -->
    <section class="principles-section" id="principles">
      <div class="container">
        <div class="section-header">
          <span class="section-tag">✦ <?= e(__('about_principles_tag')) ?></span>
          <h2 class="section-title"><?= e(__('about_principles_title')) ?></h2>
          <p class="section-desc"><?= e(__('about_principles_desc')) ?></p>
        </div>

        <div class="principles-grid">

          <!-- Principle 1: Qualified Team -->
          <div class="principle-card">
            <div class="principle-icon-box" aria-hidden="true">
              <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path>
                <circle cx="9" cy="7" r="4"></circle>
                <path d="M23 21v-2a4 4 0 0 0-3-3.87"></path>
                <path d="M16 3.13a4 4 0 0 1 0 7.75"></path>
              </svg>
            </div>
            <h3 class="principle-title"><?= e(__('about_p1_title')) ?></h3>
            <p class="principle-desc"><?= e(__('about_p1_desc')) ?></p>
          </div>

          <!-- Principle 2: Clear Procedures -->
          <div class="principle-card">
            <div class="principle-icon-box" aria-hidden="true">
              <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <path d="M9 11l3 3L22 4"></path>
                <path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"></path>
              </svg>
            </div>
            <h3 class="principle-title"><?= e(__('about_p2_title')) ?></h3>
            <p class="principle-desc"><?= e(__('about_p2_desc')) ?></p>
          </div>

          <!-- Principle 3: Attentive Care -->
          <div class="principle-card">
            <div class="principle-icon-box" aria-hidden="true">
              <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"></path>
              </svg>
            </div>
            <h3 class="principle-title"><?= e(__('about_p3_title')) ?></h3>
            <p class="principle-desc"><?= e(__('about_p3_desc')) ?></p>
          </div>

        </div>

      </div>
    </section>

    <!-- ======================================================================
         5. FINAL CALL TO ACTION (ابدأ رحلتك في إخراج أمانتهم)
         ====================================================================== -->
    <section class="final-cta-section" id="final-cta">
      <div class="container">
        <div class="final-cta-card">
          <h2 class="final-cta-title"><?= e(__('cta_final_title')) ?></h2>
          <p class="final-cta-desc"><?= e(__('cta_final_desc')) ?></p>
          <div class="final-cta-actions">
            <?php if (auth_check()): ?>
              <a href="<?= url('requester/new-request.php') ?>" class="btn btn-gold btn-lg">
                <span><?= e(__('cta_btn_request')) ?></span>
                <span>←</span>
              </a>
            <?php else: ?>
              <a href="<?= url('auth/login.php') ?>" class="btn btn-gold btn-lg">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="margin-inline-end:4px;"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path><circle cx="12" cy="7" r="4"></circle></svg>
                <span><?= e(__('cta_final_btn_login')) ?></span>
              </a>
            <?php endif; ?>

            <a href="<?= url('how-it-works.php') ?>" class="btn btn-outline" style="color:#FFFFFF; border-color:rgba(255,255,255,0.7);">
              <?= e(__('cta_final_btn_how')) ?>
            </a>
          </div>
        </div>
      </div>
    </section>

  </main>

<?php require __DIR__ . '/includes/footer.php'; ?>
