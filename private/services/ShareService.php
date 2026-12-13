<?php
declare(strict_types=1);

namespace CloudVault;

final class ShareService
{
    public static function create(string $userId, string $fileId, array $options = []): array
    {
        $file = FileService::get($userId, $fileId);
        if ($file === null || !empty($file['trashed'])) {
            return ['success' => false, 'error' => 'File not found.'];
        }

        $alias = trim((string) ($options['alias'] ?? ''));
        if ($alias !== '' && !Validator::shareAlias($alias)) {
            return ['success' => false, 'error' => 'Alias must be 3-48 characters (letters, numbers, _, -).'];
        }

        $visibility = (string) ($options['visibility'] ?? 'public_link');
        if (!in_array($visibility, ['public_link', 'registered'], true)) {
            $visibility = 'public_link';
        }

        $password = (string) ($options['password'] ?? '');
        $passwordHash = $password !== '' ? Security::hashPassword($password) : null;

        $expiresHours = (int) ($options['expires_hours'] ?? 0);
        $expiresAt = null;
        if (!empty($options['custom_expires_at'])) {
            $ts = strtotime((string) $options['custom_expires_at']);
            if ($ts === false || $ts <= time()) {
                return ['success' => false, 'error' => 'Custom expiration must be in the future.'];
            }
            $expiresAt = gmdate('c', $ts);
        } elseif ($expiresHours > 0) {
            $expiresAt = gmdate('c', time() + ($expiresHours * 3600));
        }

        $oneTime = !empty($options['one_time']);
        $shareId = Security::randomId('shr_');
        $token = Security::randomToken(16);
        $now = gmdate('c');
        $error = null;

        JsonStore::update('shares/index', static function (array $index) use ($shareId, $token, $alias, $userId, &$error): array {
            $index['schema_version'] = JsonStore::SCHEMA_VERSION;
            $tokens = (array) ($index['tokens'] ?? []);
            $aliases = (array) ($index['aliases'] ?? []);
            $byUser = (array) ($index['by_user'] ?? []);

            if ($alias !== '' && (isset($aliases[$alias]) || isset($tokens[$alias]))) {
                $error = 'This custom alias is already in use.';
                return $index;
            }

            $tokens[$token] = $shareId;
            if ($alias !== '') {
                $aliases[$alias] = $shareId;
            }
            $userList = (array) ($byUser[$userId] ?? []);
            $userList[] = $shareId;
            $byUser[$userId] = $userList;

            $index['tokens'] = $tokens;
            $index['aliases'] = $aliases;
            $index['by_user'] = $byUser;
            return $index;
        }, ['schema_version' => JsonStore::SCHEMA_VERSION, 'tokens' => [], 'aliases' => [], 'by_user' => []]);

        if ($error !== null) {
            return ['success' => false, 'error' => $error];
        }

        $record = [
            'schema_version' => JsonStore::SCHEMA_VERSION,
            'id' => $shareId,
            'file_id' => $fileId,
            'user_id' => $userId,
            'token' => $token,
            'alias' => $alias !== '' ? $alias : null,
            'visibility' => $visibility,
            'has_password' => $passwordHash !== null,
            'password_hash' => $passwordHash,
            'expires_at' => $expiresAt,
            'one_time' => $oneTime,
            'consumed' => false,
            'consumed_at' => null,
            'revoked' => false,
            'download_count' => 0,
            'created_at' => $now,
            'last_accessed_at' => null,
        ];

        JsonStore::write('shares/' . $shareId, $record);
        Logger::activity('share.create', ['share_id' => $shareId, 'file_id' => $fileId, 'one_time' => $oneTime], $userId);

        $public = self::publicShare($record, $file['original_name']);
        $public['qr_svg'] = QrCodeService::svg($public['share_url']);
        return ['success' => true, 'share' => $public];
    }

    public static function findShareId(string $tokenOrAlias): ?string
    {
        $tokenOrAlias = trim($tokenOrAlias);
        if ($tokenOrAlias === '') {
            return null;
        }
        $index = JsonStore::read('shares/index', ['tokens' => [], 'aliases' => []]);
        return $index['tokens'][$tokenOrAlias] ?? ($index['aliases'][$tokenOrAlias] ?? null);
    }

    public static function resolve(string $tokenOrAlias): array
    {
        $shareId = self::findShareId($tokenOrAlias);
        if ($shareId === null) {
            return ['valid' => false, 'reason' => 'NOT_FOUND', 'error' => 'Share link not found.'];
        }
        $share = JsonStore::read('shares/' . $shareId, []);
        if (empty($share) || !empty($share['revoked'])) {
            return ['valid' => false, 'reason' => 'REVOKED', 'error' => 'This share link has been revoked.'];
        }
        if (!empty($share['consumed'])) {
            return ['valid' => false, 'reason' => 'CONSUMED', 'error' => 'This one-time link has already been used.'];
        }
        if (!empty($share['expires_at']) && strtotime((string) $share['expires_at']) <= time()) {
            return ['valid' => false, 'reason' => 'EXPIRED', 'error' => 'This share link has expired.'];
        }

        $file = FileService::get((string) $share['user_id'], (string) $share['file_id']);
        if ($file === null || !empty($file['trashed'])) {
            return ['valid' => false, 'reason' => 'FILE_MISSING', 'error' => 'The shared file is no longer available.'];
        }
        if (!empty($file['is_temporary']) && !empty($file['expires_at']) && strtotime((string) $file['expires_at']) <= time()) {
            return ['valid' => false, 'reason' => 'EXPIRED', 'error' => 'This temporary file has expired.'];
        }

        return ['valid' => true, 'share' => $share, 'file' => $file];
    }

    /**
     * Atomically validate password, expiry, and consume one-time link under exclusive lock.
     */
    public static function authorizeDownload(string $tokenOrAlias, ?string $password = null, bool $isHeadOrRange = false, ?array $currentUser = null): array
    {
        $shareId = self::findShareId($tokenOrAlias);
        if ($shareId === null) {
            return ['success' => false, 'status' => 404, 'error' => 'Share link not found.'];
        }

        $result = ['success' => false, 'status' => 403, 'error' => 'Unauthorized.'];
        $shareRecord = null;
        $fileRecord = null;

        JsonStore::update('shares/' . $shareId, static function (array $share) use ($password, $isHeadOrRange, $currentUser, &$result, &$shareRecord, &$fileRecord): array {
            if (empty($share) || !empty($share['revoked'])) {
                $result = ['success' => false, 'status' => 410, 'error' => 'Share link has been revoked.'];
                return $share;
            }
            if (!empty($share['consumed'])) {
                $result = ['success' => false, 'status' => 410, 'error' => 'This one-time link has already been consumed.'];
                return $share;
            }
            if (!empty($share['expires_at']) && strtotime((string) $share['expires_at']) <= time()) {
                $result = ['success' => false, 'status' => 410, 'error' => 'This share link has expired.'];
                return $share;
            }
            if (($share['visibility'] ?? 'public_link') === 'registered' && $currentUser === null) {
                $result = ['success' => false, 'status' => 401, 'error' => 'Sign in required to access this shared file.'];
                return $share;
            }
            if (!empty($share['password_hash'])) {
                if (!is_string($password) || !Security::verifyPassword($password, (string) $share['password_hash'])) {
                    $result = ['success' => false, 'status' => 403, 'error' => 'Incorrect link password.', 'password_required' => true];
                    return $share;
                }
            }

            $file = FileService::get((string) $share['user_id'], (string) $share['file_id']);
            if ($file === null || !empty($file['trashed'])) {
                $result = ['success' => false, 'status' => 404, 'error' => 'File no longer exists.'];
                return $share;
            }
            if (!empty($file['is_temporary']) && !empty($file['expires_at']) && strtotime((string) $file['expires_at']) <= time()) {
                $result = ['success' => false, 'status' => 410, 'error' => 'Temporary file has expired.'];
                return $share;
            }

            if (!empty($share['one_time']) && $isHeadOrRange) {
                $isRealHead = strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? '')) === 'HEAD'
                    || (PHP_SAPI === 'cli' && empty($_SERVER['HTTP_RANGE']));
                if ($isRealHead) {
                    $shareRecord = $share;
                    $fileRecord = $file;
                    $result = ['success' => true];
                    return $share;
                }
                // GET with Range on a one-time link MUST still consume the link atomically
                $isHeadOrRange = false;
            }

            $now = gmdate('c');
            if (!$isHeadOrRange) {
                $share['download_count'] = (int) ($share['download_count'] ?? 0) + 1;
                $share['last_accessed_at'] = $now;
                if (!empty($share['one_time'])) {
                    $share['consumed'] = true;
                    $share['consumed_at'] = $now;
                }
            }

            $shareRecord = $share;
            $fileRecord = $file;
            $result = ['success' => true];
            return $share;
        });

        if (!$result['success']) {
            return $result;
        }

        if (!$isHeadOrRange && $fileRecord !== null) {
            $ownerId = (string) $fileRecord['user_id'];
            $fileId = (string) $fileRecord['id'];
            JsonStore::update('metadata/' . $ownerId, static function (array $meta) use ($fileId): array {
                if (isset($meta['files'][$fileId])) {
                    $meta['files'][$fileId]['download_count'] = (int) ($meta['files'][$fileId]['download_count'] ?? 0) + 1;
                }
                return $meta;
            });
            JsonStore::update('statistics', static function (array $stats): array {
                $stats['total_downloads'] = (int) ($stats['total_downloads'] ?? 0) + 1;
                $stats['updated_at'] = gmdate('c');
                return $stats;
            }, ['schema_version' => JsonStore::SCHEMA_VERSION, 'total_uploads' => 0, 'total_downloads' => 0, 'total_bytes_uploaded' => 0]);

            Logger::activity('share.download', ['share_id' => $shareId, 'file_id' => $fileId], $ownerId);
        }

        return ['success' => true, 'share' => $shareRecord, 'file' => $fileRecord];
    }

    public static function listByUser(string $userId): array
    {
        $index = JsonStore::read('shares/index', ['by_user' => []]);
        $ids = (array) ($index['by_user'][$userId] ?? []);
        $files = FileService::all($userId);
        $list = [];
        foreach ($ids as $sid) {
            $s = JsonStore::read('shares/' . $sid, []);
            if (empty($s)) {
                continue;
            }
            $fileName = $files[$s['file_id']]['original_name'] ?? 'Deleted File';
            $list[] = self::publicShare($s, (string) $fileName);
        }
        usort($list, static fn (array $a, array $b): int => strcmp((string) $b['created_at'], (string) $a['created_at']));
        return $list;
    }

    public static function revoke(string $userId, string $shareId, bool $isAdmin = false): array
    {
        $share = JsonStore::read('shares/' . $shareId, []);
        if (empty($share)) {
            return ['success' => false, 'error' => 'Share link not found.'];
        }
        if (!$isAdmin && ($share['user_id'] ?? '') !== $userId) {
            return ['success' => false, 'error' => 'Permission denied.'];
        }
        JsonStore::update('shares/' . $shareId, static function (array $s): array {
            $s['revoked'] = true;
            return $s;
        });
        Logger::activity('share.revoke', ['share_id' => $shareId], $userId);
        return ['success' => true];
    }

    public static function revokeByFile(string $userId, string $fileId): void
    {
        $index = JsonStore::read('shares/index', ['by_user' => []]);
        $ids = (array) ($index['by_user'][$userId] ?? []);
        foreach ($ids as $sid) {
            $s = JsonStore::read('shares/' . $sid, []);
            if (($s['file_id'] ?? '') === $fileId && empty($s['revoked'])) {
                JsonStore::update('shares/' . $sid, static function (array $rec): array {
                    $rec['revoked'] = true;
                    return $rec;
                });
            }
        }
    }

    public static function publicShare(array $share, string $fileName): array
    {
        unset($share['password_hash']);
        $key = (string) ($share['alias'] ?: $share['token']);
        $share['file_name'] = $fileName;
        $share['share_url'] = Router::shareUrl($key);
        $share['download_url'] = Router::downloadUrl($key);
        $share['embed_url'] = Router::embedUrl($key);
        return $share;
    }
}
