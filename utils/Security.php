<?php

/**
 * Security utilities for session hardening, safe redirects, slug validation,
 * CSRF request verification, and client IP extraction.
 */
class Security
{
    /**
     * Initialize PHP session with hardened cookie settings.
     * Safe to call multiple times; no-op if a session is already active.
     */
    public static function initSession(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            return;
        }

        if (!headers_sent()) {
            $isHttps = self::isHttps();
            ini_set('session.use_strict_mode', '1');
            ini_set('session.use_only_cookies', '1');
            ini_set('session.cookie_httponly', '1');

            session_set_cookie_params([
                'lifetime' => 0,
                'path'     => '/',
                'domain'   => '',
                'secure'   => $isHttps,
                'httponly' => true,
                'samesite' => 'Lax',
            ]);
        }

        session_start();
    }

    /**
     * Regenerate session ID safely after privilege changes (login/register).
     */
    public static function regenerateSession(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE && !headers_sent()) {
            session_regenerate_id(true);
        }
    }

    /**
     * Determine whether the current request is served over HTTPS.
     */
    public static function isHttps(): bool
    {
        if (!empty($_SERVER['HTTPS']) && strtolower((string)$_SERVER['HTTPS']) !== 'off') {
            return true;
        }
        if (!empty($_SERVER['HTTP_X_FORWARDED_PROTO']) && strtolower((string)$_SERVER['HTTP_X_FORWARDED_PROTO']) === 'https') {
            return true;
        }
        if (isset($_SERVER['SERVER_PORT']) && (int)$_SERVER['SERVER_PORT'] === 443) {
            return true;
        }
        return false;
    }

    /**
     * Validate CSRF token from POST payload or X-CSRF-Token HTTP header.
     */
    public static function validateCsrfRequest(): bool
    {
        $token = (string)($_POST['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
        if ($token === '') {
            return false;
        }
        return CSRF::validateToken($token);
    }

    /**
     * Sanitize a relative return URL to prevent open-redirect vulnerabilities.
     * Returns null if the candidate URL is external, protocol-relative, or malformed.
     */
    public static function sanitizeLocalRedirect(?string $candidate): ?string
    {
        if ($candidate === null) {
            return null;
        }
        $candidate = trim($candidate);
        if ($candidate === '') {
            return null;
        }

        // Reject absolute URLs, protocol-relative URLs, backslashes, or control characters
        if (
            preg_match('/[\r\n\0]/', $candidate) ||
            str_starts_with($candidate, '//') ||
            str_contains($candidate, '://') ||
            str_contains($candidate, '\\')
        ) {
            return null;
        }

        $clean = ltrim($candidate, '/');
        if ($clean === '' || !preg_match('/^[a-zA-Z0-9\/_\-\.\?\=\&]+$/', $clean)) {
            return null;
        }

        return $clean;
    }

    /**
     * Generate a clean, URL-safe slug from text.
     */
    public static function slugify(string $text): string
    {
        $text = strtolower(trim($text));
        $text = preg_replace('/[^a-z0-9]+/', '-', $text) ?? '';
        $text = trim($text, '-');
        return $text !== '' ? substr($text, 0, 120) : 'item-' . time();
    }

    /**
     * Validate a URL scheme strictly (only http and https allowed).
     */
    public static function sanitizeExternalUrl(?string $url): ?string
    {
        if ($url === null) {
            return null;
        }
        $url = trim($url);
        if ($url === '' || !filter_var($url, FILTER_VALIDATE_URL)) {
            return null;
        }
        $scheme = strtolower((string)parse_url($url, PHP_URL_SCHEME));
        if (!in_array($scheme, ['http', 'https'], true)) {
            return null;
        }
        return $url;
    }

    /**
     * Validate an uploaded file against allowed extensions and MIME types.
     *
     * @param array<string, mixed> $file $_FILES entry
     * @param array<int, string> $allowedExtensions
     * @param int $maxBytes
     * @return array{ok: bool, error?: string, ext?: string, mime?: string}
     */
    public static function validateUploadedFile(array $file, array $allowedExtensions, int $maxBytes = 10485760): array
    {
        if (!isset($file['error']) || (int)$file['error'] !== UPLOAD_ERR_OK) {
            return ['ok' => false, 'error' => 'File upload failed or no file was provided.'];
        }
        if (empty($file['tmp_name']) || !is_file((string)$file['tmp_name'])) {
            return ['ok' => false, 'error' => 'Uploaded temporary file is missing.'];
        }
        $size = (int)($file['size'] ?? 0);
        if ($size <= 0 || $size > $maxBytes) {
            return ['ok' => false, 'error' => 'File exceeds maximum allowed size (' . round($maxBytes / 1048576, 1) . ' MB).'];
        }

        $ext = strtolower(pathinfo((string)($file['name'] ?? ''), PATHINFO_EXTENSION));
        if (!in_array($ext, $allowedExtensions, true)) {
            return ['ok' => false, 'error' => 'Disallowed file type. Allowed: ' . implode(', ', $allowedExtensions)];
        }

        $mimeMap = [
            'pdf'  => ['application/pdf'],
            'png'  => ['image/png'],
            'jpg'  => ['image/jpeg'],
            'jpeg' => ['image/jpeg'],
            'webp' => ['image/webp'],
            'csv'  => ['text/csv', 'text/plain', 'application/csv', 'application/vnd.ms-excel'],
            'txt'  => ['text/plain'],
            'zip'  => ['application/zip', 'application/x-zip-compressed'],
            'docx' => ['application/vnd.openxmlformats-officedocument.wordprocessingml.document', 'application/zip'],
            'xlsx' => ['application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', 'application/zip'],
        ];

        $detectedMime = 'application/octet-stream';
        if (function_exists('finfo_open')) {
            $finfo = finfo_open(FILEINFO_MIME_TYPE);
            if ($finfo !== false) {
                $mime = finfo_file($finfo, (string)$file['tmp_name']);
                if (is_string($mime) && $mime !== '') {
                    $detectedMime = $mime;
                }
                finfo_close($finfo);
            }
        }

        if (isset($mimeMap[$ext]) && !in_array($detectedMime, $mimeMap[$ext], true)) {
            return ['ok' => false, 'error' => 'File contents do not match its extension.'];
        }

        return ['ok' => true, 'ext' => $ext, 'mime' => $detectedMime];
    }

    /**
     * Extract client IP safely for rate limiting and audit logs.
     */
    public static function getClientIp(): string
    {
        $ip = (string)($_SERVER['REMOTE_ADDR'] ?? '127.0.0.1');
        return substr($ip, 0, 45);
    }

    /**
     * Validate strong password policy matching existing AuthController policy.
     */
    public static function isStrongPassword(string $password): bool
    {
        return (bool)preg_match('/^(?=.*[a-z])(?=.*[A-Z])(?=.*[0-9])(?=.*[!@#$%^&*(),.?":{}|<>\-_=+\[\]\\\\\/;\'~`]).{8,}$/', $password);
    }
}
