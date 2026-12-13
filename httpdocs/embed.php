<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/private/includes/bootstrap.php';

use CloudVault\AuthService;
use CloudVault\FileService;
use CloudVault\PreviewService;
use CloudVault\ShareService;

$token = (string) ($_GET['token'] ?? '');
$currentUser = AuthService::currentUser();
$auth = ShareService::authorizeDownload($token, null, true, $currentUser);
if (!$auth['success']) {
    http_response_code((int) ($auth['status'] ?? 403));
    exit;
}

$file = $auth['file'];
$ext = strtolower((string) ($file['extension'] ?? ''));
if (!in_array($ext, ['jpg', 'jpeg', 'png', 'gif', 'webp'], true)) {
    http_response_code(415);
    exit('Only raster images can be embedded.');
}

$path = FileService::physicalPath($file);
if (!is_file($path)) {
    http_response_code(404);
    exit;
}

PreviewService::streamFile($path, (string) $file['original_name'], PreviewService::safeMime($ext, (string) $file['mime_type']), false);
