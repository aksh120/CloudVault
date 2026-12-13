<?php
declare(strict_types=1);

namespace CloudVault;

final class BackupService
{
    public static function create(string $actorId, bool $includeFiles = false): array
    {
        if (!class_exists('ZipArchive')) {
            return ['success' => false, 'error' => 'ZipArchive extension is required for backups.'];
        }

        $backupDir = Config::backupPath();
        if (!is_dir($backupDir)) {
            @mkdir($backupDir, 0750, true);
        }

        $tag = $includeFiles ? 'full' : 'metadata';
        $filename = 'cloudvault-' . $tag . '-' . gmdate('Ymd-His') . '-' . bin2hex(random_bytes(3)) . '.zip';
        $dest = $backupDir . '/' . $filename;

        $zip = new \ZipArchive();
        if ($zip->open($dest, \ZipArchive::CREATE | \ZipArchive::OVERWRITE) !== true) {
            return ['success' => false, 'error' => 'Failed to create backup archive.'];
        }

        self::addDirectoryToZip($zip, Config::dataPath(), 'data', ['locks', 'rate-limits']);
        if ($includeFiles) {
            self::addDirectoryToZip($zip, Config::storagePath(), 'storage', ['zip-cache']);
        }
        $zip->close();
        @chmod($dest, 0640);

        Logger::activity('admin.backup_created', ['filename' => $filename, 'include_files' => $includeFiles], $actorId);
        return ['success' => true, 'filename' => $filename, 'size' => (int) @filesize($dest)];
    }

    public static function listBackups(): array
    {
        $dir = Config::backupPath();
        if (!is_dir($dir)) {
            return [];
        }
        $items = [];
        foreach (glob($dir . '/*.zip') ?: [] as $file) {
            $items[] = [
                'filename' => basename($file),
                'size' => (int) filesize($file),
                'created_at' => gmdate('c', (int) filemtime($file)),
            ];
        }
        usort($items, static fn (array $a, array $b): int => strcmp($b['created_at'], $a['created_at']));
        return $items;
    }

    public static function restore(string $adminId, string $filename): array
    {
        if (!class_exists('ZipArchive')) {
            return ['success' => false, 'error' => 'ZipArchive extension is required.'];
        }
        $safe = basename($filename);
        $path = Config::backupPath($safe);
        if (!is_file($path)) {
            return ['success' => false, 'error' => 'Backup file not found.'];
        }

        $stage = Config::backupPath('stage_' . bin2hex(random_bytes(4)));
        @mkdir($stage, 0750, true);

        $zip = new \ZipArchive();
        if ($zip->open($path) !== true) {
            self::removeDir($stage);
            return ['success' => false, 'error' => 'Cannot open backup archive.'];
        }

        // Validate every archive entry against Zip Slip and disallow unexpected/executable files
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $entryName = (string) $zip->getNameIndex($i);
            if ($entryName === '' || str_contains($entryName, "\0") || str_contains($entryName, '\\') || str_starts_with($entryName, '/') || str_contains($entryName, '..')) {
                $zip->close();
                self::removeDir($stage);
                return ['success' => false, 'error' => 'Backup validation failed: unsafe archive entry path.'];
            }
            if (str_ends_with($entryName, '/')) {
                continue;
            }
            $isAllowedData = (bool) preg_match('#^data/[a-zA-Z0-9_/-]+\.json$#', $entryName);
            $isAllowedStorage = (bool) preg_match('#^storage/(users|temporary|trash|thumbnails)/[a-zA-Z0-9_/-]+\.bin$#', $entryName);
            if (!$isAllowedData && !$isAllowedStorage) {
                $zip->close();
                self::removeDir($stage);
                return ['success' => false, 'error' => 'Backup validation failed: disallowed file type in archive.'];
            }

            $destFile = $stage . '/' . $entryName;
            @mkdir(dirname($destFile), 0750, true);
            $content = $zip->getFromIndex($i);
            if ($content === false || file_put_contents($destFile, $content) === false) {
                $zip->close();
                self::removeDir($stage);
                return ['success' => false, 'error' => 'Backup extraction failed.'];
            }
        }
        $zip->close();

        // Validate mandatory JSON files before touching live data
        $usersJson = $stage . '/data/users.json';
        $settingsJson = $stage . '/data/settings.json';
        if (!is_file($usersJson) || !is_file($settingsJson)) {
            self::removeDir($stage);
            return ['success' => false, 'error' => 'Backup validation failed: missing users.json or settings.json.'];
        }

        $uDec = json_decode((string) file_get_contents($usersJson), true);
        $sDec = json_decode((string) file_get_contents($settingsJson), true);
        if (!is_array($uDec) || !is_array($sDec) || !isset($uDec['users'])) {
            self::removeDir($stage);
            return ['success' => false, 'error' => 'Backup validation failed: corrupt JSON inside archive.'];
        }

        // Copy validated data files into live data directory
        self::copyDir($stage . '/data', Config::dataPath());
        if (is_dir($stage . '/storage')) {
            self::copyDir($stage . '/storage', Config::storagePath());
        }

        self::removeDir($stage);
        Logger::security('admin.backup_restored', ['filename' => $safe], $adminId);
        return ['success' => true];
    }

    private static function addDirectoryToZip(\ZipArchive $zip, string $srcDir, string $zipPrefix, array $excludeDirs = []): void
    {
        if (!is_dir($srcDir)) {
            return;
        }
        $it = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($srcDir, \RecursiveDirectoryIterator::SKIP_DOTS),
            \RecursiveIteratorIterator::SELF_FIRST
        );
        foreach ($it as $item) {
            $rel = str_replace('\\', '/', substr($item->getPathname(), strlen($srcDir) + 1));
            $top = explode('/', $rel)[0] ?? '';
            if (in_array($top, $excludeDirs, true) || str_contains($rel, '.tmp.') || $rel === 'install.lock' || $rel === 'install.token') {
                continue;
            }
            if ($item->isFile()) {
                $zip->addFile($item->getPathname(), $zipPrefix . '/' . $rel);
            }
        }
    }

    private static function copyDir(string $src, string $dst): void
    {
        if (!is_dir($src)) {
            return;
        }
        @mkdir($dst, 0750, true);
        $it = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($src, \RecursiveDirectoryIterator::SKIP_DOTS),
            \RecursiveIteratorIterator::SELF_FIRST
        );
        foreach ($it as $item) {
            $rel = substr($item->getPathname(), strlen($src) + 1);
            $target = $dst . '/' . $rel;
            if ($item->isDir()) {
                @mkdir($target, 0750, true);
            } else {
                @copy($item->getPathname(), $target);
            }
        }
    }

    private static function removeDir(string $dir): void
    {
        if (!is_dir($dir)) {
            return;
        }
        $it = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($dir, \RecursiveDirectoryIterator::SKIP_DOTS),
            \RecursiveIteratorIterator::CHILD_FIRST
        );
        foreach ($it as $item) {
            $item->isDir() ? @rmdir($item->getPathname()) : @unlink($item->getPathname());
        }
        @rmdir($dir);
    }
}
