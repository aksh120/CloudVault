<?php
declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/private/includes/bootstrap.php';

use CloudVault\AuthMiddleware;
use CloudVault\Response;
use CloudVault\Router;
use CloudVault\StatisticsService;

Router::requireMethod('GET');
$user = AuthMiddleware::requireAuth(true);

Response::success('Statistics loaded.', StatisticsService::userStats($user['id']));
