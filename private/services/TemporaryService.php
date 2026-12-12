<?php
declare(strict_types=1);

namespace CloudVault;

final class TemporaryService
{
    public static function purgeExpired(?string $onlyUserId = null): int
    {
        $now = time();
        $deletedCount = 0;

        $users = JsonStore::read('users', ['users' => []]);
        $userIds = $onlyUserId !== null ? [$onlyUserId] : array_keys((array) ($users['users'] ?? []));

        foreach ($userIds as $uid) {
            $files = FileService::all((string) $uid);
            foreach ($files as $fid => $f) {
                if (!empty($f['is_temporary']) && !empty($f['expires_at'])) {
                    if (strtotime((string) $f['expires_at']) <= $now) {
                        $res = FileService::deletePermanent((string) $uid, (string) $fid);
                        if ($res['success']) {
                            $deletedCount++;
                        }
                    }
                }
            }
        }

        if ($deletedCount > 0) {
            Logger::activity('temp.purge_expired', ['deleted_count' => $deletedCount], $onlyUserId);
        }

        return $deletedCount;
    }
}
