<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/private/includes/bootstrap.php';

use CloudVault\Branding;
use CloudVault\Environment;
use CloudVault\InstallerService;
use CloudVault\Security;

$favicon = Branding::favicon([]);
$wordmark = Branding::wordmark([]);
$iconMark = Branding::icon([]);

if (InstallerService::isLocked()) {
    http_response_code(403);
    ?>
    <!DOCTYPE html>
    <html lang="en" data-theme="dark">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>Installer locked - CloudVault</title>
        <link rel="icon" href="<?= Security::e($favicon) ?>">
        <link rel="stylesheet" href="/assets/css/theme.css">
        <link rel="stylesheet" href="/assets/css/components.css">
    </head>
    <body style="display:grid;place-items:center;min-height:100vh;padding:24px;">
        <div class="glass-card" style="max-width:440px;width:100%;">
            <img src="<?= Security::e($wordmark) ?>" alt="CloudVault" style="height:44px;width:auto;border-radius:6px;margin-bottom:16px;display:block;">
            <div class="mono-meta" style="margin-bottom:8px;">403 &middot; Locked</div>
            <h1 style="font-size:1.375rem;margin-bottom:8px;">Installation locked</h1>
            <p style="color:var(--text-secondary);margin:0 0 24px;font-size:0.9375rem;">CloudVault is already installed and the setup wizard has been disabled.</p>
            <a class="btn btn-primary" href="/login">Sign in</a>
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
        $res = InstallerService::install($_POST, $_FILES);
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
    <link rel="icon" href="<?= Security::e($favicon) ?>">
    <link rel="stylesheet" href="/assets/css/theme.css">
    <link rel="stylesheet" href="/assets/css/components.css">
    <style>
        .inst-wrap { max-width: 780px; margin: 0 auto; padding: 40px 20px; }
        .inst-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 12px; }
        .inst-check {
            display: flex; justify-content: space-between; align-items: center;
            padding: 10px 12px; border-radius: 8px;
            background: var(--bg-primary); border: 1px solid var(--border-subtle); font-size: 0.875rem;
        }
        .section-title { font-size: 1rem; margin: 0 0 16px; color: var(--text-primary); }
        .logo-preview-row {
            display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: 12px; margin-bottom: 16px;
        }
        .logo-preview-box {
            padding: 12px; border-radius: 8px; background: var(--bg-primary);
            border: 1px solid var(--border-subtle); text-align: center;
        }
        .logo-preview-box img { max-height: 44px; max-width: 100%; object-fit: contain; display: block; margin: 0 auto 8px; border-radius: 6px; }
    </style>
</head>
<body>
<div class="inst-wrap">
    <div style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:12px;margin-bottom:24px;">
        <div>
            <img src="<?= Security::e($wordmark) ?>" alt="CloudVault" style="height:56px;width:auto;display:block;margin-bottom:8px;">
            <div class="mono-meta">Zero-database setup wizard</div>
        </div>
        <img src="<?= Security::e(Branding::DEFAULT_ICON) ?>" alt="CloudVault Icon" style="height:48px;width:auto;object-fit:contain;padding:6px;border-radius:10px;border:1px solid var(--border-subtle);background:var(--bg-elevated);">
    </div>

    <?php if ($installed): ?>
        <div class="glass-card">
            <div class="alert alert-success">CloudVault is installed and the setup wizard is now locked.</div>
            <p style="color:var(--text-secondary);margin:0 0 20px;">JSON storage, configuration, branding, and the administrator account are ready.</p>
            <a class="btn btn-primary" href="/login">Continue to sign in</a>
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

        <form method="post" enctype="multipart/form-data" class="glass-card">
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

            <h2 class="section-title" style="margin-top:24px;">3. Branding and logo</h2>
            <div class="logo-preview-row">
                <div class="logo-preview-box">
                    <img src="<?= Security::e(Branding::DEFAULT_WORDMARK) ?>" alt="Default wordmark">
                    <div class="mono-meta">Wordmark (header)</div>
                </div>
                <div class="logo-preview-box">
                    <img src="<?= Security::e(Branding::DEFAULT_FAVICON) ?>" alt="Default favicon">
                    <div class="mono-meta">Favicon</div>
                </div>
                <div class="logo-preview-box">
                    <img src="<?= Security::e(Branding::DEFAULT_ICON) ?>" alt="Default app icon">
                    <div class="mono-meta">App icon</div>
                </div>
            </div>
            <div style="display:flex;gap:16px;flex-wrap:wrap;margin-bottom:16px;">
                <label style="display:flex;align-items:center;gap:8px;cursor:pointer;font-size:0.875rem;">
                    <input type="radio" name="logo_mode" value="default" <?= ($_POST['logo_mode'] ?? 'default') !== 'custom' ? 'checked' : '' ?>>
                    <span>Use default CloudVault logo</span>
                </label>
                <label style="display:flex;align-items:center;gap:8px;cursor:pointer;font-size:0.875rem;">
                    <input type="radio" name="logo_mode" value="custom" <?= ($_POST['logo_mode'] ?? 'default') === 'custom' ? 'checked' : '' ?>>
                    <span>Upload custom logo variations</span>
                </label>
            </div>
            <div id="cv-custom-logos" class="inst-grid" style="display:none;margin-bottom:16px;">
                <div class="field" style="margin:0;">
                    <label for="logo_wordmark">Wordmark / header logo (PNG/JPG/WEBP)</label>
                    <input class="input" id="logo_wordmark" name="logo_wordmark" type="file" accept=".png,.jpg,.jpeg,.webp" style="padding:8px;">
                </div>
                <div class="field" style="margin:0;">
                    <label for="logo_icon">Icon mark (PNG/JPG/WEBP)</label>
                    <input class="input" id="logo_icon" name="logo_icon" type="file" accept=".png,.jpg,.jpeg,.webp" style="padding:8px;">
                </div>
                <div class="field" style="margin:0;">
                    <label for="logo_favicon">Favicon (PNG/ICO/WEBP)</label>
                    <input class="input" id="logo_favicon" name="logo_favicon" type="file" accept=".png,.ico,.webp" style="padding:8px;">
                </div>
            </div>

            <h2 class="section-title" style="margin-top:24px;">4. First administrator and authorization</h2>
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
<script src="/assets/js/install.js"></script>
</body>
</html>
