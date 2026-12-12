<?php
declare(strict_types=1);

namespace CloudVault;

final class MaintenanceService
{
    public static function runCleanup(): array
    {
        $tempPurged = TemporaryService::purgeExpired();
        $expiredShares = self::purgeExpiredShares();
        $zipPurged = self::cleanZipCache();
        $trashPurged = self::purgeOldTrash();

        Logger::activity('system.cleanup', [
            'temp_purged' => $tempPurged,
            'expired_shares' => $expiredShares,
            'zip_purged' => $zipPurged,
            'trash_purged' => $trashPurged,
        ]);

        return [
            'temp_purged' => $tempPurged,
            'expired_shares' => $expiredShares,
            'zip_purged' => $zipPurged,
            'trash_purged' => $trashPurged,
        ];
    }

    public static function purgeExpiredShares(): int
    {
        $index = JsonStore::read('shares/index', ['tokens' => []]);
        $now = time();
        $count = 0;
        foreach ((array) ($index['tokens'] ?? []) as $shareId) {
            $s = JsonStore::read('shares/' . $shareId, []);
            if (!empty($s) && empty($s['revoked']) && !empty($s['expires_at']) && strtotime((string) $s['expires_at']) <= $now) {
                JsonStore::update('shares/' . $shareId, static function (array $rec): array {
                    $rec['revoked'] = true;
                    return $rec;
                });
                $count++;
            }
        }
        return $count;
    }

    public static function cleanZipCache(int $maxAgeSeconds = 3600): int
    {
        $dir = Config::storagePath('zip-cache');
        if (!is_dir($dir)) {
            return 0;
        }
        $now = time();
        $count = 0;
        foreach (glob($dir . '/*.zip') ?: [] as $file) {
            if (($now - (int) filemtime($file)) >= $maxAgeSeconds) {
                if (@unlink($file)) {
                    $count++;
                }
            }
        }
        return $count;
    }

    public static function purgeOldTrash(): int
    {
        $settings = JsonStore::read('settings', []);
        $days = max(1, (int) ($settings['trash_retention_days'] ?? 30));
        $cutoff = time() - ($days * 86400);
        $users = JsonStore::read('users', ['users' => []])['users'] ?? [];
        $count = 0;

        foreach (array_keys($users) as $uid) {
            foreach (FileService::all((string) $uid) as $fid => $f) {
                if (!empty($f['trashed']) && !empty($f['trashed_at']) && strtotime((string) $f['trashed_at']) <= $cutoff) {
                    if (FileService::deletePermanent((string) $uid, (string) $fid)['success']) {
                        $count++;
                    }
                }
            }
        }
        return $count;
    }

    public static function reconcileStorage(): array
    {
        $usersData = JsonStore::read('users', ['users' => []]);
        $adjusted = 0;
        foreach ((array) ($usersData['users'] ?? []) as $uid => $u) {
            $actual = 0;
            foreach (FileService::all((string) $uid) as $f) {
                $actual += max(0, (int) ($f['size'] ?? 0));
            }
            if ((int) ($u['used_bytes'] ?? 0) !== $actual) {
                JsonStore::update('users', static function (array $d) use ($uid, $actual): array {
                    if (isset($d['users'][$uid])) {
                        $d['users'][$uid]['used_bytes'] = $actual;
                    }
                    return $d;
                });
                $adjusted++;
            }
        }
        Logger::activity('system.reconcile_storage', ['adjusted_users' => $adjusted]);
        return ['adjusted_users' => $adjusted];
    }

    public static function checkJsonIntegrity(): array
    {
        $dataDir = Config::dataPath();
        $checked = 0;
        $corrupt = [];
        $it = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($dataDir, \RecursiveDirectoryIterator::SKIP_DOTS));
        foreach ($it as $item) {
            if ($item->isFile() && strtolower($item->getExtension()) === 'json') {
                $checked++;
                $raw = @file_get_contents($item->getPathname());
                if ($raw === false || json_decode($raw, true) === null && json_last_error() !== JSON_ERROR_NONE) {
                    $corrupt[] = $item->getPathname();
                }
            }
        }
        return ['checked' => $checked, 'corrupt' => $corrupt];
    }

    public static function rotateLogs(int $keepDays = 30): int
    {
        $dir = Config::logPath();
        if (!is_dir($dir)) {
            return 0;
        }
        $cutoff = time() - ($keepDays * 86400);
        $removed = 0;
        foreach (glob($dir . '/*.jsonl') ?: [] as $file) {
            if ((int) filemtime($file) < $cutoff && @unlink($file)) {
                $removed++;
            }
        }
        return $removed;
    }
}
