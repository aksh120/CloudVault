<?php
declare(strict_types=1);

use CloudVault\AuthService;
use CloudVault\InstallerService;
use CloudVault\PreviewService;
use CloudVault\ShareService;
use CloudVault\UploadService;

require_once dirname(__DIR__) . '/bootstrap.php';

$tmpConfig = dirname(__DIR__) . '/.tmp/sp_config_' . bin2hex(random_bytes(3)) . '.php';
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

$reg = AuthService::register('dave', 'dave@example.com', 'DavePass123!');
$user = $reg['user'];

$tmp = dirname(__DIR__) . '/.tmp/script.php';
file_put_contents($tmp, '<?php echo "should never execute"; ?>');
$up = UploadService::handleUpload($user, [
    'name' => 'script.php',
    'tmp_name' => $tmp,
    'error' => UPLOAD_ERR_OK,
], ['skip_rate_limit' => true]);
$fileId = $up['file']['id'];

// One-time password-protected link
$sh = ShareService::create($user['id'], $fileId, [
    'alias' => 'secret-doc',
    'password' => 'LinkPass123',
    'one_time' => true,
    'expires_hours' => 24,
]);
assertTrue($sh['success'] === true, 'Share link created');

// Wrong password fails and does NOT consume one-time link
$badPw = ShareService::authorizeDownload('secret-doc', 'WrongPass', false, null);
assertTrue(!$badPw['success'], 'Wrong password rejected');

// HEAD request does NOT consume one-time link
$head = ShareService::authorizeDownload('secret-doc', 'LinkPass123', true, null);
assertTrue($head['success'] === true, 'HEAD request authorized without consuming');

// First real download succeeds and consumes link
$dl1 = ShareService::authorizeDownload('secret-doc', 'LinkPass123', false, null);
assertTrue($dl1['success'] === true, 'First one-time download succeeds');

// Second download fails
$dl2 = ShareService::authorizeDownload('secret-doc', 'LinkPass123', false, null);
assertTrue(!$dl2['success'], 'Second download on one-time link rejected');

// Preview categorization
assertEquals('text', PreviewService::category('php'), 'PHP categorized as escaped text preview');
assertEquals('video', PreviewService::category('mp4'), 'MP4 categorized as video');

echo "SharePreviewTest passed.\n";
