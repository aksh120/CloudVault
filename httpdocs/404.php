<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/private/includes/bootstrap.php';

use CloudVault\JsonStore;
use CloudVault\Security;

http_response_code(404);
$settings = JsonStore::read('settings', []);
$appName = (string) ($settings['app_name'] ?? 'CloudVault');
$theme = (string) ($settings['default_theme'] ?? 'dark');
?>
<!DOCTYPE html>
<html lang="en" data-theme="<?= Security::e($theme) ?>">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>404 Not Found — <?= Security::e($appName) ?></title>
    <link rel="stylesheet" href="/assets/css/theme.css">
    <link rel="stylesheet" href="/assets/css/components.css">
</head>
<body style="display:grid;place-items:center;min-height:100vh;padding:24px;">
    <div class="glass-card" style="max-width:460px;width:100%;text-align:center;">
        <span class="badge badge-danger" style="margin-bottom:12px;">404</span>
        <h1 style="margin-bottom:10px;">Page Not Found</h1>
        <p style="color:var(--text-muted);margin:0 0 24px;">The requested file, link, or page does not exist or has expired.</p>
        <a href="/" class="btn btn-primary">Return Home</a>
    </div>
</body>
</html>
