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
$permanent = !empty($input['permanent']);
$items = (array) ($input['items'] ?? []);

if (empty($items) && !empty($input['id'])) {
    $items = [['type' => (string) ($input['type'] ?? 'file'), 'id' => (string) $input['id']]];
}

if (empty($items)) {
    Response::error('No items specified.', 'NO_ITEMS', 400);
}

$errors = [];
foreach ($items as $item) {
    $type = (string) ($item['type'] ?? 'file');
    $id = (string) ($item['id'] ?? '');
    if ($type === 'folder') {
        $res = $permanent ? FolderService::deletePermanent($user['id'], $id) : FolderService::trash($user['id'], $id);
    } else {
        $res = $permanent ? FileService::deletePermanent($user['id'], $id) : FileService::trash($user['id'], $id);
    }
    if (!$res['success']) {
        $errors[] = $res['error'] ?? 'Failed';
    }
}

if (!empty($errors)) {
    Response::error(implode(' ', $errors), 'DELETE_PARTIAL_ERROR', 422);
}

Response::success($permanent ? 'Permanently deleted.' : 'Moved to trash.');
