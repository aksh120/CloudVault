<?php
declare(strict_types=1);

namespace CloudVault;

final class ZipService
{
    public const MAX_ZIP_BYTES = 2147483648; // 2 GiB
    public const MAX_ZIP_FILES = 1000;

    public static function createForSelection(string $userId, array $fileIds, array $folderIds): array
    {
        if (!class_exists('ZipArchive')) {
            return ['success' => false, 'error' => 'ZIP extension (ZipArchive) is not enabled on this server.'];
        }

        $allFiles = FileService::all($userId);
        $allFolders = FolderService::all($userId);

        $entries = []; // [ ['path' => physical, 'name' => zipInternalPath, 'size' => int] ]
        $totalSize = 0;

        foreach ($fileIds as $fid) {
            $fid = (string) $fid;
            if (isset($allFiles[$fid]) && empty($allFiles[$fid]['trashed'])) {
                $f = $allFiles[$fid];
                $phys = FileService::physicalPath($f);
                if (is_file($phys)) {
                    $sz = (int) ($f['size'] ?? 0);
                    $totalSize += $sz;
                    $entries[] = ['path' => $phys, 'name' => Security::sanitizeFilename((string) $f['original_name']), 'size' => $sz];
                }
            }
        }

        foreach ($folderIds as $fldId) {
            $fldId = (string) $fldId;
            if (!isset($allFolders[$fldId]) || !empty($allFolders[$fldId]['trashed'])) {
                continue;
            }
            $rootName = Security::sanitizeFilename((string) $allFolders[$fldId]['name']);
            $subtree = FolderService::collectSubtreeIds($allFolders, $fldId);

            // Build relative path map
            $relPaths = [$fldId => $rootName];
            foreach ($subtree as $sid) {
                if ($sid === $fldId) {
                    continue;
                }
                $chain = [];
                $cur = $sid;
                $guard = 0;
                while ($cur !== null && isset($allFolders[$cur]) && $guard < 100) {
                    $chain[] = Security::sanitizeFilename((string) $allFolders[$cur]['name']);
                    if ($cur === $fldId) {
                        break;
                    }
                    $cur = $allFolders[$cur]['parent_id'] ?? null;
                    $guard++;
                }
                $relPaths[$sid] = implode('/', array_reverse($chain));
            }

            foreach ($allFiles as $f) {
                if (empty($f['trashed']) && isset($relPaths[$f['folder_id'] ?? ''])) {
                    $phys = FileService::physicalPath($f);
                    if (is_file($phys)) {
                        $sz = (int) ($f['size'] ?? 0);
                        $totalSize += $sz;
                        $entries[] = [
                            'path' => $phys,
                            'name' => $relPaths[$f['folder_id']] . '/' . Security::sanitizeFilename((string) $f['original_name']),
                            'size' => $sz,
                        ];
                    }
                }
            }
        }

        if (empty($entries)) {
            return ['success' => false, 'error' => 'No downloadable files found in selection.'];
        }
        if (count($entries) > self::MAX_ZIP_FILES) {
            return ['success' => false, 'error' => 'Selection exceeds maximum of ' . self::MAX_ZIP_FILES . ' files per ZIP.'];
        }
        if ($totalSize > self::MAX_ZIP_BYTES) {
            return ['success' => false, 'error' => 'Selection exceeds maximum ZIP size limit.'];
        }

        $cacheDir = Config::storagePath('zip-cache');
        if (!is_dir($cacheDir)) {
            @mkdir($cacheDir, 0750, true);
        }
        $zipPath = $cacheDir . '/cv_' . bin2hex(random_bytes(8)) . '.zip';

        $zip = new \ZipArchive();
        if ($zip->open($zipPath, \ZipArchive::CREATE | \ZipArchive::OVERWRITE) !== true) {
            return ['success' => false, 'error' => 'Failed to initialize ZIP archive.'];
        }

        $usedNames = [];
        foreach ($entries as $entry) {
            $name = $entry['name'];
            if (isset($usedNames[$name])) {
                $usedNames[$name]++;
                $ext = pathinfo($name, PATHINFO_EXTENSION);
                $base = substr($name, 0, $ext !== '' ? -(strlen($ext) + 1) : strlen($name));
                $name = $ext !== '' ? "{$base} ({$usedNames[$name]}).{$ext}" : "{$base} ({$usedNames[$name]})";
            } else {
                $usedNames[$name] = 0;
            }
            $zip->addFile($entry['path'], $name);
        }
        $zip->close();

        Logger::activity('file.zip_download', ['file_count' => count($entries), 'total_bytes' => $totalSize], $userId);
        return ['success' => true, 'zip_path' => $zipPath, 'download_name' => 'CloudVault-' . gmdate('Ymd-His') . '.zip'];
    }
}
