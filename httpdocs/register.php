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
$success = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!Security::verifyCsrf($_POST['csrf_token'] ?? null)) {
        $error = 'Invalid security token. Try again.';
    } else {
        $password = (string) ($_POST['password'] ?? '');
        $confirm = (string) ($_POST['password_confirm'] ?? '');
        if ($password !== $confirm) {
            $error = 'Passwords do not match.';
        } else {
            $res = AuthService::register(
                (string) ($_POST['username'] ?? ''),
                (string) ($_POST['email'] ?? ''),
                $password
            );
            if ($res['success']) {
                if (!empty($res['pending'])) {
                    $success = 'Account created and pending administrator approval.';
                } else {
                    AuthService::login((string) $_POST['username'], $password);
                    Response::redirect('/dashboard.php');
                }
            } else {
                $error = $res['error'] ?? 'Registration failed.';
            }
        }
    }
}

$csrf = Security::csrfToken();
?>
<!DOCTYPE html>
<html lang="en" data-theme="<?= Security::e($theme) ?>">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Create account — <?= Security::e($appName) ?></title>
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
            <h1 style="font-size:1.375rem;">Create account</h1>
            <p style="color:var(--text-muted);margin:4px 0 0;font-size:0.875rem;">Register on <?= Security::e($appName) ?></p>
        </div>

        <?php if (!$regEnabled): ?>
            <div class="alert alert-error">Public registration is currently disabled by the administrator.</div>
            <a href="/login.php" class="btn btn-primary" style="width:100%;">Back to sign in</a>
        <?php else: ?>
            <?php if ($error !== null): ?><div class="alert alert-error"><?= Security::e($error) ?></div><?php endif; ?>
            <?php if ($success !== null): ?><div class="alert alert-success"><?= Security::e($success) ?></div><?php endif; ?>

            <form method="post">
                <input type="hidden" name="csrf_token" value="<?= Security::e($csrf) ?>">
                <div class="field">
                    <label for="username">Username</label>
                    <input class="input" id="username" name="username" type="text" value="<?= Security::e($_POST['username'] ?? '') ?>" required>
                </div>
                <div class="field">
                    <label for="email">Email address</label>
                    <input class="input" id="email" name="email" type="email" value="<?= Security::e($_POST['email'] ?? '') ?>" required>
                </div>
                <div class="field">
                    <label for="password">Password (min 8 characters)</label>
                    <input class="input" id="password" name="password" type="password" minlength="8" required>
                </div>
                <div class="field">
                    <label for="password_confirm">Confirm password</label>
                    <input class="input" id="password_confirm" name="password_confirm" type="password" minlength="8" required>
                </div>
                <button type="submit" class="btn btn-primary" style="width:100%;">Create account</button>
            </form>
            <p style="margin:16px 0 0;color:var(--text-muted);font-size:0.875rem;">
                Already have an account? <a href="/login.php">Sign in</a>
            </p>
        <?php endif; ?>
    </div>
</body>
</html>
