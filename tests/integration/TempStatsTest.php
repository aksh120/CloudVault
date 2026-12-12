<?php
declare(strict_types=1);

use CloudVault\AuthService;
use CloudVault\FileService;
use CloudVault\InstallerService;
use CloudVault\JsonStore;
use CloudVault\StatisticsService;
use CloudVault\TemporaryService;
use CloudVault\UploadService;

require_once dirname(__DIR__) . '/bootstrap.php';

$tmpConfig = dirname(__DIR__) . '/.tmp/ts_config_' . bin2hex(random_bytes(3)) . '.php';
define('CLOUDVAULT_CONFIG_PATH', $tmpConfig);
register_shutdown_function(static function () use ($tmpConfig): void {
    if (is_file($tmpConfig)) {
        @unlink($tmpConfig);
    }
});

$token = InstallerService::ensureInstallToken();
InstallerService::install([
    'install_token' => $token,
    'app_name' => 'CloudVault',
    'global_quota_gb' => 1,
    'admin_username' => 'admin',
    'admin_email' => 'admin@example.com',
    'admin_password' => 'AdminPass123!',
]);

$reg = AuthService::register('eve', 'eve@example.com', 'EvePass123!');
$user = $reg['user'];

$tmp = dirname(__DIR__) . '/.tmp/temp.txt';
file_put_contents($tmp, 'Temp content');
$up = UploadService::handleUpload($user, [
    'name' => 'temp.txt',
    'tmp_name' => $tmp,
    'error' => UPLOAD_ERR_OK,
], ['is_temporary' => true, 'expires_in_hours' => 1, 'skip_rate_limit' => true]);
assertTrue($up['success'] === true, 'Temp upload succeeds');

$stats = StatisticsService::userStats($user['id']);
assertEquals(1, $stats['temporary_files'], 'Stats count 1 temp file');

// Force expiry in the past and purge
$fid = $up['file']['id'];
JsonStore::update('metadata/' . $user['id'], static function (array $d) use ($fid): array {
    $d['files'][$fid]['expires_at'] = gmdate('c', time() - 60);
    return $d;
});
$purged = TemporaryService::purgeExpired($user['id']);
assertEquals(1, $purged, 'Expired temp file purged');
assertEquals(0, count(FileService::all($user['id'])), 'Temp file removed from metadata');

echo "TempStatsTest passed.\n";
