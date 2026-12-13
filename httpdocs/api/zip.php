<?php
declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/private/includes/bootstrap.php';

use CloudVault\AuthMiddleware;
use CloudVault\RateLimiter;
use CloudVault\Router;
use CloudVault\ZipService;

Router::requireMethod('POST', 'GET');
$user = AuthMiddleware::requireAuth(false);

$rate = RateLimiter::hit('zip_download', $user['id'], 30, 3600);
if (!$rate['allowed']) {
    http_response_code(429);
    exit('Too many ZIP requests. Please try again later.');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    AuthMiddleware::requireCsrf(false);
    $fileIds = array_filter(explode(',', (string) ($_POST['file_ids'] ?? '')));
    $folderIds = array_filter(explode(',', (string) ($_POST['folder_ids'] ?? '')));
} else {
    $fileIds = array_filter(explode(',', (string) ($_GET['file_ids'] ?? '')));
    $folderIds = array_filter(explode(',', (string) ($_GET['folder_ids'] ?? '')));
}

$res = ZipService::createForSelection($user['id'], $fileIds, $folderIds);
if (!$res['success']) {
    http_response_code(422);
    exit(htmlspecialchars((string) $res['error'], ENT_QUOTES, 'UTF-8'));
}

$zipPath = $res['zip_path'];
$downloadName = $res['download_name'];

if (ob_get_level()) {
    ob_end_clean();
}
header('Content-Type: application/zip');
header('Content-Disposition: attachment; filename="' . $downloadName . '"');
header('Content-Length: ' . filesize($zipPath));
header('Cache-Control: no-store');

$fp = fopen($zipPath, 'rb');
while (!feof($fp)) {
    echo fread($fp, 8192);
    flush();
}
fclose($fp);
@unlink($zipPath);
exit;
