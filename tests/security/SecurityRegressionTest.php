<?php
declare(strict_types=1);

use CloudVault\AuthService;
use CloudVault\BackupService;
use CloudVault\Branding;
use CloudVault\Config;
use CloudVault\FileService;
use CloudVault\FolderService;
use CloudVault\InstallerService;
use CloudVault\JsonStore;
use CloudVault\MaintenanceService;
use CloudVault\PreviewService;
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

// 7. One-time share link cannot be bypassed via GET + HTTP Range
$oneTime = ShareService::create($u1['id'], $f1Id, ['one_time' => true, 'expires_hours' => 1]);
assertTrue($oneTime['success'] === true, 'One-time link created for range test');
$otToken = $oneTime['share']['token'];
$_SERVER['REQUEST_METHOD'] = 'GET';
$_SERVER['HTTP_RANGE'] = 'bytes=0-3';
$rangeDl1 = ShareService::authorizeDownload($otToken, null, true, null);
assertTrue($rangeDl1['success'] === true, 'First GET+Range on one-time link authorized');
$rangeDl2 = ShareService::authorizeDownload($otToken, null, false, null);
assertTrue(!$rangeDl2['success'], 'One-time link was consumed on GET+Range and cannot be replayed');
unset($_SERVER['HTTP_RANGE']);

// 8. PreviewService::safeMime forces safe MIME types
assertEquals('application/octet-stream', PreviewService::safeMime('svg', 'image/svg+xml'), 'SVG forced to octet-stream');
assertEquals('application/octet-stream', PreviewService::safeMime('html', 'text/html'), 'HTML forced to octet-stream');
assertEquals('image/jpeg', PreviewService::safeMime('jpg', 'text/html'), 'JPG forced to image/jpeg');

// 9. Branding rejects disguised non-image file
$fakePng = dirname(__DIR__) . '/.tmp/fake.png';
file_put_contents($fakePng, '<?php echo "pwn"; ?>');
$brandRes = Branding::saveUploadedVariation(['name' => 'fake.png', 'tmp_name' => $fakePng, 'error' => UPLOAD_ERR_OK], 'test');
assertEquals(null, $brandRes, 'Disguised PHP file rejected by Branding');

// 10. CSRF token rotates on login
$_SESSION['_csrf_token'] = 'pre_login_token';
$loginRes = AuthService::login('userone', 'UserOnePass123!', '10.0.0.50');
assertTrue($loginRes['success'] === true, 'Login succeeds');
assertTrue($_SESSION['_csrf_token'] !== 'pre_login_token', 'CSRF token rotated on login');

// 11. BackupService rejects Zip Slip / disallowed entries when ZipArchive is loaded
if (class_exists('ZipArchive')) {
    $evilZipName = 'evil_backup_' . bin2hex(random_bytes(3)) . '.zip';
    $evilZipPath = Config::backupPath($evilZipName);
    @mkdir(dirname($evilZipPath), 0750, true);
    $z = new ZipArchive();
    $z->open($evilZipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE);
    $z->addFromString('data/users.json', '{"users":{}}');
    $z->addFromString('data/shell.php', '<?php phpinfo(); ?>');
    $z->close();
    $restoreRes = BackupService::restore('admin', $evilZipName);
    assertTrue(!$restoreRes['success'], 'BackupService rejects archive containing disallowed .php file');
    @unlink($evilZipPath);
}

echo "SecurityRegressionTest passed.\n";
