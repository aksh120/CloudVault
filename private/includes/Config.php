<?php
declare(strict_types=1);

namespace CloudVault;

final class Config
{
    private static ?array $config = null;

    public static function load(bool $reload = false): array
    {
        if (self::$config !== null && !$reload) {
            return self::$config;
        }

        $examplePath = CLOUDVAULT_PRIVATE . '/config.example.php';
        $configPath = CLOUDVAULT_PRIVATE . '/config.php';

        $defaults = is_file($examplePath) ? (array) require $examplePath : [];
        $local = is_file($configPath) ? (array) require $configPath : [];

        self::$config = array_merge($defaults, $local);
        return self::$config;
    }

    public static function get(string $key, mixed $default = null): mixed
    {
        $cfg = self::load();
        return $cfg[$key] ?? $default;
    }

    public static function setRuntime(string $key, mixed $value): void
    {
        self::load();
        self::$config[$key] = $value;
    }

    public static function isInstalled(): bool
    {
        return is_file(CLOUDVAULT_PRIVATE . '/config.php')
            && is_file(CLOUDVAULT_PRIVATE . '/data/install.lock');
    }

    public static function dataPath(string $sub = ''): string
    {
        $base = defined('CLOUDVAULT_DATA_DIR') ? CLOUDVAULT_DATA_DIR : CLOUDVAULT_PRIVATE . '/data';
        return $sub === '' ? $base : $base . '/' . ltrim($sub, '/');
    }

    public static function storagePath(string $sub = ''): string
    {
        $base = defined('CLOUDVAULT_STORAGE_DIR') ? CLOUDVAULT_STORAGE_DIR : CLOUDVAULT_PRIVATE . '/storage';
        return $sub === '' ? $base : $base . '/' . ltrim($sub, '/');
    }

    public static function logPath(string $sub = ''): string
    {
        $base = defined('CLOUDVAULT_LOG_DIR') ? CLOUDVAULT_LOG_DIR : CLOUDVAULT_PRIVATE . '/logs';
        return $sub === '' ? $base : $base . '/' . ltrim($sub, '/');
    }

    public static function backupPath(string $sub = ''): string
    {
        $base = defined('CLOUDVAULT_BACKUP_DIR') ? CLOUDVAULT_BACKUP_DIR : CLOUDVAULT_PRIVATE . '/backups';
        return $sub === '' ? $base : $base . '/' . ltrim($sub, '/');
    }
}
