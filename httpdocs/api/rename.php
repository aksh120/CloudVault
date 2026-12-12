<?php
declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/private/includes/bootstrap.php';

use CloudVault\AuthMiddleware;
use CloudVault\FileService;
use CloudVault\FolderService;
use CloudVault\Response;
use CloudVault\Router;

Router::requireMethod('POST');
$user = AuthMiddleware::requireAuth(true);
AuthMiddleware::requireCsrf(true);

$input = Response::jsonInput();
$type = (string) ($input['type'] ?? 'file');
$id = (string) ($input['id'] ?? '');
$name = (string) ($input['name'] ?? '');

$res = $type === 'folder'
    ? FolderService::rename($user['id'], $id, $name)
    : FileService::rename($user['id'], $id, $name);

if (!$res['success']) {
    Response::error($res['error'], 'RENAME_FAILED', 422);
}
Response::success('Renamed successfully.', $res);
