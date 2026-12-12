<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/private/includes/bootstrap.php';

use CloudVault\AuthMiddleware;
use CloudVault\AuthService;
use CloudVault\Icons;
use CloudVault\JsonStore;
use CloudVault\Response;
use CloudVault\Security;

AuthMiddleware::requireInstalled();

if (AuthService::currentUser() !== null) {
    Response::redirect('/dashboard.php');
}

$settings = JsonStore::read('settings', []);
$appName = (string) ($settings['app_name'] ?? 'CloudVault');
$theme = (string) ($settings['default_theme'] ?? 'dark');
$regEnabled = !empty($settings['registration_enabled']);
$error = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!Security::verifyCsrf($_POST['csrf_token'] ?? null)) {
        $error = 'Invalid security token. Please try again.';
    } else {
        $res = AuthService::login((string) ($_POST['identifier'] ?? ''), (string) ($_POST['password'] ?? ''));
        if ($res['success']) {
            Response::redirect('/dashboard.php');
        }
        $error = $res['error'] ?? 'Sign in failed.';
    }
}

$csrf = Security::csrfToken();
?>
<!DOCTYPE html>
<html lang="en" data-theme="<?= Security::e($theme) ?>">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Sign In — <?= Security::e($appName) ?></title>
    <link rel="stylesheet" href="/assets/css/theme.css">
    <link rel="stylesheet" href="/assets/css/components.css">
</head>
<body style="display:grid;place-items:center;min-height:100vh;padding:24px;">
    <div class="glass-card" style="max-width:420px;width:100%;">
        <div style="text-align:center;margin-bottom:24px;">
            <div style="width:46px;height:46px;border-radius:14px;background:linear-gradient(135deg,#8B5CF6,#6366F1);display:inline-grid;place-items:center;color:#fff;margin-bottom:12px;">
                <?= Icons::svg('cloud', 22) ?>
            </div>
            <h1>Sign In</h1>
            <p style="color:var(--text-muted);margin:6px 0 0;">Access your <?= Security::e($appName) ?> workspace</p>
        </div>

        <?php if ($error !== null): ?>
            <div class="alert alert-error"><?= Security::e($error) ?></div>
        <?php endif; ?>

        <form method="post">
            <input type="hidden" name="csrf_token" value="<?= Security::e($csrf) ?>">
            <div class="field">
                <label for="identifier">Username or Email</label>
                <input class="input" id="identifier" name="identifier" type="text" value="<?= Security::e($_POST['identifier'] ?? '') ?>" required autofocus>
            </div>
            <div class="field">
                <label for="password">Password</label>
                <input class="input" id="password" name="password" type="password" required>
            </div>
            <button type="submit" class="btn btn-primary" style="width:100%;">Sign In</button>
        </form>

        <?php if ($regEnabled): ?>
            <p style="text-align:center;margin:18px 0 0;color:var(--text-muted);font-size:0.9rem;">
                Don't have an account? <a href="/register.php">Create one</a>
            </p>
        <?php endif; ?>
    </div>
</body>
</html>
