<?php
declare(strict_types=1);

namespace CloudVault;

final class JsonStore
{
    public const SCHEMA_VERSION = 1;

    private static array $heldLocks = [];

    /**
     * Canonical lock priority to prevent deadlocks when acquiring multiple locks.
     */
    private static function lockPriority(string $key): array
    {
        if ($key === 'global') {
            return [0, $key];
        }
        if ($key === 'settings') {
            return [1, $key];
        }
        if ($key === 'users') {
            return [2, $key];
        }
        if (str_starts_with($key, 'metadata/')) {
            return [3, $key];
        }
        if (str_starts_with($key, 'folders/')) {
            return [4, $key];
        }
        if (str_starts_with($key, 'shares/')) {
            return [5, $key];
        }
        if ($key === 'statistics') {
            return [6, $key];
        }
        if (str_starts_with($key, 'rate-limits/')) {
            return [7, $key];
        }
        return [8, $key];
    }

    public static function sanitizeKey(string $key): string
    {
        if (str_contains($key, '..') || str_contains($key, '\\') || str_contains($key, "\0")) {
            throw new \InvalidArgumentException('Invalid JSON store key: traversal characters not allowed.');
        }
        $key = trim($key, '/');
        if ($key === '' || !preg_match('/^[a-zA-Z0-9_\/-]+$/', $key)) {
            throw new \InvalidArgumentException('Invalid JSON store key: ' . $key);
        }
        return $key;
    }

    public static function filePath(string $key): string
    {
        $key = self::sanitizeKey($key);
        return Config::dataPath($key . '.json');
    }

    public static function lockPath(string $key): string
    {
        $key = self::sanitizeKey($key);
        $safe = str_replace('/', '__', $key);
        return Config::dataPath('locks/' . $safe . '.lock');
    }

    public static function read(string $key, array $default = []): array
    {
        $key = self::sanitizeKey($key);
        $path = self::filePath($key);

        if (isset(self::$heldLocks[$key])) {
            return self::readUnlocked($path, $default, $key);
        }

        return self::withLock($key, static fn () => self::readUnlocked($path, $default, $key), false);
    }

    public static function write(string $key, array $data): void
    {
        $key = self::sanitizeKey($key);
        $path = self::filePath($key);

        if (isset(self::$heldLocks[$key]) && self::$heldLocks[$key] === LOCK_EX) {
            self::writeUnlocked($path, $data);
            return;
        }

        self::withLock($key, static function () use ($path, $data): void {
            self::writeUnlocked($path, $data);
        }, true);
    }

    public static function update(string $key, callable $mutator, array $default = []): array
    {
        $key = self::sanitizeKey($key);
        $path = self::filePath($key);

        return self::withLock($key, static function () use ($path, $mutator, $default, $key): array {
            $current = self::readUnlocked($path, $default, $key);
            $updated = $mutator($current);
            if (!is_array($updated)) {
                throw new \RuntimeException('JsonStore mutator must return an array.');
            }
            self::writeUnlocked($path, $updated);
            return $updated;
        }, true);
    }

    public static function delete(string $key): void
    {
        $key = self::sanitizeKey($key);
        $path = self::filePath($key);
        self::withLock($key, static function () use ($path): void {
            if (is_file($path)) {
                @unlink($path);
            }
            if (is_file($path . '.bak')) {
                @unlink($path . '.bak');
            }
        }, true);
    }

    public static function withLock(string $key, callable $callback, bool $exclusive = true): mixed
    {
        $key = self::sanitizeKey($key);
        $mode = $exclusive ? LOCK_EX : LOCK_SH;

        // Re-entrant if already held at sufficient strength
        if (isset(self::$heldLocks[$key])) {
            if (self::$heldLocks[$key] === LOCK_EX || !$exclusive) {
                return $callback();
            }
            throw new \RuntimeException("Cannot upgrade shared lock to exclusive lock for key: {$key}");
        }

        $lockFile = self::lockPath($key);
        $lockDir = dirname($lockFile);
        if (!is_dir($lockDir)) {
            @mkdir($lockDir, 0750, true);
        }

        $fp = fopen($lockFile, 'c+');
        if ($fp === false) {
            throw new \RuntimeException("Unable to open lock file: {$lockFile}");
        }

        if (!flock($fp, $mode)) {
            fclose($fp);
            throw new \RuntimeException("Unable to acquire lock for key: {$key}");
        }

        self::$heldLocks[$key] = $mode;
        try {
            return $callback();
        } finally {
            unset(self::$heldLocks[$key]);
            flock($fp, LOCK_UN);
            fclose($fp);
        }
    }

    /**
     * Acquire multiple exclusive locks in canonical order to avoid deadlocks.
     */
    public static function withLocks(array $keys, callable $callback): mixed
    {
        $unique = array_values(array_unique(array_map([self::class, 'sanitizeKey'], $keys)));
        usort($unique, static function (string $a, string $b): int {
            $pa = self::lockPriority($a);
            $pb = self::lockPriority($b);
            return $pa <=> $pb;
        });

        $runner = $callback;
        for ($i = count($unique) - 1; $i >= 0; $i--) {
            $k = $unique[$i];
            $next = $runner;
            $runner = static fn () => self::withLock($k, $next, true);
        }
        return $runner();
    }

    private static function readUnlocked(string $path, array $default, string $key): array
    {
        if (!is_file($path)) {
            return $default;
        }
        $raw = @file_get_contents($path);
        if ($raw === false || trim($raw) === '') {
            return self::recoverBackup($path, $default, $key);
        }

        try {
            $decoded = json_decode($raw, true, 512, JSON_THROW_ON_ERROR);
            return is_array($decoded) ? $decoded : $default;
        } catch (\JsonException $e) {
            Logger::error("Corrupt JSON detected in {$key}: " . $e->getMessage());
            return self::recoverBackup($path, $default, $key);
        }
    }

    private static function recoverBackup(string $path, array $default, string $key): array
    {
        $bak = $path . '.bak';
        if (is_file($bak)) {
            $rawBak = @file_get_contents($bak);
            if ($rawBak !== false && trim($rawBak) !== '') {
                try {
                    $decoded = json_decode($rawBak, true, 512, JSON_THROW_ON_ERROR);
                    if (is_array($decoded)) {
                        Logger::warning("Recovered {$key} from backup file.");
                        @copy($bak, $path);
                        return $decoded;
                    }
                } catch (\JsonException) {
                    // Backup also corrupt
                }
            }
        }
        return $default;
    }

    private static function writeUnlocked(string $path, array $data): void
    {
        $dir = dirname($path);
        if (!is_dir($dir)) {
            if (!@mkdir($dir, 0750, true) && !is_dir($dir)) {
                throw new \RuntimeException("Failed to create data directory: {$dir}");
            }
        }

        $json = json_encode($data, JSON_THROW_ON_ERROR | JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);

        // Verify valid JSON round-trip before replacing
        json_decode($json, true, 512, JSON_THROW_ON_ERROR);

        $tmp = $path . '.tmp.' . bin2hex(random_bytes(6));
        $fp = fopen($tmp, 'wb');
        if ($fp === false) {
            throw new \RuntimeException("Unable to open temp file for atomic write: {$tmp}");
        }

        $bytes = fwrite($fp, $json);
        fflush($fp);
        fclose($fp);

        if ($bytes === false || $bytes !== strlen($json)) {
            @unlink($tmp);
            throw new \RuntimeException("Incomplete write to temp file: {$tmp}");
        }

        if (is_file($path)) {
            @copy($path, $path . '.bak');
        }

        if (!@rename($tmp, $path)) {
            @unlink($tmp);
            throw new \RuntimeException("Failed to atomically replace JSON file: {$path}");
        }
        @chmod($path, 0640);
    }
}
