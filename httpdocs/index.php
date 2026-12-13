<?php
declare(strict_types=1);

require_once is_file(__DIR__ . '/private/includes/bootstrap.php')
    ? __DIR__ . '/private/includes/bootstrap.php'
    : dirname(__DIR__) . '/private/includes/bootstrap.php';

use CloudVault\AuthService;
use CloudVault\Branding;
use CloudVault\Config;
use CloudVault\Environment;
use CloudVault\Icons;
use CloudVault\JsonStore;
use CloudVault\Response;
use CloudVault\Security;

if (!Config::isInstalled()) {
    Response::redirect('/install');
}

$user = AuthService::currentUser();
if ($user !== null) {
    Response::redirect('/dashboard');
}

$settings = JsonStore::read('settings', []);
$appName = (string) ($settings['app_name'] ?? 'CloudVault');
$tagline = (string) ($settings['tagline'] ?? 'Your files. Your cloud. Your control.');
$theme = (string) ($settings['default_theme'] ?? 'dark');
$regEnabled = !empty($settings['registration_enabled']);
$maxUpload = Environment::formatBytes((int) ($settings['max_upload_bytes'] ?? 524288000));
$defaultQuota = Environment::formatBytes((int) ($settings['default_user_quota'] ?? 10737418240));
$favicon = Branding::favicon($settings);
$wordmark = Branding::wordmark($settings);
?>
<!DOCTYPE html>
<html lang="en" data-theme="<?= Security::e($theme) ?>">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= Security::e($appName) ?> - <?= Security::e($tagline) ?></title>
    <link rel="icon" href="<?= Security::e($favicon) ?>">
    <link rel="stylesheet" href="/assets/css/theme.css">
    <link rel="stylesheet" href="/assets/css/components.css">
    <style>
        .site-header {
            max-width: 1120px; margin: 0 auto; padding: 20px 24px;
            display: flex; align-items: center; justify-content: space-between;
            border-bottom: 1px solid var(--border-subtle);
        }
        .brand-row { display: flex; align-items: center; gap: 10px; color: var(--text-primary); }
        .header-actions { display: flex; align-items: center; gap: 16px; }
        .header-link { color: var(--text-secondary); font-size: 0.875rem; font-weight: 500; }
        .header-link:hover { color: var(--text-primary); text-decoration: none; }

        .hero-split {
            max-width: 1120px; margin: 0 auto; padding: 64px 24px 48px;
            display: grid; grid-template-columns: 1.05fr 0.95fr; gap: 48px; align-items: center;
        }
        .hero-copy h1 { font-size: clamp(2rem, 3.8vw, 3rem); line-height: 1.15; margin-bottom: 16px; }
        .hero-copy p { color: var(--text-secondary); font-size: 1rem; margin: 0 0 28px; max-width: 48ch; }
        .hero-actions { display: flex; gap: 12px; flex-wrap: wrap; margin-bottom: 24px; }

        .token-lookup {
            display: flex; gap: 8px; max-width: 400px;
            padding-top: 20px; border-top: 1px solid var(--border-subtle);
        }

        .vault-preview {
            background: var(--bg-secondary); border: 1px solid var(--border-strong);
            border-radius: 16px; padding: 20px;
        }
        .vp-top {
            display: flex; justify-content: space-between; align-items: center;
            padding-bottom: 16px; border-bottom: 1px solid var(--border-subtle); margin-bottom: 12px;
        }
        .vp-row {
            display: flex; justify-content: space-between; align-items: center;
            padding: 12px 0; border-bottom: 1px solid var(--border-subtle); font-size: 0.875rem;
        }
        .vp-row:last-of-type { border-bottom: 0; }
        .vp-file { display: flex; align-items: center; gap: 10px; color: var(--text-primary); font-weight: 500; }
        .vp-quota {
            margin-top: 16px; padding: 12px 16px; border-radius: 8px;
            background: var(--bg-primary); border: 1px solid var(--border-subtle);
        }

        .cap-grid {
            max-width: 1120px; margin: 0 auto 64px; padding: 32px 24px 0;
            border-top: 1px solid var(--border-subtle);
            display: grid; grid-template-columns: repeat(3, 1fr); gap: 24px;
        }
        .cap-item h3 { font-size: 0.9375rem; margin: 12px 0 4px; }
        .cap-item p { font-size: 0.875rem; color: var(--text-muted); margin: 0; }

        @media (max-width: 860px) {
            .hero-split { grid-template-columns: 1fr; padding: 40px 20px; gap: 32px; }
            .cap-grid { grid-template-columns: 1fr; padding: 24px 20px 0; }
        }
    </style>
</head>
<body>
    <header class="site-header">
        <a href="/" class="brand-row" style="text-decoration:none;">
            <img src="<?= Security::e($wordmark) ?>" alt="<?= Security::e($appName) ?>" style="height:48px;width:auto;display:block;">
        </a>
        <div class="header-actions">
            <a href="/login" class="header-link">Sign in</a>
            <?php if ($regEnabled): ?>
                <a href="/register" class="btn btn-primary btn-sm">Create account</a>
            <?php endif; ?>
        </div>
    </header>

    <main>
        <section class="hero-split">
            <div class="hero-copy">
                <div class="mono-meta" style="margin-bottom:12px;">
                    <?= Security::e($appName) ?><?= $regEnabled ? ' &middot; ' . Security::e($defaultQuota) . ' default storage' : '' ?>
                </div>
                <h1><?= Security::e($tagline) ?></h1>
                <p>Upload and organize your files, stream media directly in the browser, and share downloads with passwords, expiration timers, or one-time links.</p>
                <div class="hero-actions">
                    <a href="/login" class="btn btn-primary">Sign in to vault</a>
                    <?php if ($regEnabled): ?>
                        <a href="/register" class="btn btn-ghost">Create account</a>
                    <?php endif; ?>
                </div>

                <form action="/share" method="get" class="token-lookup">
                    <input class="input" type="text" name="token" placeholder="Have a share code or alias?" required>
                    <button class="btn btn-ghost" type="submit" style="flex-shrink:0;">Open link</button>
                </form>
            </div>

            <div class="vault-preview" aria-label="Workspace preview">
                <div class="vp-top">
                    <div style="display:flex;align-items:center;gap:8px;">
                        <span style="color:var(--text-secondary);"><?= Icons::svg('folder', 16) ?></span>
                        <span style="font-weight:500;font-size:0.9375rem;">My files</span>
                    </div>
                    <span class="mono-meta">3 items</span>
                </div>

                <div class="vp-row">
                    <span class="vp-file"><span style="color:var(--text-muted);"><?= Icons::svg('file', 16) ?></span><span>Presentation-Q4.pdf</span></span>
                    <span class="mono-meta">18.4 MiB &middot; Preview</span>
                </div>
                <div class="vp-row">
                    <span class="vp-file"><span style="color:var(--text-muted);"><?= Icons::svg('file', 16) ?></span><span>Product-Demo.mp4</span></span>
                    <span class="mono-meta">142.0 MiB &middot; Stream</span>
                </div>
                <div class="vp-row">
                    <span class="vp-file"><span style="color:var(--text-muted);"><?= Icons::svg('clock', 16) ?></span><span>Press-Kit.zip</span></span>
                    <span class="mono-meta" style="color:var(--accent-highlight);">24h link &middot; 1x</span>
                </div>

                <div class="vp-quota">
                    <div style="display:flex;justify-content:space-between;margin-bottom:8px;">
                        <span class="mono-meta">Personal storage</span>
                        <span class="mono-meta" style="color:var(--text-primary);">2.4 GiB / <?= Security::e($defaultQuota) ?></span>
                    </div>
                    <div class="progress-track"><div class="progress-fill" style="width:24%;"></div></div>
                </div>
            </div>
        </section>

        <section class="cap-grid">
            <div class="cap-item">
                <span style="color:var(--text-secondary);"><?= Icons::svg('upload', 16) ?></span>
                <h3>Uploads up to <?= Security::e($maxUpload) ?></h3>
                <p>Drag and drop multiple files with live progress, transfer speed, remaining time, cancel, and retry.</p>
            </div>
            <div class="cap-item">
                <span style="color:var(--text-secondary);"><?= Icons::svg('share', 16) ?></span>
                <h3>Controlled link sharing</h3>
                <p>Protect downloads with passwords, custom short links, QR codes, expiration dates, or one-time access.</p>
            </div>
            <div class="cap-item">
                <span style="color:var(--text-secondary);"><?= Icons::svg('eye', 16) ?></span>
                <h3>Browser previews &amp; temporary drops</h3>
                <p>View images, PDFs, audio, and video online, or send temporary files that expire automatically.</p>
            </div>
        </section>
    </main>
</body>
</html>
