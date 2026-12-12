<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/private/includes/bootstrap.php';

use CloudVault\AuthService;
use CloudVault\FileService;
use CloudVault\PreviewService;
use CloudVault\Security;
use CloudVault\ShareService;

$token = (string) ($_GET['token'] ?? '');
$method = strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET'));
$isHeadOrRange = ($method === 'HEAD') || !empty($_SERVER['HTTP_RANGE']);
$currentUser = AuthService::currentUser();

$resolved = ShareService::resolve($token);
$password = null;
if ($resolved['valid'] && !empty($resolved['share']['id'])) {
    $password = $_POST['password'] ?? ($_GET['password'] ?? ($_SESSION['share_unlocked_' . $resolved['share']['id']] ?? null));
}

$auth = ShareService::authorizeDownload($token, is_string($password) ? $password : null, $isHeadOrRange, $currentUser);
if (!$auth['success']) {
    http_response_code((int) ($auth['status'] ?? 403));
    exit(Security::e((string) $auth['error']));
}

$file = $auth['file'];
$path = FileService::physicalPath($file);
if (!is_file($path)) {
    http_response_code(404);
    exit('File not found on storage.');
}

PreviewService::streamFile($path, (string) $file['original_name'], 'application/octet-stream', true);
