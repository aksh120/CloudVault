<?php
declare(strict_types=1);

namespace CloudVault;

final class Logger
{
    public static function activity(string $event, array $context = [], ?string $userId = null): void
    {
        self::appendJsonl('activity', [
            'ts' => gmdate('c'),
            'event' => $event,
            'user_id' => $userId,
            'ip' => self::clientIp(),
            'context' => self::sanitizeContext($context),
        ]);
    }

    public static function security(string $event, array $context = [], ?string $userId = null): void
    {
        self::appendJsonl('activity', [
            'ts' => gmdate('c'),
            'level' => 'security',
            'event' => $event,
            'user_id' => $userId,
            'ip' => self::clientIp(),
            'context' => self::sanitizeContext($context),
        ]);
    }

    public static function error(string $message, array $context = []): void
    {
        self::appendJsonl('error', [
            'ts' => gmdate('c'),
            'level' => 'error',
            'message' => $message,
            'ip' => self::clientIp(),
            'context' => self::sanitizeContext($context),
        ]);
    }

    public static function warning(string $message, array $context = []): void
    {
        self::appendJsonl('error', [
            'ts' => gmdate('c'),
            'level' => 'warning',
            'message' => $message,
            'ip' => self::clientIp(),
            'context' => self::sanitizeContext($context),
        ]);
    }

    /**
     * Read last N lines from a JSONL log without loading the entire file into memory.
     */
    public static function tail(string $channel = 'activity', int $limit = 100, ?string $date = null): array
    {
        $date = $date ?? gmdate('Y-m-d');
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
            $date = gmdate('Y-m-d');
        }
        $channel = $channel === 'error' ? 'error' : 'activity';
        $file = Config::logPath("{$channel}-{$date}.jsonl");
        if (!is_file($file)) {
            return [];
        }

        $fp = @fopen($file, 'rb');
        if ($fp === false) {
            return [];
        }

        $lines = [];
        $chunkSize = 4096;
        fseek($fp, 0, SEEK_END);
        $pos = ftell($fp);
        $buffer = '';

        while ($pos > 0 && count($lines) < $limit + 1) {
            $read = min($chunkSize, $pos);
            $pos -= $read;
            fseek($fp, $pos, SEEK_SET);
            $buffer = fread($fp, $read) . $buffer;
            $lines = explode("\n", $buffer);
        }
        fclose($fp);

        $lines = array_values(array_filter(array_map('trim', $lines), static fn (string $l) => $l !== ''));
        $lines = array_slice($lines, -$limit);
        $records = [];
        foreach (array_reverse($lines) as $line) {
            $decoded = json_decode($line, true);
            if (is_array($decoded)) {
                $records[] = $decoded;
            }
        }
        return $records;
    }

    private static function appendJsonl(string $channel, array $record): void
    {
        $dir = Config::logPath();
        if (!is_dir($dir)) {
            @mkdir($dir, 0750, true);
        }
        $file = $dir . '/' . $channel . '-' . gmdate('Y-m-d') . '.jsonl';
        $line = json_encode($record, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) . "\n";
        @file_put_contents($file, $line, FILE_APPEND | LOCK_EX);
    }

    private static function clientIp(): string
    {
        if (PHP_SAPI === 'cli') {
            return 'cli';
        }
        return (string) ($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0');
    }

    private static function sanitizeContext(array $context): array
    {
        $sensitiveKeys = ['password', 'password_hash', 'token', 'secret', 'secret_key', 'csrf_token'];
        $clean = [];
        foreach ($context as $k => $v) {
            if (in_array(strtolower((string) $k), $sensitiveKeys, true)) {
                $clean[$k] = '[REDACTED]';
            } elseif (is_array($v)) {
                $clean[$k] = self::sanitizeContext($v);
            } else {
                $clean[$k] = $v;
            }
        }
        return $clean;
    }
}
