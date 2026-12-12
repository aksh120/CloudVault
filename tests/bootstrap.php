<?php
declare(strict_types=1);

$tmpBase = __DIR__ . '/.tmp/' . bin2hex(random_bytes(4));
@mkdir($tmpBase . '/data/metadata', 0750, true);
@mkdir($tmpBase . '/data/folders', 0750, true);
@mkdir($tmpBase . '/data/shares', 0750, true);
@mkdir($tmpBase . '/data/locks', 0750, true);
@mkdir($tmpBase . '/data/rate-limits', 0750, true);
@mkdir($tmpBase . '/storage/users', 0750, true);
@mkdir($tmpBase . '/storage/temporary', 0750, true);
@mkdir($tmpBase . '/storage/trash', 0750, true);
@mkdir($tmpBase . '/storage/zip-cache', 0750, true);
@mkdir($tmpBase . '/logs', 0750, true);
@mkdir($tmpBase . '/backups', 0750, true);

define('CLOUDVAULT_DATA_DIR', $tmpBase . '/data');
define('CLOUDVAULT_STORAGE_DIR', $tmpBase . '/storage');
define('CLOUDVAULT_LOG_DIR', $tmpBase . '/logs');
define('CLOUDVAULT_BACKUP_DIR', $tmpBase . '/backups');
define('CLOUDVAULT_NO_SESSION', true);

require_once dirname(__DIR__) . '/private/includes/bootstrap.php';

function assertTrue(bool $cond, string $message): void
{
    if (!$cond) {
        throw new RuntimeException("Assertion failed: {$message}");
    }
}

function assertEquals(mixed $expected, mixed $actual, string $message): void
{
    if ($expected !== $actual) {
        throw new RuntimeException("Assertion failed: {$message}. Expected " . var_export($expected, true) . ', got ' . var_export($actual, true));
    }
}

function cleanupTempDir(string $dir): void
{
    if (!is_dir($dir)) {
        return;
    }
    $it = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($dir, RecursiveDirectoryIterator::SKIP_DOTS),
        RecursiveIteratorIterator::CHILD_FIRST
    );
    foreach ($it as $item) {
        $item->isDir() ? @rmdir($item->getPathname()) : @unlink($item->getPathname());
    }
    @rmdir($dir);
}

register_shutdown_function(static function () use ($tmpBase): void {
    cleanupTempDir($tmpBase);
});
