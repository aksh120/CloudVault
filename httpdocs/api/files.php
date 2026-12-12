<?php
declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/private/includes/bootstrap.php';

use CloudVault\AuthMiddleware;
use CloudVault\FileService;
use CloudVault\FolderService;
use CloudVault\Response;
use CloudVault\Router;

Router::requireMethod('GET');
$user = AuthMiddleware::requireAuth(true);

$folderId = isset($_GET['folder_id']) && $_GET['folder_id'] !== '' ? (string) $_GET['folder_id'] : null;
$trashed = !empty($_GET['trashed']);
$isTemp = isset($_GET['is_temporary']) ? (bool) $_GET['is_temporary'] : false;

$folders = $isTemp ? [] : FolderService::list($user['id'], $folderId, $trashed);
$files = FileService::list($user['id'], [
    'folder_id' => ($trashed || $isTemp) ? false : $folderId,
    'trashed' => $trashed,
    'is_temporary' => $isTemp,
    'search' => (string) ($_GET['search'] ?? ''),
    'extension' => (string) ($_GET['extension'] ?? ''),
    'sort' => (string) ($_GET['sort'] ?? 'created_at'),
    'dir' => (string) ($_GET['dir'] ?? 'desc'),
]);

$breadcrumbs = ($folderId && !$trashed && !$isTemp) ? FolderService::breadcrumbs($user['id'], $folderId) : [];

Response::success('Files loaded.', [
    'folders' => $folders,
    'files' => $files,
    'breadcrumbs' => $breadcrumbs,
]);
