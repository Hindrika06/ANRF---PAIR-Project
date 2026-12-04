<?php
/**
 * admin/includes/csrf.php
 * Shared CSRF, safe URL, and error-logging helpers for Admin Pages modules.
 */

if (session_status() === PHP_SESSION_NONE && !headers_sent()) {
    session_start();
}

if (!function_exists('ensureCsrfToken')) {
    function ensureCsrfToken(): string
    {
        if (empty($_SESSION['csrf_token']) || !is_string($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['csrf_token'];
    }
}

if (!function_exists('csrfHiddenInput')) {
    function csrfHiddenInput(): string
    {
        return '<input type="hidden" name="csrf_token" value="' . htmlspecialchars(ensureCsrfToken(), ENT_QUOTES, 'UTF-8') . '">';
    }
}

if (!function_exists('requireCsrfPost')) {
    /**
     * Enforces HTTP POST + valid CSRF token.
     * Sets appropriate HTTP status code (405 / 403) and throws RuntimeException on failure.
     */
    function requireCsrfPost(): bool
    {
        if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
            if (!headers_sent()) {
                http_response_code(405);
            }
            throw new RuntimeException('Invalid request method. Please submit the form using POST.');
        }

        $sessionToken = $_SESSION['csrf_token'] ?? '';
        $submittedToken = $_POST['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';

        if (!is_string($sessionToken) || $sessionToken === '' || !is_string($submittedToken) || $submittedToken === '' || !hash_equals($sessionToken, $submittedToken)) {
            if (!headers_sent()) {
                http_response_code(403);
            }
            throw new RuntimeException('Security check failed: Invalid or missing CSRF token. Please refresh the page and try again.');
        }

        return true;
    }
}

if (!function_exists('logAndFriendlyDbError')) {
    function logAndFriendlyDbError(Throwable $e, string $context = 'Pages', string $friendlyMsg = 'A database error occurred while saving your changes. Please try again.'): string
    {
        error_log('[ANRF-PAIR][' . $context . '] ' . $e->getMessage());
        return $friendlyMsg;
    }
}

if (!function_exists('isSafeTargetUrl')) {
    /**
     * Validates an optional target URL / internal link.
     * Allows empty string, http(s):// URLs, or safe internal relative paths.
     * Rejects javascript:, data:, vbscript:, file:, and protocol-relative // URLs.
     */
    function isSafeTargetUrl(string $url): bool
    {
        $trimmed = trim($url);
        if ($trimmed === '') {
            return true;
        }
        // Reject control chars / newlines
        if (preg_match('/[\x00-\x1F\x7F]/', $trimmed)) {
            return false;
        }
        // Decode entities / whitespace check for dangerous schemes
        $normalized = preg_replace('/\s+/', '', html_entity_decode($trimmed, ENT_QUOTES | ENT_HTML5, 'UTF-8'));
        if (preg_match('/^(javascript|data|vbscript|file):/i', $normalized)) {
            return false;
        }
        // Disallow protocol-relative URLs
        if (strpos($trimmed, '//') === 0) {
            return false;
        }
        // External HTTP(S)
        if (preg_match('#^https?://#i', $trimmed)) {
            $parsed = parse_url($trimmed);
            if ($parsed === false || empty($parsed['scheme']) || empty($parsed['host'])) {
                return false;
            }
            return in_array(strtolower($parsed['scheme']), ['http', 'https'], true)
                && filter_var($trimmed, FILTER_VALIDATE_URL) !== false;
        }
        // Reject any other scheme like mailto:, ftp:, custom: before path separators
        $beforeSlash = preg_split('#[/?\#]#', $trimmed, 2)[0];
        if (strpos($beforeSlash, ':') !== false) {
            return false;
        }
        // Internal relative path (letters, digits, /, ., -, _, ?, =, &, #, %, +)
        return preg_match('#^[a-zA-Z0-9/._\-?=&%\#\+]+$#', $trimmed) === 1;
    }
}

if (!function_exists('isSafeGoogleDriveUrl')) {
    /**
     * Validates Google Drive / Docs URL (https only, drive.google.com or docs.google.com).
     */
    function isSafeGoogleDriveUrl(string $url): bool
    {
        $trimmed = trim($url);
        if ($trimmed === '') {
            return true;
        }
        if (filter_var($trimmed, FILTER_VALIDATE_URL) === false) {
            return false;
        }
        $parts = parse_url($trimmed);
        if (!$parts || strtolower($parts['scheme'] ?? '') !== 'https') {
            return false;
        }
        $host = strtolower($parts['host'] ?? '');
        return in_array($host, ['drive.google.com', 'docs.google.com'], true);
    }
}
