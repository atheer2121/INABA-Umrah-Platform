<?php
/**
 * INABA (إنابة) — Public Website FAQ (الأسئلة الشائعة)
 * Approved UX/UI: Inheriting the established INABA design system.
 * 14 Canonical Q&As, Category Filters, Topic Highlights, Responsive & Accessible.
 */

require_once __DIR__ . '/bootstrap.php';

$customTitle = __('nav_faq');
$activeNav   = 'faq';
require __DIR__ . '/includes/header.php';

// Prepare canonical FAQ data array mapped to categories
$faqItems = [
    ['id' => 1,  'cat' => 'service',   'cat_label' => __('faq_filter_service')],
    ['id' => 2,  'cat' => 'service',   'cat_label' => __('faq_filter_service')],
    ['id' => 3,  'cat' => 'service',   'cat_label' => __('faq_filter_service')],
    ['id' => 4,  'cat' => 'service',   'cat_label' => __('faq_filter_service')],
    ['id' => 5,  'cat' => 'lifecycle', 'cat_label' => __('faq_filter_lifecycle')],
    ['id' => 6,  'cat' => 'lifecycle', 'cat_label' => __('faq_filter_lifecycle')],
    ['id' => 7,  'cat' => 'lifecycle', 'cat_label' => __('faq_filter_lifecycle')],
    ['id' => 8,  'cat' => 'lifecycle', 'cat_label' => __('faq_filter_lifecycle')],
    ['id' => 9,  'cat' => 'lifecycle', 'cat_label' => __('faq_filter_lifecycle')],
    ['id' => 10, 'cat' => 'lifecycle', 'cat_label' => __('faq_filter_lifecycle')],
    ['id' => 11, 'cat' => 'privacy',   'cat_label' => __('faq_filter_privacy')],
    ['id' => 12, 'cat' => 'lifecycle', 'cat_label' => __('faq_filter_lifecycle')],
    ['id' => 13, 'cat' => 'support',   'cat_label' => __('faq_filter_support')],
    ['id' => 14, 'cat' => 'support',   'cat_label' => __('faq_filter_support')],
];

// Calculate category counts dynamically
$counts = [
    'all'       => count($faqItems),
    'service'   => 0,
    'lifecycle' => 0,
    'privacy'   => 0,
    'support'   => 0,
];
foreach ($faqItems as $item) {
    if (isset($counts[$item['cat']])) {
        $counts[$item['cat']]++;
    }
}
?>

  <main id="mainContent">

    <!-- ======================================================================
         1. FAQ HERO (Desktop & Mobile-Optimized Composition)
         ====================================================================== -->
    <section class="faq-hero-section" id="faq-hero">
      <div class="container">
        <div class="faq-hero-grid">

          <!-- Hero Content (Text & Actions) -->
          <div class="faq-hero-content">
            <div class="hero-eyebrow">
              <svg class="hero-eyebrow-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <circle cx="12" cy="12" r="10"></circle>
                <path d="M9.09 9a3 3 0 0 1 5.83 1c0 2-3 3-3 3"></path>
                <line x1="12" y1="17" x2="12.01" y2="17"></line>
              </svg>
              <span><?= e(__('faq_hero_eyebrow')) ?></span>
            </div>

            <h1 class="hero-title">
              <?= e(__('faq_hero_title_1')) ?><br>
              <span class="title-accent"><?= e(__('faq_hero_title_2')) ?></span>
            </h1>

            <p class="hero-desc">
              <?= e(__('faq_hero_desc')) ?>
            </p>

            <div class="hero-actions">
              <a href="#faq-content" class="btn btn-primary btn-lg">
                <span><?= e(__('faq_topics_title')) ?></span>
                <span>↓</span>
              </a>
              <a href="<?= url('contact.php') ?>" class="btn btn-outline btn-lg">
                <span><?= e(__('faq_cta_btn')) ?></span>
                <span>←</span>
              </a>
            </div>
          </div>

          <!-- Hero Visual Composition (Kaaba & Haram Architectural Visual) -->
          <div class="faq-hero-visual">
            <div class="faq-hero-frame">
              <img src="<?= asset_url('images/kaaba-mecca.svg') ?>" alt="<?= e(__('nav_faq')) ?>" width="520" height="390" loading="eager">
            </div>
          </div>

        </div>
      </div>
    </section>

    <!-- ======================================================================
         2. FAQ TOPIC HIGHLIGHTS (4 Concise Theme Cards)
         ====================================================================== -->
    <section class="faq-topics-section" id="faq-topics">
      <div class="container">
        <div class="section-header">
          <span class="section-tag">✦ <?= e(__('faq_topics_tag')) ?></span>
          <h2 class="section-title"><?= e(__('faq_topics_title')) ?></h2>
        </div>

        <div class="faq-topics-grid">

          <!-- Topic 1: معلومات الخدمة -->
          <div class="faq-topic-card" role="button" tabindex="0" onclick="window.InabaFaq.filter('service')" onkeydown="if(event.key==='Enter'||event.key===' ') window.InabaFaq.filter('service')">
            <div class="faq-topic-icon" aria-hidden="true">
              <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <circle cx="12" cy="12" r="10"></circle>
                <line x1="12" y1="16" x2="12" y2="12"></line>
                <line x1="12" y1="8" x2="12.01" y2="8"></line>
              </svg>
            </div>
            <h3 class="faq-topic-title"><?= e(__('faq_topic1_title')) ?></h3>
            <p class="faq-topic-desc"><?= e(__('faq_topic1_desc')) ?></p>
            <span class="faq-topic-arrow">
              <span><?= e(__('faq_filter_service')) ?> (<?= $counts['service'] ?>)</span>
              <span>←</span>
            </span>
          </div>

          <!-- Topic 2: مسار الطلب -->
          <div class="faq-topic-card" role="button" tabindex="0" onclick="window.InabaFaq.filter('lifecycle')" onkeydown="if(event.key==='Enter'||event.key===' ') window.InabaFaq.filter('lifecycle')">
            <div class="faq-topic-icon" aria-hidden="true">
              <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <polyline points="9 11 12 14 22 4"></polyline>
                <path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"></path>
              </svg>
            </div>
            <h3 class="faq-topic-title"><?= e(__('faq_topic2_title')) ?></h3>
            <p class="faq-topic-desc"><?= e(__('faq_topic2_desc')) ?></p>
            <span class="faq-topic-arrow">
              <span><?= e(__('faq_filter_lifecycle')) ?> (<?= $counts['lifecycle'] ?>)</span>
              <span>←</span>
            </span>
          </div>

          <!-- Topic 3: الأمان والخصوصية -->
          <div class="faq-topic-card" role="button" tabindex="0" onclick="window.InabaFaq.filter('privacy')" onkeydown="if(event.key==='Enter'||event.key===' ') window.InabaFaq.filter('privacy')">
            <div class="faq-topic-icon" aria-hidden="true">
              <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"></path>
              </svg>
            </div>
            <h3 class="faq-topic-title"><?= e(__('faq_topic3_title')) ?></h3>
            <p class="faq-topic-desc"><?= e(__('faq_topic3_desc')) ?></p>
            <span class="faq-topic-arrow">
              <span><?= e(__('faq_filter_privacy')) ?> (<?= $counts['privacy'] ?>)</span>
              <span>←</span>
            </span>
          </div>

          <!-- Topic 4: الدعم والمساعدة -->
          <div class="faq-topic-card" role="button" tabindex="0" onclick="window.InabaFaq.filter('support')" onkeydown="if(event.key==='Enter'||event.key===' ') window.InabaFaq.filter('support')">
            <div class="faq-topic-icon" aria-hidden="true">
              <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"></path>
              </svg>
            </div>
            <h3 class="faq-topic-title"><?= e(__('faq_topic4_title')) ?></h3>
            <p class="faq-topic-desc"><?= e(__('faq_topic4_desc')) ?></p>
            <span class="faq-topic-arrow">
              <span><?= e(__('faq_filter_support')) ?> (<?= $counts['support'] ?>)</span>
              <span>←</span>
            </span>
          </div>

        </div>
      </div>
    </section>

    <!-- ======================================================================
         3. CATEGORY FILTER & MAIN ACCORDION SECTION
         ====================================================================== -->
    <section class="faq-main-section" id="faq-content">
      <div class="container">

        <!-- Category Filter Buttons Row -->
        <div class="faq-filter-wrapper" role="tablist" aria-label="<?= e(__('nav_faq')) ?>">
          <button type="button" class="faq-filter-btn active" role="tab" aria-selected="true" data-filter="all" onclick="window.InabaFaq.filter('all')">
            <span><?= e(__('faq_filter_all')) ?></span>
            <span class="faq-filter-badge"><?= $counts['all'] ?></span>
          </button>

          <button type="button" class="faq-filter-btn" role="tab" aria-selected="false" data-filter="service" onclick="window.InabaFaq.filter('service')">
            <span><?= e(__('faq_filter_service')) ?></span>
            <span class="faq-filter-badge"><?= $counts['service'] ?></span>
          </button>

          <button type="button" class="faq-filter-btn" role="tab" aria-selected="false" data-filter="lifecycle" onclick="window.InabaFaq.filter('lifecycle')">
            <span><?= e(__('faq_filter_lifecycle')) ?></span>
            <span class="faq-filter-badge"><?= $counts['lifecycle'] ?></span>
          </button>

          <button type="button" class="faq-filter-btn" role="tab" aria-selected="false" data-filter="privacy" onclick="window.InabaFaq.filter('privacy')">
            <span><?= e(__('faq_filter_privacy')) ?></span>
            <span class="faq-filter-badge"><?= $counts['privacy'] ?></span>
          </button>

          <button type="button" class="faq-filter-btn" role="tab" aria-selected="false" data-filter="support" onclick="window.InabaFaq.filter('support')">
            <span><?= e(__('faq_filter_support')) ?></span>
            <span class="faq-filter-badge"><?= $counts['support'] ?></span>
          </button>
        </div>

        <!-- Main FAQ Accordion -->
        <div class="faq-accordion-container">
          <div class="accordion" id="faqAccordion">

            <?php foreach ($faqItems as $index => $item): ?>
              <div class="accordion-item faq-accordion-item <?= ($index === 0) ? 'active' : '' ?>" data-category="<?= e($item['cat']) ?>" id="faq-item-<?= $item['id'] ?>">
                <button type="button" class="accordion-button faq-accordion-button" aria-expanded="<?= ($index === 0) ? 'true' : 'false' ?>" aria-controls="faq-ans-<?= $item['id'] ?>" id="faq-btn-<?= $item['id'] ?>">
                  <div class="faq-question-wrap">
                    <span class="faq-question-num" aria-hidden="true"><?= $item['id'] ?></span>
                    <span class="faq-question-text"><?= e(__('faq_q' . $item['id'])) ?></span>
                    <span class="faq-question-category-tag"><?= e($item['cat_label']) ?></span>
                  </div>
                  <svg class="accordion-icon faq-accordion-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                    <polyline points="6 9 12 15 18 9"></polyline>
                  </svg>
                </button>
                <div class="accordion-body faq-accordion-body" id="faq-ans-<?= $item['id'] ?>" role="region" aria-labelledby="faq-btn-<?= $item['id'] ?>">
                  <?= nl2br(e(__('faq_a' . $item['id']))) ?>
                </div>
              </div>
            <?php endforeach; ?>

          </div>

          <!-- Empty Filter State (Fallback) -->
          <div class="faq-empty-state" id="faqEmptyState" role="status">
            <p><?= e(__('not_found')) ?></p>
          </div>
        </div>

      </div>
    </section>

    <!-- ======================================================================
         4. SUPPORT CTA SECTION (لم تجد إجابتك؟)
         ====================================================================== -->
    <section class="faq-support-section" id="faq-support">
      <div class="container">
        <div class="faq-support-card">
          <h2 class="faq-support-title"><?= e(__('faq_cta_title')) ?></h2>
          <p class="faq-support-desc"><?= e(__('faq_cta_desc')) ?></p>
          <div class="faq-support-actions">
            <a href="<?= url('contact.php') ?>" class="btn btn-gold btn-lg">
              <span><?= e(__('faq_cta_btn')) ?></span>
              <span>←</span>
            </a>
          </div>
        </div>
      </div>
    </section>

  </main>

  <!-- Lightweight Inline Accessible Category Filter Script -->
  <script>
    (function () {
      'use strict';
      window.InabaFaq = {
        filter: function (category) {
          // Update active filter button
          var buttons = document.querySelectorAll('.faq-filter-btn');
          buttons.forEach(function (btn) {
            var isCurrent = btn.getAttribute('data-filter') === category;
            if (isCurrent) {
              btn.classList.add('active');
              btn.setAttribute('aria-selected', 'true');
            } else {
              btn.classList.remove('active');
              btn.setAttribute('aria-selected', 'false');
            }
          });

          // Show/hide matching accordion items
          var items = document.querySelectorAll('.faq-accordion-item');
          var visibleCount = 0;
          items.forEach(function (item) {
            var itemCat = item.getAttribute('data-category');
            if (category === 'all' || itemCat === category) {
              item.classList.remove('is-filtered-out');
              visibleCount++;
            } else {
              item.classList.add('is-filtered-out');
            }
          });

          // Empty state handling
          var emptyState = document.getElementById('faqEmptyState');
          if (emptyState) {
            if (visibleCount === 0) {
              emptyState.classList.add('is-visible');
            } else {
              emptyState.classList.remove('is-visible');
            }
          }

          // Smooth scroll to accordion if called from outside filter row
          var contentSec = document.getElementById('faq-content');
          if (contentSec && window.scrollY < contentSec.offsetTop - 150) {
            contentSec.scrollIntoView({ behavior: 'smooth', block: 'start' });
          }
        }
      };
    })();
  </script>

<?php require __DIR__ . '/includes/footer.php'; ?>
