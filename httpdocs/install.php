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
    <html lang="en">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>Installer Locked — CloudVault</title>
        <style>
            body { margin:0; font-family: system-ui, -apple-system, sans-serif; background:#0C0B15; color:#F8FAFC; display:grid; place-items:center; min-height:100vh; padding:24px; }
            .card { max-width:480px; width:100%; background:rgba(23,18,35,.85); border:1px solid rgba(167,139,250,.22); border-radius:20px; padding:32px; text-align:center; backdrop-filter:blur(16px); }
            h1 { margin:0 0 12px; font-size:1.5rem; }
            p { color:#94A3B8; line-height:1.6; margin:0 0 24px; }
            a { display:inline-block; background:#8B5CF6; color:#fff; text-decoration:none; padding:12px 24px; border-radius:12px; font-weight:600; }
        </style>
    </head>
    <body>
        <div class="card">
            <h1>Installation Locked</h1>
            <p>CloudVault is already installed. For security, the installation wizard has been disabled.</p>
            <a href="/login.php">Go to Sign In</a>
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
        $error = 'Security token expired. Please reload and try again.';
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
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Install CloudVault — Setup Wizard</title>
    <style>
        :root {
            --bg: #0C0B15; --bg2: #171223; --accent: #8B5CF6; --accent2: #6366F1; --hi: #A78BFA;
            --text: #F8FAFC; --muted: #94A3B8; --border: rgba(167, 139, 250, 0.2);
            --ok: #10B981; --err: #EF4444; --warn: #F59E0B;
        }
        * { box-sizing: border-box; }
        body {
            margin: 0; font-family: system-ui, -apple-system, 'Segoe UI', sans-serif;
            background: radial-gradient(circle at top right, rgba(99,102,241,0.18), transparent 45%),
                        radial-gradient(circle at bottom left, rgba(139,92,246,0.16), transparent 45%), var(--bg);
            color: var(--text); min-height: 100vh; padding: 32px 16px;
        }
        .wrap { max-width: 820px; margin: 0 auto; }
        .brand { text-align: center; margin-bottom: 28px; }
        .brand h1 { margin: 0; font-size: 2rem; letter-spacing: -0.02em; }
        .brand p { margin: 6px 0 0; color: var(--muted); }
        .card {
            background: rgba(23, 18, 35, 0.82); border: 1px solid var(--border);
            border-radius: 20px; padding: 28px; margin-bottom: 20px; backdrop-filter: blur(18px);
            box-shadow: 0 20px 50px rgba(0, 0, 0, 0.45);
        }
        h2 { margin: 0 0 16px; font-size: 1.2rem; color: var(--hi); }
        .grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 12px; }
        .check {
            display: flex; justify-content: space-between; align-items: center;
            padding: 10px 14px; border-radius: 12px; background: rgba(255,255,255,0.03); border: 1px solid rgba(255,255,255,0.06);
            font-size: 0.9rem;
        }
        .badge { padding: 3px 9px; border-radius: 999px; font-size: 0.75rem; font-weight: 600; }
        .badge.ok { background: rgba(16,185,129,0.15); color: var(--ok); }
        .badge.err { background: rgba(239,68,68,0.15); color: var(--err); }
        .badge.warn { background: rgba(245,158,11,0.15); color: var(--warn); }
        .field { margin-bottom: 16px; }
        label { display: block; margin-bottom: 6px; font-size: 0.88rem; color: var(--muted); font-weight: 500; }
        input {
            width: 100%; padding: 12px 14px; border-radius: 12px; border: 1px solid var(--border);
            background: rgba(12, 11, 21, 0.7); color: var(--text); font-size: 0.95rem;
        }
        input:focus { outline: none; border-color: var(--accent); box-shadow: 0 0 0 3px rgba(139,92,246,0.25); }
        .hint { font-size: 0.8rem; color: var(--muted); margin-top: 5px; }
        .alert { padding: 14px 16px; border-radius: 12px; margin-bottom: 18px; font-size: 0.92rem; }
        .alert.err { background: rgba(239,68,68,0.14); border: 1px solid rgba(239,68,68,0.35); color: #FCA5A5; }
        .alert.ok { background: rgba(16,185,129,0.14); border: 1px solid rgba(16,185,129,0.35); color: #6EE7B7; }
        .btn {
            display: inline-flex; align-items: center; justify-content: center; gap: 8px;
            background: linear-gradient(135deg, var(--accent), var(--accent2)); color: #fff;
            border: 0; padding: 13px 24px; border-radius: 12px; font-size: 0.98rem; font-weight: 600;
            cursor: pointer; text-decoration: none;
        }
        .btn:disabled { opacity: 0.5; cursor: not-allowed; }
    </style>
</head>
<body>
<div class="wrap">
    <div class="brand">
        <h1>CloudVault Setup</h1>
        <p>Your files. Your cloud. Your control. — Zero-Database Installation Wizard</p>
    </div>

    <?php if ($installed): ?>
        <div class="card">
            <div class="alert ok">CloudVault has been installed and the installer is now locked.</div>
            <p>Your JSON storage, configuration, and administrator account are ready.</p>
            <a class="btn" href="/login.php">Continue to Sign In</a>
        </div>
    <?php else: ?>
        <?php if ($error !== null): ?>
            <div class="alert err"><?= Security::e($error) ?></div>
        <?php endif; ?>

        <div class="card">
            <h2>1. System Requirements</h2>
            <div class="grid">
                <div class="check">
                    <span>PHP >= <?= Security::e(Environment::MIN_PHP_VERSION) ?> (<?= Security::e($env['php_version']) ?>)</span>
                    <span class="badge <?= $env['php_ok'] ? 'ok' : 'err' ?>"><?= $env['php_ok'] ? 'OK' : 'FAIL' ?></span>
                </div>
                <div class="check">
                    <span>Private Storage Writable</span>
                    <span class="badge <?= ($env['all_directories_ok'] && $env['private_writable']) ? 'ok' : 'err' ?>"><?= ($env['all_directories_ok'] && $env['private_writable']) ? 'OK' : 'FAIL' ?></span>
                </div>
                <div class="check">
                    <span>Max Upload: <?= Security::e($env['upload_max_filesize']) ?></span>
                    <span class="badge <?= $env['file_uploads_enabled'] ? 'ok' : 'err' ?>"><?= $env['file_uploads_enabled'] ? 'ENABLED' : 'OFF' ?></span>
                </div>
                <?php foreach ($env['extensions'] as $ext => $info): ?>
                    <div class="check">
                        <span>ext-<?= Security::e($ext) ?><?= $info['required'] ? '' : ' (opt)' ?></span>
                        <span class="badge <?= $info['loaded'] ? 'ok' : ($info['required'] ? 'err' : 'warn') ?>"><?= $info['loaded'] ? 'OK' : ($info['required'] ? 'MISSING' : 'OFF') ?></span>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>

        <form method="post" class="card">
            <input type="hidden" name="csrf_token" value="<?= Security::e($csrf) ?>">
            <h2>2. Website &amp; Storage Configuration</h2>
            <div class="grid">
                <div class="field">
                    <label for="app_name">Application Name</label>
                    <input id="app_name" name="app_name" type="text" value="<?= Security::e($_POST['app_name'] ?? 'CloudVault') ?>" required>
                </div>
                <div class="field">
                    <label for="global_quota_gb">Global Hosting Storage (GiB)</label>
                    <input id="global_quota_gb" name="global_quota_gb" type="number" min="1" step="1" value="<?= Security::e($_POST['global_quota_gb'] ?? '100') ?>" required>
                </div>
            </div>
            <div class="field">
                <label for="base_url">Base URL (optional, auto-detected if blank)</label>
                <input id="base_url" name="base_url" type="url" placeholder="https://cloud.example.com" value="<?= Security::e($_POST['base_url'] ?? '') ?>">
            </div>

            <h2 style="margin-top:24px;">3. First Administrator &amp; Authorization</h2>
            <div class="field">
                <label for="install_token">Installation Authorization Token</label>
                <input id="install_token" name="install_token" type="text" autocomplete="off" required>
                <div class="hint">Found in <code>private/data/install.token</code> via Plesk File Manager or server shell.</div>
            </div>
            <div class="grid">
                <div class="field">
                    <label for="admin_username">Admin Username</label>
                    <input id="admin_username" name="admin_username" type="text" value="<?= Security::e($_POST['admin_username'] ?? '') ?>" required>
                </div>
                <div class="field">
                    <label for="admin_email">Admin Email</label>
                    <input id="admin_email" name="admin_email" type="email" value="<?= Security::e($_POST['admin_email'] ?? '') ?>" required>
                </div>
            </div>
            <div class="field">
                <label for="admin_password">Admin Password (min 8 characters)</label>
                <input id="admin_password" name="admin_password" type="password" minlength="8" required>
            </div>

            <button class="btn" type="submit" <?= ($env['php_ok'] && $env['all_directories_ok'] && $env['private_writable']) ? '' : 'disabled' ?>>
                Complete Installation
            </button>
        </form>
    <?php endif; ?>
</div>
</body>
</html>
