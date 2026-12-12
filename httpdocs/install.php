<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/private/includes/bootstrap.php';

use CloudVault\Environment;
use CloudVault\InstallerService;
use CloudVault\Security;

if (InstallerService::isLocked()) {
    http_response_code(403);
    ?>
    <!DOCTYPE html>
    <html lang="en" data-theme="dark">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>Installer locked — CloudVault</title>
        <link rel="stylesheet" href="/assets/css/theme.css">
        <link rel="stylesheet" href="/assets/css/components.css">
    </head>
    <body style="display:grid;place-items:center;min-height:100vh;padding:24px;">
        <div class="glass-card" style="max-width:440px;width:100%;">
            <div class="mono-meta" style="margin-bottom:8px;">403 &middot; Locked</div>
            <h1 style="font-size:1.375rem;margin-bottom:8px;">Installation locked</h1>
            <p style="color:var(--text-secondary);margin:0 0 24px;font-size:0.9375rem;">CloudVault is already installed and the setup wizard has been disabled.</p>
            <a class="btn btn-primary" href="/login.php">Sign in</a>
        </div>
    </body>
    </html>
    <?php
    exit;
}

InstallerService::ensureInstallToken();
$env = Environment::check();
$error = null;
$installed = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!Security::verifyCsrf($_POST['csrf_token'] ?? null)) {
        $error = 'Security token expired. Reload the page and try again.';
    } else {
        $res = InstallerService::install($_POST);
        if ($res['success']) {
            $installed = true;
        } else {
            $error = $res['error'] ?? 'Installation failed.';
        }
    }
}

$csrf = Security::csrfToken();
?>
<!DOCTYPE html>
<html lang="en" data-theme="dark">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Install CloudVault</title>
    <link rel="stylesheet" href="/assets/css/theme.css">
    <link rel="stylesheet" href="/assets/css/components.css">
    <style>
        .inst-wrap { max-width: 760px; margin: 0 auto; padding: 40px 20px; }
        .inst-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 12px; }
        .inst-check {
            display: flex; justify-content: space-between; align-items: center;
            padding: 10px 12px; border-radius: 8px;
            background: var(--bg-primary); border: 1px solid var(--border-subtle); font-size: 0.875rem;
        }
        .section-title { font-size: 1rem; margin: 0 0 16px; color: var(--text-primary); }
    </style>
</head>
<body>
<div class="inst-wrap">
    <div style="margin-bottom:24px;">
        <div class="mono-meta" style="margin-bottom:4px;">Zero-database setup</div>
        <h1 style="font-size:1.75rem;">CloudVault installation</h1>
    </div>

    <?php if ($installed): ?>
        <div class="glass-card">
            <div class="alert alert-success">CloudVault is installed and the setup wizard is now locked.</div>
            <p style="color:var(--text-secondary);margin:0 0 20px;">JSON storage, configuration, and the administrator account are ready.</p>
            <a class="btn btn-primary" href="/login.php">Continue to sign in</a>
        </div>
    <?php else: ?>
        <?php if ($error !== null): ?>
            <div class="alert alert-error"><?= Security::e($error) ?></div>
        <?php endif; ?>

        <div class="glass-card" style="margin-bottom:20px;">
            <h2 class="section-title">1. System requirements</h2>
            <div class="inst-grid">
                <div class="inst-check">
                    <span>PHP &ge; <?= Security::e(Environment::MIN_PHP_VERSION) ?> (<?= Security::e($env['php_version']) ?>)</span>
                    <span class="badge <?= $env['php_ok'] ? 'badge-success' : 'badge-danger' ?>"><?= $env['php_ok'] ? 'OK' : 'FAIL' ?></span>
                </div>
                <div class="inst-check">
                    <span>Private storage writable</span>
                    <span class="badge <?= ($env['all_directories_ok'] && $env['private_writable']) ? 'badge-success' : 'badge-danger' ?>"><?= ($env['all_directories_ok'] && $env['private_writable']) ? 'OK' : 'FAIL' ?></span>
                </div>
                <div class="inst-check">
                    <span>Max upload: <?= Security::e($env['upload_max_filesize']) ?></span>
                    <span class="badge <?= $env['file_uploads_enabled'] ? 'badge-success' : 'badge-danger' ?>"><?= $env['file_uploads_enabled'] ? 'On' : 'Off' ?></span>
                </div>
                <?php foreach ($env['extensions'] as $ext => $info): ?>
                    <div class="inst-check">
                        <span>ext-<?= Security::e($ext) ?><?= $info['required'] ? '' : ' (optional)' ?></span>
                        <span class="badge <?= $info['loaded'] ? 'badge-success' : ($info['required'] ? 'badge-danger' : 'badge-warning') ?>"><?= $info['loaded'] ? 'OK' : ($info['required'] ? 'Missing' : 'Off') ?></span>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>

        <form method="post" class="glass-card">
            <input type="hidden" name="csrf_token" value="<?= Security::e($csrf) ?>">
            <h2 class="section-title">2. Website and storage configuration</h2>
            <div class="inst-grid">
                <div class="field">
                    <label for="app_name">Application name</label>
                    <input class="input" id="app_name" name="app_name" type="text" value="<?= Security::e($_POST['app_name'] ?? 'CloudVault') ?>" required>
                </div>
                <div class="field">
                    <label for="global_quota_gb">Global hosting storage (GiB)</label>
                    <input class="input" id="global_quota_gb" name="global_quota_gb" type="number" min="1" step="1" value="<?= Security::e($_POST['global_quota_gb'] ?? '100') ?>" required>
                </div>
            </div>
            <div class="field">
                <label for="base_url">Base URL (optional, auto-detected if blank)</label>
                <input class="input" id="base_url" name="base_url" type="url" placeholder="https://cloud.example.com" value="<?= Security::e($_POST['base_url'] ?? '') ?>">
            </div>

            <h2 class="section-title" style="margin-top:24px;">3. First administrator and authorization</h2>
            <div class="field">
                <label for="install_token">Installation authorization token</label>
                <input class="input" id="install_token" name="install_token" type="text" autocomplete="off" required>
                <div class="mono-meta" style="margin-top:4px;">Located in private/data/install.token</div>
            </div>
            <div class="inst-grid">
                <div class="field">
                    <label for="admin_username">Admin username</label>
                    <input class="input" id="admin_username" name="admin_username" type="text" value="<?= Security::e($_POST['admin_username'] ?? '') ?>" required>
                </div>
                <div class="field">
                    <label for="admin_email">Admin email</label>
                    <input class="input" id="admin_email" name="admin_email" type="email" value="<?= Security::e($_POST['admin_email'] ?? '') ?>" required>
                </div>
            </div>
            <div class="field">
                <label for="admin_password">Admin password (min 8 characters)</label>
                <input class="input" id="admin_password" name="admin_password" type="password" minlength="8" required>
            </div>

            <button class="btn btn-primary" type="submit" <?= ($env['php_ok'] && $env['all_directories_ok'] && $env['private_writable']) ? '' : 'disabled' ?>>
                Complete installation
            </button>
        </form>
    <?php endif; ?>
</div>
</body>
</html>
