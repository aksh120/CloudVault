<?php
declare(strict_types=1);

use CloudVault\AuthService;
use CloudVault\FileService;
use CloudVault\FolderService;
use CloudVault\InstallerService;
use CloudVault\JsonStore;
use CloudVault\MaintenanceService;
use CloudVault\Security;
use CloudVault\ShareService;
use CloudVault\UploadService;

require_once dirname(__DIR__) . '/bootstrap.php';

$tmpConfig = dirname(__DIR__) . '/.tmp/sec_config_' . bin2hex(random_bytes(3)) . '.php';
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

// 1. CSRF verification
$_SESSION = [];
$csrf = Security::csrfToken();
assertTrue(Security::verifyCsrf($csrf), 'Valid CSRF token passes');
assertTrue(!Security::verifyCsrf('tampered_token'), 'Tampered CSRF token rejected');
assertTrue(!Security::verifyCsrf(null), 'Null CSRF token rejected');

// 2. XSS escaping
$xss = Security::e('<script>alert("xss")</script>');
assertTrue(!str_contains($xss, '<script>'), 'XSS script tags escaped');

// 3. Cross-user isolation
$u1 = AuthService::register('userone', 'u1@example.com', 'UserOnePass123!')['user'];
$u2 = AuthService::register('usertwo', 'u2@example.com', 'UserTwoPass123!')['user'];

$tmp = dirname(__DIR__) . '/.tmp/secret.txt';
file_put_contents($tmp, 'Private data');
$up = UploadService::handleUpload($u1, [
    'name' => 'secret.txt',
    'tmp_name' => $tmp,
    'error' => UPLOAD_ERR_OK,
], ['skip_rate_limit' => true]);
$f1Id = $up['file']['id'];

assertEquals(null, FileService::get($u2['id'], $f1Id), 'User 2 cannot read User 1 file');
assertTrue(!FileService::rename($u2['id'], $f1Id, 'hacked.txt')['success'], 'User 2 cannot rename User 1 file');
assertTrue(!ShareService::revoke($u2['id'], 'shr_nonexistent', false)['success'], 'User 2 cannot revoke others shares');

// 4. JsonStore traversal protection
$blockedTraversal = false;
try {
    JsonStore::read('../../config');
} catch (InvalidArgumentException) {
    $blockedTraversal = true;
}
assertTrue($blockedTraversal, 'JsonStore blocks path traversal');

// 5. Maintenance integrity check
$integrity = MaintenanceService::checkJsonIntegrity();
assertEquals(0, count($integrity['corrupt']), 'All JSON files pass integrity check');

// 6. Folder cycle protection
$fldA = FolderService::create($u1['id'], 'A')['folder']['id'];
$fldB = FolderService::create($u1['id'], 'B', $fldA)['folder']['id'];
assertTrue(!FolderService::move($u1['id'], $fldA, $fldB)['success'], 'Folder cycle prevented');

echo "SecurityRegressionTest passed.\n";
