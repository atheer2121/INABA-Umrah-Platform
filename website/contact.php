<?php
/**
 * INABA (إنابة) — Contact Us (تواصل معنا)
 * Approved UX/UI Implementation: Consistent with Homepage, About, How It Works, and FAQ.
 * Safe Prototype Demo with POST Fallback, RTL/LTR Localization, Dark Mode.
 */

require_once __DIR__ . '/bootstrap.php';

$contactService = new AdminContactMessageService();
$isPostSubmitted = false;
$isPostSuccess   = false;
$postFeedback    = '';
$errors          = [];

$formData = [
    'full_name' => '',
    'email'     => '',
    'subject'   => '',
    'message'   => '',
];

// Pre-fill user details if logged in
if (function_exists('auth_check') && auth_check()) {
    $authUser = auth_user();
    if ($authUser) {
        $formData['full_name'] = $authUser['full_name'] ?? '';
        $formData['email']     = $authUser['email'] ?? '';
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $isPostSubmitted = true;
    
    // CSRF verification
    if (!verify_csrf()) {
        $errors['general'] = __('auth_csrf_failed', 'انتهت صلاحية الجلسة، يرجى تحديث الصفحة والمحاولة مجدداً.');
    } else {
        $formData['full_name'] = trim((string)($_POST['full_name'] ?? ''));
        $formData['email']     = trim((string)($_POST['email'] ?? ''));
        $formData['subject']   = trim((string)($_POST['subject'] ?? ''));
        $formData['message']   = trim((string)($_POST['message'] ?? ''));

        $subResult = $contactService->submitContactForm($formData);

        if ($subResult['success']) {
            $isPostSuccess = true;
            $postFeedback  = $subResult['feedback'];
            // Clear message upon successful persistent write
            $formData['message'] = '';
            $formData['subject'] = '';
        } else {
            $errors = $subResult['errors'];
            $postFeedback = $errors['general'] ?? '';
        }
    }
}

$customTitle = __('nav_contact');
$activeNav   = 'contact';
require __DIR__ . '/includes/header.php';
?>

  <main id="mainContent">

    <!-- ======================================================================
         1. CONTACT HERO (Approved Visual Direction & Architecture Background)
         ====================================================================== -->
    <section class="contact-hero-section" id="contact-hero">
      <div class="container">
        <div class="contact-hero-banner-inner">
          <img src="<?= asset_url('images/kaaba-mecca.svg') ?>" class="contact-hero-visual-bg" alt="<?= e(__('nav_contact')) ?>" loading="eager" width="600" height="400">

          <div class="contact-hero-content">
            <div class="contact-hero-eyebrow">
              <svg class="contact-hero-eyebrow-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"></path>
              </svg>
              <span><?= e(__('contact_hero_badge')) ?></span>
            </div>

            <h1 class="contact-hero-title">
              <?= e(__('contact_hero_title_1')) ?><br>
              <span class="title-accent"><?= e(__('contact_hero_title_2')) ?></span>
            </h1>

            <p class="contact-hero-desc">
              <?= e(__('contact_hero_desc')) ?>
            </p>
          </div>
        </div>
      </div>
    </section>

    <!-- ======================================================================
         2. MAIN CONTACT SECTION (2-Column Desktop, Stacked Mobile)
         ====================================================================== -->
    <section class="contact-section" id="contact-content">
      <div class="container">
        <div class="contact-layout-grid">

          <!-- Left Column: Contact Form Panel -->
          <div class="contact-form-card">
            <div class="contact-form-header">
              <div class="contact-form-title-wrap">
                <svg class="contact-form-header-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                  <rect width="20" height="16" x="2" y="4" rx="2"></rect>
                  <path d="m22 7-8.97 5.7a1.94 1.94 0 0 1-2.06 0L2 7"></path>
                </svg>
                <h2 class="contact-form-title"><?= e(__('contact_form_title')) ?></h2>
              </div>
              <p class="contact-form-subtitle"><?= e(__('contact_form_subtitle')) ?></p>
            </div>

            <!-- Feedback Notice -->
            <?php if ($isPostSubmitted && $isPostSuccess): ?>
              <div id="contactFeedback" class="contact-feedback-notice inaba-alert inaba-alert-success" role="status">
                <strong>✓ <?= e(__('app_name')) ?>:</strong> <?= e($postFeedback) ?>
              </div>
            <?php elseif ($isPostSubmitted && !empty($postFeedback)): ?>
              <div id="contactFeedback" class="contact-feedback-notice inaba-alert inaba-alert-danger" role="status">
                <strong>⚠️ <?= e(__('contact_notice_title', 'تنبيه')) ?>:</strong> <?= e($postFeedback) ?>
              </div>
            <?php else: ?>
              <div id="contactFeedback" class="contact-feedback-notice inaba-alert inaba-alert-info" style="display:none;" role="status"></div>
            <?php endif; ?>

            <form id="contactForm" method="post" action="<?= url('contact.php') ?>" novalidate>
              <?= csrf_field() ?>
              
              <!-- Full Name Field -->
              <div class="contact-field-wrap">
                <label for="full_name" class="sr-only"><?= e(__('contact_field_name')) ?></label>
                <div class="contact-input-box">
                  <input type="text" id="full_name" name="full_name" class="contact-input-control <?= !empty($errors['full_name']) ? 'is-invalid' : '' ?>" placeholder="<?= e(__('contact_field_name')) ?> *" value="<?= e($formData['full_name'] ?? '') ?>" required>
                  <span class="contact-input-icon" aria-hidden="true">
                    <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                      <path d="M19 21v-2a4 4 0 0 0-4-4H9a4 4 0 0 0-4 4v2"></path>
                      <circle cx="12" cy="7" r="4"></circle>
                    </svg>
                  </span>
                </div>
                <span class="form-error-msg"><?= e($errors['full_name'] ?? '') ?></span>
              </div>

              <!-- Email Field -->
              <div class="contact-field-wrap">
                <label for="email" class="sr-only"><?= e(__('contact_field_email')) ?></label>
                <div class="contact-input-box">
                  <input type="email" id="email" name="email" class="contact-input-control <?= !empty($errors['email']) ? 'is-invalid' : '' ?>" placeholder="<?= e(__('contact_field_email')) ?> *" dir="ltr" value="<?= e($formData['email'] ?? '') ?>" required>
                  <span class="contact-input-icon" aria-hidden="true">
                    <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                      <rect width="20" height="16" x="2" y="4" rx="2"></rect>
                      <path d="m22 7-8.97 5.7a1.94 1.94 0 0 1-2.06 0L2 7"></path>
                    </svg>
                  </span>
                </div>
                <span class="form-error-msg"><?= e($errors['email'] ?? '') ?></span>
              </div>

              <!-- Inquiry Subject Field -->
              <div class="contact-field-wrap">
                <label for="subject" class="sr-only"><?= e(__('contact_field_subject')) ?></label>
                <div class="contact-input-box">
                  <span class="contact-select-chevron" aria-hidden="true">
                    <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                      <polyline points="6 9 12 15 18 9"></polyline>
                    </svg>
                  </span>
                  <select id="subject" name="subject" class="contact-input-control contact-select-control <?= !empty($errors['subject']) ? 'is-invalid' : '' ?>" required>
                    <option value="" disabled <?= empty($formData['subject']) ? 'selected' : '' ?>><?= e(__('contact_field_subject')) ?> *</option>
                    <option value="general" <?= ($formData['subject'] ?? '') === 'general' ? 'selected' : '' ?>><?= e(__('contact_subj_general')) ?></option>
                    <option value="how_to_use" <?= ($formData['subject'] ?? '') === 'how_to_use' ? 'selected' : '' ?>><?= e(__('contact_subj_how_to_use')) ?></option>
                    <option value="lifecycle" <?= ($formData['subject'] ?? '') === 'lifecycle' ? 'selected' : '' ?>><?= e(__('contact_subj_lifecycle')) ?></option>
                    <option value="privacy" <?= ($formData['subject'] ?? '') === 'privacy' ? 'selected' : '' ?>><?= e(__('contact_subj_privacy')) ?></option>
                    <option value="support" <?= ($formData['subject'] ?? '') === 'support' ? 'selected' : '' ?>><?= e(__('contact_subj_support')) ?></option>
                  </select>
                  <span class="contact-input-icon" aria-hidden="true">
                    <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                      <line x1="8" y1="6" x2="21" y2="6"></line>
                      <line x1="8" y1="12" x2="21" y2="12"></line>
                      <line x1="8" y1="18" x2="21" y2="18"></line>
                      <line x1="3" y1="6" x2="3.01" y2="6"></line>
                      <line x1="3" y1="12" x2="3.01" y2="12"></line>
                      <line x1="3" y1="18" x2="3.01" y2="18"></line>
                    </svg>
                  </span>
                </div>
                <span class="form-error-msg"><?= e($errors['subject'] ?? '') ?></span>
              </div>

              <!-- Message Field -->
              <div class="contact-field-wrap">
                <label for="message" class="sr-only"><?= e(__('contact_field_message')) ?></label>
                <div class="contact-input-box">
                  <textarea id="message" name="message" class="contact-input-control contact-textarea-control <?= !empty($errors['message']) ? 'is-invalid' : '' ?>" rows="5" placeholder="<?= e(__('contact_field_message')) ?> *" required><?= e($formData['message'] ?? '') ?></textarea>
                  <span class="contact-input-icon contact-input-icon-textarea" aria-hidden="true">
                    <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                      <path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"></path>
                    </svg>
                  </span>
                </div>
                <span class="form-error-msg"><?= e($errors['message'] ?? '') ?></span>
              </div>

              <!-- Submit Button -->
              <button type="submit" class="contact-submit-btn">
                <svg class="contact-submit-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                  <line x1="22" y1="2" x2="11" y2="13"></line>
                  <polygon points="22 2 15 22 11 13 2 9 22 2"></polygon>
                </svg>
                <span><?= e(__('contact_btn_send')) ?></span>
              </button>

            </form>
          </div>

          <!-- Right Column: Common Inquiry Topics & Prototype Notice -->
          <div class="contact-side-column">

            <!-- Topics Header -->
            <div class="contact-topics-header">
              <div class="contact-topics-title-wrap">
                <svg class="contact-topics-header-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                  <path d="M15 14c.2-1 .7-1.7 1.5-2.5 1-1 1.5-2.2 1.5-3.5A6 6 0 0 0 6 8c0 1 .2 2.2 1.5 3.5.7.7 1.3 1.5 1.5 2.5"></path>
                  <path d="M9 18h6"></path>
                  <path d="M10 22h4"></path>
                </svg>
                <h3 class="contact-topics-title"><?= e(__('contact_topics_title')) ?></h3>
              </div>
              <p class="contact-topics-desc"><?= e(__('contact_topics_desc')) ?></p>
            </div>

            <!-- 2x2 Topics Grid -->
            <div class="contact-topics-grid">

              <!-- Topic 1: General Inquiries -->
              <div class="contact-topic-card">
                <div class="contact-topic-icon-wrap" aria-hidden="true">
                  <svg class="contact-topic-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
                    <polyline points="14 2 14 8 20 8"></polyline>
                    <line x1="16" y1="13" x2="8" y2="13"></line>
                    <line x1="16" y1="17" x2="8" y2="17"></line>
                    <polyline points="10 9 9 9 8 9"></polyline>
                  </svg>
                </div>
                <h4 class="contact-topic-title"><?= e(__('contact_topic_general_title')) ?></h4>
                <p class="contact-topic-desc"><?= e(__('contact_topic_general_desc')) ?></p>
              </div>

              <!-- Topic 2: Platform Usage -->
              <div class="contact-topic-card">
                <div class="contact-topic-icon-wrap" aria-hidden="true">
                  <svg class="contact-topic-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M12.22 2h-.44a2 2 0 0 0-2 2v.18a2 2 0 0 1-1 1.73l-.43.25a2 2 0 0 1-2 0l-.15-.08a2 2 0 0 0-2.73.73l-.22.38a2 2 0 0 0 .73 2.73l.15.1a2 2 0 0 1 1 1.72v.51a2 2 0 0 1-1 1.74l-.15.09a2 2 0 0 0-.73 2.73l.22.38a2 2 0 0 0 2.73.73l.15-.08a2 2 0 0 1 2 0l.43.25a2 2 0 0 1 1 1.73V20a2 2 0 0 0 2 2h.44a2 2 0 0 0 2-2v-.18a2 2 0 0 1 1-1.73l.43-.25a2 2 0 0 1 2 0l.15.08a2 2 0 0 0 2.73-.73l.22-.39a2 2 0 0 0-.73-2.73l-.15-.08a2 2 0 0 1-1-1.74v-.5a2 2 0 0 1 1-1.74l.15-.09a2 2 0 0 0 .73-2.73l-.22-.38a2 2 0 0 0-2.73-.73l-.15.08a2 2 0 0 1-2 0l-.43-.25a2 2 0 0 1-1-1.73V4a2 2 0 0 0-2-2z"></path>
                    <circle cx="12" cy="12" r="3"></circle>
                  </svg>
                </div>
                <h4 class="contact-topic-title"><?= e(__('contact_topic_how_to_use_title')) ?></h4>
                <p class="contact-topic-desc"><?= e(__('contact_topic_how_to_use_desc')) ?></p>
              </div>

              <!-- Topic 3: Support & Assistance -->
              <div class="contact-topic-card">
                <div class="contact-topic-icon-wrap" aria-hidden="true">
                  <svg class="contact-topic-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M3 18v-6a9 9 0 0 1 18 0v6"></path>
                    <path d="M21 19a2 2 0 0 1-2 2h-1a2 2 0 0 1-2-2v-3a2 2 0 0 1 2-2h3zM3 19a2 2 0 0 0 2 2h1a2 2 0 0 0 2-2v-3a2 2 0 0 0-2-2H3z"></path>
                  </svg>
                </div>
                <h4 class="contact-topic-title"><?= e(__('contact_topic_support_title')) ?></h4>
                <p class="contact-topic-desc"><?= e(__('contact_topic_support_desc')) ?></p>
              </div>

              <!-- Topic 4: Privacy & Security -->
              <div class="contact-topic-card">
                <div class="contact-topic-icon-wrap" aria-hidden="true">
                  <svg class="contact-topic-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"></path>
                  </svg>
                </div>
                <h4 class="contact-topic-title"><?= e(__('contact_topic_privacy_title')) ?></h4>
                <p class="contact-topic-desc"><?= e(__('contact_topic_privacy_desc')) ?></p>
              </div>

            </div>

            <!-- Optional FAQ Link -->
            <div class="contact-faq-cta">
              <span><?= e(__('contact_faq_hint')) ?></span>
              <a href="<?= url('faq.php') ?>" class="contact-faq-link">
                <span><?= e(__('contact_faq_btn')) ?></span>
                <svg class="contact-faq-arrow" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                  <path d="M5 12h14"></path>
                  <path d="m12 5 7 7-7 7"></path>
                </svg>
              </a>
            </div>

          </div>

        </div>
      </div>
    </section>

  </main>

<?php require __DIR__ . '/includes/footer.php'; ?>
