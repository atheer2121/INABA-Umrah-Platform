<?php
/**
 * INABA (إنابة) — Official Android Application Download Page
 * Responsive, bilingual (RTL/LTR), accessible, and fully aligned with the INABA Design System.
 */
declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

$customTitle = __('app_download_title');
$activeNav = 'download';

// APK Distribution Metadata
$apkFileName = 'inaba-android.apk';
$apkFilePath = __DIR__ . '/download/' . $apkFileName;
$apkFileAvailable = file_exists($apkFilePath) && filesize($apkFilePath) > 0;
$apkDownloadUrl = url('download/' . $apkFileName);
$apkVersion = '1.0.0';
$apkBuild = '1';
$apkSizeFormatted = '63.66 MB';
$apkSizeBytes = '66753647';
$apkSha256 = '5e6d713f656d21832176c7b6172a712ab42d69015cce9db0e6825d85fc49e162';
$apkPackageId = 'com.inaba.inaba_mobile';
$apkMinOs = 'Android 5.0+ (API 21)';
$apkTargetOs = 'Android 14+ (API 34/35)';
$apkCertType = 'RSA 3072-bit (APK Signature Scheme v2)';
$apkCertIssuer = 'CN=INABA Development Team, O=INABA, C=SA';

require __DIR__ . '/includes/header.php';
?>

<main id="mainContent" class="page-download-app">
  <!-- Hero Section -->
  <section class="download-hero-section">
    <div class="container">
      <div class="download-hero-card">
        <div class="hero-content-col">
          <div class="badge-official">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
              <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"></path>
              <polyline points="9 12 11 14 15 10"></polyline>
            </svg>
            <span><?= e(__('app_download_badge')) ?></span>
          </div>

          <h1 class="hero-title"><?= e(__('app_download_title')) ?></h1>
          <p class="hero-subtitle"><?= e(__('app_download_tagline')) ?></p>

          <div class="download-action-group">
            <?php if ($apkFileAvailable): ?>
              <a href="<?= e($apkDownloadUrl) ?>" class="btn btn-gold btn-download-primary" download="<?= e($apkFileName) ?>" id="mainApkDownloadBtn">
                <span class="btn-icon">
                  <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path>
                    <polyline points="7 10 12 15 17 10"></polyline>
                    <line x1="12" y1="15" x2="12" y2="3"></line>
                  </svg>
                </span>
                <span class="btn-text-wrap">
                  <strong class="btn-title"><?= e(__('app_download_direct_btn')) ?></strong>
                  <small class="btn-meta"><?= e(__('app_download_ver_label')) ?> <?= e($apkVersion) ?> (Build <?= e($apkBuild) ?>) • <?= e($apkSizeFormatted) ?></small>
                </span>
              </a>
            <?php else: ?>
              <button type="button" class="btn btn-secondary btn-download-primary" disabled style="opacity: 0.65; cursor: not-allowed;" id="mainApkDownloadBtn" title="<?= e(__('app_download_pending_notice') ?? 'الحزمة قيد التجهيز على الخادم') ?>">
                <span class="btn-icon">
                  <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <circle cx="12" cy="12" r="10"></circle>
                    <line x1="12" y1="8" x2="12" y2="12"></line>
                    <line x1="12" y1="16" x2="12.01" y2="16"></line>
                  </svg>
                </span>
                <span class="btn-text-wrap">
                  <strong class="btn-title"><?= e(__('app_download_direct_btn')) ?></strong>
                  <small class="btn-meta"><?= e(__('app_download_pending_notice') ?? 'الحزمة قيد التجهيز على الخادم') ?> • <?= e($apkSizeFormatted) ?></small>
                </span>
              </button>
            <?php endif; ?>
          </div>

          <!-- Quick Metadata Chips -->
          <div class="quick-meta-chips">
            <div class="meta-chip">
              <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                <rect x="5" y="2" width="14" height="20" rx="2" ry="2"></rect>
                <line x1="12" y1="18" x2="12.01" y2="18"></line>
              </svg>
              <span><strong><?= e(__('app_download_req_label')) ?></strong> <?= e(__('app_download_req_val')) ?></span>
            </div>
            <div class="meta-chip">
              <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                <circle cx="12" cy="12" r="10"></circle>
                <path d="M9.09 9a3 3 0 0 1 5.83 1c0 2-3 3-3 3"></path>
                <line x1="12" y1="17" x2="12.01" y2="17"></line>
              </svg>
              <span><strong><?= e(__('app_download_size_label')) ?></strong> <?= e($apkSizeFormatted) ?></span>
            </div>
            <div class="meta-chip">
              <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"></path>
              </svg>
              <span><?= e(__('app_download_release_type_val')) ?></span>
            </div>
          </div>
        </div>

        <!-- Hero App Visual Presentation -->
        <div class="hero-visual-col">
          <div class="app-showcase-frame">
            <div class="app-icon-halo"></div>
            <div class="app-icon-card">
              <img src="<?= asset_url('images/inaba_app_icon.png') ?>" alt="INABA Mobile App Icon" class="showcase-icon-img" width="160" height="160" loading="eager">
              <div class="app-icon-badge">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                  <!-- Android Robot Icon -->
                  <path d="M17.523 15.3414c-.5511 0-.9993-.4486-.9993-.9997s.4482-.9993.9993-.9993c.5511 0 .9993.4482.9993.9993.0001.5511-.4482.9997-.9993.9997m-11.046 0c-.5511 0-.9993-.4486-.9993-.9997s.4482-.9993.9993-.9993c.5511 0 .9993.4482.9993.9993 0 .5511-.4482.9997-.9993.9997m11.4045-6.02l1.9973-3.4592a.416.416 0 0 0-.1521-.5676.416.416 0 0 0-.5676.1521l-2.0223 3.503C15.5902 8.4126 13.8533 8.125 12 8.125c-1.8533 0-3.5902.2876-5.1368.8247L4.8409 5.4467a.4161.4161 0 0 0-.5677-.1521.4157.4157 0 0 0-.1521.5676l1.9973 3.4592C2.6889 11.1867.3432 14.6589 0 18.761h24c-.3432-4.1021-2.6889-7.5743-6.1185-9.4396"></path>
                </svg>
                <span>Android</span>
              </div>
            </div>
            <div class="app-showcase-caption">
              <span class="app-display-name"><?= e(__('brand_name', __('app_name'))) ?></span>
              <span class="app-display-sub"><?= e($apkPackageId) ?></span>
            </div>
          </div>
        </div>
      </div>

      <!-- Cryptographic Hash Verification Box -->
      <div class="checksum-card">
        <div class="checksum-header">
          <div class="checksum-title-wrap">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" style="color:var(--accent-gold);">
              <rect x="3" y="11" width="18" height="11" rx="2" ry="2"></rect>
              <path d="M7 11V7a5 5 0 0 1 10 0v4"></path>
            </svg>
            <h3 class="checksum-title"><?= e(__('app_download_sha256_title')) ?></h3>
          </div>
          <button type="button" class="btn btn-outline btn-sm btn-copy-hash" id="btnCopyHash" aria-label="<?= e(__('app_download_btn_copy')) ?>" data-hash="<?= e($apkSha256) ?>">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
              <rect x="9" y="9" width="13" height="13" rx="2" ry="2"></rect>
              <path d="M5 15H4a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h9a2 2 0 0 1 2 2v1"></path>
            </svg>
            <span id="copyHashText"><?= e(__('app_download_btn_copy')) ?></span>
          </button>
        </div>
        <p class="checksum-desc"><?= e(__('app_download_sha256_desc')) ?></p>
        <div class="hash-code-display" id="hashCodeDisplay" tabindex="0" role="region" aria-label="SHA-256 Hash">
          <code><?= e($apkSha256) ?></code>
        </div>
      </div>

      <!-- Official Direct Distribution Informational Notice -->
      <div class="info-notice-card">
        <div class="notice-icon">
          <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <circle cx="12" cy="12" r="10"></circle>
            <line x1="12" y1="8" x2="12" y2="12"></line>
            <line x1="12" y1="16" x2="12.01" y2="16"></line>
          </svg>
        </div>
        <div class="notice-body">
          <h4 class="notice-heading"><?= e(__('app_download_distribution_notice_title')) ?></h4>
          <p class="notice-text"><?= e(__('app_download_distribution_notice_desc')) ?></p>
        </div>
      </div>
    </div>
  </section>

  <!-- Key Features Section -->
  <section class="features-section section-padded">
    <div class="container">
      <div class="section-header text-center">
        <h2 class="section-title"><?= e(__('app_download_features_title')) ?></h2>
        <p class="section-subtitle"><?= e(__('app_download_features_subtitle')) ?></p>
      </div>

      <div class="features-grid">
        <!-- Feature 1 -->
        <div class="feature-card">
          <div class="feature-icon-bubble">
            <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
              <polyline points="22 12 18 12 15 21 9 3 6 12 2 12"></polyline>
            </svg>
          </div>
          <h3 class="feature-title"><?= e(__('app_download_feat1_title')) ?></h3>
          <p class="feature-desc"><?= e(__('app_download_feat1_desc')) ?></p>
        </div>

        <!-- Feature 2 -->
        <div class="feature-card">
          <div class="feature-icon-bubble">
            <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
              <polygon points="23 7 16 12 23 17 23 7"></polygon>
              <rect x="1" y="5" width="15" height="14" rx="2" ry="2"></rect>
            </svg>
          </div>
          <h3 class="feature-title"><?= e(__('app_download_feat2_title')) ?></h3>
          <p class="feature-desc"><?= e(__('app_download_feat2_desc')) ?></p>
        </div>

        <!-- Feature 3 -->
        <div class="feature-card">
          <div class="feature-icon-bubble">
            <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
              <path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"></path>
              <path d="M13.73 21a2 2 0 0 1-3.46 0"></path>
            </svg>
          </div>
          <h3 class="feature-title"><?= e(__('app_download_feat3_title')) ?></h3>
          <p class="feature-desc"><?= e(__('app_download_feat3_desc')) ?></p>
        </div>

        <!-- Feature 4 -->
        <div class="feature-card">
          <div class="feature-icon-bubble">
            <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
              <circle cx="12" cy="8" r="7"></circle>
              <polyline points="8.21 13.89 7 23 12 20 17 23 15.79 13.88"></polyline>
            </svg>
          </div>
          <h3 class="feature-title"><?= e(__('app_download_feat4_title')) ?></h3>
          <p class="feature-desc"><?= e(__('app_download_feat4_desc')) ?></p>
        </div>
      </div>
    </div>
  </section>

  <!-- Step-by-Step Installation Guide -->
  <section class="install-guide-section section-padded bg-subtle-alt">
    <div class="container">
      <div class="section-header text-center">
        <h2 class="section-title"><?= e(__('app_download_install_guide_title')) ?></h2>
        <p class="section-subtitle"><?= e(__('app_download_install_guide_subtitle')) ?></p>
      </div>

      <div class="steps-grid">
        <div class="step-card">
          <h3 class="step-heading"><?= e(__('app_download_step1_title')) ?></h3>
          <p class="step-text"><?= e(__('app_download_step1_desc')) ?></p>
        </div>

        <div class="step-card highlight-step">
          <h3 class="step-heading"><?= e(__('app_download_step2_title')) ?></h3>
          <p class="step-text"><?= e(__('app_download_step2_desc')) ?></p>
        </div>

        <div class="step-card">
          <h3 class="step-heading"><?= e(__('app_download_step3_title')) ?></h3>
          <p class="step-text"><?= e(__('app_download_step3_desc')) ?></p>
        </div>
      </div>
    </div>
  </section>

  <!-- Technical Specifications Table -->
  <section class="specs-section section-padded">
    <div class="container">
      <div class="specs-card">
        <h3 class="specs-heading">
          <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <polyline points="4 17 10 11 4 5"></polyline>
            <line x1="12" y1="19" x2="20" y2="19"></line>
          </svg>
          <span><?= e(__('app_download_specs_title')) ?></span>
        </h3>

        <div class="specs-table-wrapper">
          <table class="specs-table">
            <tbody>
              <tr>
                <th scope="row"><?= e(__('app_download_pkg_name')) ?></th>
                <td><code><?= e($apkPackageId) ?></code></td>
              </tr>
              <tr>
                <th scope="row"><?= e(__('app_download_app_version')) ?></th>
                <td><strong><?= e($apkVersion) ?></strong></td>
              </tr>
              <tr>
                <th scope="row"><?= e(__('app_download_build_num')) ?></th>
                <td><?= e($apkBuild) ?></td>
              </tr>
              <tr>
                <th scope="row"><?= e(__('app_download_size_label')) ?></th>
                <td><?= e($apkSizeFormatted) ?> (<?= number_format((int)$apkSizeBytes) ?> bytes)</td>
              </tr>
              <tr>
                <th scope="row"><?= e(__('app_download_min_os')) ?></th>
                <td><?= e($apkMinOs) ?></td>
              </tr>
              <tr>
                <th scope="row"><?= e(__('app_download_target_os')) ?></th>
                <td><?= e($apkTargetOs) ?></td>
              </tr>
              <tr>
                <th scope="row"><?= e(__('app_download_release_type')) ?></th>
                <td><?= e(__('app_download_release_type_val')) ?></td>
              </tr>
              <tr>
                <th scope="row"><?= e(__('app_download_cert_type')) ?></th>
                <td><strong><?= e($apkCertType) ?></strong></td>
              </tr>
              <tr>
                <th scope="row"><?= e(__('app_download_cert_dn')) ?></th>
                <td><code><?= e($apkCertIssuer) ?></code></td>
              </tr>
            </tbody>
          </table>
        </div>

        <div class="specs-footer-support text-center">
          <a href="<?= url('contact.php') ?>" class="support-link">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
              <path d="M21 11.5a8.38 8.38 0 0 1-.9 3.8 8.5 8.5 0 0 1-7.6 4.7 8.38 8.38 0 0 1-3.8-.9L3 21l1.9-5.7a8.38 8.38 0 0 1-.9-3.8 8.5 8.5 0 0 1 4.7-7.6 8.38 8.38 0 0 1 3.8-.9h.5a8.48 8.48 0 0 1 8 8v.5z"></path>
            </svg>
            <span><?= e(__('app_download_support_link')) ?></span>
          </a>
        </div>
      </div>
    </div>
  </section>
</main>

<style>
/* Page-Specific Styling for Official App Download */
.page-download-app {
  min-height: calc(100vh - 200px);
}

.download-hero-section {
  padding: 3rem 0 2rem;
}

.download-hero-card {
  display: grid;
  grid-template-columns: 1.25fr 0.75fr;
  gap: 2.5rem;
  align-items: center;
  background: linear-gradient(135deg, var(--bg-surface) 0%, var(--bg-subtle) 100%);
  border: 1px solid var(--border-color);
  border-radius: var(--radius-xl);
  padding: 3rem;
  box-shadow: var(--shadow-lg);
  position: relative;
  overflow: hidden;
}

.download-hero-card::before {
  content: "";
  position: absolute;
  top: 0;
  inset-inline-end: 0;
  width: 320px;
  height: 320px;
  background: radial-gradient(circle, rgba(197, 168, 105, 0.12) 0%, transparent 70%);
  pointer-events: none;
}

.badge-official {
  display: inline-flex;
  align-items: center;
  gap: 0.5rem;
  background: rgba(14, 77, 52, 0.08);
  color: var(--primary);
  border: 1px solid rgba(14, 77, 52, 0.2);
  padding: 0.35rem 0.85rem;
  border-radius: var(--radius-full);
  font-size: var(--font-size-xs);
  font-weight: 700;
  margin-bottom: 1.25rem;
}
[data-theme="dark"] .badge-official {
  background: rgba(197, 168, 105, 0.12);
  color: var(--accent-gold);
  border-color: rgba(197, 168, 105, 0.25);
}

.hero-title {
  font-size: 2.15rem;
  font-weight: 800;
  color: var(--text-main);
  line-height: 1.35;
  margin-bottom: 1rem;
}

.hero-subtitle {
  font-size: 1.05rem;
  line-height: 1.7;
  color: var(--text-secondary);
  margin-bottom: 2rem;
  max-width: 600px;
}

.download-action-group {
  margin-bottom: 2rem;
}

.btn-download-primary {
  display: inline-flex;
  align-items: center;
  gap: 1rem;
  padding: 0.95rem 1.75rem;
  border-radius: var(--radius-md);
  text-decoration: none;
  box-shadow: 0 8px 24px rgba(197, 168, 105, 0.35);
  transition: transform 0.2s ease, box-shadow 0.2s ease;
}
.btn-download-primary:hover {
  transform: translateY(-2px);
  box-shadow: 0 12px 30px rgba(197, 168, 105, 0.45);
}

.btn-download-primary .btn-icon {
  display: flex;
  align-items: center;
  justify-content: center;
}

.btn-download-primary .btn-text-wrap {
  display: flex;
  flex-direction: column;
  align-items: flex-start;
  text-align: start;
}

.btn-download-primary .btn-title {
  font-size: 1.1rem;
  font-weight: 800;
  line-height: 1.25;
}

.btn-download-primary .btn-meta {
  font-size: 0.78rem;
  opacity: 0.9;
  font-weight: 500;
}

.quick-meta-chips {
  display: flex;
  flex-wrap: wrap;
  gap: 0.75rem;
}

.meta-chip {
  display: inline-flex;
  align-items: center;
  gap: 0.45rem;
  background: var(--bg-surface);
  border: 1px solid var(--border-color);
  padding: 0.35rem 0.75rem;
  border-radius: var(--radius-sm);
  font-size: var(--font-size-xs);
  color: var(--text-secondary);
}

.meta-chip svg {
  color: var(--accent-gold);
}

/* Hero Visual Column */
.hero-visual-col {
  display: flex;
  justify-content: center;
  align-items: center;
}

.app-showcase-frame {
  position: relative;
  text-align: center;
}

.app-icon-card {
  position: relative;
  display: inline-block;
  padding: 12px;
  background: var(--bg-surface);
  border-radius: 36px;
  box-shadow: 0 16px 40px rgba(14, 77, 52, 0.15);
  border: 2px solid var(--accent-gold);
}
[data-theme="dark"] .app-icon-card {
  box-shadow: 0 16px 40px rgba(0, 0, 0, 0.4);
}

.showcase-icon-img {
  display: block;
  border-radius: 26px;
  object-fit: cover;
}

.app-icon-badge {
  position: absolute;
  bottom: -10px;
  inset-inline-end: -10px;
  background: #3DDC84; /* Android Brand Color */
  color: #073016;
  font-weight: 800;
  font-size: 0.75rem;
  padding: 0.25rem 0.65rem;
  border-radius: var(--radius-full);
  display: inline-flex;
  align-items: center;
  gap: 0.35rem;
  box-shadow: 0 4px 10px rgba(61, 220, 132, 0.4);
}

.app-showcase-caption {
  margin-top: 1.5rem;
  display: flex;
  flex-direction: column;
  gap: 0.25rem;
}

.app-display-name {
  font-size: 1.35rem;
  font-weight: 800;
  color: var(--text-main);
}

.app-display-sub {
  font-size: 0.82rem;
  color: var(--text-muted);
  font-family: monospace;
}

/* Checksum Card */
.checksum-card {
  margin-top: 2rem;
  background: var(--bg-surface);
  border: 1px solid var(--border-color);
  border-radius: var(--radius-lg);
  padding: 1.75rem;
  box-shadow: var(--shadow-sm);
}

.checksum-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  margin-bottom: 0.75rem;
}

.checksum-title-wrap {
  display: flex;
  align-items: center;
  gap: 0.6rem;
}

.checksum-title {
  font-size: 1.05rem;
  font-weight: 700;
  margin: 0;
  color: var(--text-main);
}

.checksum-desc {
  font-size: 0.88rem;
  color: var(--text-muted);
  margin-bottom: 1rem;
  line-height: 1.5;
}

.hash-code-display {
  background: var(--bg-muted);
  border: 1px dashed var(--border-color);
  border-radius: var(--radius-sm);
  padding: 0.75rem 1rem;
  overflow-x: auto;
  font-family: monospace;
  font-size: 0.88rem;
  color: var(--text-main);
  word-break: break-all;
  user-select: all;
}

.hash-code-display code {
  color: var(--primary);
  font-weight: 600;
}
[data-theme="dark"] .hash-code-display code {
  color: var(--accent-gold);
}

/* Informational Notice */
.info-notice-card {
  margin-top: 1.5rem;
  display: flex;
  gap: 1rem;
  background: rgba(197, 168, 105, 0.1);
  border: 1px solid rgba(197, 168, 105, 0.25);
  border-radius: var(--radius-md);
  padding: 1.25rem 1.5rem;
  align-items: flex-start;
}

.notice-icon {
  color: var(--accent-gold-dark);
  flex-shrink: 0;
  padding-top: 0.1rem;
}

.notice-heading {
  font-size: 0.95rem;
  font-weight: 700;
  color: var(--text-main);
  margin-bottom: 0.35rem;
}

.notice-text {
  font-size: 0.88rem;
  line-height: 1.6;
  color: var(--text-secondary);
  margin: 0;
}

/* Features Grid */
.section-padded {
  padding: 3.5rem 0;
}

.bg-subtle-alt {
  background: var(--bg-muted);
}

.features-grid {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
  gap: 1.75rem;
  margin-top: 2.5rem;
}

.feature-card {
  background: var(--bg-surface);
  border: 1px solid var(--border-color);
  border-radius: var(--radius-lg);
  padding: 2rem 1.5rem;
  box-shadow: var(--shadow-sm);
  transition: transform 0.2s ease, box-shadow 0.2s ease;
  display: flex;
  flex-direction: column;
  align-items: center;
  text-align: center;
  height: 100%;
}

.feature-card:hover {
  transform: translateY(-4px);
  box-shadow: var(--shadow-md);
}

.feature-icon-bubble {
  width: 54px;
  height: 54px;
  border-radius: var(--radius-md);
  background: rgba(14, 77, 52, 0.08);
  color: var(--primary);
  display: flex;
  align-items: center;
  justify-content: center;
  margin-bottom: 1.25rem;
}
[data-theme="dark"] .feature-icon-bubble {
  background: rgba(197, 168, 105, 0.15);
  color: var(--accent-gold);
}

.feature-title {
  font-size: 1.15rem;
  font-weight: 700;
  color: var(--text-main);
  margin-bottom: 0.75rem;
  text-align: center;
}

.feature-desc {
  font-size: 0.9rem;
  color: var(--text-secondary);
  line-height: 1.6;
  margin: 0;
  text-align: center;
}

/* Steps Grid */
.steps-grid {
  display: grid;
  grid-template-columns: repeat(3, 1fr);
  gap: 1.75rem;
  margin-top: 2.5rem;
}

.step-card {
  background: var(--bg-surface);
  border: 1px solid var(--border-color);
  border-radius: var(--radius-lg);
  padding: 2.25rem 1.75rem;
  position: relative;
  box-shadow: var(--shadow-sm);
  display: flex;
  flex-direction: column;
  align-items: center;
  text-align: center;
  justify-content: flex-start;
  height: 100%;
}

.step-card.highlight-step {
  border-color: var(--accent-gold);
  background: linear-gradient(180deg, var(--bg-surface) 0%, rgba(197, 168, 105, 0.05) 100%);
}

.step-heading {
  font-size: 1.1rem;
  font-weight: 700;
  color: var(--text-main);
  margin-bottom: 0.75rem;
  text-align: center;
}

.step-text {
  font-size: 0.9rem;
  color: var(--text-secondary);
  line-height: 1.65;
  margin: 0;
  text-align: center;
}

/* Specs Table */
.specs-card {
  background: var(--bg-surface);
  border: 1px solid var(--border-color);
  border-radius: var(--radius-xl);
  padding: 2.5rem;
  max-width: 860px;
  margin: 0 auto;
  box-shadow: var(--shadow-sm);
}

.specs-heading {
  display: flex;
  align-items: center;
  gap: 0.65rem;
  font-size: 1.25rem;
  font-weight: 800;
  color: var(--text-main);
  margin-bottom: 1.5rem;
}

.specs-heading svg {
  color: var(--accent-gold);
}

.specs-table-wrapper {
  overflow-x: auto;
}

.specs-table {
  width: 100%;
  border-collapse: collapse;
}

.specs-table th,
.specs-table td {
  padding: 1rem 1.25rem;
  border-bottom: 1px solid var(--border-color);
  font-size: 0.92rem;
  text-align: start;
}

.specs-table th {
  color: var(--text-secondary);
  font-weight: 600;
  width: 40%;
  background: var(--bg-subtle);
}

.specs-table td {
  color: var(--text-main);
}

.specs-table tr:last-child th,
.specs-table tr:last-child td {
  border-bottom: none;
}

.specs-footer-support {
  margin-top: 1.75rem;
  padding-top: 1.25rem;
  border-top: 1px dashed var(--border-color);
}

.support-link {
  display: inline-flex;
  align-items: center;
  gap: 0.5rem;
  color: var(--primary);
  font-weight: 600;
  font-size: 0.92rem;
  text-decoration: none;
  transition: color 0.18s ease;
}
.support-link:hover {
  color: var(--accent-gold);
  text-decoration: underline;
}

/* Responsive adjustments */
@media (max-width: 991px) {
  .download-hero-card {
    grid-template-columns: 1fr;
    text-align: center;
    padding: 2rem;
  }
  .hero-content-col {
    order: 2;
  }
  .hero-visual-col {
    order: 1;
    margin-bottom: 1rem;
  }
  .hero-subtitle {
    margin-inline: auto;
  }
  .quick-meta-chips {
    justify-content: center;
  }
  .steps-grid {
    grid-template-columns: 1fr;
  }
}
</style>

<script>
// SHA-256 Copy To Clipboard Interaction
document.addEventListener('DOMContentLoaded', function () {
  var copyBtn = document.getElementById('btnCopyHash');
  var copyText = document.getElementById('copyHashText');
  
  if (copyBtn && copyText) {
    copyBtn.addEventListener('click', function () {
      var hash = copyBtn.getAttribute('data-hash') || '';
      if (!hash) return;
      
      navigator.clipboard.writeText(hash).then(function () {
        var originalText = copyText.textContent;
        copyText.textContent = "<?= e(__('app_download_copied_toast')) ?>";
        copyBtn.classList.remove('btn-outline');
        copyBtn.classList.add('btn-primary');
        
        setTimeout(function () {
          copyText.textContent = originalText;
          copyBtn.classList.remove('btn-primary');
          copyBtn.classList.add('btn-outline');
        }, 2800);
      }).catch(function (err) {
        console.error('Failed to copy hash: ', err);
      });
    });
  }
});
</script>

<?php
require __DIR__ . '/includes/footer.php';
?>

