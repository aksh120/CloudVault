<?php
declare(strict_types=1);

namespace CloudVault;

final class UploadService
{
    public const MAX_UPLOAD_BYTES = 524288000; // 500 MiB

    public static function handleUpload(array $user, array $fileEntry, array $options = []): array
    {
        $userId = (string) $user['id'];
        $settings = JsonStore::read('settings', []);

        $errCode = (int) ($fileEntry['error'] ?? UPLOAD_ERR_NO_FILE);
        if ($errCode !== UPLOAD_ERR_OK) {
            return ['success' => false, 'error' => self::uploadErrorMessage($errCode), 'error_code' => 'UPLOAD_PHP_ERROR'];
        }

        $tmpPath = (string) ($fileEntry['tmp_name'] ?? '');
        if ($tmpPath === '' || !is_file($tmpPath)) {
            return ['success' => false, 'error' => 'Uploaded temporary file is missing.', 'error_code' => 'MISSING_TMP'];
        }

        $size = (int) @filesize($tmpPath);
        $maxBytes = min(self::MAX_UPLOAD_BYTES, (int) ($settings['max_upload_bytes'] ?? self::MAX_UPLOAD_BYTES));
        if ($size <= 0) {
            @unlink($tmpPath);
            return ['success' => false, 'error' => 'Empty files cannot be uploaded.', 'error_code' => 'EMPTY_FILE'];
        }
        if ($size > $maxBytes) {
            @unlink($tmpPath);
            return [
                'success' => false,
                'error' => 'File exceeds maximum allowed size of ' . Environment::formatBytes($maxBytes) . '.',
                'error_code' => 'FILE_TOO_LARGE',
            ];
        }

        // Upload rate limit
        $rateLimit = (int) ($settings['upload_rate_limit_per_hour'] ?? 30);
        if ($rateLimit > 0 && empty($options['skip_rate_limit'])) {
            $rate = RateLimiter::hit('upload', $userId, $rateLimit, 3600);
            if (!$rate['allowed']) {
                @unlink($tmpPath);
                return [
                    'success' => false,
                    'error' => "Upload rate limit reached. Try again in {$rate['retry_after']} seconds.",
                    'error_code' => 'RATE_LIMITED',
                ];
            }
        }

        $originalName = Security::sanitizeFilename((string) ($fileEntry['name'] ?? 'file'));
        $ext = strtolower((string) pathinfo($originalName, PATHINFO_EXTENSION));

        $blocked = array_map('strtolower', (array) ($settings['blocked_extensions'] ?? []));
        $allowed = array_map('strtolower', (array) ($settings['allowed_extensions'] ?? []));

        if ($ext !== '' && in_array($ext, $blocked, true)) {
            @unlink($tmpPath);
            return ['success' => false, 'error' => "File extension '.{$ext}' is blocked for security.", 'error_code' => 'BLOCKED_EXTENSION'];
        }
        if (!empty($allowed) && ($ext === '' || !in_array($ext, $allowed, true))) {
            @unlink($tmpPath);
            return ['success' => false, 'error' => "File extension '.{$ext}' is not permitted.", 'error_code' => 'EXTENSION_NOT_ALLOWED'];
        }

        $mime = self::detectMime($tmpPath);
        $folderId = isset($options['folder_id']) && $options['folder_id'] !== '' ? (string) $options['folder_id'] : null;
        if ($folderId !== null && !Validator::id($folderId)) {
            @unlink($tmpPath);
            return ['success' => false, 'error' => 'Invalid target folder.', 'error_code' => 'INVALID_FOLDER'];
        }

        $duplicateAction = (string) ($options['duplicate_action'] ?? 'rename');
        if (!in_array($duplicateAction, ['rename', 'overwrite', 'skip'], true)) {
            $duplicateAction = 'rename';
        }

        $isTemp = !empty($options['is_temporary']);
        $expiresAt = null;
        if ($isTemp) {
            $expiresAt = self::resolveExpiration($options);
            if ($expiresAt === null) {
                @unlink($tmpPath);
                return ['success' => false, 'error' => 'Invalid expiration time for temporary file.', 'error_code' => 'INVALID_EXPIRY'];
            }
        }

        // Check duplicate in folder
        $metaKey = 'metadata/' . $userId;
        $meta = JsonStore::read($metaKey, ['schema_version' => JsonStore::SCHEMA_VERSION, 'files' => []]);
        $existingId = null;
        $existingNames = [];
        foreach ((array) ($meta['files'] ?? []) as $fid => $f) {
            if (!empty($f['trashed'])) {
                continue;
            }
            if (($f['folder_id'] ?? null) === $folderId && (bool) ($f['is_temporary'] ?? false) === $isTemp) {
                $existingNames[strtolower((string) $f['original_name'])] = true;
                if (strcasecmp((string) $f['original_name'], $originalName) === 0) {
                    $existingId = $fid;
                }
            }
        }

        if ($existingId !== null) {
            if ($duplicateAction === 'skip') {
                @unlink($tmpPath);
                return ['success' => false, 'error' => 'A file with this name already exists (skipped).', 'error_code' => 'DUPLICATE_SKIPPED'];
            }
            if ($duplicateAction === 'rename') {
                $originalName = self::uniqueName($originalName, $existingNames);
            }
        }

        // Reserve quota atomically
        $reserve = QuotaService::reserve($userId, $size);
        if (!$reserve['success']) {
            @unlink($tmpPath);
            return ['success' => false, 'error' => $reserve['error'], 'error_code' => 'QUOTA_EXCEEDED'];
        }

        $fileId = Security::randomId('fil_');
        $physicalName = $fileId . '.bin';
        $subDir = $isTemp ? 'temporary/' . $userId : 'users/' . $userId;
        $destDir = Config::storagePath($subDir);
        if (!is_dir($destDir)) {
            @mkdir($destDir, 0750, true);
        }
        $destPath = $destDir . '/' . $physicalName;

        $moved = is_uploaded_file($tmpPath) ? @move_uploaded_file($tmpPath, $destPath) : @rename($tmpPath, $destPath);
        if (!$moved) {
            QuotaService::release($userId, $size);
            @unlink($tmpPath);
            return ['success' => false, 'error' => 'Failed to store uploaded file safely.', 'error_code' => 'STORAGE_WRITE_FAILED'];
        }
        @chmod($destPath, 0640);

        $now = gmdate('c');
        $record = [
            'id' => $fileId,
            'user_id' => $userId,
            'folder_id' => $folderId,
            'original_name' => $originalName,
            'physical_name' => $physicalName,
            'storage_subdir' => $subDir,
            'size' => $size,
            'mime_type' => $mime,
            'extension' => $ext,
            'visibility' => (string) ($settings['default_visibility'] ?? 'private'),
            'is_temporary' => $isTemp,
            'expires_at' => $expiresAt,
            'trashed' => false,
            'trashed_at' => null,
            'download_count' => 0,
            'created_at' => $now,
            'updated_at' => $now,
        ];

        $replacedFile = null;
        JsonStore::update($metaKey, static function (array $data) use ($record, $existingId, $duplicateAction, &$replacedFile): array {
            $data['schema_version'] = JsonStore::SCHEMA_VERSION;
            $files = (array) ($data['files'] ?? []);
            if ($existingId !== null && $duplicateAction === 'overwrite' && isset($files[$existingId])) {
                $replacedFile = $files[$existingId];
                unset($files[$existingId]);
            }
            $files[$record['id']] = $record;
            $data['files'] = $files;
            return $data;
        }, ['schema_version' => JsonStore::SCHEMA_VERSION, 'files' => []]);

        if ($replacedFile !== null) {
            $oldPath = Config::storagePath(($replacedFile['storage_subdir'] ?? 'users/' . $userId) . '/' . $replacedFile['physical_name']);
            if (is_file($oldPath)) {
                @unlink($oldPath);
            }
            QuotaService::release($userId, (int) ($replacedFile['size'] ?? 0));
        }

        JsonStore::update('statistics', static function (array $stats) use ($size, $now): array {
            $stats['total_uploads'] = (int) ($stats['total_uploads'] ?? 0) + 1;
            $stats['total_bytes_uploaded'] = (int) ($stats['total_bytes_uploaded'] ?? 0) + $size;
            $stats['updated_at'] = $now;
            return $stats;
        }, ['schema_version' => JsonStore::SCHEMA_VERSION, 'total_uploads' => 0, 'total_downloads' => 0, 'total_bytes_uploaded' => 0]);

        Logger::activity('file.upload', [
            'file_id' => $fileId,
            'name' => $originalName,
            'size' => $size,
            'is_temporary' => $isTemp,
        ], $userId);

        return ['success' => true, 'file' => $record];
    }

    public static function detectMime(string $path): string
    {
        if (function_exists('finfo_open')) {
            $finfo = @finfo_open(FILEINFO_MIME_TYPE);
            if ($finfo !== false) {
                $mime = @finfo_file($finfo, $path);
                @finfo_close($finfo);
                if (is_string($mime) && $mime !== '') {
                    return $mime;
                }
            }
        }
        return 'application/octet-stream';
    }

    private static function uniqueName(string $name, array $existingLower): string
    {
        $ext = pathinfo($name, PATHINFO_EXTENSION);
        $base = pathinfo($name, PATHINFO_FILENAME);
        $i = 1;
        do {
            $candidate = $ext !== '' ? "{$base} ({$i}).{$ext}" : "{$base} ({$i})";
            $i++;
        } while (isset($existingLower[strtolower($candidate)]) && $i < 10000);
        return $candidate;
    }

    private static function resolveExpiration(array $options): ?string
    {
        if (!empty($options['custom_expires_at'])) {
            $ts = strtotime((string) $options['custom_expires_at']);
            if ($ts === false || $ts <= time()) {
                return null;
            }
            return gmdate('c', $ts);
        }
        $hours = (int) ($options['expires_in_hours'] ?? 24);
        if ($hours < 1 || $hours > 720) {
            return null;
        }
        return gmdate('c', time() + ($hours * 3600));
    }

    private static function uploadErrorMessage(int $code): string
    {
        return match ($code) {
            UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE => 'File exceeds server upload size limit.',
            UPLOAD_ERR_PARTIAL => 'File was only partially uploaded.',
            UPLOAD_ERR_NO_FILE => 'No file was uploaded.',
            UPLOAD_ERR_NO_TMP_DIR => 'Server missing temporary upload directory.',
            UPLOAD_ERR_CANT_WRITE => 'Failed to write file to disk.',
            default => 'Upload failed with error code ' . $code . '.',
        };
    }
}
