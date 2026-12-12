<?php
declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/private/includes/bootstrap.php';

use CloudVault\AuthMiddleware;
use CloudVault\AuthService;
use CloudVault\Response;
use CloudVault\Router;

Router::requireMethod('POST');
$user = AuthMiddleware::requireAuth(true);
AuthMiddleware::requireCsrf(true);

$input = Response::jsonInput();
$action = (string) ($input['action'] ?? '');

if ($action === 'theme') {
    $res = AuthService::updateProfile($user['id'], ['theme' => (string) ($input['theme'] ?? 'dark')]);
    if ($res['success']) {
        Response::success('Theme preference saved.', ['theme' => $res['user']['theme']]);
    }
    Response::error($res['error'] ?? 'Failed to save theme.', 'VALIDATION_ERROR', 422);
}

Response::error('Unknown profile action.', 'INVALID_ACTION', 400);
