<?php
declare(strict_types=1);

namespace CloudVault;

final class Router
{
    public static function requireMethod(string ...$methods): string
    {
        $method = strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET'));
        if (!in_array($method, $methods, true)) {
            Response::error('Method not allowed.', 'METHOD_NOT_ALLOWED', 405);
        }
        return $method;
    }

    public static function isPost(): bool
    {
        return strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET')) === 'POST';
    }

    public static function baseUrl(): string
    {
        $configured = rtrim((string) Config::get('base_url', ''), '/');
        if ($configured !== '') {
            return $configured;
        }
        $scheme = Security::isHttps() ? 'https' : 'http';
        $host = (string) ($_SERVER['HTTP_HOST'] ?? 'localhost');
        return $scheme . '://' . $host;
    }

    public static function shareUrl(string $tokenOrAlias): string
    {
        return self::baseUrl() . '/share.php?token=' . rawurlencode($tokenOrAlias);
    }

    public static function downloadUrl(string $tokenOrAlias): string
    {
        return self::baseUrl() . '/download.php?token=' . rawurlencode($tokenOrAlias);
    }

    public static function embedUrl(string $tokenOrAlias): string
    {
        return self::baseUrl() . '/embed.php?token=' . rawurlencode($tokenOrAlias);
    }
}
