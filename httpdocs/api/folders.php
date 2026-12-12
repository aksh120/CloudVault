<?php
declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/private/includes/bootstrap.php';

use CloudVault\AuthMiddleware;
use CloudVault\FolderService;
use CloudVault\Response;
use CloudVault\Router;

$method = Router::requireMethod('GET', 'POST');
$user = AuthMiddleware::requireAuth(true);

if ($method === 'GET') {
    Response::success('Folders loaded.', ['folders' => array_values(FolderService::all($user['id']))]);
}

AuthMiddleware::requireCsrf(true);
$input = Response::jsonInput();
$name = (string) ($input['name'] ?? '');
$parentId = isset($input['parent_id']) && $input['parent_id'] !== '' ? (string) $input['parent_id'] : null;

$res = FolderService::create($user['id'], $name, $parentId);
if (!$res['success']) {
    Response::error($res['error'], 'FOLDER_CREATE_FAILED', 422);
}

Response::success('Folder created.', ['folder' => $res['folder']], 201);
