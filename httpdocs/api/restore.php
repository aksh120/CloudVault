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
$items = (array) ($input['items'] ?? []);
if (empty($items) && !empty($input['id'])) {
    $items = [['type' => (string) ($input['type'] ?? 'file'), 'id' => (string) $input['id']]];
}

if (empty($items)) {
    Response::error('No items specified.', 'NO_ITEMS', 400);
}

foreach ($items as $item) {
    $type = (string) ($item['type'] ?? 'file');
    $id = (string) ($item['id'] ?? '');
    if ($type === 'folder') {
        FolderService::restore($user['id'], $id);
    } else {
        FileService::restore($user['id'], $id);
    }
}

Response::success('Restored successfully.');
