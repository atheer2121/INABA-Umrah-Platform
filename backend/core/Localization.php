<?php
/**
 * INABA (إنابة) — Multilingual Localization Foundation
 * Supports four official locales: Arabic (ar), English (en), Urdu (ur), Indonesian (id).
 * Manages active application locale, text direction, metadata, and translation lookup.
 */

class Localization
{
    private static string $currentLocale = 'ar';
    private static array $translations = [];
    private static bool $initialized = false;

    /**
     * Supported locales list.
     */
    public const SUPPORTED_LOCALES = ['ar', 'en', 'ur', 'id'];

    /**
     * Canonical supported locale metadata.
     */
    public const LOCALE_METADATA = [
        'ar' => [
            'code'      => 'ar',
            'name'      => 'العربية',
            'native'    => 'العربية',
            'direction' => 'rtl',
            'tag'       => 'AR',
        ],
        'en' => [
            'code'      => 'en',
            'name'      => 'English',
            'native'    => 'English',
            'direction' => 'ltr',
            'tag'       => 'EN',
        ],
        'ur' => [
            'code'      => 'ur',
            'name'      => 'اردو',
            'native'    => 'اردو',
            'direction' => 'rtl',
            'tag'       => 'UR',
        ],
        'id' => [
            'code'      => 'id',
            'name'      => 'Bahasa Indonesia',
            'native'    => 'Bahasa Indonesia',
            'direction' => 'ltr',
            'tag'       => 'ID',
        ],
    ];

    /**
     * Initialize localization state from session or query parameter.
     */
    public static function init(): void
    {
        if (self::$initialized) {
            return;
        }

        $appConfig = require __DIR__ . '/../config/app.php';
        $defaultLocale = $appConfig['default_locale'] ?? 'ar';

        // 1. Check for query parameter switch (?lang=ar, ?lang=en, ?lang=ur, ?lang=id)
        if (isset($_GET['lang'])) {
            $requested = trim((string)$_GET['lang']);
            if (in_array($requested, self::SUPPORTED_LOCALES, true)) {
                self::setLocale($requested);
            }
        }

        // 2. Resolve from Session, or fallback to default
        $storedLocale = Session::get('locale');
        if ($storedLocale && in_array($storedLocale, self::SUPPORTED_LOCALES, true)) {
            self::$currentLocale = $storedLocale;
        } else {
            self::$currentLocale = $defaultLocale;
            Session::set('locale', self::$currentLocale);
        }

        // 3. Load translation dictionary
        self::loadTranslations(self::$currentLocale);
        self::$initialized = true;
    }

    /**
     * Set active locale strictly.
     *
     * @param string $locale
     */
    public static function setLocale(string $locale): void
    {
        if (in_array($locale, self::SUPPORTED_LOCALES, true)) {
            self::$currentLocale = $locale;
            Session::set('locale', $locale);
            self::loadTranslations($locale);
        }
    }

    /**
     * Get the active locale code ('ar', 'en', 'ur', 'id').
     *
     * @return string
     */
    public static function getLocale(): string
    {
        if (!self::$initialized) {
            self::init();
        }
        return self::$currentLocale;
    }

    /**
     * Get the HTML layout direction ('rtl' for Arabic & Urdu, 'ltr' for English & Indonesian).
     *
     * @param string|null $locale
     * @return string
     */
    public static function getDirection(?string $locale = null): string
    {
        $target = $locale ?? self::getLocale();
        return in_array($target, ['ar', 'ur'], true) ? 'rtl' : 'ltr';
    }

    /**
     * Retrieve metadata for a specific locale or active locale.
     *
     * @param string|null $locale
     * @return array
     */
    public static function getLocaleMetadata(?string $locale = null): array
    {
        $loc = $locale ?? self::getLocale();
        return self::LOCALE_METADATA[$loc] ?? self::LOCALE_METADATA['ar'];
    }

    /**
     * Retrieve all supported locale metadata entries.
     *
     * @return array
     */
    public static function getAllLocaleMetadata(): array
    {
        return self::LOCALE_METADATA;
    }

    /**
     * Translate a given key using the active dictionary.
     *
     * @param string $key
     * @param string|null $default
     * @return string
     */
    public static function translate(string $key, ?string $default = null): string
    {
        if (!self::$initialized) {
            self::init();
        }

        return self::$translations[$key] ?? ($default ?? $key);
    }

    /**
     * Load translation file for the specified locale safely with strict whitelist.
     *
     * @param string $locale
     */
    private static function loadTranslations(string $locale): void
    {
        if (!in_array($locale, self::SUPPORTED_LOCALES, true)) {
            $locale = 'ar';
        }

        $filePath = __DIR__ . '/../lang/' . $locale . '.php';
        if (file_exists($filePath)) {
            self::$translations = require $filePath;
        } else {
            self::$translations = [];
        }
    }

    /**
     * Return list of supported locales.
     *
     * @return array
     */
    public static function getSupportedLocales(): array
    {
        return self::SUPPORTED_LOCALES;
    }

    /**
     * Check if a given locale is supported.
     *
     * @param string $locale
     * @return bool
     */
    public static function isSupported(string $locale): bool
    {
        return in_array(strtolower(trim($locale)), self::SUPPORTED_LOCALES, true);
    }

    /**
     * Get the default application locale.
     *
     * @return string
     */
    public static function getDefaultLocale(): string
    {
        return 'ar';
    }
}
