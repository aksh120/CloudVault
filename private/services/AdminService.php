<?php
declare(strict_types=1);

namespace CloudVault;

final class AdminService
{
    public static function overview(): array
    {
        $users = array_values((array) (JsonStore::read('users', ['users' => []])['users'] ?? []));
        $settings = JsonStore::read('settings', []);
        $stats = JsonStore::read('statistics', []);

        $active = 0;
        $suspended = 0;
        $pending = 0;
        $globalUsed = 0;
        $totalFiles = 0;
        $recentUploads = [];

        foreach ($users as $u) {
            $status = (string) ($u['status'] ?? 'active');
            if ($status === 'active') {
                $active++;
            } elseif ($status === 'suspended') {
                $suspended++;
            } else {
                $pending++;
            }
            $globalUsed += max(0, (int) ($u['used_bytes'] ?? 0));

            $files = FileService::all((string) $u['id']);
            foreach ($files as $f) {
                if (empty($f['trashed'])) {
                    $totalFiles++;
                    $f['owner_username'] = $u['username'];
                    $recentUploads[] = $f;
                }
            }
        }

        usort($recentUploads, static fn (array $a, array $b): int => strcmp((string) $b['created_at'], (string) $a['created_at']));

        return [
            'total_users' => count($users),
            'active_users' => $active,
            'suspended_users' => $suspended,
            'pending_users' => $pending,
            'total_files' => $totalFiles,
            'global_used_bytes' => $globalUsed,
            'global_quota_bytes' => (int) ($settings['global_storage_quota'] ?? 107374182400),
            'total_downloads' => (int) ($stats['total_downloads'] ?? 0),
            'total_uploads' => (int) ($stats['total_uploads'] ?? 0),
            'recent_uploads' => array_slice($recentUploads, 0, 10),
        ];
    }

    public static function listUsers(): array
    {
        $users = array_values((array) (JsonStore::read('users', ['users' => []])['users'] ?? []));
        return array_map([AuthService::class, 'publicUser'], $users);
    }

    public static function createUser(string $adminId, array $input): array
    {
        $settings = JsonStore::read('settings', []);
        $defaultGb = max(0.1, ((int) ($settings['default_user_quota'] ?? 10737418240)) / (1024 * 1024 * 1024));
        $username = trim((string) ($input['username'] ?? ''));
        $email = strtolower(trim((string) ($input['email'] ?? '')));
        $password = (string) ($input['password'] ?? '');
        $role = in_array($input['role'] ?? 'user', ['user', 'admin'], true) ? (string) $input['role'] : 'user';
        $quotaGb = isset($input['quota_gb']) && $input['quota_gb'] !== '' ? max(0.1, (float) $input['quota_gb']) : $defaultGb;
        $quotaBytes = (int) round($quotaGb * 1024 * 1024 * 1024);

        if (!Validator::username($username)) {
            return ['success' => false, 'error' => 'Invalid username.'];
        }
        if (!Validator::email($email)) {
            return ['success' => false, 'error' => 'Invalid email address.'];
        }
        if ($err = Validator::password($password)) {
            return ['success' => false, 'error' => $err];
        }

        $userId = Security::randomId('usr_');
        $now = gmdate('c');
        $error = null;
        $record = [
            'id' => $userId,
            'username' => $username,
            'email' => $email,
            'password_hash' => Security::hashPassword($password),
            'role' => $role,
            'status' => 'active',
            'quota_bytes' => $quotaBytes,
            'used_bytes' => 0,
            'theme' => 'dark',
            'created_at' => $now,
            'updated_at' => $now,
            'last_login_at' => null,
        ];

        JsonStore::update('users', static function (array $data) use ($record, $username, $email, &$error): array {
            foreach ((array) ($data['users'] ?? []) as $u) {
                if (strcasecmp((string) $u['username'], $username) === 0 || strcasecmp((string) $u['email'], $email) === 0) {
                    $error = 'Username or email already exists.';
                    return $data;
                }
            }
            $data['users'][$record['id']] = $record;
            return $data;
        });

        if ($error !== null) {
            return ['success' => false, 'error' => $error];
        }
        JsonStore::write('metadata/' . $userId, ['schema_version' => JsonStore::SCHEMA_VERSION, 'files' => []]);
        JsonStore::write('folders/' . $userId, ['schema_version' => JsonStore::SCHEMA_VERSION, 'folders' => []]);
        @mkdir(Config::storagePath('users/' . $userId), 0750, true);
        Logger::activity('admin.user_created', ['target_user_id' => $userId, 'username' => $username], $adminId);
        return ['success' => true, 'user' => AuthService::publicUser($record)];
    }

    public static function updateUser(string $adminId, string $targetId, array $input): array
    {
        $error = null;
        JsonStore::update('users', static function (array $data) use ($adminId, $targetId, $input, &$error): array {
            if (!isset($data['users'][$targetId])) {
                $error = 'User not found.';
                return $data;
            }
            if (isset($input['status']) && in_array($input['status'], ['active', 'suspended', 'pending'], true)) {
                if ($targetId === $adminId && $input['status'] !== 'active') {
                    $error = 'You cannot suspend your own administrator account.';
                    return $data;
                }
                $data['users'][$targetId]['status'] = $input['status'];
            }
            if (isset($input['role']) && in_array($input['role'], ['user', 'admin'], true)) {
                if ($targetId === $adminId && $input['role'] !== 'admin') {
                    $error = 'You cannot demote your own administrator account.';
                    return $data;
                }
                $data['users'][$targetId]['role'] = $input['role'];
            }
            if (isset($input['quota_gb'])) {
                $gb = max(0.1, (float) $input['quota_gb']);
                $data['users'][$targetId]['quota_bytes'] = (int) round($gb * 1024 * 1024 * 1024);
            }
            $data['users'][$targetId]['updated_at'] = gmdate('c');
            return $data;
        });

        if ($error !== null) {
            return ['success' => false, 'error' => $error];
        }
        Logger::activity('admin.user_updated', ['target_user_id' => $targetId], $adminId);
        return ['success' => true];
    }

    public static function setDefaultUserQuota(string $adminId, float $quotaGb, bool $applyToAllExisting = false): array
    {
        if ($quotaGb < 0.01 || $quotaGb > 1000000) {
            return ['success' => false, 'error' => 'Default quota must be at least 0.01 GiB.'];
        }
        $quotaBytes = (int) round($quotaGb * 1024 * 1024 * 1024);

        JsonStore::update('settings', static function (array $s) use ($quotaBytes): array {
            $s['default_user_quota'] = $quotaBytes;
            return $s;
        });

        $updatedUsers = 0;
        if ($applyToAllExisting) {
            JsonStore::update('users', static function (array $d) use ($quotaBytes, &$updatedUsers): array {
                $now = gmdate('c');
                foreach ((array) ($d['users'] ?? []) as $uid => $u) {
                    $d['users'][$uid]['quota_bytes'] = $quotaBytes;
                    $d['users'][$uid]['updated_at'] = $now;
                    $updatedUsers++;
                }
                return $d;
            });
        }

        Logger::activity('admin.default_quota_updated', [
            'quota_bytes' => $quotaBytes,
            'apply_to_all_existing' => $applyToAllExisting,
            'updated_users' => $updatedUsers,
        ], $adminId);

        return ['success' => true, 'quota_bytes' => $quotaBytes, 'updated_users' => $updatedUsers];
    }

    public static function deleteUser(string $adminId, string $targetId): array
    {
        if ($adminId === $targetId) {
            return ['success' => false, 'error' => 'Cannot delete your own account.'];
        }
        $files = FileService::all($targetId);
        foreach (array_keys($files) as $fid) {
            FileService::deletePermanent($targetId, (string) $fid);
        }
        JsonStore::delete('metadata/' . $targetId);
        JsonStore::delete('folders/' . $targetId);
        JsonStore::update('users', static function (array $data) use ($targetId): array {
            unset($data['users'][$targetId]);
            return $data;
        });
        Logger::security('admin.user_deleted', ['target_user_id' => $targetId], $adminId);
        return ['success' => true];
    }

    public static function allFiles(string $adminId): array
    {
        Logger::security('admin.all_files_viewed', [], $adminId);
        $users = JsonStore::read('users', ['users' => []])['users'] ?? [];
        $all = [];
        foreach ($users as $uid => $u) {
            foreach (FileService::all((string) $uid) as $f) {
                $f['owner_username'] = $u['username'] ?? $uid;
                $all[] = $f;
            }
        }
        usort($all, static fn (array $a, array $b): int => strcmp((string) $b['created_at'], (string) $a['created_at']));
        return $all;
    }

    public static function allShares(): array
    {
        $index = JsonStore::read('shares/index', ['tokens' => []]);
        $users = JsonStore::read('users', ['users' => []])['users'] ?? [];
        $shares = [];
        foreach ((array) ($index['tokens'] ?? []) as $shareId) {
            $s = JsonStore::read('shares/' . $shareId, []);
            if (!empty($s)) {
                $s['owner_username'] = $users[$s['user_id']]['username'] ?? $s['user_id'];
                $shares[] = $s;
            }
        }
        usort($shares, static fn (array $a, array $b): int => strcmp((string) $b['created_at'], (string) $a['created_at']));
        return $shares;
    }

    public static function activitySeries(int $days = 7): array
    {
        $series = [];
        for ($i = $days - 1; $i >= 0; $i--) {
            $date = gmdate('Y-m-d', time() - ($i * 86400));
            $uploads = 0;
            $downloads = 0;
            $file = Config::logPath("activity-{$date}.jsonl");
            if (is_file($file)) {
                $fh = fopen($file, 'rb');
                if ($fh) {
                    while (($line = fgets($fh)) !== false) {
                        $rec = json_decode($line, true);
                        if (!is_array($rec)) {
                            continue;
                        }
                        if (($rec['event'] ?? '') === 'file.upload') {
                            $uploads++;
                        } elseif (($rec['event'] ?? '') === 'share.download') {
                            $downloads++;
                        }
                    }
                    fclose($fh);
                }
            }
            $series[] = ['date' => $date, 'uploads' => $uploads, 'downloads' => $downloads];
        }
        return $series;
    }
}
