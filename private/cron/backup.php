<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('Forbidden');
}

require_once dirname(__DIR__) . '/includes/bootstrap.php';

use CloudVault\BackupService;
use CloudVault\JsonStore;

JsonStore::withLock('cron_backup', static function (): void {
    $res = BackupService::create('cron', false);
    echo json_encode(['status' => $res['success'] ? 'ok' : 'error', 'result' => $res]) . PHP_EOL;
});
