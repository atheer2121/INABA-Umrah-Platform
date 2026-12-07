<?php
/**
 * INABA (إنابة) — Performer Portal Settings View
 * Production Implementation for Settings / الإعدادات.
 *
 * ARCHITECTURE & CONSTRAINTS:
 * - Scoped strictly to the authenticated performer session (RequirePerformer::handle()).
 * - Zero database modifications or fake settings persistence.
 * - Reuses existing canonical locale-switching mechanism via switch_lang_url().
 * - Reuses existing light/dark theme persistence via localStorage ('inaba_theme').
 * - Links to authentic UserProfileService password update flow on profile.php.
 * - Session logout via authentic POST auth/logout.php with CSRF protection.
 * - Uses Session::getFlash() exclusively for reading flash notifications.
 */

require_once __DIR__ . '/../bootstrap.php';

// Strict Performer Authorization
$performerProfile = RequirePerformer::handle();
$userId = Auth::id();
$user   = Auth::user();

$locale = current_locale();
$dir    = current_direction();

// Flash Messages (Strictly using Session::getFlash)
$flashSuccess = Session::getFlash('success');
$flashError   = Session::getFlash('error');

$pageTitle   = __('perf_settings_title', 'الإعدادات') . ' — ' . __('perf_portal_title', 'بوابة مؤدي العمرة');
$topbarTitle = __('perf_settings_title', 'الإعدادات');

// Supported Languages Configuration
$supportedLanguages = [
    'ar' => [
        'name_native' => 'العربية',
        'name_latin'  => 'Arabic',
        'dir'         => 'rtl',
    ],
    'en' => [
        'name_native' => 'English',
        'name_latin'  => 'English',
        'dir'         => 'ltr',
    ],
    'ur' => [
        'name_native' => 'اردو',
        'name_latin'  => 'Urdu',
        'dir'         => 'rtl',
    ],
    'id' => [
        'name_native' => 'Bahasa Indonesia',
        'name_latin'  => 'Indonesian',
        'dir'         => 'ltr',
    ],
];

// Performer Status Presentation
$appStatus = $performerProfile['application_status'] ?? 'approved';
$statusLabel = match ($appStatus) {
    'approved'       => __('perf_settings_status_approved', 'معتمد ومؤهل ميدانياً'),
    'pending_review' => __('perf_settings_status_pending', 'قيد المراجعة والتدقيق'),
    'rejected'       => __('perf_settings_status_rejected', 'غير معتمد'),
    'suspended'      => __('perf_settings_status_suspended', 'معلق مؤقتاً'),
    default          => e($appStatus),
};

$currentLanguageName = $supportedLanguages[$locale]['name_native'] ?? $locale;
?>
<!DOCTYPE html>
<html lang="<?= e($locale) ?>" dir="<?= e($dir) ?>" data-theme="light">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= e($pageTitle) ?></title>
  <link rel="icon" type="image/x-icon" href="<?= asset_url('images/favicon/favicon.ico') ?>">
  <link rel="icon" type="image/png" sizes="32x32" href="<?= asset_url('images/favicon/favicon-32x32.png') ?>">
  <link rel="apple-touch-icon" href="<?= asset_url('images/favicon/apple-touch-icon.png') ?>">
  <meta name="description" content="<?= e(__('perf_settings_subtitle', 'إدارة تفضيلات العرض واللغة وبيانات الحساب والجلسة')) ?>">
  <meta name="robots" content="noindex, nofollow">

  <!-- Fonts: Cairo (Arabic) & Inter (English) -->
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;600;700;800&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">

  <!-- Base & Performer Stylesheets -->
  <link rel="stylesheet" href="<?= asset_url('css/style.css') ?>">
  <link rel="stylesheet" href="<?= asset_url('css/components.css') ?>">
  <link rel="stylesheet" href="<?= asset_url('css/performer.css') ?>">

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
</head>

<body class="perf-body">
  <div class="perf-layout">
    <!-- Performer Dedicated Sidebar -->
    <?php require __DIR__ . '/includes/sidebar.php'; ?>

    <div class="perf-main">
      <!-- Performer Dedicated Topbar -->
      <?php require __DIR__ . '/includes/topbar.php'; ?>

      <main class="perf-content" id="mainContent">

        <!-- Flash Messages (Single Read Getter) -->
        <?php if (!empty($flashSuccess)): ?>
          <div style="background: rgba(16, 185, 129, 0.1); border: 1px solid #10B981; color: #065F46; padding: 0.85rem 1.25rem; border-radius: 8px; margin-bottom: 1.5rem; display: flex; align-items: center; gap: 0.6rem;">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
              <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path>
              <polyline points="22 4 12 14.01 9 11.01"></polyline>
            </svg>
            <div><?= e($flashSuccess) ?></div>
          </div>
        <?php endif; ?>

        <?php if (!empty($flashError)): ?>
          <div style="background: rgba(239, 68, 68, 0.1); border: 1px solid #EF4444; color: #991B1B; padding: 0.85rem 1.25rem; border-radius: 8px; margin-bottom: 1.5rem; display: flex; align-items: center; gap: 0.6rem;">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
              <circle cx="12" cy="12" r="10"></circle>
              <line x1="12" y1="8" x2="12" y2="12"></line>
              <line x1="12" y1="16" x2="12.01" y2="16"></line>
            </svg>
            <div><?= e($flashError) ?></div>
          </div>
        <?php endif; ?>

        <!-- Hero Card Header & Breadcrumbs -->
        <div class="perf-hero-card" style="margin-bottom: 2rem;">
          <div class="perf-hero-content">
            <div class="perf-hero-badge">
              <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <circle cx="12" cy="12" r="3"></circle>
                <path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 0 1 0 2.83 2 2 0 0 1-2.83 0l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-2 2 2 2 0 0 1-2-2v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 0 1-2.83 0 2 2 0 0 1 0-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1-2-2 2 2 0 0 1 2-2h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 0 1 0-2.83 2 2 0 0 1 2.83 0l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 2-2 2 2 0 0 1 2 2v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 0 1 2.83 0 2 2 0 0 1 0 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 2 2 2 2 0 0 1-2 2h-.09a1.65 1.65 0 0 0-1.51 1z"></path>
              </svg>
              <span><?= e(__('perf_portal_badge', 'بوابة مؤدي العمرة')) ?></span>
            </div>
            <h1 class="perf-hero-title"><?= e(__('perf_settings_title', 'الإعدادات')) ?></h1>
            <p class="perf-hero-subtitle"><?= e(__('perf_settings_subtitle', 'إدارة تفضيلات العرض واللغة وبيانات الحساب والجلسة')) ?></p>
          </div>
        </div>

        <div class="perf-settings-container">

          <!-- Section 1: General Preferences Overview -->
          <div class="perf-settings-card">
            <div class="perf-settings-card-header">
              <div class="perf-settings-card-icon gold-icon" aria-hidden="true">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                  <path d="M12 2v4M12 18v4M4.93 4.93l2.83 2.83M16.24 16.24l2.83 2.83M2 12h4M18 12h4M4.93 19.07l2.83-2.83M16.24 7.76l2.83-2.83"></path>
                </svg>
              </div>
              <div class="perf-settings-card-title-group">
                <h2 class="perf-settings-card-title"><?= e(__('perf_settings_general', 'التفضيلات العامة')) ?></h2>
                <p class="perf-settings-card-subtitle"><?= e(__('perf_settings_general_desc', 'نظرة سريعة على إعداداتك النشطة في المنصة')) ?></p>
              </div>
            </div>

            <div class="perf-overview-stats-grid">
              <!-- Active Language -->
              <div class="perf-overview-stat-item">
                <div class="perf-overview-stat-icon" aria-hidden="true">
                  <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <circle cx="12" cy="12" r="10"></circle>
                    <line x1="2" y1="12" x2="22" y2="12"></line>
                    <path d="M12 2a15.3 15.3 0 0 1 4 10 15.3 15.3 0 0 1-4 10 15.3 15.3 0 0 1-4-10 15.3 15.3 0 0 1 4-10z"></path>
                  </svg>
                </div>
                <div class="perf-overview-stat-content">
                  <span class="perf-overview-stat-label"><?= e(__('perf_settings_current_lang', 'اللغة الحالية')) ?></span>
                  <span class="perf-overview-stat-val"><?= e($currentLanguageName) ?></span>
                </div>
              </div>

              <!-- Active Appearance -->
              <div class="perf-overview-stat-item">
                <div class="perf-overview-stat-icon" aria-hidden="true">
                  <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <circle cx="12" cy="12" r="5"></circle>
                    <line x1="12" y1="1" x2="12" y2="3"></line>
                    <line x1="12" y1="21" x2="12" y2="23"></line>
                    <line x1="4.22" y1="4.22" x2="5.64" y2="5.64"></line>
                    <line x1="18.36" y1="18.36" x2="19.78" y2="19.78"></line>
                    <line x1="1" y1="12" x2="3" y2="12"></line>
                    <line x1="21" y1="12" x2="23" y2="12"></line>
                    <line x1="4.22" y1="19.78" x2="5.64" y2="18.36"></line>
                    <line x1="18.36" y1="5.64" x2="19.78" y2="4.22"></line>
                  </svg>
                </div>
                <div class="perf-overview-stat-content">
                  <span class="perf-overview-stat-label"><?= e(__('perf_settings_current_theme', 'المظهر الحالي')) ?></span>
                  <span class="perf-overview-stat-val" id="perfOverviewCurrentTheme"><?= e(__('perf_settings_theme_light', 'الوضع الفاتح')) ?></span>
                </div>
              </div>
            </div>
          </div>

          <!-- Section 2: Two-Column Settings Grid (Language & Appearance) -->
          <div class="perf-settings-grid">
            
            <!-- Language Card -->
            <div class="perf-settings-card">
              <div class="perf-settings-card-header">
                <div class="perf-settings-card-icon" aria-hidden="true">
                  <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <circle cx="12" cy="12" r="10"></line>
                    <line x1="2" y1="12" x2="22" y2="12"></line>
                    <path d="M12 2a15.3 15.3 0 0 1 4 10 15.3 15.3 0 0 1-4 10 15.3 15.3 0 0 1-4-10 15.3 15.3 0 0 1 4-10z"></path>
                  </svg>
                </div>
                <div class="perf-settings-card-title-group">
                  <h2 class="perf-settings-card-title"><?= e(__('perf_settings_lang_title', 'اللغة')) ?></h2>
                  <p class="perf-settings-card-subtitle"><?= e(__('perf_settings_lang_subtitle', 'اختر لغة واجهة النظام المفضلة لديك')) ?></p>
                </div>
              </div>

              <!-- 4 Supported Languages Grid -->
              <div class="perf-lang-card-grid">
                <?php foreach ($supportedLanguages as $langCode => $langData): ?>
                  <?php $isActiveLang = ($locale === $langCode); ?>
                  <a href="<?= switch_lang_url($langCode) ?>" 
                     class="perf-lang-card <?= $isActiveLang ? 'active' : '' ?>"
                     <?= $isActiveLang ? 'aria-current="true"' : '' ?>
                     title="<?= e($langData['name_native']) ?>">
                    <div class="perf-lang-card-text">
                      <span class="perf-lang-name-native"><?= e($langData['name_native']) ?></span>
                      <span class="perf-lang-name-latin"><?= e($langData['name_latin']) ?> (<?= strtoupper($langData['dir']) ?>)</span>
                    </div>
                    <?php if ($isActiveLang): ?>
                      <div class="perf-lang-check" aria-hidden="true">✓</div>
                    <?php else: ?>
                      <div class="perf-lang-radio" aria-hidden="true"></div>
                    <?php endif; ?>
                  </a>
                <?php endforeach; ?>
              </div>
            </div>

            <!-- Appearance Card -->
            <div class="perf-settings-card">
              <div class="perf-settings-card-header">
                <div class="perf-settings-card-icon" aria-hidden="true">
                  <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z"></path>
                  </svg>
                </div>
                <div class="perf-settings-card-title-group">
                  <h2 class="perf-settings-card-title"><?= e(__('perf_settings_theme_title', 'المظهر والعرض')) ?></h2>
                  <p class="perf-settings-card-subtitle"><?= e(__('perf_settings_theme_subtitle', 'تخصيص مظهر لوحة التحكم بين الوضع الفاتح والوضع الليلي')) ?></p>
                </div>
              </div>

              <!-- Theme Choices (Light vs Dark) -->
              <div class="perf-theme-card-grid">
                <!-- Light Mode -->
                <button type="button" 
                        class="perf-theme-choice-card light-card" 
                        id="themeChoiceLight" 
                        onclick="applyThemeChoice('light');"
                        aria-pressed="false">
                  <div class="perf-theme-choice-header">
                    <div class="perf-theme-choice-icon" aria-hidden="true">
                      <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <circle cx="12" cy="12" r="5"></circle>
                        <line x1="12" y1="1" x2="12" y2="3"></line>
                        <line x1="12" y1="21" x2="12" y2="23"></line>
                        <line x1="4.22" y1="4.22" x2="5.64" y2="5.64"></line>
                        <line x1="18.36" y1="18.36" x2="19.78" y2="19.78"></line>
                        <line x1="1" y1="12" x2="3" y2="12"></line>
                        <line x1="21" y1="12" x2="23" y2="12"></line>
                        <line x1="4.22" y1="19.78" x2="5.64" y2="18.36"></line>
                        <line x1="18.36" y1="5.64" x2="19.78" y2="4.22"></line>
                      </svg>
                    </div>
                    <div class="perf-lang-check theme-check" id="themeCheckLight" style="display:none;" aria-hidden="true">✓</div>
                  </div>
                  <h3 class="perf-theme-choice-title"><?= e(__('perf_settings_theme_light', 'الوضع الفاتح')) ?></h3>
                  <p class="perf-theme-choice-desc"><?= e(__('perf_settings_theme_light_desc', 'واجهة نقية بألوان إنابة الرسمية مريحة للعين في النهار')) ?></p>
                </button>

                <!-- Dark Mode -->
                <button type="button" 
                        class="perf-theme-choice-card dark-card" 
                        id="themeChoiceDark" 
                        onclick="applyThemeChoice('dark');"
                        aria-pressed="false">
                  <div class="perf-theme-choice-header">
                    <div class="perf-theme-choice-icon" aria-hidden="true">
                      <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z"></path>
                      </svg>
                    </div>
                    <div class="perf-lang-check theme-check" id="themeCheckDark" style="display:none;" aria-hidden="true">✓</div>
                  </div>
                  <h3 class="perf-theme-choice-title"><?= e(__('perf_settings_theme_dark', 'الوضع الليلي (داكن)')) ?></h3>
                  <p class="perf-theme-choice-desc"><?= e(__('perf_settings_theme_dark_desc', 'واجهة داكنة مريحة للإضاءة المنخفضة والاستخدام الميداني')) ?></p>
                </button>
              </div>
            </div>

          </div>

          <!-- Section 3: Account Information Card -->
          <div class="perf-settings-card">
            <div class="perf-settings-card-header">
              <div class="perf-settings-card-icon" aria-hidden="true">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                  <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path>
                  <circle cx="12" cy="7" r="4"></circle>
                </svg>
              </div>
              <div class="perf-settings-card-title-group">
                <h2 class="perf-settings-card-title"><?= e(__('perf_settings_account_title', 'معلومات الحساب')) ?></h2>
                <p class="perf-settings-card-subtitle"><?= e(__('perf_settings_account_subtitle', 'بيانات حسابك الشخصي وحالة الاعتماد كمؤدي عمرة')) ?></p>
              </div>
              <div>
                <a href="<?= url('performer/profile.php') ?>" class="perf-btn-gold" style="font-size: 0.85rem; padding: 0.55rem 1rem;">
                  <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"></path>
                    <path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"></path>
                  </svg>
                  <span><?= e(__('perf_settings_view_profile', 'عرض وتعديل الملف الشخصي')) ?></span>
                </a>
              </div>
            </div>

            <!-- Authentic User & Performer Fields -->
            <div class="perf-account-summary-list">
              <div class="perf-account-row">
                <span class="perf-account-label"><?= e(__('contact_field_name', 'الاسم الكامل')) ?></span>
                <span class="perf-account-value"><?= e($user['full_name'] ?? '—') ?></span>
              </div>
              <div class="perf-account-row">
                <span class="perf-account-label"><?= e(__('contact_field_email', 'البريد الإلكتروني')) ?></span>
                <span class="perf-account-value" dir="ltr"><?= e($user['email'] ?? '—') ?></span>
              </div>
              <div class="perf-account-row">
                <span class="perf-account-label"><?= e(__('perf_field_phone', 'رقم الهاتف')) ?></span>
                <span class="perf-account-value" dir="ltr"><?= e($user['phone_number'] ?? '—') ?></span>
              </div>
              <div class="perf-account-row">
                <span class="perf-account-label"><?= e(__('perf_role_label', 'الدور في المنصة')) ?></span>
                <span class="perf-account-value"><?= e(__('perf_approved_badge', 'مؤدي عمرة معتمد ومؤهل')) ?></span>
              </div>
              <div class="perf-account-row">
                <span class="perf-account-label"><?= e(__('perf_settings_account_status', 'حالة الاعتماد')) ?></span>
                <div class="perf-account-value">
                  <span class="perf-settings-status-badge <?= e($appStatus) ?>">
                    <span class="perf-active-dot" aria-hidden="true"></span>
                    <?= e($statusLabel) ?>
                  </span>
                </div>
              </div>
            </div>
          </div>

          <!-- Section 4: Security Section (Password Change via Profile) -->
          <div class="perf-settings-card">
            <div class="perf-settings-card-header">
              <div class="perf-settings-card-icon" aria-hidden="true">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                  <rect x="3" y="11" width="18" height="11" rx="2" ry="2"></rect>
                  <path d="M7 11V7a5 5 0 0 1 10 0v4"></path>
                </svg>
              </div>
              <div class="perf-settings-card-title-group">
                <h2 class="perf-settings-card-title"><?= e(__('perf_settings_security_title', 'الأمان وكلمة المرور')) ?></h2>
                <p class="perf-settings-card-subtitle"><?= e(__('perf_settings_security_subtitle', 'إدارة كلمة المرور وحماية حسابك الشخصي')) ?></p>
              </div>
            </div>

            <div class="perf-action-card-body">
              <div class="perf-action-card-text">
                <h3 class="perf-action-card-title"><?= e(__('perf_settings_change_password', 'تغيير كلمة المرور')) ?></h3>
                <p class="perf-action-card-desc"><?= e(__('perf_settings_change_password_desc', 'تحديث كلمة مرور الحساب عبر صفحة الملف الشخصي الآمنة')) ?></p>
              </div>
              <a href="<?= url('performer/profile.php#security') ?>" class="perf-btn-secondary" style="font-size: 0.85rem;">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                  <rect x="3" y="11" width="18" height="11" rx="2" ry="2"></rect>
                  <path d="M7 11V7a5 5 0 0 1 10 0v4"></path>
                </svg>
                <span><?= e(__('perf_settings_change_password', 'تغيير كلمة المرور')) ?></span>
              </a>
            </div>
          </div>

          <!-- Section 5: Session & Logout -->
          <div class="perf-settings-card">
            <div class="perf-settings-card-header">
              <div class="perf-settings-card-icon danger-icon" aria-hidden="true">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                  <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"></path>
                  <polyline points="16 17 21 12 16 7"></polyline>
                  <line x1="21" y1="12" x2="9" y2="12"></line>
                </svg>
              </div>
              <div class="perf-settings-card-title-group">
                <h2 class="perf-settings-card-title"><?= e(__('perf_settings_session_title', 'الجلسة وتسجيل الخروج')) ?></h2>
                <p class="perf-settings-card-subtitle"><?= e(__('perf_settings_session_subtitle', 'إنهاء جلستك الحالية بشكل آمن عبر كافة الأنظمة')) ?></p>
              </div>
            </div>

            <div class="perf-action-card-body">
              <div class="perf-action-card-text">
                <h3 class="perf-action-card-title"><?= e(__('perf_settings_logout', 'تسجيل الخروج من الحساب')) ?></h3>
                <p class="perf-action-card-desc"><?= e(__('perf_settings_logout_desc', 'سيتم إنهاء الجلسة الحالية وإعادتك لصفحة تسجيل الدخول')) ?></p>
              </div>

              <!-- Canonical Secure POST Logout Form -->
              <form method="POST" action="<?= url('auth/logout.php') ?>" style="margin: 0;">
                <?= csrf_field() ?>
                <button type="submit" 
                        class="perf-btn-danger-outline"
                        onclick="return confirm('<?= e(__('perf_settings_logout_confirm', 'هل أنت متأكد من رغبتك في تسجيل الخروج؟')) ?>');">
                  <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"></path>
                    <polyline points="16 17 21 12 16 7"></polyline>
                    <line x1="21" y1="12" x2="9" y2="12"></line>
                  </svg>
                  <span><?= e(__('account_menu_logout', 'تسجيل الخروج')) ?></span>
                </button>
              </form>
            </div>
          </div>

        </div>

      </main>
    </div>
  </div>

  <!-- Client-side Scripts -->
  <script src="<?= asset_url('js/performer.js') ?>"></script>
  <script>
    // Theme Management on Settings Page (Sync with Topbar and localStorage)
    function applyThemeChoice(theme) {
      if (theme !== 'light' && theme !== 'dark') return;

      document.documentElement.setAttribute('data-theme', theme);
      try {
        localStorage.setItem('inaba_theme', theme);
      } catch (e) {}

      updateThemeUI(theme);
    }

    function updateThemeUI(theme) {
      const cardLight = document.getElementById('themeChoiceLight');
      const cardDark  = document.getElementById('themeChoiceDark');
      const checkLight = document.getElementById('themeCheckLight');
      const checkDark  = document.getElementById('themeCheckDark');
      const overviewLabel = document.getElementById('perfOverviewCurrentTheme');

      const lightLabel = '<?= e(__('perf_settings_theme_light', 'الوضع الفاتح')) ?>';
      const darkLabel  = '<?= e(__('perf_settings_theme_dark', 'الوضع الليلي (داكن)')) ?>';

      if (theme === 'dark') {
        if (cardDark) cardDark.classList.add('active');
        if (cardLight) cardLight.classList.remove('active');
        if (checkDark) checkDark.style.display = 'flex';
        if (checkLight) checkLight.style.display = 'none';
        if (overviewLabel) overviewLabel.textContent = darkLabel;
      } else {
        if (cardLight) cardLight.classList.add('active');
        if (cardDark) cardDark.classList.remove('active');
        if (checkLight) checkLight.style.display = 'flex';
        if (checkDark) checkDark.style.display = 'none';
        if (overviewLabel) overviewLabel.textContent = lightLabel;
      }
    }

    // Initialize UI on DOM load
    document.addEventListener('DOMContentLoaded', function () {
      const currentTheme = document.documentElement.getAttribute('data-theme') || 'light';
      updateThemeUI(currentTheme);

      // Listen for Topbar Theme Button Click to keep Settings UI synced
      const topbarThemeBtn = document.getElementById('perfThemeToggleBtn');
      if (topbarThemeBtn) {
        topbarThemeBtn.addEventListener('click', function () {
          setTimeout(function() {
            const updatedTheme = document.documentElement.getAttribute('data-theme') || 'light';
            updateThemeUI(updatedTheme);
          }, 50);
        });
      }
    });
  </script>
</body>
</html>
