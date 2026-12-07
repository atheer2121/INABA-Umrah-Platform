<?php
/**
 * INABA (إنابة) — Global Helper Functions
 * Reusable utility functions for localization, URL generation, escaping, CSRF, and auth.
 */

if (!function_exists('__')) {
    /**
     * Retrieve a localized string by key from the active dictionary.
     *
     * @param string $key
     * @param string|null $default
     * @return string
     */
    function __(string $key, ?string $default = null): string
    {
        return Localization::translate($key, $default);
    }
}

if (!function_exists('e')) {
    /**
     * Safely escape HTML entities for output.
     *
     * @param mixed $value
     * @return string
     */
    function e(mixed $value): string
    {
        if ($value === null) {
            return '';
        }
        return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}

if (!function_exists('config')) {
    /**
     * Retrieve configuration values from backend/config/app.php.
     *
     * @param string|null $key
     * @param mixed $default
     * @return mixed
     */
    function config(?string $key = null, mixed $default = null): mixed
    {
        static $cfg = null;
        if ($cfg === null) {
            $cfg = require __DIR__ . '/../config/app.php';
        }
        if ($key === null) {
            return $cfg;
        }
        return $cfg[$key] ?? $default;
    }
}

if (!function_exists('public_path')) {
    /**
     * Get the absolute filesystem path to the public web root directory.
     * Auto-detects Hostinger sibling structure (inaba_app vs public_html) and local XAMPP (website).
     *
     * @param string $subpath Optional subpath to append.
     * @return string
     */
    function public_path(string $subpath = ''): string
    {
        static $resolvedPublic = null;
        if ($resolvedPublic === null) {
            $configured = config('public_path');
            if ($configured && is_dir($configured)) {
                $resolvedPublic = rtrim($configured, '/\\');
            } else {
                $backendRoot = dirname(__DIR__);
                $projectRoot = dirname($backendRoot);
                $siblingPublicHtml = dirname($projectRoot) . DIRECTORY_SEPARATOR . 'public_html';
                $localWebsite = $projectRoot . DIRECTORY_SEPARATOR . 'website';

                if (is_dir($siblingPublicHtml) && basename($projectRoot) === 'inaba_app') {
                    $resolvedPublic = $siblingPublicHtml;
                } elseif (is_dir($localWebsite)) {
                    $resolvedPublic = $localWebsite;
                } elseif (is_dir($siblingPublicHtml)) {
                    $resolvedPublic = $siblingPublicHtml;
                } else {
                    $resolvedPublic = $projectRoot;
                }
            }
        }

        $trimmed = ltrim($subpath, '/\\');
        return $trimmed !== '' ? $resolvedPublic . DIRECTORY_SEPARATOR . str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $trimmed) : $resolvedPublic;
    }
}

if (!function_exists('uploads_path')) {
    /**
     * Get the absolute filesystem path to the uploads directory.
     *
     * @param string $subpath Optional subpath to append.
     * @return string
     */
    function uploads_path(string $subpath = ''): string
    {
        static $resolvedUploads = null;
        if ($resolvedUploads === null) {
            $configured = config('uploads_path');
            if ($configured && is_dir($configured)) {
                $resolvedUploads = rtrim($configured, '/\\');
            } else {
                $resolvedUploads = public_path('uploads');
            }
        }

        $trimmed = ltrim($subpath, '/\\');
        return $trimmed !== '' ? $resolvedUploads . DIRECTORY_SEPARATOR . str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $trimmed) : $resolvedUploads;
    }
}

if (!function_exists('url')) {
    /**
     * Build an application-relative URL.
     *
     * @param string $path
     * @return string
     */
    function url(string $path = ''): string
    {
        $base = rtrim((string)config('base_url', '/INABA-PROJECT/website'), '/');
        $cleanPath = ltrim($path, '/');

        if ($base === '') {
            return '/' . $cleanPath;
        }

        return empty($cleanPath) ? $base . '/' : $base . '/' . $cleanPath;
    }
}

if (!function_exists('asset_url')) {
    /**
     * Build an asset URL relative to the website directory.
     *
     * @param string $path
     * @return string
     */
    function asset_url(string $path = ''): string
    {
        return url($path);
    }
}

if (!function_exists('current_locale')) {
    /**
     * Get the active application locale.
     *
     * @return string
     */
    function current_locale(): string
    {
        return Localization::getLocale();
    }
}

if (!function_exists('current_direction')) {
    /**
     * Get the text direction for the active locale ('rtl' or 'ltr').
     *
     * @return string
     */
    function current_direction(): string
    {
        return Localization::getDirection();
    }
}

if (!function_exists('locale_direction')) {
    /**
     * Get the text direction for a specified locale or active locale ('rtl' or 'ltr').
     *
     * @param string|null $locale
     * @return string
     */
    function locale_direction(?string $locale = null): string
    {
        return Localization::getDirection($locale);
    }
}

if (!function_exists('supported_locales_metadata')) {
    /**
     * Get metadata for all supported locales.
     *
     * @return array
     */
    function supported_locales_metadata(): array
    {
        return Localization::getAllLocaleMetadata();
    }
}

if (!function_exists('switch_lang_url')) {
    /**
     * Generate a safe internal URL to switch the current language while preserving query parameters.
     *
     * @param string $targetLocale
     * @return string
     */
    function switch_lang_url(string $targetLocale): string
    {
        // 1. Whitelist locale strictly to supported locales
        $targetLocale = strtolower(trim($targetLocale));
        if (class_exists('Localization') && method_exists('Localization', 'isSupported')) {
            if (!Localization::isSupported($targetLocale)) {
                $targetLocale = method_exists('Localization', 'getDefaultLocale')
                    ? Localization::getDefaultLocale()
                    : 'ar';
            }
        } elseif (!in_array($targetLocale, ['ar', 'en', 'ur', 'id'], true)) {
            $targetLocale = 'ar';
        }

        // 2. Extract current request URI and strictly resolve internal application path only
        $requestUri = (string)($_SERVER['REQUEST_URI'] ?? '');
        $rawPath = parse_url($requestUri, PHP_URL_PATH);

        if (empty($rawPath) || !is_string($rawPath)) {
            $rawPath = parse_url(url('index.php'), PHP_URL_PATH) ?: '/index.php';
        }

        // Prevent protocol-relative URLs (e.g. "//evil.com") and normalize internal path
        $safePath = '/' . ltrim($rawPath, '/');

        // 3. Extract and parse existing query parameters from REQUEST_URI
        $queryString = parse_url($requestUri, PHP_URL_QUERY);
        $queryParams = [];
        if (!empty($queryString) && is_string($queryString)) {
            parse_str($queryString, $queryParams);
        }

        // Merge with $_GET to guarantee any runtime or rewritten query params are included
        if (!empty($_GET) && is_array($_GET)) {
            $queryParams = array_merge($queryParams, $_GET);
        }

        // 4. Set/replace target locale
        $queryParams['lang'] = $targetLocale;

        // 5. Build safe, URL-encoded query string
        $builtQuery = http_build_query($queryParams);

        return e($safePath . ($builtQuery !== '' ? '?' . $builtQuery : ''));
    }
}

if (!function_exists('csrf_token')) {
    /**
     * Retrieve the current CSRF token string.
     *
     * @return string
     */
    function csrf_token(): string
    {
        return Csrf::getToken();
    }
}

if (!function_exists('csrf_field')) {
    /**
     * Render a hidden HTML CSRF input field.
     *
     * @return string
     */
    function csrf_field(): string
    {
        return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
    }
}

if (!function_exists('verify_csrf')) {
    /**
     * Verify incoming CSRF token from POST request.
     *
     * @return bool
     */
    function verify_csrf(): bool
    {
        $token = $_POST['csrf_token'] ?? null;
        return Csrf::validate($token);
    }
}

if (!function_exists('auth_check')) {
    /**
     * Check if user is currently authenticated.
     *
     * @return bool
     */
    function auth_check(): bool
    {
        return Auth::check();
    }
}

if (!function_exists('auth_user')) {
    /**
     * Get authenticated user database record.
     *
     * @return array|null
     */
    function auth_user(): ?array
    {
        return Auth::user();
    }
}

if (!function_exists('auth_id')) {
    /**
     * Get authenticated user ID.
     *
     * @return int|null
     */
    function auth_id(): ?int
    {
        return Auth::id();
    }
}

if (!function_exists('auth_name')) {
    /**
     * Get authenticated user's full name from session.
     *
     * @return string|null
     */
    function auth_name(): ?string
    {
        return Auth::name();
    }
}

if (!function_exists('auth_roles')) {
    /**
     * Get array of granted role names for current user.
     *
     * @return array
     */
    function auth_roles(): array
    {
        return Auth::roles();
    }
}

if (!function_exists('auth_has_role')) {
    /**
     * Check if authenticated user possesses a specific role.
     *
     * @param string $role
     * @return bool
     */
    function auth_has_role(string $role): bool
    {
        return Auth::hasRole($role);
    }
}

if (!function_exists('role_display_name')) {
    /**
     * Get localized display name for a technical role name.
     *
     * @param string $role
     * @return string
     */
    function role_display_name(string $role): string
    {
        return __('role_' . trim($role), $role);
    }
}

if (!function_exists('request_status_name')) {
    /**
     * Get localized display label for a technical request status.
     *
     * @param string $status
     * @return string
     */
    function request_status_name(string $status): string
    {
        return __('status_' . trim($status), $status);
    }
}

if (!function_exists('request_status_badge_class')) {
    /**
     * Get CSS badge class for a technical request status.
     *
     * @param string $status
     * @return string
     */
    function request_status_badge_class(string $status): string
    {
        return match (trim($status)) {
            'new'                  => 'badge-info',
            'under_review'         => 'badge-warning',
            'needs_update'         => 'badge-danger',
            'approved'             => 'badge-primary',
            'performer_assigned'   => 'badge-primary',
            'in_progress'          => 'badge-success',
            'documentation_review' => 'badge-warning',
            'completed'            => 'badge-success',
            'rejected'             => 'badge-danger',
            'cancelled'            => 'badge-secondary',
            default                => 'badge-secondary',
        };
    }
}

if (!function_exists('request_status_explanation')) {
    /**
     * Get concise, localized explanatory summary for a request status.
     *
     * @param string $status
     * @return string
     */
    function request_status_explanation(string $status): string
    {
        return __('req_status_desc_' . trim($status), '');
    }
}

if (!function_exists('request_next_stage_label')) {
    /**
     * Get concise, localized next-stage preview label for a request status.
     *
     * @param string $status
     * @return string
     */
    function request_next_stage_label(string $status): string
    {
        return __('req_next_stage_' . trim($status), '');
    }
}

if (!function_exists('payment_status_name')) {
    /**
     * Get localized display label for payment status.
     *
     * @param string $status
     * @return string
     */
    function payment_status_name(string $status): string
    {
        return __('payment_status_' . trim($status), $status);
    }
}

if (!function_exists('payment_status_badge_class')) {
    /**
     * Get CSS badge class for payment status.
     *
     * @param string $status
     * @return string
     */
    function payment_status_badge_class(string $status): string
    {
        return match (trim($status)) {
            'paid_held_in_escrow'   => 'badge-primary',
            'released_to_performer' => 'badge-success',
            'refunded'              => 'badge-warning',
            'pending'               => 'badge-secondary',
            default                 => 'badge-secondary',
        };
    }
}

if (!function_exists('payment_method_name')) {
    /**
     * Get localized display label for payment method.
     *
     * @param string $method
     * @return string
     */
    function payment_method_name(string $method): string
    {
        return __('payment_method_' . trim($method), $method);
    }
}

if (!function_exists('beneficiary_condition_name')) {
    /**
     * Get localized label for beneficiary condition type.
     *
     * @param string $condition
     * @return string
     */
    function beneficiary_condition_name(string $condition): string
    {
        return __('beneficiary_condition_' . trim($condition), $condition);
    }
}

if (!function_exists('relationship_name')) {
    /**
     * Get localized label for relationship to beneficiary.
     *
     * @param string $rel
     * @return string
     */
    function relationship_name(string $rel): string
    {
        $raw = trim($rel);
        if ($raw === '') {
            return '';
        }

        // Clean prefix if already present
        $clean = (string)preg_replace('/^(relationship_|req_rel_)/', '', $raw);

        // 1. Try primary canonical key
        $key = 'relationship_' . $clean;
        $label = __($key);
        if ($label !== $key) {
            return $label;
        }

        // 2. Try alternative key
        $altKey = 'req_rel_' . $clean;
        $altLabel = __($altKey);
        if ($altLabel !== $altKey) {
            return $altLabel;
        }

        // Natural fallbacks for known database enum values
        return match ($clean) {
            'son_daughter'   => __('req_rel_son_daughter', 'ابن / ابنة'),
            'brother_sister' => __('req_rel_brother_sister', 'أخ / أخت'),
            'parent'         => __('req_rel_parent', 'والد / والدة'),
            'spouse'         => __('req_rel_spouse', 'زوج / زوجة'),
            'relative'       => __('req_rel_relative', 'قريب'),
            'agent'          => __('req_rel_agent', 'وكيل شرعي'),
            'father'         => __('relationship_father', 'أب'),
            'mother'         => __('relationship_mother', 'أم'),
            'husband'        => __('relationship_husband', 'زوج'),
            'wife'           => __('relationship_wife', 'زوجة'),
            default          => $raw,
        };
    }
}

if (!function_exists('identity_type_name')) {
    /**
     * Get localized display label for user identity type.
     *
     * @param string|null $type
     * @return string
     */
    function identity_type_name(?string $type): string
    {
        $raw = trim((string)$type);
        if ($raw === '') {
            return '';
        }

        $clean = (string)preg_replace('/^id_type_/', '', $raw);
        $key = 'id_type_' . $clean;
        $label = __($key);
        if ($label !== $key) {
            return $label;
        }

        return match ($clean) {
            'national_id' => __('id_type_national_id', 'هوية وطنية'),
            'iqama'       => __('id_type_iqama', 'إقامة'),
            'passport'    => __('id_type_passport', 'جواز سفر'),
            default       => $raw,
        };
    }
}

if (!function_exists('preferred_period_name')) {
    /**
     * Get localized label for preferred period.
     *
     * @param string $period
     * @return string
     */
    function preferred_period_name(string $period): string
    {
        $raw = trim($period);
        if ($raw === '') {
            return '';
        }
        $clean = (string)preg_replace('/^(period_|req_period_)/', '', $raw);

        $key = 'period_' . $clean;
        $label = __($key);
        if ($label !== $key) {
            return $label;
        }

        $reqKey = 'req_period_' . $clean;
        $reqLabel = __($reqKey);
        if ($reqLabel !== $reqKey) {
            return $reqLabel;
        }

        return match ($clean) {
            'asap'          => __('period_asap', 'في أقرب وقت متاح'),
            'this_week'     => __('period_this_week', 'خلال هذا الأسبوع'),
            'this_month'    => __('period_this_month', 'خلال هذا الشهر'),
            'next_month'    => __('period_next_month', 'الشهر القادم'),
            'ramadan'       => __('period_ramadan', 'شهر رمضان المبارك'),
            'rajab_shaban'  => __('period_rajab_shaban', 'رجب / شعبان'),
            'urgent'        => __('period_urgent', 'عاجل (أقرب موعد متاح)'),
            default         => $raw,
        };
    }
}

if (!function_exists('format_localized_date')) {
    /**
     * Format a date string (YYYY-MM-DD) according to the current or requested locale.
     * Pure PHP implementation ensuring 100% reliable behavior across all platforms without ext-intl.
     *
     * @param string|null $dateStr Date string (e.g. '2026-11-20')
     * @param string|null $locale Active locale ('ar', 'en', 'id', 'ur')
     * @param bool $includeDayName Whether to prepend the localized day name
     * @return string Localized formatted date
     */
    function format_localized_date(?string $dateStr, ?string $locale = null, bool $includeDayName = true): string
    {
        $raw = trim((string)$dateStr);
        if ($raw === '' || !preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $raw, $matches)) {
            return '';
        }

        $year = (int)$matches[1];
        $month = (int)$matches[2];
        $day = (int)$matches[3];

        if (!checkdate($month, $day, $year)) {
            return $raw;
        }

        $locale = $locale ?? (function_exists('current_locale') ? current_locale() : 'ar');
        $locale = strtolower(trim($locale));

        $tz = new DateTimeZone(function_exists('config') ? (config('timezone', 'Asia/Riyadh') ?? 'Asia/Riyadh') : 'Asia/Riyadh');
        $dt = new DateTime("{$year}-{$month}-{$day}", $tz);
        $dayOfWeek = (int)$dt->format('w'); // 0 (Sun) to 6 (Sat)

        $days = [
            'ar' => ['الأحد', 'الإثنين', 'الثلاثاء', 'الأربعاء', 'الخميس', 'الجمعة', 'السبت'],
            'en' => ['Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'],
            'id' => ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'],
            'ur' => ['اتوار', 'پیر', 'منگل', 'بدھ', 'جمعرات', 'جمعہ', 'ہفتہ'],
        ];

        $months = [
            'ar' => [1 => 'يناير', 'فبراير', 'مارس', 'أبريل', 'مايو', 'يونيو', 'يوليو', 'أغسطس', 'سبتمبر', 'أكتوبر', 'نوفمبر', 'ديسمبر'],
            'en' => [1 => 'January', 'February', 'March', 'April', 'May', 'June', 'July', 'August', 'September', 'October', 'November', 'December'],
            'id' => [1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'],
            'ur' => [1 => 'جنوری', 'فروری', 'مارچ', 'اپریل', 'مئی', 'جون', 'جولائی', 'اگست', 'ستمبر', 'اکتوبر', 'نومبر', 'دسمبر'],
        ];

        $dayName = ($days[$locale] ?? $days['ar'])[$dayOfWeek] ?? '';
        $monthName = ($months[$locale] ?? $months['ar'])[$month] ?? '';

        if ($locale === 'en') {
            $formatted = "{$monthName} {$day}, {$year}";
            return $includeDayName ? "{$dayName}, {$formatted}" : $formatted;
        }

        if ($locale === 'id') {
            $formatted = "{$day} {$monthName} {$year}";
            return $includeDayName ? "{$dayName}, {$formatted}" : $formatted;
        }

        if ($locale === 'ur') {
            $formatted = "{$day} {$monthName} {$year}";
            return $includeDayName ? "{$dayName}، {$formatted}" : $formatted;
        }

        // Default 'ar'
        $formatted = "{$day} {$monthName} {$year}";
        return $includeDayName ? "{$dayName}، {$formatted}" : $formatted;
    }
}

if (!function_exists('preferred_execution_display')) {
    /**
     * Get localized display string for preferred Umrah execution timing.
     * Prioritizes exact preferred_date if present, otherwise gracefully falls back to preferred_period.
     *
     * @param string|null $preferredDate
     * @param string|null $preferredPeriod
     * @param string|null $locale
     * @return string
     */
    function preferred_execution_display(?string $preferredDate, ?string $preferredPeriod = null, ?string $locale = null): string
    {
        $date = trim((string)$preferredDate);
        if ($date !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
            $formatted = format_localized_date($date, $locale);
            if ($formatted !== '') {
                return $formatted;
            }
        }

        $period = trim((string)$preferredPeriod);
        if ($period !== '') {
            return preferred_period_name($period);
        }

        return '';
    }
}

if (!function_exists('canonical_umrah_step_name')) {
    /**
     * Get the canonical Umrah step label by step order (1 to 4).
     *
     * @param int|string $order
     * @return string
     */
    function canonical_umrah_step_name(int|string $order): string
    {
        return match ((int)$order) {
            1 => __('step_1_name'),
            2 => __('step_2_name'),
            3 => __('step_3_name'),
            4 => __('step_4_name'),
            default => '',
        };
    }
}

if (!function_exists('umrah_step_status_name')) {
    /**
     * Get localized display label for Umrah ritual step progress status (request_step_progress.step_status).
     *
     * @param string $status
     * @return string
     */
    function umrah_step_status_name(string $status): string
    {
        return match (trim($status)) {
            'pending'   => __('umrah_step_status_pending', 'بانتظار التنفيذ'),
            'active'    => __('umrah_step_status_active', 'قيد التنفيذ'),
            'completed' => __('umrah_step_status_completed', 'مكتملة'),
            default     => __('umrah_step_status_' . trim($status), $status),
        };
    }
}

if (!function_exists('umrah_step_status_badge_class')) {
    /**
     * Get CSS badge/pill class for Umrah ritual step progress status.
     *
     * @param string $status
     * @return string
     */
    function umrah_step_status_badge_class(string $status): string
    {
        return match (trim($status)) {
            'active'    => 'perf-status-in_progress',
            'completed' => 'perf-status-completed',
            'pending'   => 'perf-status-assigned',
            default     => 'perf-status-assigned',
        };
    }
}

if (!function_exists('performer_application_status_name')) {
    /**
     * Get localized display label for performer application status.
     *
     * @param string $status
     * @return string
     */
    function performer_application_status_name(string $status): string
    {
        return __('performer_status_' . trim($status), $status);
    }
}

if (!function_exists('performer_application_status_badge_class')) {
    /**
     * Get CSS badge class for performer application status.
     *
     * @param string $status
     * @return string
     */
    function performer_application_status_badge_class(string $status): string
    {
        return match (trim($status)) {
            'approved'       => 'badge-success',
            'rejected'       => 'badge-danger',
            'suspended'      => 'badge-warning',
            'pending_review' => 'badge-info',
            default          => 'badge-info',
        };
    }
}

if (!function_exists('country_name_by_code')) {
    /**
     * Map ISO Alpha-3 country code to localized name or return sanitized code.
     * Supports all four production locales: ar, en, ur, id.
     *
     * @param string|null $code
     * @return string
     */
    function country_name_by_code(?string $code): string
    {
        $clean = strtoupper(trim((string)$code));
        if ($clean === '') {
            return '—';
        }

        $loc = current_locale();
        $map = [
            'SAU' => [
                'ar' => 'السعودية',
                'en' => 'Saudi Arabia',
                'ur' => 'سعودی عرب',
                'id' => 'Arab Saudi',
            ],
            'EGY' => [
                'ar' => 'مصر',
                'en' => 'Egypt',
                'ur' => 'مصر',
                'id' => 'Mesir',
            ],
            'KWT' => [
                'ar' => 'الكويت',
                'en' => 'Kuwait',
                'ur' => 'کویت',
                'id' => 'Kuwait',
            ],
            'ARE' => [
                'ar' => 'الإمارات',
                'en' => 'United Arab Emirates',
                'ur' => 'متحدہ عرب امارات',
                'id' => 'Uni Emirat Arab',
            ],
            'QAT' => [
                'ar' => 'قطر',
                'en' => 'Qatar',
                'ur' => 'قطر',
                'id' => 'Qatar',
            ],
            'BHR' => [
                'ar' => 'البحرين',
                'en' => 'Bahrain',
                'ur' => 'بحرین',
                'id' => 'Bahrain',
            ],
            'OMN' => [
                'ar' => 'عُمان',
                'en' => 'Oman',
                'ur' => 'عمان',
                'id' => 'Oman',
            ],
            'JOR' => [
                'ar' => 'الأردن',
                'en' => 'Jordan',
                'ur' => 'اردن',
                'id' => 'Yordania',
            ],
            'YEM' => [
                'ar' => 'اليمن',
                'en' => 'Yemen',
                'ur' => 'یمن',
                'id' => 'Yaman',
            ],
            'IRQ' => [
                'ar' => 'العراق',
                'en' => 'Iraq',
                'ur' => 'عراق',
                'id' => 'Irak',
            ],
            'PAK' => [
                'ar' => 'باكستان',
                'en' => 'Pakistan',
                'ur' => 'پاکستان',
                'id' => 'Pakistan',
            ],
            'IND' => [
                'ar' => 'الهند',
                'en' => 'India',
                'ur' => 'بھارت',
                'id' => 'India',
            ],
            'IDN' => [
                'ar' => 'إندونيسيا',
                'en' => 'Indonesia',
                'ur' => 'انڈونیشیا',
                'id' => 'Indonesia',
            ],
            'MYS' => [
                'ar' => 'ماليزيا',
                'en' => 'Malaysia',
                'ur' => 'ملائیشیا',
                'id' => 'Malaysia',
            ],
            'TUR' => [
                'ar' => 'تركيا',
                'en' => 'Turkey',
                'ur' => 'ترکی',
                'id' => 'Turki',
            ],
            'SYR' => [
                'ar' => 'سوريا',
                'en' => 'Syria',
                'ur' => 'شام',
                'id' => 'Suriah',
            ],
            'LBN' => [
                'ar' => 'لبنان',
                'en' => 'Lebanon',
                'ur' => 'لبنان',
                'id' => 'Lebanon',
            ],
            'MAR' => [
                'ar' => 'المغرب',
                'en' => 'Morocco',
                'ur' => 'مراکش',
                'id' => 'Maroko',
            ],
            'DZA' => [
                'ar' => 'الجزائر',
                'en' => 'Algeria',
                'ur' => 'الجیریا',
                'id' => 'Aljazair',
            ],
            'TUN' => [
                'ar' => 'تونس',
                'en' => 'Tunisia',
                'ur' => 'تیونس',
                'id' => 'Tunisia',
            ],
            'SDN' => [
                'ar' => 'السودان',
                'en' => 'Sudan',
                'ur' => 'سوڈان',
                'id' => 'Sudan',
            ],
        ];

        if (isset($map[$clean])) {
            return $map[$clean][$loc] ?? $map[$clean]['en'] ?? $clean;
        }

        return $clean;
    }
}

if (!function_exists('performer_document_type_name')) {
    /**
     * Get localized display label for performer document type.
     *
     * @param string $type
     * @return string
     */
    function performer_document_type_name(string $type): string
    {
        return match (trim($type)) {
            'identity_proof'      => __('admin_perf_doc_type_identity_proof', 'إثبات الهوية الوطنية / الإقامة'),
            'supporting_document' => __('admin_perf_doc_type_supporting_document', 'مستند أو شهادة داعمة'),
            'other'               => __('admin_perf_doc_type_other', 'وثيقة أخرى'),
            default               => __('admin_perf_doc_type_other', 'وثيقة'),
        };
    }
}

if (!function_exists('request_document_type_name')) {
    /**
     * Get localized display label for Umrah request supporting document type.
     *
     * @param string $type
     * @return string
     */
    function request_document_type_name(string $type): string
    {
        return match (trim($type)) {
            'death_certificate' => __('admin_req_doc_type_death_cert', 'شهادة الوفاة'),
            'medical_report'    => __('admin_req_doc_type_medical', 'تقرير طبي يثبت العجز'),
            'beneficiary_id'    => __('admin_req_doc_type_id', 'إثبات هوية المستفيد'),
            'other'             => __('admin_req_doc_type_other', 'مستند إضافي / آخر'),
            default             => __('admin_req_doc_type_other', 'مستند داعم'),
        };
    }
}

if (!function_exists('request_document_status_name')) {
    /**
     * Get localized display label for request document verification status.
     * Schema: verification_status ENUM('pending', 'approved', 'rejected')
     *
     * @param string $status
     * @return string
     */
    function request_document_status_name(string $status): string
    {
        return match (trim($status)) {
            'pending'  => __('doc_status_pending', 'قيد المراجعة'),
            'approved' => __('doc_status_approved', 'معتمد'),
            'rejected' => __('doc_status_rejected', 'مرفوض'),
            default    => __('doc_status_' . trim($status), $status),
        };
    }
}

if (!function_exists('request_document_status_badge_class')) {
    /**
     * Get CSS badge class for request document verification status.
     *
     * @param string $status
     * @return string
     */
    function request_document_status_badge_class(string $status): string
    {
        return match (trim($status)) {
            'approved' => 'badge-success',
            'rejected' => 'badge-danger',
            'pending'  => 'badge-warning',
            default    => 'badge-secondary',
        };
    }
}

if (!function_exists('account_status_name')) {
    /**
     * Get localized display label for user account status.
     *
     * @param string $status
     * @return string
     */
    function account_status_name(string $status): string
    {
        return match (trim($status)) {
            'active'    => __('account_status_active', 'نشط'),
            'suspended' => __('account_status_suspended', 'موقوف'),
            'pending'   => __('account_status_pending', 'قيد المراجعة'),
            default     => __('account_status_' . trim($status), $status),
        };
    }
}

if (!function_exists('account_status_badge_class')) {
    /**
     * Get CSS badge class for user account status.
     *
     * @param string $status
     * @return string
     */
    function account_status_badge_class(string $status): string
    {
        return match (trim($status)) {
            'active'    => 'badge-success',
            'suspended' => 'badge-danger',
            'pending'   => 'badge-warning',
            default     => 'badge-secondary',
        };
    }
}

if (!function_exists('assignment_status_name')) {
    /**
     * Get localized display label for technical assignment status.
     *
     * @param string $status
     * @return string
     */
    function assignment_status_name(string $status): string
    {
        return match (trim($status)) {
            'assigned'    => __('admin_assign_status_assigned', 'بانتظار الاستجابة'),
            'accepted'    => __('admin_assign_status_accepted', 'مقبولة'),
            'declined'    => __('admin_assign_status_declined', 'مرفوضة من المؤدي'),
            'in_progress' => __('admin_assign_status_in_progress', 'قيد التنفيذ'),
            'completed'   => __('admin_assign_status_completed', 'مكتملة'),
            'reassigned'  => __('admin_assign_status_reassigned', 'أعيد إسنادها'),
            'cancelled'   => __('admin_assign_status_cancelled', 'ملغاة'),
            default       => __('admin_assign_status_' . trim($status), $status),
        };
    }
}

if (!function_exists('assignment_status_badge_class')) {
    /**
     * Get CSS badge class for technical assignment status.
     *
     * @param string $status
     * @return string
     */
    function assignment_status_badge_class(string $status): string
    {
        return match (trim($status)) {
            'assigned'    => 'badge-warning',
            'accepted'    => 'badge-info',
            'declined'    => 'badge-danger',
            'in_progress' => 'badge-info',
            'completed'   => 'badge-success',
            'reassigned'  => 'badge-secondary',
            'cancelled'   => 'badge-danger',
            default       => 'badge-secondary',
        };
    }
}

if (!function_exists('payment_status_name')) {
    /**
     * Get localized display label for payment status.
     *
     * @param string $status
     * @return string
     */
    function payment_status_name(string $status): string
    {
        return match (trim($status)) {
            'pending'               => __('payment_status_pending', 'بانتظار السداد'),
            'paid_held_in_escrow'   => __('payment_status_paid_held_in_escrow', 'محتجزة في الضمان'),
            'released_to_performer' => __('payment_status_released_to_performer', 'محررة للمؤدي'),
            'refunded'              => __('payment_status_refunded', 'مستردة'),
            default                 => __('payment_status_' . trim($status), $status),
        };
    }
}

if (!function_exists('payment_status_badge_class')) {
    /**
     * Get CSS badge class for payment status.
     *
     * @param string $status
     * @return string
     */
    function payment_status_badge_class(string $status): string
    {
        return match (trim($status)) {
            'pending'               => 'badge-warning',
            'paid_held_in_escrow'   => 'badge-success',
            'released_to_performer' => 'badge-info',
            'refunded'              => 'badge-danger',
            default                 => 'badge-secondary',
        };
    }
}

if (!function_exists('payment_method_name')) {
    /**
     * Get localized display label for payment method.
     *
     * @param string $method
     * @return string
     */
    function payment_method_name(string $method): string
    {
        return match (trim($method)) {
            'card_simulation' => __('payment_method_card_simulation', 'محاكاة بطاقة بنكية'),
            'bank_transfer'   => __('payment_method_bank_transfer', 'تحويل بنكي'),
            default           => __('payment_method_' . trim($method), $method),
        };
    }
}

if (!function_exists('notification_type_name')) {
    /**
     * Get localized display label for notification type enum.
     *
     * @param string $type
     * @return string
     */
    function notification_type_name(string $type): string
    {
        return match (trim($type)) {
            'status_update'   => __('admin_notif_type_status_update', 'تحديث حالة'),
            'assignment'      => __('admin_notif_type_assignment', 'إسناد'),
            'document_review' => __('admin_notif_type_document_review', 'مراجعة مستند'),
            'system'          => __('admin_notif_type_system', 'النظام'),
            default           => ucfirst(str_replace('_', ' ', trim($type))),
        };
    }
}

if (!function_exists('notification_type_badge_class')) {
    /**
     * Get CSS badge class for notification type.
     *
     * @param string $type
     * @return string
     */
    function notification_type_badge_class(string $type): string
    {
        return match (trim($type)) {
            'status_update'   => 'badge-notif-status',
            'assignment'      => 'badge-notif-assignment',
            'document_review' => 'badge-notif-doc',
            'system'          => 'badge-notif-system',
            default           => 'badge-secondary',
        };
    }
}

if (!function_exists('notification_read_status_name')) {
    /**
     * Get localized display label for recipient read state.
     *
     * @param bool|int $isRead
     * @return string
     */
    function notification_read_status_name(bool|int $isRead): string
    {
        return ((int)$isRead === 1)
            ? __('admin_notif_read', 'مقروء')
            : __('admin_notif_unread', 'غير مقروء');
    }
}

if (!function_exists('notification_read_status_badge_class')) {
    /**
     * Get CSS badge class for recipient read state.
     *
     * @param bool|int $isRead
     * @return string
     */
    function notification_read_status_badge_class(bool|int $isRead): string
    {
        return ((int)$isRead === 1) ? 'badge-notif-read' : 'badge-notif-unread';
    }
}

if (!function_exists('audit_action_name')) {
    /**
     * Get human-readable localized label for known audit action codes.
     * Safely falls back to formatted readable representation for unknown codes.
     *
     * @param string $actionType
     * @return string
     */
    function audit_action_name(string $actionType): string
    {
        return match (trim($actionType)) {
            'seed_initialization'          => __('admin_audit_act_seed', 'تهيئة البيانات الأولية'),
            'update_user_status'           => __('admin_audit_act_update_user_status', 'تحديث حالة الحساب'),
            'add_user_role'                => __('admin_audit_act_add_user_role', 'منح دور للمستخدم'),
            'remove_user_role'             => __('admin_audit_act_remove_user_role', 'سحب دور من المستخدم'),
            'admin_permanently_delete_user',
            'delete_user',
            'admin_delete_user'            => __('admin_audit_act_perm_delete', 'حذف حساب نهائياً'),
            'approve_performer',
            'admin_approve_performer',
            'approve_performer_application'=> __('admin_audit_act_approve_performer', 'اعتماد مؤدي عمرة'),
            'reject_performer',
            'admin_reject_performer',
            'reject_performer_application' => __('admin_audit_act_reject_performer', 'رفض طلب مؤدي'),
            'suspend_performer',
            'admin_suspend_performer'      => __('admin_audit_act_suspend_performer', 'إيقاف حساب مؤدي'),
            'reinstate_performer',
            'admin_reinstate_performer',
            'reactivate_performer'         => __('admin_audit_act_reinstate_performer', 'إعادة تفعيل مؤدي'),
            'start_review',
            'admin_start_request_review'   => __('admin_audit_act_start_review', 'بدء مراجعة الطلب'),
            'approve_request',
            'admin_approve_umrah_request'  => __('admin_audit_act_approve_request', 'اعتماد طلب العمرة'),
            'reject_request',
            'admin_reject_umrah_request'   => __('admin_audit_act_reject_request', 'رفض طلب العمرة'),
            'request_update',
            'admin_request_update'         => __('admin_audit_act_request_update', 'طلب استكمال بيانات'),
            'admin_update_request_status'  => __('admin_audit_act_update_request_status', 'تحديث حالة طلب العمرة'),
            'create_assignment',
            'admin_create_assignment'      => __('admin_audit_act_create_assignment', 'إنشاء إسناد لمؤدي'),
            'reassign_assignment',
            'admin_reassign_assignment',
            'admin_reassign_request'       => __('admin_audit_act_reassign_assignment', 'إعادة إسناد الطلب'),
            'performer_accept_assignment'  => __('admin_audit_act_accept_assignment', 'قبول الإسناد من المؤدي'),
            'performer_decline_assignment' => __('admin_audit_act_decline_assignment', 'الاعتذار عن الإسناد'),
            'performer_start_execution'    => __('admin_audit_act_start_execution', 'بدء تنفيذ المناسك ميدانياً'),
            'performer_start_step'         => __('admin_audit_act_start_step', 'بدء ركن من مناسك العمرة'),
            'performer_upload_evidence',
            'performer_upload_step_evidence'=> __('admin_audit_act_upload_evidence', 'رفع المؤدي دليل توثيق'),
            'performer_replace_rejected_evidence' => __('admin_audit_act_replace_rejected_evidence', 'استبدال المؤدي دليلاً مرفوضاً'),
            'performer_complete_step'      => __('admin_audit_act_complete_step', 'اكتمال ركن من مناسك العمرة'),
            'performer_submit_documentation_review' => __('admin_audit_act_submit_doc_review', 'إرسال توثيق المناسك للمراجعة'),
            'admin_verify_umrah_step'      => __('admin_audit_act_verify_umrah_step', 'تدقيق ركن من مناسك العمرة'),
            'admin_verify_step_evidence',
            'admin_reject_step_evidence'   => __('admin_audit_act_verify_step_evidence', 'مراجعة وتدقيق إثبات الركن'),
            'admin_approve_completion_and_issue_certificate' => __('admin_audit_act_approve_cert', 'اعتماد إتمام العمرة وإصدار الشهادة'),
            'admin_confirm_bank_transfer'  => __('admin_audit_act_confirm_bank_transfer', 'تأكيد الحوالة البنكية وحجز الضمان'),
            default                        => ucwords(str_replace('_', ' ', trim($actionType))),
        };
    }
}

if (!function_exists('audit_target_entity_name')) {
    /**
     * Get human-readable localized label for audit target entities.
     *
     * @param string $entity
     * @return string
     */
    function audit_target_entity_name(string $entity): string
    {
        return match (trim($entity)) {
            'users'                   => __('admin_audit_ent_users', 'المستخدمون'),
            'performer_profiles'      => __('admin_audit_ent_performer_profiles', 'ملفات المؤدين'),
            'umrah_requests'          => __('admin_audit_ent_umrah_requests', 'طلبات العمرة'),
            'request_assignments',
            'assignments'             => __('admin_audit_ent_assignments', 'إسنادات العمرة'),
            'request_step_progress'   => __('admin_audit_ent_step_progress', 'مراحل ومناسك العمرة'),
            'step_evidences',
            'evidence',
            'evidences'               => __('admin_audit_ent_step_evidences', 'أدلة وإثباتات التوثيق'),
            'payments'                => __('admin_audit_ent_payments', 'المدفوعات'),
            'completion_certificates',
            'certificates'            => __('admin_audit_ent_certificates', 'شهادات الإنجاز'),
            'database'                => __('admin_audit_ent_database', 'قاعدة البيانات'),
            default                   => ucfirst(str_replace('_', ' ', trim($entity))),
        };
    }
}

if (!function_exists('audit_role_snapshot_name')) {
    /**
     * Get localized label for historical actor role snapshot.
     *
     * @param string|null $role
     * @return string
     */
    function audit_role_snapshot_name(?string $role): string
    {
        if (empty($role)) {
            return __('admin_audit_not_available', 'غير متوفر');
        }

        return match (trim($role)) {
            'admin'      => __('admin_role_administrator', 'مدير النظام'),
            'supervisor' => __('admin_role_supervisor', 'المشرف / المراجع'),
            'performer'  => __('admin_role_performer', 'مؤدي العمرة'),
            'requester'  => __('admin_role_requester', 'مقدم الطلب'),
            default      => ucfirst(trim($role)),
        };
    }
}

if (!function_exists('format_datetime')) {
    /**
     * Format an absolute timestamp for display, converting canonical UTC to Asia/Riyadh.
     *
     * @param mixed $value Timestamp string, integer epoch, or null
     * @param string $format PHP date format (default: 'Y-m-d H:i')
     * @param string $fallback Fallback string if value is null or empty
     * @param string $sourceTz Assumed source timezone for offset-less values (default: 'UTC')
     * @param string $targetTz Display timezone (default: 'Asia/Riyadh')
     * @return string
     */
    function format_datetime(
        mixed $value,
        string $format = 'Y-m-d H:i',
        string $fallback = '',
        string $sourceTz = 'UTC',
        string $targetTz = 'Asia/Riyadh'
    ): string {
        if (class_exists('DateHelper')) {
            return DateHelper::format($value, $format, $fallback, $sourceTz, $targetTz);
        }
        if (empty($value)) {
            return $fallback;
        }
        $ts = is_numeric($value) ? (int)$value : strtotime($value);
        return $ts ? date($format, $ts) : $fallback;
    }
}

if (!function_exists('format_local_datetime')) {
    /**
     * Format a timestamp value known to already represent local Asia/Riyadh time.
     * Guarantees zero conversion or time shift.
     *
     * @param mixed $value
     * @param string $format (default: 'Y-m-d H:i')
     * @param string $fallback
     * @return string
     */
    function format_local_datetime(
        mixed $value,
        string $format = 'Y-m-d H:i',
        string $fallback = ''
    ): string {
        if (class_exists('DateHelper')) {
            return DateHelper::formatLocal($value, $format, $fallback);
        }
        if (empty($value)) {
            return $fallback;
        }
        $ts = is_numeric($value) ? (int)$value : strtotime($value);
        return $ts ? date($format, $ts) : $fallback;
    }
}

if (!function_exists('format_date')) {
    /**
     * Format the date portion of a datetime or calendar date.
     * Preserves calendar date strings (YYYY-MM-DD) without timezone shifting.
     *
     * @param mixed $value
     * @param string $format (default: 'Y-m-d')
     * @param string $fallback
     * @return string
     */
    function format_date(
        mixed $value,
        string $format = 'Y-m-d',
        string $fallback = ''
    ): string {
        return format_datetime($value, $format, $fallback);
    }
}

if (!function_exists('format_time')) {
    /**
     * Format the time portion of an absolute timestamp in Asia/Riyadh.
     *
     * @param mixed $value
     * @param string $format (default: 'H:i')
     * @param string $fallback
     * @return string
     */
    function format_time(
        mixed $value,
        string $format = 'H:i',
        string $fallback = ''
    ): string {
        return format_datetime($value, $format, $fallback);
    }
}

if (!function_exists('format_relative_time')) {
    /**
     * Format a timestamp into a friendly, localized relative time string (e.g. "منذ 5 دقائق").
     * Timezone-safe: accurately measures time elapsed against the canonical UTC instant.
     *
     * @param string|int|null $timestamp
     * @return string
     */
    function format_relative_time(string|int|null $timestamp): string
    {
        if (empty($timestamp)) {
            return '';
        }

        if (class_exists('DateHelper')) {
            return DateHelper::formatRelative($timestamp);
        }

        $time = is_numeric($timestamp) ? (int)$timestamp : strtotime($timestamp);
        if (!$time) {
            return '';
        }

        $diff = time() - $time;
        if ($diff < 0) {
            $diff = 0;
        }

        if ($diff < 60) {
            return __('time_just_now', 'الآن');
        }

        $minutes = (int)floor($diff / 60);
        if ($minutes < 60) {
            if ($minutes === 1) {
                return __('time_minute_ago', 'منذ دقيقة');
            }
            return str_replace(':count', (string)$minutes, __('time_minutes_ago', 'منذ :count دقيقة'));
        }

        $hours = (int)floor($diff / 3600);
        if ($hours < 24) {
            if ($hours === 1) {
                return __('time_hour_ago', 'منذ ساعة');
            }
            return str_replace(':count', (string)$hours, __('time_hours_ago', 'منذ :count ساعة'));
        }

        $days = (int)floor($diff / 86400);
        if ($days === 1) {
            return __('time_yesterday', 'أمس');
        }
        if ($days < 7) {
            return str_replace(':count', (string)$days, __('time_days_ago', 'منذ :count يوم'));
        }

        return date('Y-m-d H:i', $time);
    }
}

if (!function_exists('format_iso_utc')) {
    /**
     * Format a database timestamp into ISO 8601 UTC with 'Z' suffix (e.g. "2026-11-08T22:00:00Z")
     * for mobile REST API responses. Ensures mobile clients parse as UTC without local skew.
     *
     * @param mixed $value
     * @param string|null $sourceTz (default: 'UTC')
     * @return string
     */
    function format_iso_utc(mixed $value, ?string $sourceTz = null): string
    {
        if (class_exists('DateHelper')) {
            return DateHelper::toIsoUtc($value, $sourceTz);
        }
        if (empty($value)) {
            return '';
        }
        $ts = is_numeric($value) ? (int)$value : strtotime($value);
        return $ts ? gmdate('Y-m-d\TH:i:s\Z', $ts) : (string)$value;
    }
}

if (!function_exists('current_user_profile_url')) {
    /**
     * Resolves the role-appropriate personal profile URL for the authenticated user.
     * Guarantees strict role isolation:
     * - Admin -> website/admin/profile/index.php (Admin shell personal profile)
     * - Performer -> website/performer/profile.php (Performer shell personal profile)
     * - Supervisor -> website/admin/profile/index.php (Supervisor on Web shares Admin shell)
     * - Requester / Others -> website/requester/profile.php (Requester personal profile)
     *
     * @return string
     */
    function current_user_profile_url(): string
    {
        if (!function_exists('auth_check') || !auth_check()) {
            return url('auth/login.php');
        }

        if (function_exists('auth_has_role') && auth_has_role('admin')) {
            return url('admin/profile/index.php');
        }

        if (function_exists('auth_has_role') && auth_has_role('supervisor')) {
            return url('admin/profile/index.php');
        }

        if (class_exists('RequirePerformer') && RequirePerformer::isApprovedPerformer(Auth::id())) {
            return url('performer/profile.php');
        }

        if (function_exists('auth_has_role') && auth_has_role('requester')) {
            return url('requester/profile.php');
        }

        return url('requester/profile.php');
    }
}

if (!function_exists('current_user_dashboard_url')) {
    /**
     * Resolves the role-appropriate dashboard URL for the authenticated user.
     *
     * @return string
     */
    function current_user_dashboard_url(): string
    {
        if (!function_exists('auth_check') || !auth_check()) {
            return url('auth/login.php');
        }

        if (function_exists('auth_has_role') && auth_has_role('admin')) {
            return url('admin/index.php');
        }

        if (function_exists('auth_has_role') && auth_has_role('supervisor')) {
            return url('admin/index.php');
        }

        if (class_exists('RequirePerformer') && RequirePerformer::isApprovedPerformer(Auth::id())) {
            return url('performer/index.php');
        }

        if (function_exists('auth_has_role') && auth_has_role('requester')) {
            return url('requester/index.php');
        }

        return url('index.php');
    }
}

if (!function_exists('public_home_url')) {
    /**
     * Returns the canonical public website homepage URL.
     *
     * @return string
     */
    function public_home_url(): string
    {
        return url('index.php');
    }
}

if (!function_exists('resolve_user_avatar')) {
    /**
     * Resolves unified avatar data (photo validity, public URL, initials fallback) for any user.
     * Enforces strict containment within website/uploads/profiles/ and validates physical disk file.
     *
     * @param string|null $photoPath Stored relative path from users.profile_image_path
     * @param string|null $fullName User full name for initials generation
     * @return array{has_photo: bool, photo_url: string, initials: string, name: string}
     */
    function resolve_user_avatar(?string $photoPath, ?string $fullName = null): array
    {
        $name = trim((string)($fullName ?? ''));
        $initials = ($name !== '') ? mb_substr($name, 0, 1, 'UTF-8') : 'U';

        $cleanPhoto = trim((string)($photoPath ?? ''));
        $cleanPhoto = ltrim($cleanPhoto, '/\\');

        $hasValidPhoto = false;
        // Early path validation: must explicitly target uploads/profiles/
        $normalizedRelative = str_replace('\\', '/', $cleanPhoto);
        if ($cleanPhoto !== '' && str_starts_with($normalizedRelative, 'uploads/profiles/')) {
            $relativeSub = substr($normalizedRelative, 8); // 'profiles/...'
            $diskPath = uploads_path($relativeSub);
            if (is_file($diskPath)) {
                $realPhoto = realpath($diskPath);
                $realUploads = realpath(uploads_path('profiles'));
                if ($realPhoto !== false && $realUploads !== false) {
                    $uploadsPrefix = rtrim($realUploads, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR;
                    if (str_starts_with($realPhoto, $uploadsPrefix)) {
                        $hasValidPhoto = true;
                    }
                }
            }
        }

        return [
            'has_photo' => $hasValidPhoto,
            'photo_url' => $hasValidPhoto ? asset_url($cleanPhoto) : '',
            'initials'  => $initials,
            'name'      => $name,
        ];
    }
}

if (!function_exists('user_avatar')) {
    /**
     * Alias for resolve_user_avatar().
     *
     * @param string|null $photoPath
     * @param string|null $fullName
     * @return array{has_photo: bool, photo_url: string, initials: string, name: string}
     */
    function user_avatar(?string $photoPath, ?string $fullName = null): array
    {
        return resolve_user_avatar($photoPath, $fullName);
    }
}

if (!function_exists('auth_user_avatar')) {
    /**
     * Resolves unified avatar data for the currently authenticated user.
     * Derives strictly from Auth::id() -> fresh user record -> users.profile_image_path.
     * Eliminates duplicate session caches to guarantee zero cross-account leakage.
     *
     * @return array{has_photo: bool, photo_url: string, initials: string, name: string}
     */
    function auth_user_avatar(): array
    {
        if (!function_exists('auth_check') || !auth_check()) {
            return [
                'has_photo' => false,
                'photo_url' => '',
                'initials'  => 'U',
                'name'      => '',
            ];
        }

        $user = Auth::user();
        $name = !empty($user['full_name']) ? $user['full_name'] : (Auth::name() ?? __('app_name', 'مستخدم إنابة'));
        $photo = $user['profile_image_path'] ?? '';

        return resolve_user_avatar($photo, $name);
    }
}




