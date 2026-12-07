<?php
/**
 * INABA (إنابة) — Privacy Policy (سياسة الخصوصية وسرية البيانات)
 * Fully localized, dynamic RTL/LTR support, shared header & footer.
 * Redesigned Enterprise Legal UX: Sticky TOC, Refined Section Cards, Modern Typography.
 */

require_once __DIR__ . '/bootstrap.php';

$customTitle = __('privacy_title');
$activeNav   = 'privacy';
require __DIR__ . '/includes/header.php';
?>

  <main id="mainContent" class="doc-page-main">

    <!-- Privacy Policy Hero -->
    <header class="doc-hero">
      <div class="doc-container">
        <div class="doc-hero-content">
          <nav class="doc-breadcrumbs" aria-label="<?= e(__('nav_home')) ?>">
            <a href="<?= url('index.php') ?>"><?= e(__('nav_home')) ?></a>
            <span class="doc-breadcrumbs-sep" aria-hidden="true">/</span>
            <span class="doc-breadcrumbs-current"><?= e(__('privacy_title')) ?></span>
          </nav>

          <div class="doc-hero-badge">
            <svg class="doc-hero-badge-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
              <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/>
            </svg>
            <span><?= e(__('legal_badge', 'الوثائق والسياسات الرسمية')) ?></span>
          </div>

          <h1 class="doc-hero-title"><?= e(__('privacy_hero_title')) ?></h1>
          <p class="doc-hero-subtitle"><?= e(__('privacy_hero_subtitle')) ?></p>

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

    <!-- Legal Document Two-Column Body -->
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
                  <a href="#privacy-s1" class="doc-toc-link">
                    <span class="doc-toc-num">1</span>
                    <span><?= e(__('privacy_s1_title')) ?></span>
                  </a>
                  <a href="#privacy-s2" class="doc-toc-link">
                    <span class="doc-toc-num">2</span>
                    <span><?= e(__('privacy_s2_title')) ?></span>
                  </a>
                  <a href="#privacy-s3" class="doc-toc-link">
                    <span class="doc-toc-num">3</span>
                    <span><?= e(__('privacy_s3_title')) ?></span>
                  </a>
                  <a href="#privacy-s4" class="doc-toc-link">
                    <span class="doc-toc-num">4</span>
                    <span><?= e(__('privacy_s4_title')) ?></span>
                  </a>
                  <a href="#privacy-s5" class="doc-toc-link">
                    <span class="doc-toc-num">5</span>
                    <span><?= e(__('privacy_s5_title')) ?></span>
                  </a>
                  <a href="#privacy-s6" class="doc-toc-link">
                    <span class="doc-toc-num">6</span>
                    <span><?= e(__('privacy_s6_title')) ?></span>
                  </a>
                </nav>
              </details>
            </div>
          </aside>

          <!-- Main Reading Column -->
          <div class="doc-content-area">

            <!-- Section 1 -->
            <article class="doc-section-card" id="privacy-s1">
              <div class="doc-section-header">
                <span class="doc-section-badge">01</span>
                <h2 class="doc-section-title"><?= e(__('privacy_s1_title')) ?></h2>
              </div>
              <p class="doc-section-desc">
                <?= e(__('privacy_s1_desc')) ?>
              </p>
            </article>

            <!-- Section 2 -->
            <article class="doc-section-card" id="privacy-s2">
              <div class="doc-section-header">
                <span class="doc-section-badge">02</span>
                <h2 class="doc-section-title"><?= e(__('privacy_s2_title')) ?></h2>
              </div>
              <p class="doc-section-desc">
                <?= e(__('privacy_s2_desc')) ?>
              </p>
            </article>

            <!-- Section 3 -->
            <article class="doc-section-card" id="privacy-s3">
              <div class="doc-section-header">
                <span class="doc-section-badge">03</span>
                <h2 class="doc-section-title"><?= e(__('privacy_s3_title')) ?></h2>
              </div>
              <p class="doc-section-desc">
                <?= e(__('privacy_s3_desc')) ?>
              </p>
            </article>

            <!-- Section 4 -->
            <article class="doc-section-card" id="privacy-s4">
              <div class="doc-section-header">
                <span class="doc-section-badge">04</span>
                <h2 class="doc-section-title"><?= e(__('privacy_s4_title')) ?></h2>
              </div>
              <p class="doc-section-desc">
                <?= e(__('privacy_s4_desc')) ?>
              </p>
            </article>

            <!-- Section 5 -->
            <article class="doc-section-card" id="privacy-s5">
              <div class="doc-section-header">
                <span class="doc-section-badge">05</span>
                <h2 class="doc-section-title"><?= e(__('privacy_s5_title')) ?></h2>
              </div>
              <p class="doc-section-desc">
                <?= e(__('privacy_s5_desc')) ?>
              </p>
            </article>

            <!-- Section 6 -->
            <article class="doc-section-card" id="privacy-s6">
              <div class="doc-section-header">
                <span class="doc-section-badge">06</span>
                <h2 class="doc-section-title"><?= e(__('privacy_s6_title')) ?></h2>
              </div>
              <p class="doc-section-desc">
                <?= e(__('privacy_s6_desc')) ?>
              </p>
            </article>

          </div>

        </div>
      </div>
    </section>

  </main>

<?php require __DIR__ . '/includes/footer.php'; ?>
