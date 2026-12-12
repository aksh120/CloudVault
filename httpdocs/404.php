<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/private/includes/bootstrap.php';

use CloudVault\Branding;
use CloudVault\JsonStore;
use CloudVault\Security;

http_response_code(404);
$settings = JsonStore::read('settings', []);
$appName = (string) ($settings['app_name'] ?? 'CloudVault');
$theme = (string) ($settings['default_theme'] ?? 'dark');
$favicon = Branding::favicon($settings);
$wordmark = Branding::wordmark($settings);
?>
<!DOCTYPE html>
<html lang="en" data-theme="<?= Security::e($theme) ?>">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>404 — <?= Security::e($appName) ?></title>
    <link rel="icon" href="<?= Security::e($favicon) ?>">
    <link rel="stylesheet" href="/assets/css/theme.css">
    <link rel="stylesheet" href="/assets/css/components.css">
</head>
<body style="display:grid;place-items:center;min-height:100vh;padding:24px;">
    <div class="glass-card" style="max-width:420px;width:100%;">
        <a href="/" style="display:inline-block;margin-bottom:16px;">
            <img src="<?= Security::e($wordmark) ?>" alt="<?= Security::e($appName) ?>" style="height:28px;width:auto;border-radius:6px;display:block;">
        </a>
        <div class="mono-meta" style="margin-bottom:8px;">404 &middot; Not found</div>
        <h1 style="font-size:1.375rem;margin-bottom:8px;">Page not found</h1>
        <p style="color:var(--text-secondary);margin:0 0 24px;font-size:0.9375rem;">The requested file, share link, or page does not exist or has expired.</p>
        <a href="/" class="btn btn-primary">Return home</a>
    </div>
</body>
</html>
