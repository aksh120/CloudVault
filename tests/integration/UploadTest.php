<?php
declare(strict_types=1);

use CloudVault\AuthService;
use CloudVault\InstallerService;
use CloudVault\JsonStore;
use CloudVault\UploadService;

require_once dirname(__DIR__) . '/bootstrap.php';

$tmpConfig = dirname(__DIR__) . '/.tmp/upload_config_' . bin2hex(random_bytes(3)) . '.php';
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

$reg = AuthService::register('bob', 'bob@example.com', 'BobPass123!');
$user = $reg['user'];

// Create synthetic temp file
$tmpFile = dirname(__DIR__) . '/.tmp/sample.txt';
file_put_contents($tmpFile, 'Hello CloudVault!');

$res = UploadService::handleUpload($user, [
    'name' => '../../sample.txt',
    'tmp_name' => $tmpFile,
    'error' => UPLOAD_ERR_OK,
], ['skip_rate_limit' => true]);

assertTrue($res['success'] === true, 'Valid upload succeeds');
assertEquals('sample.txt', $res['file']['original_name'], 'Filename sanitized');
assertTrue(str_ends_with($res['file']['physical_name'], '.bin'), 'Stored with random .bin name');

// Blocked extension test
$tmpExe = dirname(__DIR__) . '/.tmp/evil.exe';
file_put_contents($tmpExe, 'MZ');
$badExt = UploadService::handleUpload($user, [
    'name' => 'evil.exe',
    'tmp_name' => $tmpExe,
    'error' => UPLOAD_ERR_OK,
], ['skip_rate_limit' => true]);
assertTrue(!$badExt['success'], 'Blocked extension rejected');

// Quota exceeded test
JsonStore::update('users', static function (array $d) use ($user): array {
    $d['users'][$user['id']]['quota_bytes'] = 10;
    return $d;
});
$tmpBig = dirname(__DIR__) . '/.tmp/big.txt';
file_put_contents($tmpBig, str_repeat('A', 100));
$overQuota = UploadService::handleUpload($user, [
    'name' => 'big.txt',
    'tmp_name' => $tmpBig,
    'error' => UPLOAD_ERR_OK,
], ['skip_rate_limit' => true]);
assertEquals('QUOTA_EXCEEDED', $overQuota['error_code'], 'Quota exceeded enforced');

echo "UploadTest passed.\n";
