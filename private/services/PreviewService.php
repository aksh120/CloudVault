<?php
declare(strict_types=1);

namespace CloudVault;

final class PreviewService
{
    public const IMAGE_EXTS = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
    public const VIDEO_EXTS = ['mp4', 'webm'];
    public const AUDIO_EXTS = ['mp3', 'wav', 'ogg'];
    public const PDF_EXTS = ['pdf'];
    public const TEXT_EXTS = ['txt', 'log', 'csv', 'php', 'html', 'css', 'js', 'json', 'py', 'md'];

    public static function category(string $extension): string
    {
        $ext = strtolower($extension);
        if (in_array($ext, self::IMAGE_EXTS, true)) {
            return 'image';
        }
        if (in_array($ext, self::VIDEO_EXTS, true)) {
            return 'video';
        }
        if (in_array($ext, self::AUDIO_EXTS, true)) {
            return 'audio';
        }
        if (in_array($ext, self::PDF_EXTS, true)) {
            return 'pdf';
        }
        if (in_array($ext, self::TEXT_EXTS, true)) {
            return 'text';
        }
        return 'unsupported';
    }

    public static function safeMime(string $extension, string $detectedMime): string
    {
        return match (strtolower($extension)) {
            'jpg', 'jpeg' => 'image/jpeg',
            'png' => 'image/png',
            'gif' => 'image/gif',
            'webp' => 'image/webp',
            'mp4' => 'video/mp4',
            'webm' => 'video/webm',
            'mp3' => 'audio/mpeg',
            'wav' => 'audio/wav',
            'ogg' => 'audio/ogg',
            'pdf' => 'application/pdf',
            default => 'application/octet-stream',
        };
    }

    /**
     * Stream a file with optional HTTP Range (206 Partial Content) support.
     */
    public static function streamFile(string $path, string $downloadName, string $mime, bool $asAttachment = false): never
    {
        $size = (int) filesize($path);
        $safeName = str_replace(['"', "\r", "\n"], '', Security::sanitizeFilename($downloadName));
        $disposition = $asAttachment ? 'attachment' : 'inline';

        if (ob_get_level()) {
            ob_end_clean();
        }

        header('X-Content-Type-Options: nosniff');
        header('Accept-Ranges: bytes');
        header('Content-Type: ' . $mime);
        header('Content-Disposition: ' . $disposition . '; filename="' . $safeName . '"');
        header('Cache-Control: private, max-age=0, must-revalidate');

        $start = 0;
        $end = max(0, $size - 1);
        $status = 200;

        if ($size > 0 && !empty($_SERVER['HTTP_RANGE']) && preg_match('/bytes=(\d*)-(\d*)/i', (string) $_SERVER['HTTP_RANGE'], $m)) {
            $reqStart = $m[1] !== '' ? (int) $m[1] : 0;
            $reqEnd = $m[2] !== '' ? (int) $m[2] : $end;
            if ($reqStart > $end || $reqStart > $reqEnd) {
                http_response_code(416);
                header("Content-Range: bytes */{$size}");
                exit;
            }
            $start = $reqStart;
            $end = min($end, $reqEnd);
            $status = 206;
            header("Content-Range: bytes {$start}-{$end}/{$size}");
        }

        $length = $size === 0 ? 0 : ($end - $start + 1);
        http_response_code($status);
        header('Content-Length: ' . $length);

        if (strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET')) === 'HEAD' || $length === 0) {
            exit;
        }

        $fp = fopen($path, 'rb');
        fseek($fp, $start);
        $remaining = $length;
        while ($remaining > 0 && !feof($fp)) {
            $chunk = fread($fp, min(8192, $remaining));
            if ($chunk === false) {
                break;
            }
            echo $chunk;
            $remaining -= strlen($chunk);
            flush();
        }
        fclose($fp);
        exit;
    }

    public static function readTextSnippet(string $path, int $maxBytes = 524288): string
    {
        $fp = fopen($path, 'rb');
        if ($fp === false) {
            return '';
        }
        $content = fread($fp, $maxBytes);
        fclose($fp);
        return is_string($content) ? $content : '';
    }
}
