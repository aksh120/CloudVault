<?php
declare(strict_types=1);

namespace CloudVault;

final class StatisticsService
{
    public static function userStats(string $userId): array
    {
        $users = JsonStore::read('users', ['users' => []]);
        $user = $users['users'][$userId] ?? [];
        $files = FileService::all($userId);
        $folders = FolderService::all($userId);
        $shares = ShareService::listByUser($userId);

        $now = time();
        $activeFiles = 0;
        $tempFiles = 0;
        $trashedFiles = 0;
        $totalDownloads = 0;
        $recentUploads = [];

        foreach ($files as $f) {
            $totalDownloads += (int) ($f['download_count'] ?? 0);
            if (!empty($f['trashed'])) {
                $trashedFiles++;
                continue;
            }
            if (!empty($f['is_temporary'])) {
                if (!empty($f['expires_at']) && strtotime((string) $f['expires_at']) > $now) {
                    $tempFiles++;
                    $recentUploads[] = $f;
                }
            } else {
                $activeFiles++;
                $recentUploads[] = $f;
            }
        }

        usort($recentUploads, static fn (array $a, array $b): int => strcmp((string) $b['created_at'], (string) $a['created_at']));
        $recentUploads = array_slice($recentUploads, 0, 8);

        $activeFolders = 0;
        foreach ($folders as $fld) {
            if (empty($fld['trashed'])) {
                $activeFolders++;
            }
        }

        $activeShares = 0;
        $expiringSoonShares = 0;
        foreach ($shares as $s) {
            $expired = !empty($s['expires_at']) && strtotime((string) $s['expires_at']) <= $now;
            if (empty($s['revoked']) && empty($s['consumed']) && !$expired) {
                $activeShares++;
                if (!empty($s['expires_at']) && strtotime((string) $s['expires_at']) <= ($now + 86400)) {
                    $expiringSoonShares++;
                }
            }
        }

        $usedBytes = (int) ($user['used_bytes'] ?? 0);
        $quotaBytes = (int) ($user['quota_bytes'] ?? 10737418240);
        $availableBytes = max(0, $quotaBytes - $usedBytes);

        $logs = Logger::tail('activity', 30);
        $userActivity = array_values(array_filter($logs, static fn (array $r): bool => ($r['user_id'] ?? '') === $userId));
        $userActivity = array_slice($userActivity, 0, 8);

        return [
            'total_files' => $activeFiles,
            'total_folders' => $activeFolders,
            'used_bytes' => $usedBytes,
            'quota_bytes' => $quotaBytes,
            'available_bytes' => $availableBytes,
            'total_downloads' => $totalDownloads,
            'active_shares' => $activeShares,
            'expiring_shares' => $expiringSoonShares,
            'temporary_files' => $tempFiles,
            'trashed_files' => $trashedFiles,
            'recent_uploads' => $recentUploads,
            'recent_activity' => $userActivity,
        ];
    }
}
