<?php
/**
 * INABA (إنابة) — User Registration Page (إنشاء حساب جديد)
 * Approved Minimal Centered Auth Card UX/UI.
 * Preserves 100% of registration contract, validation rules, identity handling, performer opt-in, terms agreement, and redirects.
 */

require_once __DIR__ . '/../bootstrap.php';

// Guest-only middleware: redirect authenticated users
RequireGuest::handle();

$authService  = new AuthService();
$errors       = [];
$generalError = null;

$formData = [
    'full_name'                     => '',
    'identity_type'                 => 'national_id',
    'identity_issuing_country_code' => '',
    'identity_number'               => '',
    'email'                         => '',
    'phone_number'                  => '',
    'apply_performer'               => false,
];

// Handle Form Submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        $generalError = __('auth_csrf_failed');
    } else {
        $formData['full_name']                     = trim((string)($_POST['full_name'] ?? ''));
        $formData['identity_type']                 = trim((string)($_POST['identity_type'] ?? 'national_id'));
        $formData['identity_issuing_country_code'] = strtoupper(trim((string)($_POST['identity_issuing_country_code'] ?? '')));
        $formData['identity_number']               = trim((string)($_POST['identity_number'] ?? ''));
        $formData['email']                         = strtolower(trim((string)($_POST['email'] ?? '')));
        $formData['phone_number']                  = trim((string)($_POST['phone_number'] ?? ''));
        $formData['apply_performer']               = !empty($_POST['apply_performer']);

        $result = $authService->register($_POST);

        if ($result['success']) {
            Session::flash('success', __('auth_registration_success'));
            header('Location: ' . url('auth/login.php'));
            exit;
        } else {
            $errors = $result['errors'] ?? [];
            if (!empty($errors['general'])) {
                $generalError = implode(' ', array_map(fn($err) => __($err, $err), (array)$errors['general']));
            }
        }
    }
}

$pageTitle = __('auth_register_title') . ' — ' . __('app_name');
?>
<!DOCTYPE html>
<html lang="<?= e(current_locale()) ?>" dir="<?= e(current_direction()) ?>" data-theme="light">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="description" content="<?= e(__('meta_description')) ?>">
  <title><?= e($pageTitle) ?></title>
  <link rel="icon" type="image/x-icon" href="<?= asset_url('images/favicon/favicon.ico') ?>">
  <link rel="icon" type="image/png" sizes="32x32" href="<?= asset_url('images/favicon/favicon-32x32.png') ?>">
  <link rel="apple-touch-icon" href="<?= asset_url('images/favicon/apple-touch-icon.png') ?>">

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

  <link rel="stylesheet" href="<?= asset_url('css/style.css') ?>">
  <link rel="stylesheet" href="<?= asset_url('css/components.css') ?>">
  <link rel="stylesheet" href="<?= asset_url('css/pages.css') ?>">
  <link rel="stylesheet" href="<?= asset_url('css/auth.css') ?>">
</head>

<body class="auth-page-body">
  <!-- Accessibility Skip Link -->
  <a href="#mainContent" class="skip-link"><?= e(__('skip_to_content')) ?></a>

  <!-- Top Utility Bar: 4-Language Selector + Theme Toggle -->
  <header class="auth-top-nav">
    <div class="lang-dropdown-wrapper" id="langDropdownWrapper">
      <button type="button" class="icon-btn lang-globe-btn" id="langDropdownTrigger" aria-label="<?= e(__('lang_switch_label')) ?>" aria-haspopup="true" aria-expanded="false" title="<?= e(__('lang_switch_label')) ?>">
        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
          <circle cx="12" cy="12" r="10"></circle>
          <line x1="2" y1="12" x2="22" y2="12"></line>
          <path d="M12 2a15.3 15.3 0 0 1 4 10 15.3 15.3 0 0 1-4 10 15.3 15.3 0 0 1-4-10 15.3 15.3 0 0 1 4-10z"></path>
        </svg>
      </button>
      <div class="lang-dropdown-menu" id="langDropdownMenu" role="menu">
        <a href="<?= switch_lang_url('ar') ?>" class="lang-menu-item <?= (current_locale() === 'ar') ? 'active' : '' ?>" role="menuitem">
          <span class="lang-code-tag">AR</span>
          <span class="lang-title">العربية</span>
          <?php if (current_locale() === 'ar'): ?>
            <span class="lang-check" aria-hidden="true">✓</span>
          <?php endif; ?>
        </a>
        <a href="<?= switch_lang_url('en') ?>" class="lang-menu-item <?= (current_locale() === 'en') ? 'active' : '' ?>" role="menuitem">
          <span class="lang-code-tag">EN</span>
          <span class="lang-title">English</span>
          <?php if (current_locale() === 'en'): ?>
            <span class="lang-check" aria-hidden="true">✓</span>
          <?php endif; ?>
        </a>
        <a href="<?= switch_lang_url('ur') ?>" class="lang-menu-item <?= (current_locale() === 'ur') ? 'active' : '' ?>" role="menuitem">
          <span class="lang-code-tag">UR</span>
          <span class="lang-title">اردو</span>
          <?php if (current_locale() === 'ur'): ?>
            <span class="lang-check" aria-hidden="true">✓</span>
          <?php endif; ?>
        </a>
        <a href="<?= switch_lang_url('id') ?>" class="lang-menu-item <?= (current_locale() === 'id') ? 'active' : '' ?>" role="menuitem">
          <span class="lang-code-tag">ID</span>
          <span class="lang-title">Bahasa Indonesia</span>
          <?php if (current_locale() === 'id'): ?>
            <span class="lang-check" aria-hidden="true">✓</span>
          <?php endif; ?>
        </a>
      </div>
    </div>
    <button type="button" class="icon-btn theme-toggle-btn" id="themeToggleBtn" aria-label="تبديل الوضع الليلي / Switch Theme" title="تبديل الوضع الليلي / Switch Theme">
      <svg class="theme-icon-moon" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
        <path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z"></path>
      </svg>
      <svg class="theme-icon-sun" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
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
    </button>
  </header>

  <main class="auth-minimal-page" id="mainContent">
    <div class="auth-card auth-card-register">

      <!-- Top Restrained Brand Emblem & Wordmark (Official Logo + Single Localized Name) -->
      <div class="auth-card-brand">
        <a href="<?= url('index.php') ?>" class="auth-brand-logo" aria-label="<?= e(__('brand_name', __('app_name'))) ?>">
          <span class="brand-emblem" aria-hidden="true">
            <img src="<?= asset_url('images/inaba-logo-official.webp') ?>" alt="<?= e(__('brand_name', __('app_name'))) ?>" class="brand-official-logo" loading="eager" decoding="async">
          </span>
          <span class="brand-text">
            <span class="brand-name"><?= e(__('brand_name', __('app_name'))) ?></span>
          </span>
        </a>
      </div>

      <!-- Heading & Subtitle -->
      <div class="auth-header">
        <h1 class="auth-title"><?= e(__('auth_register_title')) ?></h1>
        <p class="auth-subtitle"><?= e(__('auth_register_subtitle')) ?></p>
      </div>

      <!-- General Error Alert -->
      <?php if (!empty($generalError)): ?>
        <div class="alert alert-danger" role="alert">
          <svg class="auth-alert-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <circle cx="12" cy="12" r="10"></circle>
            <line x1="12" y1="8" x2="12" y2="12"></line>
            <line x1="12" y1="16" x2="12.01" y2="16"></line>
          </svg>
          <div><?= e(__($generalError, $generalError)) ?></div>
        </div>
      <?php endif; ?>

      <form action="<?= url('auth/register.php') ?>" method="POST" novalidate class="auth-form">
        <?= csrf_field() ?>

        <!-- GROUP 1: Personal & Identity Information -->
        <div class="auth-group-header" style="margin-top:0;">
          <h3 class="auth-group-title"><?= e(__('auth_group_personal')) ?></h3>
        </div>

        <!-- Full Legal Name -->
        <div class="form-group <?= !empty($errors['full_name']) ? 'has-error' : '' ?>">
          <label for="full_name" class="form-label">
            <?= e(__('auth_full_name_label')) ?> <span class="required-star">*</span>
          </label>
          <div class="auth-input-group">
            <span class="auth-input-icon" aria-hidden="true">
              <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <path d="M19 21v-2a4 4 0 0 0-4-4H9a4 4 0 0 0-4 4v2"></path>
                <circle cx="12" cy="7" r="4"></circle>
              </svg>
            </span>
            <input 
              type="text" 
              id="full_name" 
              name="full_name" 
              class="auth-input-control <?= !empty($errors['full_name']) ? 'is-invalid' : '' ?>" 
              placeholder="<?= e(__('auth_full_name_placeholder')) ?>" 
              value="<?= e($formData['full_name']) ?>"
              autocomplete="name" 
              required>
          </div>
          <?php if (!empty($errors['full_name'])): ?>
            <span class="form-error-msg"><?= e(__($errors['full_name'][0], $errors['full_name'][0])) ?></span>
          <?php endif; ?>
        </div>

        <!-- Identity Type & Number (2-Column on Desktop) -->
        <div class="auth-row-2col">
          
          <!-- Identity Type Select -->
          <div class="form-group <?= !empty($errors['identity_type']) ? 'has-error' : '' ?>">
            <label for="identity_type" class="form-label">
              <?= e(__('auth_identity_type_label')) ?> <span class="required-star">*</span>
            </label>
            <div class="auth-input-group">
              <span class="auth-input-icon" aria-hidden="true">
                <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                  <rect width="20" height="14" x="2" y="5" rx="2"></rect>
                  <line x1="2" x2="22" y1="10" y2="10"></line>
                </svg>
              </span>
              <select id="identity_type" name="identity_type" class="auth-input-control auth-select-control" onchange="toggleCountryCode(this.value)" required>
                <option value="national_id" <?= $formData['identity_type'] === 'national_id' ? 'selected' : '' ?>><?= e(__('auth_id_national')) ?></option>
                <option value="iqama" <?= $formData['identity_type'] === 'iqama' ? 'selected' : '' ?>><?= e(__('auth_id_iqama')) ?></option>
                <option value="passport" <?= $formData['identity_type'] === 'passport' ? 'selected' : '' ?>><?= e(__('auth_id_passport')) ?></option>
              </select>
              <span class="auth-select-chevron" aria-hidden="true">
                <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                  <polyline points="6 9 12 15 18 9"></polyline>
                </svg>
              </span>
            </div>
            <?php if (!empty($errors['identity_type'])): ?>
              <span class="form-error-msg"><?= e(__($errors['identity_type'][0], $errors['identity_type'][0])) ?></span>
            <?php endif; ?>
          </div>

          <!-- Identity Number -->
          <div class="form-group <?= !empty($errors['identity_number']) ? 'has-error' : '' ?>">
            <label for="identity_number" class="form-label">
              <?= e(__('auth_identity_number_label')) ?> <span class="required-star">*</span>
            </label>
            <div class="auth-input-group">
              <span class="auth-input-icon" aria-hidden="true">
                <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                  <rect width="18" height="18" x="3" y="3" rx="2"></rect>
                  <path d="M7 7h.01"></path>
                  <path d="M11 7h6"></path>
                  <path d="M7 11h.01"></path>
                  <path d="M11 11h6"></path>
                  <path d="M7 15h.01"></path>
                  <path d="M11 15h6"></path>
                </svg>
              </span>
              <input 
                type="text" 
                id="identity_number" 
                name="identity_number" 
                class="auth-input-control <?= !empty($errors['identity_number']) ? 'is-invalid' : '' ?>" 
                placeholder="<?= e(__('auth_identity_number_placeholder')) ?>" 
                value="<?= e($formData['identity_number']) ?>"
                required>
            </div>
            <?php if (!empty($errors['identity_number'])): ?>
              <span class="form-error-msg"><?= e(__($errors['identity_number'][0], $errors['identity_number'][0])) ?></span>
            <?php endif; ?>
          </div>

        </div>

        <!-- Conditional Issuing Country Code (Passport only) -->
        <div id="countryCodeContainer" class="form-group <?= !empty($errors['identity_issuing_country_code']) ? 'has-error' : '' ?>" style="display: <?= $formData['identity_type'] === 'passport' ? 'block' : 'none' ?>;">
          <label for="identity_issuing_country_code" class="form-label">
            <?= e(__('auth_country_code_label')) ?> <span class="required-star">*</span>
          </label>
          <div class="auth-input-group">
            <span class="auth-input-icon" aria-hidden="true">
              <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <circle cx="12" cy="12" r="10"></circle>
                <line x1="2" x2="22" y1="12" y2="12"></line>
                <path d="M12 2a15.3 15.3 0 0 1 4 10 15.3 15.3 0 0 1-4 10 15.3 15.3 0 0 1-4-10 15.3 15.3 0 0 1 4-10z"></path>
              </svg>
            </span>
            <input 
              type="text" 
              id="identity_issuing_country_code" 
              name="identity_issuing_country_code" 
              class="auth-input-control <?= !empty($errors['identity_issuing_country_code']) ? 'is-invalid' : '' ?>" 
              placeholder="<?= e(__('auth_country_code_placeholder')) ?>" 
              value="<?= e($formData['identity_issuing_country_code']) ?>"
              maxlength="3" 
              style="text-transform:uppercase;">
          </div>
          <span class="form-hint"><?= e(__('auth_country_code_hint')) ?></span>
          <?php if (!empty($errors['identity_issuing_country_code'])): ?>
            <span class="form-error-msg"><?= e(__($errors['identity_issuing_country_code'][0], $errors['identity_issuing_country_code'][0])) ?></span>
          <?php endif; ?>
        </div>

        <!-- GROUP 2: Contact Information -->
        <div class="auth-group-header">
          <h3 class="auth-group-title"><?= e(__('auth_group_contact')) ?></h3>
        </div>

        <div class="auth-row-2col">
          
          <!-- Email Address -->
          <div class="form-group <?= !empty($errors['email']) ? 'has-error' : '' ?>">
            <label for="email" class="form-label">
              <?= e(__('auth_email_label')) ?> <span class="required-star">*</span>
            </label>
            <div class="auth-input-group">
              <span class="auth-input-icon" aria-hidden="true">
                <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                  <rect width="20" height="16" x="2" y="4" rx="2"></rect>
                  <path d="m22 7-8.97 5.7a1.94 1.94 0 0 1-2.06 0L2 7"></path>
                </svg>
              </span>
              <input 
                type="email" 
                id="email" 
                name="email" 
                class="auth-input-control <?= !empty($errors['email']) ? 'is-invalid' : '' ?>" 
                placeholder="<?= e(__('auth_email_placeholder')) ?>" 
                value="<?= e($formData['email']) ?>"
                autocomplete="email" 
                required>
            </div>
            <?php if (!empty($errors['email'])): ?>
              <span class="form-error-msg"><?= e(__($errors['email'][0], $errors['email'][0])) ?></span>
            <?php endif; ?>
          </div>

          <!-- Mobile Phone Number -->
          <div class="form-group <?= !empty($errors['phone_number']) ? 'has-error' : '' ?>">
            <label for="phone_number" class="form-label">
              <?= e(__('auth_phone_label')) ?> <span class="required-star">*</span>
            </label>
            <div class="auth-input-group">
              <span class="auth-input-icon" aria-hidden="true">
                <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                  <rect width="14" height="20" x="5" y="2" rx="2" ry="2"></rect>
                  <path d="M12 18h.01"></path>
                </svg>
              </span>
              <input 
                type="tel" 
                id="phone_number" 
                name="phone_number" 
                class="auth-input-control <?= !empty($errors['phone_number']) ? 'is-invalid' : '' ?>" 
                placeholder="<?= e(__('auth_phone_placeholder')) ?>" 
                value="<?= e($formData['phone_number']) ?>"
                autocomplete="tel" 
                dir="ltr" 
                required>
            </div>
            <?php if (!empty($errors['phone_number'])): ?>
              <span class="form-error-msg"><?= e(__($errors['phone_number'][0], $errors['phone_number'][0])) ?></span>
            <?php endif; ?>
          </div>

        </div>

        <!-- GROUP 3: Password & Security -->
        <div class="auth-group-header">
          <h3 class="auth-group-title"><?= e(__('auth_group_security')) ?></h3>
        </div>

        <div class="auth-row-2col">
          
          <!-- Password -->
          <div class="form-group <?= !empty($errors['password']) ? 'has-error' : '' ?>">
            <label for="password" class="form-label">
              <?= e(__('auth_password_label')) ?> <span class="required-star">*</span>
            </label>
            <div class="auth-input-group">
              <span class="auth-input-icon" aria-hidden="true">
                <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                  <rect width="18" height="11" x="3" y="11" rx="2" ry="2"></rect>
                  <path d="M7 11V7a5 5 0 0 1 10 0v4"></path>
                </svg>
              </span>
              <input 
                type="password" 
                id="password" 
                name="password" 
                class="auth-input-control auth-input-password <?= !empty($errors['password']) ? 'is-invalid' : '' ?>" 
                placeholder="<?= e(__('auth_password_placeholder')) ?>" 
                autocomplete="new-password" 
                required>
              <button 
                type="button" 
                class="password-toggle-btn" 
                onclick="togglePasswordVisibility('password', this)"
                aria-label="<?= e(__('auth_password_label')) ?>">
                <svg class="icon-eye" viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                  <path d="M2 12s3-7 10-7 10 7 10 7-3 7-10 7-10-7-10-7Z"></path>
                  <circle cx="12" cy="12" r="3"></circle>
                </svg>
                <svg class="icon-eye-off" style="display:none;" viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                  <path d="M9.88 9.88a3 3 0 1 0 4.24 4.24"></path>
                  <path d="M10.73 5.08A10.43 10.43 0 0 1 12 5c7 0 10 7 10 7a13.16 13.16 0 0 1-1.67 2.68"></path>
                  <path d="M6.61 6.61A13.526 13.526 0 0 0 2 12s3 7 10 7a9.74 9.74 0 0 0 5.39-1.61"></path>
                  <line x1="2" x2="22" y1="2" y2="22"></line>
                </svg>
              </button>
            </div>
            <?php if (!empty($errors['password'])): ?>
              <span class="form-error-msg"><?= e(__($errors['password'][0], $errors['password'][0])) ?></span>
            <?php endif; ?>
          </div>

          <!-- Confirm Password -->
          <div class="form-group <?= !empty($errors['password_confirmation']) ? 'has-error' : '' ?>">
            <label for="password_confirmation" class="form-label">
              <?= e(__('auth_password_confirm_label')) ?> <span class="required-star">*</span>
            </label>
            <div class="auth-input-group">
              <span class="auth-input-icon" aria-hidden="true">
                <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                  <rect width="18" height="11" x="3" y="11" rx="2" ry="2"></rect>
                  <path d="M7 11V7a5 5 0 0 1 10 0v4"></path>
                </svg>
              </span>
              <input 
                type="password" 
                id="password_confirmation" 
                name="password_confirmation" 
                class="auth-input-control auth-input-password <?= !empty($errors['password_confirmation']) ? 'is-invalid' : '' ?>" 
                placeholder="<?= e(__('auth_password_confirm_placeholder')) ?>" 
                autocomplete="new-password" 
                required>
              <button 
                type="button" 
                class="password-toggle-btn" 
                onclick="togglePasswordVisibility('password_confirmation', this)"
                aria-label="<?= e(__('auth_password_confirm_label')) ?>">
                <svg class="icon-eye" viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                  <path d="M2 12s3-7 10-7 10 7 10 7-3 7-10 7-10-7-10-7Z"></path>
                  <circle cx="12" cy="12" r="3"></circle>
                </svg>
                <svg class="icon-eye-off" style="display:none;" viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                  <path d="M9.88 9.88a3 3 0 1 0 4.24 4.24"></path>
                  <path d="M10.73 5.08A10.43 10.43 0 0 1 12 5c7 0 10 7 10 7a13.16 13.16 0 0 1-1.67 2.68"></path>
                  <path d="M6.61 6.61A13.526 13.526 0 0 0 2 12s3 7 10 7a9.74 9.74 0 0 0 5.39-1.61"></path>
                  <line x1="2" x2="22" y1="2" y2="22"></line>
                </svg>
              </button>
            </div>
            <?php if (!empty($errors['password_confirmation'])): ?>
              <span class="form-error-msg"><?= e(__($errors['password_confirmation'][0], $errors['password_confirmation'][0])) ?></span>
            <?php endif; ?>
          </div>

        </div>

        <!-- Performer Application Opt-in Checkbox -->
        <div class="performer-optin-card">
          <label class="form-check" style="cursor:pointer; align-items:flex-start;">
            <input type="checkbox" id="apply_performer" name="apply_performer" value="1" <?= $formData['apply_performer'] ? 'checked' : '' ?> style="margin-top:0.25rem;">
            <div class="form-check-label" style="padding-inline-start:0.5rem;">
              <strong><?= e(__('auth_apply_performer_label')) ?></strong>
              <p><?= e(__('auth_apply_performer_desc')) ?></p>
            </div>
          </label>
        </div>

        <!-- Terms & Privacy Agreement -->
        <div class="form-group" style="margin-bottom:1.5rem;">
          <label class="form-check" style="align-items:flex-start;">
            <input type="checkbox" id="terms_agree" name="terms_agree" required checked style="margin-top:0.25rem;">
            <span class="form-check-label" style="padding-inline-start:0.5rem;">
              <?= e(__('auth_terms_agree')) ?>
              (<a href="<?= url('terms.php') ?>" target="_blank" style="color:var(--primary); text-decoration:underline;"><?= e(__('footer_terms')) ?></a>
              &
              <a href="<?= url('privacy.php') ?>" target="_blank" style="color:var(--primary); text-decoration:underline;"><?= e(__('footer_privacy')) ?></a>)
            </span>
          </label>
        </div>

        <!-- Submit CTA -->
        <button type="submit" class="auth-submit-btn">
          <span><?= e(__('auth_btn_register')) ?></span>
          <svg class="auth-submit-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <path d="M16 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path>
            <circle cx="8.5" cy="7" r="4"></circle>
            <line x1="20" y1="8" x2="20" y2="14"></line>
            <line x1="23" y1="11" x2="17" y2="11"></line>
          </svg>
        </button>

      </form>

      <!-- Bottom Prompt: Cross-Link to Login -->
      <div class="auth-footer-prompt">
        <span><?= e(__('auth_have_account')) ?></span>
        <a href="<?= url('auth/login.php') ?>"><?= e(__('auth_login_here')) ?></a>
      </div>

    </div>
  </main>

  <script>
    function togglePasswordVisibility(fieldId, btnEl) {
      var field = document.getElementById(fieldId);
      if (!field) return;
      var isPassword = field.type === 'password';
      field.type = isPassword ? 'text' : 'password';
      if (btnEl) {
        var eyeSvg = btnEl.querySelector('.icon-eye');
        var eyeOffSvg = btnEl.querySelector('.icon-eye-off');
        if (eyeSvg && eyeOffSvg) {
          eyeSvg.style.display = isPassword ? 'none' : 'block';
          eyeOffSvg.style.display = isPassword ? 'block' : 'none';
        }
      }
    }

    function toggleCountryCode(type) {
      var container = document.getElementById('countryCodeContainer');
      if (container) {
        container.style.display = (type === 'passport') ? 'block' : 'none';
      }
    }
  </script>
  <script src="<?= asset_url('js/app.js') ?>"></script>
</body>
</html>
