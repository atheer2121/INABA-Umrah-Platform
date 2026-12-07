<?php
/**
 * INABA (إنابة) — Public Certificate Verification (التحقق العام من شهادة الإتمام الإلكترونية)
 * Phase R9 Pre-Acceptance: Strict Secret Token Authentication ONLY.
 * Security Boundary: verification_hash_qr (256-bit unguessable random token).
 * certificate_number is a human-readable display ID, NOT a verification credential.
 * Fully localized, dynamic RTL/LTR support, shared header & footer.
 * Privacy-Safe: Never exposes requester/performer contact info, notes, or payment details.
 * Redesigned Enterprise Verification UX: High-Trust Workspace, Accessible Tokens, Trust Architecture.
 */

require_once __DIR__ . '/bootstrap.php';

$customTitle = __('nav_verify_certificate');
$activeNav   = 'verify-certificate';

$certRepo = new AdminCertificateRepository();

$tokenParam = trim((string)($_GET['token'] ?? $_POST['verification_token'] ?? ''));

$searchAttempted = false;
$verifiedCert = null;

if ($tokenParam !== '') {
    $searchAttempted = true;
    // Canonical genuine token format validation (exactly 64 hexadecimal characters)
    if (preg_match('/^[a-f0-9]{64}$/i', $tokenParam)) {
        $verifiedCert = $certRepo->getCertificateByToken($tokenParam);
    }
}

require __DIR__ . '/includes/header.php';
?>

  <main id="mainContent" class="doc-page-main">

    <!-- Certificate Verification Centered Hero -->
    <header class="doc-hero">
      <div class="doc-container">
        <div class="doc-hero-content is-centered">
          <nav class="doc-breadcrumbs" aria-label="<?= e(__('nav_home')) ?>">
            <a href="<?= url('index.php') ?>"><?= e(__('nav_home')) ?></a>
            <span class="doc-breadcrumbs-sep" aria-hidden="true">/</span>
            <span class="doc-breadcrumbs-current"><?= e(__('nav_verify_certificate')) ?></span>
          </nav>

          <div class="doc-hero-badge">
            <svg class="doc-hero-badge-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
              <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/>
              <polyline points="9 12 11 14 15 10"/>
            </svg>
            <span><?= e(__('verify_badge', 'التحقق برمز الأمان المشفر')) ?></span>
          </div>

          <h1 class="doc-hero-title"><?= e(__('verify_hero_title')) ?></h1>
          <p class="doc-hero-subtitle"><?= e(__('verify_hero_subtitle')) ?></p>
        </div>
      </div>
    </header>

    <!-- Verification Workspace Body -->
    <section class="doc-body-section">
      <div class="doc-container">
        <div class="verify-workspace-wrap">

          <!-- Verification Main Card -->
          <div class="verify-card">

            <div class="verify-card-header">
              <div class="verify-security-badge">
                <svg class="verify-security-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                  <rect x="3" y="11" width="18" height="11" rx="2" ry="2"/>
                  <path d="M7 11V7a5 5 0 0 1 10 0v4"/>
                </svg>
                <span><?= e(__('verify_token_label', 'رمز التحقق الأمني (64 حرفاً)')) ?></span>
              </div>
              <h2 class="verify-card-title"><?= e(__('verify_box_title')) ?></h2>
              <p class="verify-card-desc"><?= e(__('verify_box_desc')) ?></p>
            </div>

            <?php if ($searchAttempted && $verifiedCert): ?>
              <!-- 1. Verified Success Display Panel -->
              <div class="verify-result-success" role="region" aria-label="<?= e(__('verify_valid_title', 'شهادة إتمام معتمدة وموثقة رسمياً')) ?>">
                <div class="verify-success-emblem" aria-hidden="true">
                  <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/>
                    <polyline points="9 12 11 14 15 10"/>
                  </svg>
                </div>
                <h3 class="verify-success-title"><?= e(__('verify_valid_title', 'شهادة إتمام معتمدة وموثقة رسمياً')) ?></h3>
                <p class="verify-success-desc">
                  <?= e(__('verify_valid_desc', 'تم التحقق من السجل الرقمي في منصة إنابة بنجاح، وتأكيد أداء مناسك العمرة واستيفاء كافة الأركان والضوابط الشرعية.')) ?>
                </p>

                <!-- Verified Metadata Card -->
                <div class="verify-meta-card">
                  <dl class="verify-meta-grid">
                    <div class="verify-meta-item">
                      <dt class="verify-meta-label"><?= e(__('verify_lbl_cert_number', 'رقم الشهادة:')) ?></dt>
                      <dd class="verify-meta-value is-mono is-cert-no"><?= e($verifiedCert['certificate_number']) ?></dd>
                    </div>

                    <div class="verify-meta-item">
                      <dt class="verify-meta-label"><?= e(__('request_number', 'رقم طلب الإنابة:')) ?></dt>
                      <dd class="verify-meta-value is-mono"><?= e($verifiedCert['request_number']) ?></dd>
                    </div>

                    <div class="verify-meta-item is-span-2">
                      <dt class="verify-meta-label"><?= e(__('verify_lbl_beneficiary', 'أُديت العمرة عن المستفيد:')) ?></dt>
                      <dd class="verify-meta-value is-beneficiary"><?= e($verifiedCert['beneficiary_name']) ?></dd>
                    </div>

                    <div class="verify-meta-item">
                      <dt class="verify-meta-label"><?= e(__('verify_lbl_completion_date', 'تاريخ إتمام المناسك:')) ?></dt>
                      <dd class="verify-meta-value">
                        <?= e(!empty($verifiedCert['execution_completed_at']) ? format_date($verifiedCert['execution_completed_at'], 'Y/m/d') : format_date($verifiedCert['issued_at'], 'Y/m/d')) ?>
                      </dd>
                    </div>

                    <div class="verify-meta-item">
                      <dt class="verify-meta-label"><?= e(__('verify_lbl_issue_date', 'تاريخ إصدار الشهادة:')) ?></dt>
                      <dd class="verify-meta-value"><?= e(format_datetime($verifiedCert['issued_at'], 'Y/m/d H:i')) ?></dd>
                    </div>
                  </dl>
                </div>

                <div class="verify-result-actions">
                  <a href="<?= url('verify-certificate.php') ?>" class="verify-btn-reset">
                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                      <polyline points="1 4 1 10 7 10"/>
                      <path d="M3.51 15a9 9 0 1 0 2.13-9.36L1 10"/>
                    </svg>
                    <span><?= e(__('verify_check_another', 'التحقق من رمز آخر')) ?></span>
                  </a>
                </div>
              </div>

            <?php elseif ($searchAttempted && !$verifiedCert): ?>
              <!-- 2. Generic Verification Failed Alert -->
              <div class="verify-result-failed" role="alert">
                <svg class="verify-failed-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                  <path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"/>
                  <line x1="12" y1="9" x2="12" y2="13"/>
                  <line x1="12" y1="17" x2="12.01" y2="17"/>
                </svg>
                <div class="verify-failed-content">
                  <h3 class="verify-failed-title"><?= e(__('verify_failed_generic_title', 'تعذر التحقق من الشهادة')) ?></h3>
                  <p class="verify-failed-desc">
                    <?= e(__('verify_failed_generic_desc', 'لم يتم العثور على شهادة تطابق رمز التحقق الإلكتروني المدخل. يرجى التأكد من إدخال الرمز السري المكون من 64 خانة والمحاولة مجدداً.')) ?>
                  </p>
                </div>
              </div>
            <?php endif; ?>

            <!-- Secret Verification Token Search Form (Strictly Token Only) -->
            <form method="POST" action="<?= url('verify-certificate.php') ?>" id="verifyCertificateForm">
              <?= csrf_field() ?>

              <div class="verify-form-group">
                <label for="verification_token" class="verify-form-label">
                  <?= e(__('verify_token_label', 'رمز التحقق الرقمي السري (64 خانة)')) ?>
                  <span class="verify-required-mark" aria-hidden="true">*</span>
                </label>

                <div class="verify-input-wrap">
                  <input
                    type="text"
                    id="verification_token"
                    name="verification_token"
                    class="verify-token-input"
                    placeholder="<?= e(__('verify_token_ph', 'أدخل رمز التحقق الآمن المكون من 64 خانة...')) ?>"
                    dir="ltr"
                    value="<?= e($tokenParam) ?>"
                    required
                    autocomplete="off"
                    spellcheck="false"
                  >
                </div>

                <div class="verify-form-hint">
                  <svg class="verify-hint-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <circle cx="12" cy="12" r="10"/>
                    <line x1="12" y1="16" x2="12" y2="12"/>
                    <line x1="12" y1="8" x2="12.01" y2="8"/>
                  </svg>
                  <span><?= e(__('verify_token_hint', 'يتم التحقق حصرياً عبر الرمز الرقمي السري المشفر لمنع تخمين الشهادات وحماية خصوصية المستفيدين.')) ?></span>
                </div>
              </div>

              <button type="submit" class="verify-btn-cta">
                <svg class="verify-btn-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                  <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/>
                  <polyline points="9 12 11 14 15 10"/>
                </svg>
                <span><?= e(__('verify_btn_submit', 'التحقق من الشهادة')) ?></span>
              </button>
            </form>

          </div>

          <!-- Trust & Security Explanation Architecture Panel -->
          <aside class="verify-trust-panel" aria-label="<?= e(__('verify_trust_section_title', 'معايير الأمان وموثوقية التحقق الرقمي')) ?>">
            <div class="verify-trust-header">
              <svg class="verify-trust-header-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/>
              </svg>
              <h3 class="verify-trust-header-title"><?= e(__('verify_trust_section_title', 'معايير الأمان وموثوقية التحقق الرقمي')) ?></h3>
            </div>

            <div class="verify-trust-grid">
              <div class="verify-trust-item">
                <svg class="verify-trust-item-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                  <ellipse cx="12" cy="5" rx="9" ry="3"/>
                  <path d="M21 12c0 1.66-4 3-9 3s-9-1.34-9-3"/>
                  <path d="M3 5v14c0 1.66 4 3 9 3s9-1.34 9-3V5"/>
                </svg>
                <p class="verify-trust-item-text"><?= e(__('verify_trust_direct_db', 'استعلام فوري ومباشر من قاعدة بيانات المنصة الرسمية')) ?></p>
              </div>

              <div class="verify-trust-item">
                <svg class="verify-trust-item-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                  <rect x="3" y="11" width="18" height="11" rx="2" ry="2"/>
                  <path d="M7 11V7a5 5 0 0 1 10 0v4"/>
                </svg>
                <p class="verify-trust-item-text"><?= e(__('verify_trust_crypt_token', 'رمز سري مشفر عشوائي (256-bit) لمنع التخمين وحماية الخصوصية')) ?></p>
              </div>

              <div class="verify-trust-item">
                <svg class="verify-trust-item-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                  <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/>
                  <polyline points="22 4 12 14.01 9 11.01"/>
                </svg>
                <p class="verify-trust-item-text"><?= e(__('verify_trust_sharia_audit', 'اعتماد شرعي موثق للأركان والمناسك قبل إصدار الشهادة')) ?></p>
              </div>
            </div>

            <div class="verify-disclaimer-box">
              <?= e(__('verify_disclaimer')) ?>
            </div>
          </aside>

        </div>
      </div>
    </section>

  </main>

<?php require __DIR__ . '/includes/footer.php'; ?>
