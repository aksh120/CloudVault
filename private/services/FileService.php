<?php
declare(strict_types=1);

namespace CloudVault;

final class FileService
{
    public static function all(string $userId): array
    {
        $data = JsonStore::read('metadata/' . $userId, ['files' => []]);
        return (array) ($data['files'] ?? []);
    }

    public static function get(string $userId, string $fileId): ?array
    {
        $files = self::all($userId);
        return $files[$fileId] ?? null;
    }

    public static function physicalPath(array $file): string
    {
        $subdir = (string) ($file['storage_subdir'] ?? ('users/' . $file['user_id']));
        return Config::storagePath($subdir . '/' . $file['physical_name']);
    }

    public static function list(string $userId, array $filters = []): array
    {
        $files = self::all($userId);
        $trashed = !empty($filters['trashed']);
        $isTemp = isset($filters['is_temporary']) ? (bool) $filters['is_temporary'] : null;
        $folderId = array_key_exists('folder_id', $filters) ? ($filters['folder_id'] === '' ? null : $filters['folder_id']) : false;
        $search = strtolower(trim((string) ($filters['search'] ?? '')));
        $extFilter = strtolower(trim((string) ($filters['extension'] ?? '')));

        $result = [];
        $now = time();

        foreach ($files as $f) {
            if ((bool) ($f['trashed'] ?? false) !== $trashed) {
                continue;
            }
            if ($isTemp !== null && (bool) ($f['is_temporary'] ?? false) !== $isTemp) {
                continue;
            }
            // Skip expired temporary files in listings
            if (!empty($f['is_temporary']) && !empty($f['expires_at']) && strtotime((string) $f['expires_at']) <= $now) {
                continue;
            }
            if ($folderId !== false && ($f['folder_id'] ?? null) !== $folderId) {
                continue;
            }
            if ($search !== '' && !str_contains(strtolower((string) $f['original_name']), $search)) {
                continue;
            }
            if ($extFilter !== '' && strtolower((string) ($f['extension'] ?? '')) !== $extFilter) {
                continue;
            }
            $result[] = $f;
        }

        $sort = (string) ($filters['sort'] ?? 'created_at');
        $dir = strtolower((string) ($filters['dir'] ?? 'desc')) === 'asc' ? 1 : -1;

        usort($result, static function (array $a, array $b) use ($sort, $dir): int {
            $cmp = match ($sort) {
                'name' => strcasecmp((string) $a['original_name'], (string) $b['original_name']),
                'size' => ((int) $a['size']) <=> ((int) $b['size']),
                default => strcmp((string) $a['created_at'], (string) $b['created_at']),
            };
            return $cmp * $dir;
        });

        return $result;
    }

    public static function rename(string $userId, string $fileId, string $newName): array
    {
        $newName = Security::sanitizeFilename($newName);
        if ($newName === '' || $newName === 'file') {
            return ['success' => false, 'error' => 'Invalid filename.'];
        }
        $ext = strtolower((string) pathinfo($newName, PATHINFO_EXTENSION));
        $settings = JsonStore::read('settings', []);
        $blocked = array_map('strtolower', (array) ($settings['blocked_extensions'] ?? []));
        if ($ext !== '' && in_array($ext, $blocked, true)) {
            return ['success' => false, 'error' => "Extension '.{$ext}' is not allowed."];
        }

        $error = null;
        $updated = null;
        JsonStore::update('metadata/' . $userId, static function (array $data) use ($fileId, $newName, $ext, &$error, &$updated): array {
            if (!isset($data['files'][$fileId])) {
                $error = 'File not found.';
                return $data;
            }
            $data['files'][$fileId]['original_name'] = $newName;
            $data['files'][$fileId]['extension'] = $ext;
            $data['files'][$fileId]['updated_at'] = gmdate('c');
            $updated = $data['files'][$fileId];
            return $data;
        });

        if ($error !== null) {
            return ['success' => false, 'error' => $error];
        }
        Logger::activity('file.rename', ['file_id' => $fileId, 'name' => $newName], $userId);
        return ['success' => true, 'file' => $updated];
    }

    public static function move(string $userId, string $fileId, ?string $targetFolderId): array
    {
        if ($targetFolderId === '') {
            $targetFolderId = null;
        }
        if ($targetFolderId !== null) {
            $folder = FolderService::get($userId, $targetFolderId);
            if ($folder === null || !empty($folder['trashed'])) {
                return ['success' => false, 'error' => 'Target folder not found.'];
            }
        }

        $error = null;
        JsonStore::update('metadata/' . $userId, static function (array $data) use ($fileId, $targetFolderId, &$error): array {
            if (!isset($data['files'][$fileId])) {
                $error = 'File not found.';
                return $data;
            }
            $data['files'][$fileId]['folder_id'] = $targetFolderId;
            $data['files'][$fileId]['updated_at'] = gmdate('c');
            return $data;
        });

        if ($error !== null) {
            return ['success' => false, 'error' => $error];
        }
        Logger::activity('file.move', ['file_id' => $fileId, 'folder_id' => $targetFolderId], $userId);
        return ['success' => true];
    }

    public static function copy(string $userId, string $fileId, ?string $targetFolderId): array
    {
        if ($targetFolderId === '') {
            $targetFolderId = null;
        }
        $orig = self::get($userId, $fileId);
        if ($orig === null || !empty($orig['trashed'])) {
            return ['success' => false, 'error' => 'File not found.'];
        }
        if ($targetFolderId !== null) {
            $folder = FolderService::get($userId, $targetFolderId);
            if ($folder === null || !empty($folder['trashed'])) {
                return ['success' => false, 'error' => 'Target folder not found.'];
            }
        }

        $size = (int) ($orig['size'] ?? 0);
        $reserve = QuotaService::reserve($userId, $size);
        if (!$reserve['success']) {
            return $reserve;
        }

        $newId = Security::randomId('fil_');
        $newPhys = $newId . '.bin';
        $src = self::physicalPath($orig);
        $dstDir = Config::storagePath('users/' . $userId);
        if (!is_dir($dstDir)) {
            @mkdir($dstDir, 0750, true);
        }
        $dst = $dstDir . '/' . $newPhys;

        if (!is_file($src) || !@copy($src, $dst)) {
            QuotaService::release($userId, $size);
            return ['success' => false, 'error' => 'Failed to copy physical file.'];
        }
        @chmod($dst, 0640);

        $now = gmdate('c');
        $ext = pathinfo($orig['original_name'], PATHINFO_EXTENSION);
        $base = pathinfo($orig['original_name'], PATHINFO_FILENAME);
        $copyName = $ext !== '' ? "{$base} (Copy).{$ext}" : "{$base} (Copy)";

        $copyRec = $orig;
        $copyRec['id'] = $newId;
        $copyRec['folder_id'] = $targetFolderId;
        $copyRec['original_name'] = $copyName;
        $copyRec['physical_name'] = $newPhys;
        $copyRec['storage_subdir'] = 'users/' . $userId;
        $copyRec['is_temporary'] = false;
        $copyRec['expires_at'] = null;
        $copyRec['download_count'] = 0;
        $copyRec['created_at'] = $now;
        $copyRec['updated_at'] = $now;

        JsonStore::update('metadata/' . $userId, static function (array $data) use ($newId, $copyRec): array {
            $data['files'][$newId] = $copyRec;
            return $data;
        });

        Logger::activity('file.copy', ['file_id' => $fileId, 'new_file_id' => $newId], $userId);
        return ['success' => true, 'file' => $copyRec];
    }

    public static function trash(string $userId, string $fileId): array
    {
        $error = null;
        JsonStore::update('metadata/' . $userId, static function (array $data) use ($fileId, &$error): array {
            if (!isset($data['files'][$fileId])) {
                $error = 'File not found.';
                return $data;
            }
            $data['files'][$fileId]['trashed'] = true;
            $data['files'][$fileId]['trashed_at'] = gmdate('c');
            return $data;
        });
        if ($error !== null) {
            return ['success' => false, 'error' => $error];
        }
        Logger::activity('file.trash', ['file_id' => $fileId], $userId);
        return ['success' => true];
    }

    public static function restore(string $userId, string $fileId): array
    {
        $error = null;
        $folders = FolderService::all($userId);
        JsonStore::update('metadata/' . $userId, static function (array $data) use ($fileId, $folders, &$error): array {
            if (!isset($data['files'][$fileId])) {
                $error = 'File not found.';
                return $data;
            }
            $fid = $data['files'][$fileId]['folder_id'] ?? null;
            if ($fid !== null && (!isset($folders[$fid]) || !empty($folders[$fid]['trashed']))) {
                $data['files'][$fileId]['folder_id'] = null;
            }
            $data['files'][$fileId]['trashed'] = false;
            $data['files'][$fileId]['trashed_at'] = null;
            return $data;
        });
        if ($error !== null) {
            return ['success' => false, 'error' => $error];
        }
        Logger::activity('file.restore', ['file_id' => $fileId], $userId);
        return ['success' => true];
    }

    public static function deletePermanent(string $userId, string $fileId): array
    {
        $removed = null;
        JsonStore::update('metadata/' . $userId, static function (array $data) use ($fileId, &$removed): array {
            if (isset($data['files'][$fileId])) {
                $removed = $data['files'][$fileId];
                unset($data['files'][$fileId]);
            }
            return $data;
        });

        if ($removed === null) {
            return ['success' => false, 'error' => 'File not found.'];
        }

        $path = self::physicalPath($removed);
        if (is_file($path)) {
            @unlink($path);
        }
        QuotaService::release($userId, (int) ($removed['size'] ?? 0));

        if (class_exists(ShareService::class)) {
            ShareService::revokeByFile($userId, $fileId);
        }

        Logger::activity('file.delete_permanent', ['file_id' => $fileId, 'name' => $removed['original_name']], $userId);
        return ['success' => true];
    }
}
