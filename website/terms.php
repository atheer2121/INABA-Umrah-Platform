<?php
/**
 * INABA (إنابة) — Terms & Conditions (الشروط والأحكام وضوابط الاستخدام)
 * Fully localized, dynamic RTL/LTR support, shared header & footer.
 * Redesigned Enterprise Legal UX: Sticky TOC, Refined Section Cards, Restyled Notice Banner.
 */

require_once __DIR__ . '/bootstrap.php';

$customTitle = __('terms_title');
$activeNav   = 'terms';
require __DIR__ . '/includes/header.php';
?>

  <main id="mainContent" class="doc-page-main">

    <!-- Terms & Sharia Controls Hero -->
    <header class="doc-hero">
      <div class="doc-container">
        <div class="doc-hero-content">
          <nav class="doc-breadcrumbs" aria-label="<?= e(__('nav_home')) ?>">
            <a href="<?= url('index.php') ?>"><?= e(__('nav_home')) ?></a>
            <span class="doc-breadcrumbs-sep" aria-hidden="true">/</span>
            <span class="doc-breadcrumbs-current"><?= e(__('terms_title')) ?></span>
          </nav>

          <div class="doc-hero-badge">
            <svg class="doc-hero-badge-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
              <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/>
              <polyline points="14 2 14 8 20 8"/>
              <line x1="16" y1="13" x2="8" y2="13"/>
              <line x1="16" y1="17" x2="8" y2="17"/>
              <polyline points="10 9 9 9 8 9"/>
            </svg>
            <span><?= e(__('legal_badge', 'الوثائق والسياسات الرسمية')) ?></span>
          </div>

          <h1 class="doc-hero-title"><?= e(__('terms_hero_title')) ?></h1>
          <p class="doc-hero-subtitle"><?= e(__('terms_hero_subtitle')) ?></p>

          <div class="doc-hero-meta">
            <span class="doc-hero-meta-item">
              <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <circle cx="12" cy="12" r="10"/>
                <polyline points="12 6 12 12 16 14"/>
              </svg>
              <span><?= e(__('legal_reading_time', 'مدة القراءة التقريبية: 4 دقائق')) ?></span>
            </span>
          </div>
        </div>
      </div>
    </header>

    <!-- Terms Document Two-Column Body -->
    <section class="doc-body-section">
      <div class="doc-container">
        <div class="doc-layout-grid">

          <!-- Sticky Side Navigation (Table of Contents) -->
          <aside class="doc-toc-aside" aria-label="<?= e(__('legal_toc_title', 'فهرس البنود والمحتويات')) ?>">
            <div class="doc-toc-card">
              <details class="doc-toc-accordion" open>
                <summary class="doc-toc-summary">
                  <span style="display:inline-flex; align-items:center; gap:0.5rem;">
                    <svg class="doc-toc-summary-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                      <line x1="8" y1="6" x2="21" y2="6"/>
                      <line x1="8" y1="12" x2="21" y2="12"/>
                      <line x1="8" y1="18" x2="21" y2="18"/>
                      <line x1="3" y1="6" x2="3.01" y2="6"/>
                      <line x1="3" y1="12" x2="3.01" y2="12"/>
                      <line x1="3" y1="18" x2="3.01" y2="18"/>
                    </svg>
                    <span><?= e(__('legal_toc_title', 'فهرس البنود والمحتويات')) ?></span>
                  </span>
                  <svg class="doc-toc-chevron" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <polyline points="6 9 12 15 18 9"/>
                  </svg>
                </summary>

                <nav class="doc-toc-nav">
                  <a href="#terms-s1" class="doc-toc-link">
                    <span class="doc-toc-num">1</span>
                    <span><?= e(__('terms_s1_title')) ?></span>
                  </a>
                  <a href="#terms-s2" class="doc-toc-link">
                    <span class="doc-toc-num">2</span>
                    <span><?= e(__('terms_s2_title')) ?></span>
                  </a>
                  <a href="#terms-s3" class="doc-toc-link">
                    <span class="doc-toc-num">3</span>
                    <span><?= e(__('terms_s3_title')) ?></span>
                  </a>
                  <a href="#terms-s4" class="doc-toc-link">
                    <span class="doc-toc-num">4</span>
                    <span><?= e(__('terms_s4_title')) ?></span>
                  </a>
                  <a href="#terms-s5" class="doc-toc-link">
                    <span class="doc-toc-num">5</span>
                    <span><?= e(__('terms_s5_title')) ?></span>
                  </a>
                  <a href="#terms-s6" class="doc-toc-link">
                    <span class="doc-toc-num">6</span>
                    <span><?= e(__('terms_s6_title')) ?></span>
                  </a>
                  <a href="#terms-s7" class="doc-toc-link">
                    <span class="doc-toc-num">7</span>
                    <span><?= e(__('terms_s7_title')) ?></span>
                  </a>
                </nav>
              </details>
            </div>
          </aside>

          <!-- Main Reading Column -->
          <div class="doc-content-area">

            <!-- Contextual Academic / Governance Notice Banner -->
            <div class="doc-notice-banner" role="note">
              <svg class="doc-notice-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <circle cx="12" cy="12" r="10"/>
                <line x1="12" y1="16" x2="12" y2="12"/>
                <line x1="12" y1="8" x2="12.01" y2="8"/>
              </svg>
              <p class="doc-notice-text">
                <?= e(__('terms_academic_notice')) ?>
              </p>
            </div>

            <!-- Section 1: Scope of Service & Sharia Compliance -->
            <article class="doc-section-card" id="terms-s1">
              <div class="doc-section-header">
                <span class="doc-section-badge">01</span>
                <h2 class="doc-section-title"><?= e(__('terms_s1_title')) ?></h2>
              </div>
              <p class="doc-section-desc">
                <?= e(__('terms_s1_desc')) ?>
              </p>
            </article>

            <!-- Section 2: Requester Obligations & Declarations -->
            <article class="doc-section-card" id="terms-s2">
              <div class="doc-section-header">
                <span class="doc-section-badge">02</span>
                <h2 class="doc-section-title"><?= e(__('terms_s2_title')) ?></h2>
              </div>
              <p class="doc-section-desc">
                <?= e(__('terms_s2_desc')) ?>
              </p>
              <ul class="doc-clause-list">
                <li class="doc-clause-item">
                  <svg class="doc-clause-bullet" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <polyline points="20 6 9 17 4 12"/>
                  </svg>
                  <span><strong><?= e(__('terms_s2_p1')) ?></strong></span>
                </li>
                <li class="doc-clause-item">
                  <svg class="doc-clause-bullet" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <polyline points="20 6 9 17 4 12"/>
                  </svg>
                  <span><strong><?= e(__('terms_s2_p2')) ?></strong></span>
                </li>
                <li class="doc-clause-item">
                  <svg class="doc-clause-bullet" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <polyline points="20 6 9 17 4 12"/>
                  </svg>
                  <span><strong><?= e(__('terms_s2_p3')) ?></strong></span>
                </li>
              </ul>
            </article>

            <!-- Section 3: Performer Qualifications & Religious Trust -->
            <article class="doc-section-card" id="terms-s3">
              <div class="doc-section-header">
                <span class="doc-section-badge">03</span>
                <h2 class="doc-section-title"><?= e(__('terms_s3_title')) ?></h2>
              </div>
              <p class="doc-section-desc">
                <?= e(__('terms_s3_desc')) ?>
              </p>
            </article>

            <!-- Section 4: Live Audiovisual Proofs & Evidence Archiving -->
            <article class="doc-section-card" id="terms-s4">
              <div class="doc-section-header">
                <span class="doc-section-badge">04</span>
                <h2 class="doc-section-title"><?= e(__('terms_s4_title')) ?></h2>
              </div>
              <p class="doc-section-desc">
                <?= e(__('terms_s4_desc')) ?>
              </p>
            </article>

            <!-- Section 5: Secure Financial Escrow & Refund Policy -->
            <article class="doc-section-card" id="terms-s5">
              <div class="doc-section-header">
                <span class="doc-section-badge">05</span>
                <h2 class="doc-section-title"><?= e(__('terms_s5_title')) ?></h2>
              </div>
              <p class="doc-section-desc">
                <?= e(__('terms_s5_desc')) ?>
              </p>
            </article>

            <!-- Section 6: Completion Certificates & Digital Verification -->
            <article class="doc-section-card" id="terms-s6">
              <div class="doc-section-header">
                <span class="doc-section-badge">06</span>
                <h2 class="doc-section-title"><?= e(__('terms_s6_title')) ?></h2>
              </div>
              <p class="doc-section-desc">
                <?= e(__('terms_s6_desc')) ?>
              </p>
            </article>

            <!-- Section 7: Amendments & Policy Updates -->
            <article class="doc-section-card" id="terms-s7">
              <div class="doc-section-header">
                <span class="doc-section-badge">07</span>
                <h2 class="doc-section-title"><?= e(__('terms_s7_title')) ?></h2>
              </div>
              <p class="doc-section-desc">
                <?= e(__('terms_s7_desc')) ?>
              </p>
            </article>

          </div>

        </div>
      </div>
    </section>

  </main>

<?php require __DIR__ . '/includes/footer.php'; ?>
