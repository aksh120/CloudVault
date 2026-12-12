<?php
declare(strict_types=1);

namespace CloudVault;

final class Environment
{
    public const MIN_PHP_VERSION = '8.3.0';

    public const REQUIRED_EXTENSIONS = [
        'json',
        'session',
        'openssl',
        'fileinfo',
        'mbstring',
        'zip',
    ];

    public const OPTIONAL_EXTENSIONS = [
        'gd',
    ];

    public static function check(): array
    {
        $phpOk = version_compare(PHP_VERSION, self::MIN_PHP_VERSION, '>=');

        $extensions = [];
        $allRequiredExtOk = true;
        foreach (self::REQUIRED_EXTENSIONS as $ext) {
            $loaded = extension_loaded($ext);
            $extensions[$ext] = ['required' => true, 'loaded' => $loaded];
            if (!$loaded) {
                $allRequiredExtOk = false;
            }
        }
        foreach (self::OPTIONAL_EXTENSIONS as $ext) {
            $extensions[$ext] = ['required' => false, 'loaded' => extension_loaded($ext)];
        }

        $dirs = [
            'private/data' => Config::dataPath(),
            'private/data/metadata' => Config::dataPath('metadata'),
            'private/data/folders' => Config::dataPath('folders'),
            'private/data/shares' => Config::dataPath('shares'),
            'private/data/locks' => Config::dataPath('locks'),
            'private/data/rate-limits' => Config::dataPath('rate-limits'),
            'private/storage' => Config::storagePath(),
            'private/storage/users' => Config::storagePath('users'),
            'private/storage/temporary' => Config::storagePath('temporary'),
            'private/storage/trash' => Config::storagePath('trash'),
            'private/storage/zip-cache' => Config::storagePath('zip-cache'),
            'private/logs' => Config::logPath(),
            'private/backups' => Config::backupPath(),
        ];

        $dirStatus = [];
        $allDirsOk = true;
        foreach ($dirs as $label => $path) {
            if (!is_dir($path)) {
                @mkdir($path, 0750, true);
            }
            $writable = is_dir($path) && is_writable($path);
            $dirStatus[$label] = ['path' => $path, 'writable' => $writable];
            if (!$writable) {
                $allDirsOk = false;
            }
        }

        $privateWritable = is_writable(CLOUDVAULT_PRIVATE);

        $uploadMax = self::parseSize((string) ini_get('upload_max_filesize'));
        $postMax = self::parseSize((string) ini_get('post_max_size'));
        $memoryLimit = self::parseSize((string) ini_get('memory_limit'));

        return [
            'php_version' => PHP_VERSION,
            'min_php_version' => self::MIN_PHP_VERSION,
            'php_ok' => $phpOk,
            'extensions' => $extensions,
            'all_required_extensions_ok' => $allRequiredExtOk,
            'directories' => $dirStatus,
            'all_directories_ok' => $allDirsOk,
            'private_writable' => $privateWritable,
            'upload_max_filesize' => (string) ini_get('upload_max_filesize'),
            'upload_max_bytes' => $uploadMax,
            'post_max_size' => (string) ini_get('post_max_size'),
            'post_max_bytes' => $postMax,
            'memory_limit' => (string) ini_get('memory_limit'),
            'memory_limit_bytes' => $memoryLimit,
            'max_execution_time' => (int) ini_get('max_execution_time'),
            'file_uploads_enabled' => filter_var(ini_get('file_uploads'), FILTER_VALIDATE_BOOLEAN),
            'open_basedir' => (string) ini_get('open_basedir'),
            'ready' => $phpOk && $allRequiredExtOk && $allDirsOk && $privateWritable,
        ];
    }

    public static function parseSize(string $size): int
    {
        $size = trim($size);
        if ($size === '' || $size === '-1') {
            return -1;
        }
        $unit = strtolower(substr($size, -1));
        $value = (int) $size;
        return match ($unit) {
            'g' => $value * 1024 * 1024 * 1024,
            'm' => $value * 1024 * 1024,
            'k' => $value * 1024,
            default => (int) $size,
        };
    }

    public static function formatBytes(int $bytes): string
    {
        if ($bytes < 0) {
            return 'Unlimited';
        }
        $units = ['B', 'KiB', 'MiB', 'GiB', 'TiB'];
        $i = 0;
        $val = (float) $bytes;
        while ($val >= 1024 && $i < count($units) - 1) {
            $val /= 1024;
            $i++;
        }
        return ($i === 0 ? (string) $bytes : number_format($val, 2)) . ' ' . $units[$i];
    }
}
