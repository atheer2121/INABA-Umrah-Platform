<?php
/**
 * INABA (إنابة) — CSRF Protection Service
 * Generates, validates, and rotates anti-CSRF tokens using cryptographic randomness.
 */

class Csrf
{
    private const SESSION_KEY = '_csrf_token';

    /**
     * Retrieve the current active CSRF token, or generate a fresh one if missing.
     *
     * @return string
     */
    public static function getToken(): string
    {
        Session::start();
        $token = Session::get(self::SESSION_KEY);
        if (empty($token) || !is_string($token)) {
            $token = bin2hex(random_bytes(32));
            Session::set(self::SESSION_KEY, $token);
        }
        return $token;
    }

    /**
     * Validate an incoming CSRF token against the session token.
     *
     * @param string|null $token
     * @return bool
     */
    public static function validate(?string $token): bool
    {
        Session::start();
        $stored = Session::get(self::SESSION_KEY);
        if (empty($stored) || !is_string($stored) || empty($token)) {
            return false;
        }
        return hash_equals($stored, $token);
    }

    /**
     * Force rotation of the CSRF token.
     *
     * @return string The newly generated token.
     */
    public static function refreshToken(): string
    {
        Session::start();
        $newToken = bin2hex(random_bytes(32));
        Session::set(self::SESSION_KEY, $newToken);
        return $newToken;
    }
}
