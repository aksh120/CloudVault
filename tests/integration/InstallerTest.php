<?php
declare(strict_types=1);

use CloudVault\InstallerService;
use CloudVault\JsonStore;

require_once dirname(__DIR__) . '/bootstrap.php';

$tmpConfig = dirname(__DIR__) . '/.tmp/test_config_' . bin2hex(random_bytes(3)) . '.php';
define('CLOUDVAULT_CONFIG_PATH', $tmpConfig);

register_shutdown_function(static function () use ($tmpConfig): void {
    if (is_file($tmpConfig)) {
        @unlink($tmpConfig);
    }
});

$token = InstallerService::ensureInstallToken();
assertTrue(strlen($token) === 32, 'Install token generated');

// Reject invalid token
$bad = InstallerService::install([
    'install_token' => 'wrong_token',
    'app_name' => 'CloudVault',
    'global_quota_gb' => 50,
    'admin_username' => 'admin',
    'admin_email' => 'admin@example.com',
    'admin_password' => 'StrongPass123!',
]);
assertTrue(!$bad['success'], 'Installer rejects invalid authorization token');

// Valid install
$ok = InstallerService::install([
    'install_token' => $token,
    'app_name' => 'CloudVault Test',
    'global_quota_gb' => 50,
    'admin_username' => 'admin',
    'admin_email' => 'admin@example.com',
    'admin_password' => 'StrongPass123!',
]);
assertTrue($ok['success'] === true, 'Installer succeeds with valid token and inputs');
assertTrue(is_file($tmpConfig), 'Config file created');
assertTrue(is_file(InstallerService::lockFilePath()), 'Install lock file created');
assertTrue(!is_file(InstallerService::tokenPath()), 'Install token deleted after use');

$users = JsonStore::read('users');
assertEquals(1, count($users['users']), 'One admin user initialized');

echo "InstallerTest passed.\n";
