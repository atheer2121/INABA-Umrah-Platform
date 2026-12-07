<?php
/**
 * INABA (إنابة) — Date & Timezone Helper Utility
 *
 * Centralized, production-safe datetime and timezone handling.
 * Converts absolute UTC instants from MariaDB storage to Asia/Riyadh (UTC+03:00)
 * for all website and administrative displays, while preserving calendar dates
 * and ensuring zero unintended side-effects on API contracts or database writes.
 */

class DateHelper
{
    public const DEFAULT_TARGET_TZ = 'Asia/Riyadh';
    public const DEFAULT_SOURCE_TZ = 'UTC';

    /**
     * Configured default source timezone for database datetime strings.
     * In canonical production (Hostinger) and aligned local environments, this is 'UTC'.
     * If operating against a local database session configured to local time,
     * this can be set to 'Asia/Riyadh' to prevent double conversion.
     */
    private static string $databaseSourceTz = self::DEFAULT_SOURCE_TZ;

    /**
     * Set the default source timezone for unadorned database timestamps.
     *
     * @param string $tz e.g. 'UTC' or 'Asia/Riyadh'
     */
    public static function setDatabaseTimezone(string $tz): void
    {
        self::$databaseSourceTz = $tz;
    }

    /**
     * Get the currently active database source timezone.
     */
    public static function getDatabaseTimezone(): string
    {
        return self::$databaseSourceTz;
    }

    /**
     * Reset database source timezone to canonical UTC.
     */
    public static function resetDatabaseTimezone(): void
    {
        self::$databaseSourceTz = self::DEFAULT_SOURCE_TZ;
    }

    /**
     * Parse any datetime value into a DateTimeImmutable instance converted to the target timezone.
     * Safely preserves existing timezone if input is already local or carries an explicit offset.
     *
     * @param mixed $value Timestamp, string, integer epoch, or DateTimeInterface
     * @param string|null $sourceTz Timezone assumed if the string has no explicit offset (defaults to databaseSourceTz)
     * @param string $targetTz Desired target display timezone (default: Asia/Riyadh)
     * @return DateTimeImmutable|null
     */
    public static function parse(
        mixed $value,
        ?string $sourceTz = null,
        string $targetTz = self::DEFAULT_TARGET_TZ
    ): ?DateTimeImmutable {
        if ($value === null || $value === '' || $value === false) {
            return null;
        }

        $effectiveSourceTz = $sourceTz ?? self::$databaseSourceTz;

        // 1. If value is already a DateTimeInterface object, respect its existing timezone
        if ($value instanceof DateTimeInterface) {
            $dt = DateTimeImmutable::createFromInterface($value);
            return $dt->setTimezone(new DateTimeZone($targetTz));
        }

        $raw = trim((string)$value);
        if ($raw === '' || $raw === '0000-00-00 00:00:00' || $raw === '0000-00-00') {
            return null;
        }

        // 2. Detect explicit timezone offsets or identifiers in string (Z, +03:00, -0500, AST, etc.)
        $hasExplicitTz = (bool)preg_match('/(Z|[+-]\d{2}:?\d{2}|\b[A-Za-z_]+\/[A-Za-z_]+\b)$/i', $raw);

        try {
            if (is_numeric($raw)) {
                $dt = new DateTimeImmutable('@' . $raw);
                return $dt->setTimezone(new DateTimeZone($targetTz));
            }

            if ($hasExplicitTz) {
                // String has explicit timezone offset -> parse as-is without forcing UTC
                $dt = new DateTimeImmutable($raw);
                return $dt->setTimezone(new DateTimeZone($targetTz));
            }

            // 3. Unadorned SQL timestamp without offset -> interpret according to effective source timezone
            $srcZone = new DateTimeZone($effectiveSourceTz);
            $dt = new DateTimeImmutable($raw, $srcZone);
            return $dt->setTimezone(new DateTimeZone($targetTz));
        } catch (Throwable) {
            return null;
        }
    }

    /**
     * Format a datetime value into the target display format and timezone.
     * Preserves calendar dates (YYYY-MM-DD) without shifting when date-only format is requested.
     *
     * @param mixed $value
     * @param string $format Target PHP date format (default: 'Y-m-d H:i')
     * @param string $fallback Returned when value is null, empty, or unparseable
     * @param string|null $sourceTz
     * @param string $targetTz
     * @return string
     */
    public static function format(
        mixed $value,
        string $format = 'Y-m-d H:i',
        string $fallback = '',
        ?string $sourceTz = null,
        string $targetTz = self::DEFAULT_TARGET_TZ
    ): string {
        if ($value === null || $value === '' || $value === false) {
            return $fallback;
        }

        // Calendar date-only preservation (e.g. preferred_date, approved_execution_date)
        if (is_string($value)) {
            $raw = trim($value);
            if ($raw === '' || $raw === '0000-00-00 00:00:00' || $raw === '0000-00-00') {
                return $fallback;
            }
            if (preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $raw, $m)) {
                if ($m[1] === '0000' || $m[2] === '00' || $m[3] === '00') {
                    return $fallback;
                }
                if (in_array($format, ['Y-m-d', 'Y/m/d', 'd-m-Y', 'd/m/Y'])) {
                    return match ($format) {
                        'Y-m-d' => $raw,
                        'Y/m/d' => "{$m[1]}/{$m[2]}/{$m[3]}",
                        'd-m-Y' => "{$m[3]}-{$m[2]}-{$m[1]}",
                        'd/m/Y' => "{$m[3]}/{$m[2]}/{$m[1]}",
                        default => $raw,
                    };
                }
            }
        }

        $dt = self::parse($value, $sourceTz, $targetTz);
        if ($dt === null) {
            return $fallback;
        }

        $formatted = $dt->format($format);

        // Localized AM/PM indicator if requested in Arabic
        if (str_contains($format, 'A') || str_contains($format, 'a')) {
            $locale = function_exists('current_locale') ? current_locale() : 'ar';
            if ($locale === 'ar') {
                $formatted = str_replace(['AM', 'PM', 'am', 'pm'], ['ص', 'م', 'ص', 'م'], $formatted);
            }
        }

        return $formatted;
    }

    /**
     * Format a value known to already represent local Asia/Riyadh time.
     * Guarantees zero conversion or time shift.
     *
     * @param mixed $value
     * @param string $format
     * @param string $fallback
     * @return string
     */
    public static function formatLocal(
        mixed $value,
        string $format = 'Y-m-d H:i',
        string $fallback = ''
    ): string {
        return self::format($value, $format, $fallback, self::DEFAULT_TARGET_TZ, self::DEFAULT_TARGET_TZ);
    }

    /**
     * Format date portion only.
     */
    public static function formatDate(
        mixed $value,
        string $format = 'Y-m-d',
        string $fallback = '',
        ?string $sourceTz = null,
        string $targetTz = self::DEFAULT_TARGET_TZ
    ): string {
        return self::format($value, $format, $fallback, $sourceTz, $targetTz);
    }

    /**
     * Format time portion only.
     */
    public static function formatTime(
        mixed $value,
        string $format = 'H:i',
        string $fallback = '',
        ?string $sourceTz = null,
        string $targetTz = self::DEFAULT_TARGET_TZ
    ): string {
        return self::format($value, $format, $fallback, $sourceTz, $targetTz);
    }

    /**
     * Format a database timestamp into an ISO 8601 UTC string with 'Z' suffix (e.g. "2026-11-08T22:00:00Z").
     *
     * In canonical database storage (or with PDO UTC session), raw timestamps are UTC.
     * When Flutter parses an ISO string ending with 'Z', DateTime.tryParse() marks it as UTC (isUtc: true).
     * This ensures relative time calculations like DateTime.now().difference(dt) compare true UTC epochs,
     * preventing client device timezone offsets (e.g. UTC+3 in Saudi Arabia) from skewing relative time calculations.
     *
     * @param mixed $value Timestamp string, integer epoch, or DateTimeInterface
     * @param string|null $sourceTz Timezone assumed if value lacks offset (defaults to databaseSourceTz, usually UTC)
     * @return string
     */
    public static function toIsoUtc(mixed $value, ?string $sourceTz = null): string
    {
        if ($value === null || $value === '' || $value === false) {
            return '';
        }

        $dt = self::parse($value, $sourceTz, 'UTC');
        if ($dt === null) {
            return (string)$value;
        }

        return $dt->format('Y-m-d\TH:i:s\Z');
    }

    /**
     * Format timestamp into a localized relative time string (e.g. "منذ 5 دقائق").
     * Accurately compares the UTC instant against current time.
     *
     * @param mixed $value
     * @param string|null $sourceTz
     * @return string
     */
    public static function formatRelative(
        mixed $value,
        ?string $sourceTz = null
    ): string {
        // Parse into UTC instant to compare with time() (which is UTC epoch)
        $dt = self::parse($value, $sourceTz, 'UTC');
        if ($dt === null) {
            return '';
        }

        $timestamp = $dt->getTimestamp();
        $diff = time() - $timestamp;
        if ($diff < 0) {
            $diff = 0;
        }

        if ($diff < 60) {
            return function_exists('__') ? __('time_just_now', 'الآن') : 'الآن';
        }

        $minutes = (int)floor($diff / 60);
        if ($minutes < 60) {
            if ($minutes === 1) {
                return function_exists('__') ? __('time_minute_ago', 'منذ دقيقة') : 'منذ دقيقة';
            }
            return function_exists('__')
                ? str_replace(':count', (string)$minutes, __('time_minutes_ago', 'منذ :count دقائق'))
                : "منذ {$minutes} دقائق";
        }

        $hours = (int)floor($diff / 3600);
        if ($hours < 24) {
            if ($hours === 1) {
                return function_exists('__') ? __('time_hour_ago', 'منذ ساعة') : 'منذ ساعة';
            }
            return function_exists('__')
                ? str_replace(':count', (string)$hours, __('time_hours_ago', 'منذ :count ساعات'))
                : "منذ {$hours} ساعات";
        }

        $days = (int)floor($diff / 86400);
        if ($days === 1) {
            return function_exists('__') ? __('time_yesterday', 'أمس') : 'أمس';
        }
        if ($days < 7) {
            return function_exists('__')
                ? str_replace(':count', (string)$days, __('time_days_ago', 'منذ :count أيام'))
                : "منذ {$days} أيام";
        }

        return self::format($value, 'Y-m-d H:i', '', $sourceTz, self::DEFAULT_TARGET_TZ);
    }
}
