<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/private/includes/bootstrap.php';

use CloudVault\AuthService;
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
$currentUser = AuthService::currentUser();

$passwordError = null;
$unlocked = false;

if ($resolved['valid']) {
    $share = $resolved['share'];
    $file = $resolved['file'];
    if (($share['visibility'] ?? 'public_link') === 'registered' && $currentUser === null) {
        $resolved = ['valid' => false, 'error' => 'You must sign in to access this shared file.'];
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
    <title>Shared File — <?= Security::e($appName) ?></title>
    <link rel="stylesheet" href="/assets/css/theme.css">
    <link rel="stylesheet" href="/assets/css/components.css">
</head>
<body style="display:grid;place-items:center;min-height:100vh;padding:24px;">
<div class="glass-card" style="max-width:520px;width:100%;text-align:center;">
    <div style="margin-bottom:18px;display:inline-flex;align-items:center;gap:8px;color:var(--accent-highlight);">
        <?= Icons::svg('cloud', 22) ?><strong><?= Security::e($appName) ?></strong>
    </div>

    <?php if (!$resolved['valid']): ?>
        <h2 style="margin-bottom:10px;">Link Unavailable</h2>
        <p style="color:var(--text-muted);margin:0 0 22px;"><?= Security::e($resolved['error'] ?? 'This link is invalid or expired.') ?></p>
        <a href="/" class="btn btn-ghost">Return Home</a>
    <?php elseif (!$unlocked): ?>
        <h2 style="margin-bottom:8px;">Password Protected File</h2>
        <p style="color:var(--text-muted);margin:0 0 18px;">Enter the password to unlock <strong><?= Security::e($file['original_name']) ?></strong>.</p>
        <?php if ($passwordError): ?><div class="alert alert-error"><?= Security::e($passwordError) ?></div><?php endif; ?>
        <form method="post">
            <input type="hidden" name="csrf_token" value="<?= Security::e($csrf) ?>">
            <div class="field"><input class="input" type="password" name="password" placeholder="Link password" required autofocus></div>
            <button class="btn btn-primary" type="submit" style="width:100%;">Unlock File</button>
        </form>
    <?php else: ?>
        <h2 style="margin-bottom:6px;word-break:break-word;"><?= Security::e($file['original_name']) ?></h2>
        <p style="color:var(--text-muted);margin:0 0 18px;">
            <?= Security::e(Environment::formatBytes((int) $file['size'])) ?>
            <?php if (!empty($share['one_time'])): ?> &bull; <span class="badge badge-warning">One-Time Download</span><?php endif; ?>
        </p>

        <div style="display:flex;gap:10px;justify-content:center;flex-wrap:wrap;margin-bottom:20px;">
            <a class="btn btn-primary" href="/download.php?token=<?= Security::e(rawurlencode($token)) ?>">
                <?= Icons::svg('download', 16) ?><span>Download File</span>
            </a>
            <?php if (empty($share['one_time'])): ?>
                <a class="btn btn-ghost" href="/preview.php?token=<?= Security::e(rawurlencode($token)) ?>">
                    <?= Icons::svg('eye', 16) ?><span>Preview</span>
                </a>
            <?php endif; ?>
        </div>

        <div style="display:inline-block;padding:10px;background:#fff;border-radius:12px;">
            <?= QrCodeService::svg(\CloudVault\Router::shareUrl($token), 120) ?>
        </div>
    <?php endif; ?>
</div>
</body>
</html>
