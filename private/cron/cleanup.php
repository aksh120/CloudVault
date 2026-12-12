<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('Forbidden');
}

require_once dirname(__DIR__) . '/includes/bootstrap.php';

use CloudVault\JsonStore;
use CloudVault\MaintenanceService;

JsonStore::withLock('cron_cleanup', static function (): void {
    $res = MaintenanceService::runCleanup();
    echo json_encode(['status' => 'ok', 'result' => $res]) . PHP_EOL;
});
