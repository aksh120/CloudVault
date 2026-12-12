<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/private/includes/bootstrap.php';

use CloudVault\AuthMiddleware;
use CloudVault\AuthService;
use CloudVault\Branding;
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
$favicon = Branding::favicon($settings);
$wordmark = Branding::wordmark($settings);
$error = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!Security::verifyCsrf($_POST['csrf_token'] ?? null)) {
        $error = 'Invalid security token. Try again.';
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
    <title>Sign in — <?= Security::e($appName) ?></title>
    <link rel="icon" href="<?= Security::e($favicon) ?>">
    <link rel="stylesheet" href="/assets/css/theme.css">
    <link rel="stylesheet" href="/assets/css/components.css">
</head>
<body style="display:grid;place-items:center;min-height:100vh;padding:24px;">
    <div class="glass-card" style="max-width:400px;width:100%;">
        <div style="margin-bottom:24px;">
            <a href="/" style="display:inline-block;margin-bottom:16px;">
                <img src="<?= Security::e($wordmark) ?>" alt="<?= Security::e($appName) ?>" style="height:28px;width:auto;border-radius:6px;display:block;">
            </a>
            <h1 style="font-size:1.375rem;">Sign in</h1>
            <p style="color:var(--text-muted);margin:4px 0 0;font-size:0.875rem;">Access your workspace</p>
        </div>

        <?php if ($error !== null): ?>
            <div class="alert alert-error"><?= Security::e($error) ?></div>
        <?php endif; ?>

        <form method="post">
            <input type="hidden" name="csrf_token" value="<?= Security::e($csrf) ?>">
            <div class="field">
                <label for="identifier">Username or email</label>
                <input class="input" id="identifier" name="identifier" type="text" value="<?= Security::e($_POST['identifier'] ?? '') ?>" required autofocus>
            </div>
            <div class="field">
                <label for="password">Password</label>
                <input class="input" id="password" name="password" type="password" required>
            </div>
            <button type="submit" class="btn btn-primary" style="width:100%;">Sign in</button>
        </form>

        <?php if ($regEnabled): ?>
            <p style="margin:16px 0 0;color:var(--text-muted);font-size:0.875rem;">
                No account yet? <a href="/register.php">Create account</a>
            </p>
        <?php endif; ?>
    </div>
</body>
</html>
