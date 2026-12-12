<?php
declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/private/includes/bootstrap.php';

use CloudVault\AuthMiddleware;
use CloudVault\FileService;
use CloudVault\Response;
use CloudVault\Router;

Router::requireMethod('GET');
$user = AuthMiddleware::requireAuth(true);

$q = (string) ($_GET['q'] ?? '');
$files = FileService::list($user['id'], [
    'search' => $q,
    'extension' => (string) ($_GET['extension'] ?? ''),
    'sort' => (string) ($_GET['sort'] ?? 'created_at'),
    'dir' => (string) ($_GET['dir'] ?? 'desc'),
]);

Response::success('Search results.', ['files' => $files]);
