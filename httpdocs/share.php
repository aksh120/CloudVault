<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/private/includes/bootstrap.php';

use CloudVault\AuthService;
use CloudVault\Branding;
use CloudVault\Environment;
use CloudVault\Icons;
use CloudVault\JsonStore;
use CloudVault\QrCodeService;
use CloudVault\Security;
use CloudVault\ShareService;

$token = (string) ($_GET['token'] ?? '');
$resolved = ShareService::resolve($token);
$settings = JsonStore::read('settings', []);
$appName = (string) ($settings['app_name'] ?? 'CloudVault');
$theme = (string) ($settings['default_theme'] ?? 'dark');
$favicon = Branding::favicon($settings);
$wordmark = Branding::wordmark($settings);
$currentUser = AuthService::currentUser();

$passwordError = null;
$unlocked = false;

if ($resolved['valid']) {
    $share = $resolved['share'];
    $file = $resolved['file'];
    if (($share['visibility'] ?? 'public_link') === 'registered' && $currentUser === null) {
        $resolved = ['valid' => false, 'error' => 'Sign in required to access this shared file.'];
    } elseif (!empty($share['has_password'])) {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!Security::verifyCsrf($_POST['csrf_token'] ?? null)) {
                $passwordError = 'Invalid security token.';
            } else {
                $pw = (string) ($_POST['password'] ?? '');
                if (Security::verifyPassword($pw, (string) $share['password_hash'])) {
                    $_SESSION['share_unlocked_' . $share['id']] = $pw;
                    $unlocked = true;
                } else {
                    $passwordError = 'Incorrect password.';
                }
            }
        } elseif (isset($_SESSION['share_unlocked_' . $share['id']])) {
            $unlocked = true;
        }
    } else {
        $unlocked = true;
    }
}

$csrf = Security::csrfToken();
?>
<!DOCTYPE html>
<html lang="en" data-theme="<?= Security::e($theme) ?>">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Shared file — <?= Security::e($appName) ?></title>
    <link rel="icon" href="<?= Security::e($favicon) ?>">
    <link rel="stylesheet" href="/assets/css/theme.css">
    <link rel="stylesheet" href="/assets/css/components.css">
</head>
<body style="display:grid;place-items:center;min-height:100vh;padding:24px;">
<div class="glass-card" style="max-width:480px;width:100%;">
    <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:20px;padding-bottom:16px;border-bottom:1px solid var(--border-subtle);">
        <a href="/" style="display:inline-block;">
            <img src="<?= Security::e($wordmark) ?>" alt="<?= Security::e($appName) ?>" style="height:26px;width:auto;border-radius:6px;display:block;">
        </a>
        <span class="mono-meta">Transfer</span>
    </div>

    <?php if (!$resolved['valid']): ?>
        <h1 style="font-size:1.25rem;margin-bottom:8px;">Link unavailable</h1>
        <p style="color:var(--text-muted);margin:0 0 24px;font-size:0.9375rem;"><?= Security::e($resolved['error'] ?? 'This link is invalid or expired.') ?></p>
        <a href="/" class="btn btn-ghost">Return home</a>
    <?php elseif (!$unlocked): ?>
        <h1 style="font-size:1.25rem;margin-bottom:8px;">Password protected file</h1>
        <p style="color:var(--text-secondary);margin:0 0 16px;font-size:0.875rem;">Enter the password to unlock <span style="color:var(--text-primary);font-weight:500;"><?= Security::e($file['original_name']) ?></span></p>
        <?php if ($passwordError): ?><div class="alert alert-error"><?= Security::e($passwordError) ?></div><?php endif; ?>
        <form method="post">
            <input type="hidden" name="csrf_token" value="<?= Security::e($csrf) ?>">
            <div class="field"><input class="input" type="password" name="password" placeholder="Link password" required autofocus></div>
            <button class="btn btn-primary" type="submit" style="width:100%;">Unlock file</button>
        </form>
    <?php else: ?>
        <?php $ext = strtoupper((string) ($file['extension'] ?: 'FILE')); ?>
        <h1 style="font-size:1.25rem;margin-bottom:8px;word-break:break-word;"><?= Security::e($file['original_name']) ?></h1>
        <div class="mono-meta" style="margin-bottom:20px;">
            <?= Security::e(Environment::formatBytes((int) $file['size'])) ?> &middot; <?= Security::e($ext) ?><?= !empty($share['one_time']) ? ' &middot; One-time link' : '' ?>
        </div>

        <div style="display:flex;gap:12px;flex-wrap:wrap;margin-bottom:24px;">
            <a class="btn btn-primary" href="/download.php?token=<?= Security::e(rawurlencode($token)) ?>">
                <?= Icons::svg('download', 16) ?><span>Download file</span>
            </a>
            <?php if (empty($share['one_time'])): ?>
                <a class="btn btn-ghost" href="/preview.php?token=<?= Security::e(rawurlencode($token)) ?>">
                    <?= Icons::svg('eye', 16) ?><span>Preview</span>
                </a>
            <?php endif; ?>
        </div>

        <div style="display:flex;align-items:center;gap:16px;padding:12px;border-radius:8px;background:var(--bg-primary);border:1px solid var(--border-subtle);">
            <div style="background:#FFFFFF;padding:6px;border-radius:6px;line-height:0;flex-shrink:0;">
                <?= QrCodeService::svg(\CloudVault\Router::shareUrl($token), 88) ?>
            </div>
            <div class="mono-meta" style="font-size:0.75rem;line-height:1.5;">
                Scan to open transfer link on another device
            </div>
        </div>
    <?php endif; ?>
</div>
</body>
</html>
