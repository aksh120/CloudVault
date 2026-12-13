<?php
declare(strict_types=1);

namespace CloudVault;

final class Security
{
    public static function sendHeaders(bool $allowInlinePreview = false): void
    {
        if (headers_sent()) {
            return;
        }
        header('X-Content-Type-Options: nosniff');
        header('Referrer-Policy: strict-origin-when-cross-origin');
        header('Permissions-Policy: geolocation=(), microphone=(), camera=()');

        if (self::isHttps()) {
            header('Strict-Transport-Security: max-age=31536000; includeSubDomains');
        }

        if (!$allowInlinePreview) {
            header('X-Frame-Options: DENY');
            header("Content-Security-Policy: default-src 'self'; script-src 'self'; style-src 'self' 'unsafe-inline'; img-src 'self' data: blob:; media-src 'self' blob:; font-src 'self'; connect-src 'self'; object-src 'none'; frame-ancestors 'none'; base-uri 'self'; form-action 'self'");
        } else {
            header('X-Frame-Options: SAMEORIGIN');
            header("Content-Security-Policy: default-src 'self'; script-src 'self'; style-src 'self' 'unsafe-inline'; img-src 'self' data: blob:; media-src 'self' blob:; font-src 'self'; connect-src 'self'; object-src 'self'; frame-ancestors 'self'; base-uri 'self'; form-action 'self'");
        }
    }

    public static function isHttps(): bool
    {
        if (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') {
            return true;
        }
        if (isset($_SERVER['SERVER_PORT']) && (int) $_SERVER['SERVER_PORT'] === 443) {
            return true;
        }
        if (!empty($_SERVER['HTTP_X_FORWARDED_PROTO']) && strtolower((string) $_SERVER['HTTP_X_FORWARDED_PROTO']) === 'https') {
            return true;
        }
        return false;
    }

    public static function startSession(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            return;
        }
        $name = (string) Config::get('session_name', 'CLOUDVAULT_SESSID');
        $lifetime = (int) Config::get('session_lifetime', 86400);
        $secure = self::isHttps();

        ini_set('session.use_strict_mode', '1');
        ini_set('session.use_only_cookies', '1');
        ini_set('session.cookie_httponly', '1');

        session_name($name);
        session_set_cookie_params([
            'lifetime' => $lifetime,
            'path' => '/',
            'domain' => '',
            'secure' => $secure,
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
        session_start();

        // Enforce idle timeout
        $idleTimeout = (int) Config::get('session_idle_timeout', 7200);
        $now = time();
        if (isset($_SESSION['_last_activity']) && ($now - (int) $_SESSION['_last_activity']) > $idleTimeout) {
            session_unset();
            session_destroy();
            session_start();
            session_regenerate_id(true);
        }
        $_SESSION['_last_activity'] = $now;
    }

    public static function randomToken(int $bytes = 32): string
    {
        return bin2hex(random_bytes($bytes));
    }

    public static function randomId(string $prefix = ''): string
    {
        return $prefix . bin2hex(random_bytes(12));
    }

    public static function csrfToken(): string
    {
        if (session_status() !== PHP_SESSION_ACTIVE && PHP_SAPI !== 'cli') {
            self::startSession();
        }
        if (empty($_SESSION['_csrf_token'])) {
            $_SESSION['_csrf_token'] = self::randomToken(32);
        }
        return (string) $_SESSION['_csrf_token'];
    }

    public static function verifyCsrf(?string $token): bool
    {
        if (!is_string($token) || $token === '') {
            return false;
        }
        $expected = $_SESSION['_csrf_token'] ?? '';
        if (!is_string($expected) || $expected === '') {
            return false;
        }
        return hash_equals($expected, $token);
    }

    public static function csrfFromRequest(): ?string
    {
        if (!empty($_SERVER['HTTP_X_CSRF_TOKEN'])) {
            return (string) $_SERVER['HTTP_X_CSRF_TOKEN'];
        }
        if (isset($_POST['csrf_token'])) {
            return (string) $_POST['csrf_token'];
        }
        return null;
    }

    public static function e(?string $value): string
    {
        return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }

    public static function hashPassword(string $password): string
    {
        return password_hash($password, PASSWORD_DEFAULT);
    }

    public static function verifyPassword(string $password, string $hash): bool
    {
        return password_verify($password, $hash);
    }

    public static function sanitizeFilename(string $filename): string
    {
        $filename = str_replace("\0", '', $filename);
        $filename = basename(str_replace('\\', '/', $filename));
        $filename = trim($filename);
        $filename = preg_replace('/[\x00-\x1F\x7F]/u', '', $filename) ?? '';
        if ($filename === '' || $filename === '.' || $filename === '..') {
            return 'file';
        }
        $len = function_exists('mb_strlen') ? mb_strlen($filename) : strlen($filename);
        if ($len > 200) {
            $ext = pathinfo($filename, PATHINFO_EXTENSION);
            $nameOnly = pathinfo($filename, PATHINFO_FILENAME);
            $base = function_exists('mb_substr') ? mb_substr($nameOnly, 0, 180) : substr($nameOnly, 0, 180);
            return $ext !== '' ? $base . '.' . $ext : $base;
        }
        return $filename;
    }
}
