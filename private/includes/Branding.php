<?php
declare(strict_types=1);

namespace CloudVault;

final class Branding
{
    public const DEFAULT_MARK = '/assets/images/logo-mark.png';
    public const DEFAULT_ICON = '/assets/images/logo-mark.png';
    public const DEFAULT_FAVICON = '/assets/images/logo-icon.jpg';
    public const DEFAULT_WORDMARK = '/assets/images/logo-wordmark.png';

    public static function favicon(?array $settings = null): string
    {
        $settings ??= JsonStore::read('settings', []);
        if (!empty($settings['custom_favicon'])) {
            return '/assets/images/' . basename((string) $settings['custom_favicon']);
        }
        return self::DEFAULT_FAVICON;
    }

    public static function icon(?array $settings = null): string
    {
        $settings ??= JsonStore::read('settings', []);
        if (!empty($settings['custom_logo_icon'])) {
            return '/assets/images/' . basename((string) $settings['custom_logo_icon']);
        }
        if (!empty($settings['custom_logo'])) {
            return '/assets/images/' . basename((string) $settings['custom_logo']);
        }
        return self::DEFAULT_MARK;
    }

    public static function wordmark(?array $settings = null): string
    {
        $settings ??= JsonStore::read('settings', []);
        if (!empty($settings['custom_logo_wordmark'])) {
            return '/assets/images/' . basename((string) $settings['custom_logo_wordmark']);
        }
        if (!empty($settings['custom_logo'])) {
            return '/assets/images/' . basename((string) $settings['custom_logo']);
        }
        return self::DEFAULT_WORDMARK;
    }

    public static function saveUploadedVariation(array $fileEntry, string $prefix): ?string
    {
        if (($fileEntry['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            return null;
        }
        $tmp = (string) ($fileEntry['tmp_name'] ?? '');
        if ($tmp === '' || !is_file($tmp) || (int) @filesize($tmp) > 2097152) {
            return null;
        }
        $ext = strtolower((string) pathinfo((string) ($fileEntry['name'] ?? ''), PATHINFO_EXTENSION));
        if (!in_array($ext, ['png', 'jpg', 'jpeg', 'webp', 'ico'], true)) {
            return null;
        }
        if (function_exists('finfo_open')) {
            $finfo = @finfo_open(FILEINFO_MIME_TYPE);
            $mime = $finfo ? (string) @finfo_file($finfo, $tmp) : '';
            if ($finfo) {
                @finfo_close($finfo);
            }
            $allowedMimes = ['image/png', 'image/jpeg', 'image/webp', 'image/x-icon', 'image/vnd.microsoft.icon'];
            if ($mime !== '' && !in_array($mime, $allowedMimes, true)) {
                return null;
            }
        }
        if (in_array($ext, ['png', 'jpg', 'jpeg', 'webp'], true) && function_exists('getimagesize')) {
            if (@getimagesize($tmp) === false) {
                return null;
            }
        }
        $dir = CLOUDVAULT_PUBLIC . '/assets/images';
        if (!is_dir($dir)) {
            @mkdir($dir, 0755, true);
        }
        $filename = 'custom-' . $prefix . '-' . bin2hex(random_bytes(4)) . '.' . $ext;
        $dest = $dir . '/' . $filename;
        $moved = is_uploaded_file($tmp) ? @move_uploaded_file($tmp, $dest) : @rename($tmp, $dest);
        if (!$moved) {
            return null;
        }
        @chmod($dest, 0644);
        return $filename;
    }
}
