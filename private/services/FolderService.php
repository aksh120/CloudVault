<?php
declare(strict_types=1);

namespace CloudVault;

final class FolderService
{
    public static function all(string $userId): array
    {
        $data = JsonStore::read('folders/' . $userId, ['folders' => []]);
        return (array) ($data['folders'] ?? []);
    }

    public static function list(string $userId, ?string $parentId = null, bool $trashed = false): array
    {
        $folders = self::all($userId);
        $result = [];
        foreach ($folders as $f) {
            if ((bool) ($f['trashed'] ?? false) !== $trashed) {
                continue;
            }
            if (!$trashed && ($f['parent_id'] ?? null) !== $parentId) {
                continue;
            }
            $result[] = $f;
        }
        usort($result, static fn (array $a, array $b): int => strcasecmp((string) $a['name'], (string) $b['name']));
        return $result;
    }

    public static function get(string $userId, string $folderId): ?array
    {
        $folders = self::all($userId);
        return $folders[$folderId] ?? null;
    }

    public static function create(string $userId, string $name, ?string $parentId = null): array
    {
        $name = trim($name);
        if ($err = Validator::folderName($name)) {
            return ['success' => false, 'error' => $err];
        }
        if ($parentId === '') {
            $parentId = null;
        }

        $folderId = Security::randomId('fld_');
        $now = gmdate('c');
        $error = null;
        $created = null;

        JsonStore::update('folders/' . $userId, static function (array $data) use ($userId, $folderId, $name, $parentId, $now, &$error, &$created): array {
            $folders = (array) ($data['folders'] ?? []);
            if ($parentId !== null && (!isset($folders[$parentId]) || !empty($folders[$parentId]['trashed']))) {
                $error = 'Parent folder not found.';
                return $data;
            }
            foreach ($folders as $f) {
                if (empty($f['trashed']) && ($f['parent_id'] ?? null) === $parentId && strcasecmp((string) $f['name'], $name) === 0) {
                    $error = 'A folder with this name already exists here.';
                    return $data;
                }
            }
            $created = [
                'id' => $folderId,
                'user_id' => $userId,
                'parent_id' => $parentId,
                'name' => $name,
                'trashed' => false,
                'trashed_at' => null,
                'created_at' => $now,
                'updated_at' => $now,
            ];
            $folders[$folderId] = $created;
            $data['schema_version'] = JsonStore::SCHEMA_VERSION;
            $data['folders'] = $folders;
            return $data;
        }, ['schema_version' => JsonStore::SCHEMA_VERSION, 'folders' => []]);

        if ($error !== null) {
            return ['success' => false, 'error' => $error];
        }
        Logger::activity('folder.create', ['folder_id' => $folderId, 'name' => $name], $userId);
        return ['success' => true, 'folder' => $created];
    }

    public static function rename(string $userId, string $folderId, string $newName): array
    {
        $newName = trim($newName);
        if ($err = Validator::folderName($newName)) {
            return ['success' => false, 'error' => $err];
        }
        $error = null;
        $updated = null;
        JsonStore::update('folders/' . $userId, static function (array $data) use ($folderId, $newName, &$error, &$updated): array {
            $folders = (array) ($data['folders'] ?? []);
            if (!isset($folders[$folderId])) {
                $error = 'Folder not found.';
                return $data;
            }
            $parentId = $folders[$folderId]['parent_id'] ?? null;
            foreach ($folders as $id => $f) {
                if ($id !== $folderId && empty($f['trashed']) && ($f['parent_id'] ?? null) === $parentId && strcasecmp((string) $f['name'], $newName) === 0) {
                    $error = 'Another folder with this name already exists here.';
                    return $data;
                }
            }
            $folders[$folderId]['name'] = $newName;
            $folders[$folderId]['updated_at'] = gmdate('c');
            $updated = $folders[$folderId];
            $data['folders'] = $folders;
            return $data;
        });

        if ($error !== null) {
            return ['success' => false, 'error' => $error];
        }
        Logger::activity('folder.rename', ['folder_id' => $folderId, 'name' => $newName], $userId);
        return ['success' => true, 'folder' => $updated];
    }

    public static function isDescendant(array $folders, string $ancestorId, ?string $candidateId): bool
    {
        $cur = $candidateId;
        $guard = 0;
        while ($cur !== null && isset($folders[$cur]) && $guard < 200) {
            if ($cur === $ancestorId) {
                return true;
            }
            $cur = $folders[$cur]['parent_id'] ?? null;
            $guard++;
        }
        return false;
    }

    public static function move(string $userId, string $folderId, ?string $targetParentId): array
    {
        if ($targetParentId === '') {
            $targetParentId = null;
        }
        $error = null;
        JsonStore::update('folders/' . $userId, static function (array $data) use ($folderId, $targetParentId, &$error): array {
            $folders = (array) ($data['folders'] ?? []);
            if (!isset($folders[$folderId])) {
                $error = 'Folder not found.';
                return $data;
            }
            if ($targetParentId !== null) {
                if (!isset($folders[$targetParentId]) || !empty($folders[$targetParentId]['trashed'])) {
                    $error = 'Target folder not found.';
                    return $data;
                }
                if ($targetParentId === $folderId || self::isDescendant($folders, $folderId, $targetParentId)) {
                    $error = 'Cannot move a folder into itself or one of its subfolders.';
                    return $data;
                }
            }
            $name = (string) $folders[$folderId]['name'];
            foreach ($folders as $id => $f) {
                if ($id !== $folderId && empty($f['trashed']) && ($f['parent_id'] ?? null) === $targetParentId && strcasecmp((string) $f['name'], $name) === 0) {
                    $error = 'A folder with this name already exists in the destination.';
                    return $data;
                }
            }
            $folders[$folderId]['parent_id'] = $targetParentId;
            $folders[$folderId]['updated_at'] = gmdate('c');
            $data['folders'] = $folders;
            return $data;
        });

        if ($error !== null) {
            return ['success' => false, 'error' => $error];
        }
        Logger::activity('folder.move', ['folder_id' => $folderId, 'target_parent_id' => $targetParentId], $userId);
        return ['success' => true];
    }

    public static function copy(string $userId, string $folderId, ?string $targetParentId): array
    {
        if ($targetParentId === '') {
            $targetParentId = null;
        }
        $folders = self::all($userId);
        if (!isset($folders[$folderId])) {
            return ['success' => false, 'error' => 'Folder not found.'];
        }
        if ($targetParentId !== null && ($targetParentId === $folderId || self::isDescendant($folders, $folderId, $targetParentId))) {
            return ['success' => false, 'error' => 'Cannot copy a folder into itself or a subfolder.'];
        }

        // Collect subtree folder IDs
        $subtreeIds = self::collectSubtreeIds($folders, $folderId);
        $files = FileService::all($userId);
        $filesToCopy = [];
        $totalBytes = 0;
        foreach ($files as $f) {
            if (empty($f['trashed']) && in_array($f['folder_id'] ?? null, $subtreeIds, true)) {
                $filesToCopy[] = $f;
                $totalBytes += (int) ($f['size'] ?? 0);
            }
        }

        $reserve = QuotaService::reserve($userId, $totalBytes);
        if (!$reserve['success']) {
            return $reserve;
        }

        $idMap = [];
        $now = gmdate('c');
        foreach ($subtreeIds as $oldId) {
            $idMap[$oldId] = Security::randomId('fld_');
        }

        JsonStore::update('folders/' . $userId, static function (array $data) use ($subtreeIds, $idMap, $folderId, $targetParentId, $now): array {
            $flds = (array) ($data['folders'] ?? []);
            foreach ($subtreeIds as $oldId) {
                $orig = $flds[$oldId];
                $newId = $idMap[$oldId];
                $newParent = ($oldId === $folderId) ? $targetParentId : ($idMap[$orig['parent_id']] ?? $targetParentId);
                $name = ($oldId === $folderId) ? $orig['name'] . ' (Copy)' : $orig['name'];
                $flds[$newId] = [
                    'id' => $newId,
                    'user_id' => $orig['user_id'],
                    'parent_id' => $newParent,
                    'name' => $name,
                    'trashed' => false,
                    'trashed_at' => null,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }
            $data['folders'] = $flds;
            return $data;
        });

        $copiedFiles = [];
        foreach ($filesToCopy as $origFile) {
            $newFileId = Security::randomId('fil_');
            $newPhys = $newFileId . '.bin';
            $srcPath = Config::storagePath(($origFile['storage_subdir'] ?? 'users/' . $userId) . '/' . $origFile['physical_name']);
            $dstPath = Config::storagePath('users/' . $userId . '/' . $newPhys);
            if (is_file($srcPath) && @copy($srcPath, $dstPath)) {
                @chmod($dstPath, 0640);
                $copyRec = $origFile;
                $copyRec['id'] = $newFileId;
                $copyRec['physical_name'] = $newPhys;
                $copyRec['storage_subdir'] = 'users/' . $userId;
                $copyRec['folder_id'] = $idMap[$origFile['folder_id']] ?? $targetParentId;
                $copyRec['download_count'] = 0;
                $copyRec['created_at'] = $now;
                $copyRec['updated_at'] = $now;
                $copiedFiles[$newFileId] = $copyRec;
            }
        }

        if (!empty($copiedFiles)) {
            JsonStore::update('metadata/' . $userId, static function (array $data) use ($copiedFiles): array {
                $data['files'] = array_merge((array) ($data['files'] ?? []), $copiedFiles);
                return $data;
            });
        }

        Logger::activity('folder.copy', ['folder_id' => $folderId, 'new_folder_id' => $idMap[$folderId]], $userId);
        return ['success' => true, 'folder_id' => $idMap[$folderId]];
    }

    public static function trash(string $userId, string $folderId): array
    {
        $folders = self::all($userId);
        if (!isset($folders[$folderId])) {
            return ['success' => false, 'error' => 'Folder not found.'];
        }
        $ids = self::collectSubtreeIds($folders, $folderId);
        $now = gmdate('c');

        JsonStore::withLocks(['folders/' . $userId, 'metadata/' . $userId], static function () use ($userId, $ids, $now): void {
            JsonStore::update('folders/' . $userId, static function (array $data) use ($ids, $now): array {
                foreach ($ids as $id) {
                    if (isset($data['folders'][$id])) {
                        $data['folders'][$id]['trashed'] = true;
                        $data['folders'][$id]['trashed_at'] = $now;
                    }
                }
                return $data;
            });
            JsonStore::update('metadata/' . $userId, static function (array $data) use ($ids, $now): array {
                foreach ((array) ($data['files'] ?? []) as $fid => $f) {
                    if (in_array($f['folder_id'] ?? null, $ids, true) && empty($f['trashed'])) {
                        $data['files'][$fid]['trashed'] = true;
                        $data['files'][$fid]['trashed_at'] = $now;
                    }
                }
                return $data;
            });
        });

        Logger::activity('folder.trash', ['folder_id' => $folderId], $userId);
        return ['success' => true];
    }

    public static function restore(string $userId, string $folderId): array
    {
        $folders = self::all($userId);
        if (!isset($folders[$folderId])) {
            return ['success' => false, 'error' => 'Folder not found.'];
        }
        $ids = self::collectSubtreeIds($folders, $folderId);

        JsonStore::withLocks(['folders/' . $userId, 'metadata/' . $userId], static function () use ($userId, $folders, $folderId, $ids): void {
            JsonStore::update('folders/' . $userId, static function (array $data) use ($folders, $folderId, $ids): array {
                $parentId = $folders[$folderId]['parent_id'] ?? null;
                if ($parentId !== null && (!isset($data['folders'][$parentId]) || !empty($data['folders'][$parentId]['trashed']))) {
                    $data['folders'][$folderId]['parent_id'] = null;
                }
                foreach ($ids as $id) {
                    if (isset($data['folders'][$id])) {
                        $data['folders'][$id]['trashed'] = false;
                        $data['folders'][$id]['trashed_at'] = null;
                    }
                }
                return $data;
            });
            JsonStore::update('metadata/' . $userId, static function (array $data) use ($ids): array {
                foreach ((array) ($data['files'] ?? []) as $fid => $f) {
                    if (in_array($f['folder_id'] ?? null, $ids, true)) {
                        $data['files'][$fid]['trashed'] = false;
                        $data['files'][$fid]['trashed_at'] = null;
                    }
                }
                return $data;
            });
        });

        Logger::activity('folder.restore', ['folder_id' => $folderId], $userId);
        return ['success' => true];
    }

    public static function deletePermanent(string $userId, string $folderId): array
    {
        $folders = self::all($userId);
        if (!isset($folders[$folderId])) {
            return ['success' => false, 'error' => 'Folder not found.'];
        }
        $ids = self::collectSubtreeIds($folders, $folderId);
        $files = FileService::all($userId);
        foreach ($files as $fid => $f) {
            if (in_array($f['folder_id'] ?? null, $ids, true)) {
                FileService::deletePermanent($userId, $fid);
            }
        }

        JsonStore::update('folders/' . $userId, static function (array $data) use ($ids): array {
            foreach ($ids as $id) {
                unset($data['folders'][$id]);
            }
            return $data;
        });

        Logger::activity('folder.delete_permanent', ['folder_id' => $folderId], $userId);
        return ['success' => true];
    }

    public static function breadcrumbs(string $userId, ?string $folderId): array
    {
        $folders = self::all($userId);
        $trail = [];
        $cur = $folderId;
        $guard = 0;
        while ($cur !== null && isset($folders[$cur]) && $guard < 100) {
            $trail[] = ['id' => $cur, 'name' => $folders[$cur]['name']];
            $cur = $folders[$cur]['parent_id'] ?? null;
            $guard++;
        }
        return array_reverse($trail);
    }

    public static function collectSubtreeIds(array $folders, string $rootId): array
    {
        $result = [$rootId];
        $queue = [$rootId];
        while (!empty($queue)) {
            $parent = array_shift($queue);
            foreach ($folders as $id => $f) {
                if (($f['parent_id'] ?? null) === $parent && !in_array($id, $result, true)) {
                    $result[] = $id;
                    $queue[] = $id;
                }
            }
        }
        return $result;
    }
}
