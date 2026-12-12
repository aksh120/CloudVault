<?php
declare(strict_types=1);

use CloudVault\AuthService;
use CloudVault\InstallerService;
use CloudVault\RateLimiter;

require_once dirname(__DIR__) . '/bootstrap.php';

$tmpConfig = dirname(__DIR__) . '/.tmp/auth_config_' . bin2hex(random_bytes(3)) . '.php';
define('CLOUDVAULT_CONFIG_PATH', $tmpConfig);
register_shutdown_function(static function () use ($tmpConfig): void {
    if (is_file($tmpConfig)) {
        @unlink($tmpConfig);
    }
});

$token = InstallerService::ensureInstallToken();
$res = InstallerService::install([
    'install_token' => $token,
    'app_name' => 'CloudVault',
    'global_quota_gb' => 50,
    'admin_username' => 'admin',
    'admin_email' => 'admin@example.com',
    'admin_password' => 'AdminPass123!',
]);
assertTrue($res['success'] === true, 'Setup admin succeeded');

// Registration
$reg = AuthService::register('alice', 'alice@example.com', 'AlicePass123!');
assertTrue($reg['success'] === true, 'User registration succeeds');

// Duplicate prevention
$dup = AuthService::register('alice', 'alice2@example.com', 'AlicePass123!');
assertTrue(!$dup['success'], 'Duplicate username rejected');

// Login success
$login = AuthService::login('alice', 'AlicePass123!', '10.0.0.1');
assertTrue($login['success'] === true, 'Valid login succeeds');
assertTrue(AuthService::currentUser() !== null, 'currentUser returns active user');

// Password change
$pw = AuthService::changePassword($login['user']['id'], 'AlicePass123!', 'NewAlicePass123!');
assertTrue($pw['success'] === true, 'Password change succeeds');

// Old password fails
AuthService::logout();
$badLogin = AuthService::login('alice', 'AlicePass123!', '10.0.0.2');
assertTrue(!$badLogin['success'], 'Old password rejected after change');

// Rate limiter test
RateLimiter::reset('login', '10.0.0.99');
for ($i = 0; $i < 10; $i++) {
    AuthService::login('alice', 'wrong', '10.0.0.99');
}
$blocked = AuthService::login('alice', 'NewAlicePass123!', '10.0.0.99');
assertTrue(!empty($blocked['rate_limited']), 'Brute-force login rate limited');

// Default user quota update (for all existing + new registrations)
$dq = \CloudVault\AdminService::setDefaultUserQuota('admin', 2.0, true);
assertTrue($dq['success'] === true, 'Admin setDefaultUserQuota succeeds');
$reg2 = AuthService::register('frank', 'frank@example.com', 'FrankPass123!');
assertEquals(2147483648, $reg2['user']['quota_bytes'], 'New user inherits updated 2 GiB default quota');

echo "AuthTest passed.\n";
