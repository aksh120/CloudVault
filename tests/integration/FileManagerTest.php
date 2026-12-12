<?php
declare(strict_types=1);

use CloudVault\AuthService;
use CloudVault\FileService;
use CloudVault\FolderService;
use CloudVault\InstallerService;
use CloudVault\UploadService;

require_once dirname(__DIR__) . '/bootstrap.php';

$tmpConfig = dirname(__DIR__) . '/.tmp/fm_config_' . bin2hex(random_bytes(3)) . '.php';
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

$reg = AuthService::register('carol', 'carol@example.com', 'CarolPass123!');
$userId = $reg['user']['id'];

// Create nested folders
$f1 = FolderService::create($userId, 'Projects');
assertTrue($f1['success'] === true, 'Root folder created');
$f2 = FolderService::create($userId, '2026', $f1['folder']['id']);
assertTrue($f2['success'] === true, 'Nested folder created');

// Cycle prevention: moving parent into child must fail
$cycle = FolderService::move($userId, $f1['folder']['id'], $f2['folder']['id']);
assertTrue(!$cycle['success'], 'Recursive folder move into descendant prevented');

// Upload file into nested folder
$tmp = dirname(__DIR__) . '/.tmp/doc.txt';
file_put_contents($tmp, 'Project notes');
$up = UploadService::handleUpload($reg['user'], [
    'name' => 'doc.txt',
    'tmp_name' => $tmp,
    'error' => UPLOAD_ERR_OK,
], ['folder_id' => $f2['folder']['id'], 'skip_rate_limit' => true]);
assertTrue($up['success'] === true, 'File uploaded into nested folder');

// Copy file
$cp = FileService::copy($userId, $up['file']['id'], null);
assertTrue($cp['success'] === true, 'File copied');

// Trash & restore
FileService::trash($userId, $cp['file']['id']);
$trashedList = FileService::list($userId, ['trashed' => true]);
assertEquals(1, count($trashedList), 'Trashed file appears in trash');
FileService::restore($userId, $cp['file']['id']);
$activeList = FileService::list($userId, ['trashed' => false]);
assertEquals(2, count($activeList), 'Restored file appears in active files');

// Permanent delete
FileService::deletePermanent($userId, $cp['file']['id']);
assertEquals(1, count(FileService::all($userId)), 'Permanent delete removes file');

echo "FileManagerTest passed.\n";
