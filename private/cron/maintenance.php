<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('Forbidden');
}

require_once dirname(__DIR__) . '/includes/bootstrap.php';

use CloudVault\JsonStore;
use CloudVault\MaintenanceService;

JsonStore::withLock('cron_maintenance', static function (): void {
    $reconcile = MaintenanceService::reconcileStorage();
    $integrity = MaintenanceService::checkJsonIntegrity();
    $logsRotated = MaintenanceService::rotateLogs(30);
    echo json_encode([
        'status' => 'ok',
        'reconcile' => $reconcile,
        'integrity' => $integrity,
        'logs_rotated' => $logsRotated,
    ]) . PHP_EOL;
});
