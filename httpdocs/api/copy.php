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
$targetFolderId = isset($input['target_folder_id']) && $input['target_folder_id'] !== '' ? (string) $input['target_folder_id'] : null;

$res = $type === 'folder'
    ? FolderService::copy($user['id'], $id, $targetFolderId)
    : FileService::copy($user['id'], $id, $targetFolderId);

if (!$res['success']) {
    Response::error($res['error'], 'COPY_FAILED', 422);
}
Response::success('Copied successfully.', $res);
