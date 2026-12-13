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
$isHead = ($method === 'HEAD');
$isHeadOrRange = $isHead || !empty($_SERVER['HTTP_RANGE']);
$currentUser = AuthService::currentUser();

$resolved = ShareService::resolve($token);
$password = null;
if ($resolved['valid'] && !empty($resolved['share']['id'])) {
    $password = $_POST['password'] ?? ($_SESSION['share_unlocked_' . $resolved['share']['id']] ?? null);
    if (!empty($resolved['share']['one_time']) && !$isHead) {
        // Prevent Range-based replay on one-time links
        unset($_SERVER['HTTP_RANGE']);
        $isHeadOrRange = false;
    }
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
