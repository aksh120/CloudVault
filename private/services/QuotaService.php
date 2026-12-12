<?php
declare(strict_types=1);

namespace CloudVault;

final class QuotaService
{
    public static function globalUsedBytes(): int
    {
        $users = JsonStore::read('users', ['users' => []]);
        $total = 0;
        foreach ((array) ($users['users'] ?? []) as $u) {
            $total += max(0, (int) ($u['used_bytes'] ?? 0));
        }
        return $total;
    }

    public static function reserve(string $userId, int $bytes): array
    {
        if ($bytes < 0) {
            return ['success' => false, 'error' => 'Invalid byte size.'];
        }
        if ($bytes === 0) {
            return ['success' => true];
        }

        $result = ['success' => false, 'error' => 'Quota check failed.'];

        JsonStore::withLocks(['settings', 'users'], static function () use ($userId, $bytes, &$result): void {
            $settings = JsonStore::read('settings', []);
            $globalLimit = (int) ($settings['global_storage_quota'] ?? Config::get('global_storage_quota', 107374182400));

            $usersData = JsonStore::read('users', ['users' => []]);
            if (!isset($usersData['users'][$userId])) {
                $result = ['success' => false, 'error' => 'User account not found.'];
                return;
            }

            $user = $usersData['users'][$userId];
            $userUsed = max(0, (int) ($user['used_bytes'] ?? 0));
            $userLimit = (int) ($user['quota_bytes'] ?? 10737418240);

            if (($userUsed + $bytes) > $userLimit) {
                $result = ['success' => false, 'error' => 'Personal storage quota exceeded.'];
                return;
            }

            $globalUsed = 0;
            foreach ((array) $usersData['users'] as $u) {
                $globalUsed += max(0, (int) ($u['used_bytes'] ?? 0));
            }

            if ($globalLimit > 0 && ($globalUsed + $bytes) > $globalLimit) {
                $result = ['success' => false, 'error' => 'Global hosting storage capacity exceeded.'];
                return;
            }

            $usersData['users'][$userId]['used_bytes'] = $userUsed + $bytes;
            $usersData['users'][$userId]['updated_at'] = gmdate('c');
            JsonStore::write('users', $usersData);
            $result = ['success' => true, 'used_bytes' => $userUsed + $bytes];
        });

        return $result;
    }

    public static function release(string $userId, int $bytes): void
    {
        if ($bytes <= 0) {
            return;
        }
        JsonStore::update('users', static function (array $data) use ($userId, $bytes): array {
            if (isset($data['users'][$userId])) {
                $cur = max(0, (int) ($data['users'][$userId]['used_bytes'] ?? 0));
                $data['users'][$userId]['used_bytes'] = max(0, $cur - $bytes);
                $data['users'][$userId]['updated_at'] = gmdate('c');
            }
            return $data;
        });
    }
}
