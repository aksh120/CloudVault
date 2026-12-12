<?php
declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/private/includes/bootstrap.php';

use CloudVault\AuthMiddleware;
use CloudVault\QrCodeService;
use CloudVault\Response;
use CloudVault\Router;
use CloudVault\ShareService;

$method = Router::requireMethod('GET', 'POST');
$user = AuthMiddleware::requireAuth(true);

if ($method === 'GET') {
    $shares = ShareService::listByUser($user['id']);
    foreach ($shares as &$s) {
        $s['qr_svg'] = QrCodeService::svg($s['share_url'], 120);
    }
    Response::success('Shares loaded.', ['shares' => $shares]);
}

AuthMiddleware::requireCsrf(true);
$input = Response::jsonInput();
$action = (string) ($input['action'] ?? 'create');

if ($action === 'create') {
    $res = ShareService::create($user['id'], (string) ($input['file_id'] ?? ''), $input);
    if (!$res['success']) {
        Response::error($res['error'], 'SHARE_CREATE_FAILED', 422);
    }
    Response::success('Share link created.', ['share' => $res['share']], 201);
}

if ($action === 'revoke') {
    $res = ShareService::revoke($user['id'], (string) ($input['share_id'] ?? ''), ($user['role'] ?? '') === 'admin');
    if (!$res['success']) {
        Response::error($res['error'], 'SHARE_REVOKE_FAILED', 422);
    }
    Response::success('Share link revoked.');
}

Response::error('Unknown share action.', 'INVALID_ACTION', 400);
