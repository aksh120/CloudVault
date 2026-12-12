<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/private/includes/bootstrap.php';

use CloudVault\AuthService;
use CloudVault\Config;
use CloudVault\Icons;
use CloudVault\JsonStore;
use CloudVault\Response;
use CloudVault\Security;

if (!Config::isInstalled()) {
    Response::redirect('/install.php');
}

$user = AuthService::currentUser();
if ($user !== null) {
    Response::redirect('/dashboard.php');
}

$settings = JsonStore::read('settings', []);
$appName = (string) ($settings['app_name'] ?? 'CloudVault');
$tagline = (string) ($settings['tagline'] ?? 'Your files. Your cloud. Your control.');
$theme = (string) ($settings['default_theme'] ?? 'dark');
$regEnabled = !empty($settings['registration_enabled']);
$favicon = !empty($settings['custom_favicon']) ? '/assets/images/' . basename((string) $settings['custom_favicon']) : null;
$logo = !empty($settings['custom_logo']) ? '/assets/images/' . basename((string) $settings['custom_logo']) : null;
?>
<!DOCTYPE html>
<html lang="en" data-theme="<?= Security::e($theme) ?>">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= Security::e($appName) ?> — <?= Security::e($tagline) ?></title>
    <?php if ($favicon): ?><link rel="icon" href="<?= Security::e($favicon) ?>"><?php endif; ?>
    <link rel="stylesheet" href="/assets/css/theme.css">
    <link rel="stylesheet" href="/assets/css/components.css">
    <style>
        .site-header {
            max-width: 1120px; margin: 0 auto; padding: 20px 24px;
            display: flex; align-items: center; justify-content: space-between;
            border-bottom: 1px solid var(--border-subtle);
        }
        .brand-row { display: flex; align-items: center; gap: 10px; color: var(--text-primary); }
        .brand-glyph {
            width: 32px; height: 32px; border-radius: 8px;
            border: 1px solid var(--border-subtle); background: var(--bg-elevated);
            display: grid; place-items: center; color: var(--text-primary);
        }
        .header-actions { display: flex; align-items: center; gap: 16px; }
        .header-link { color: var(--text-secondary); font-size: 0.875rem; font-weight: 500; }
        .header-link:hover { color: var(--text-primary); text-decoration: none; }

        .hero-split {
            max-width: 1120px; margin: 0 auto; padding: 64px 24px 48px;
            display: grid; grid-template-columns: 1.05fr 0.95fr; gap: 48px; align-items: center;
        }
        .hero-copy h1 { font-size: clamp(2rem, 3.8vw, 3rem); line-height: 1.12; margin-bottom: 16px; }
        .hero-copy p { color: var(--text-secondary); font-size: 1rem; margin: 0 0 28px; max-width: 48ch; }
        .hero-actions { display: flex; gap: 12px; flex-wrap: wrap; }

        .vault-preview {
            background: var(--bg-secondary); border: 1px solid var(--border-strong);
            border-radius: 16px; padding: 20px;
        }
        .vp-top {
            display: flex; justify-content: space-between; align-items: center;
            padding-bottom: 16px; border-bottom: 1px solid var(--border-subtle); margin-bottom: 16px;
        }
        .vp-row {
            display: flex; justify-content: space-between; align-items: center;
            padding: 12px 0; border-bottom: 1px solid var(--border-subtle); font-size: 0.875rem;
        }
        .vp-row:last-child { border-bottom: 0; padding-bottom: 0; }
        .vp-meta-bar {
            display: flex; justify-content: space-between; align-items: center;
            padding: 12px 16px; border-radius: 8px; background: var(--bg-primary);
            border: 1px solid var(--border-subtle); margin-top: 16px;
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
        <div class="brand-row">
            <div class="brand-glyph">
                <?php if ($logo): ?>
                    <img src="<?= Security::e($logo) ?>" alt="<?= Security::e($appName) ?>" style="width:100%;height:100%;object-fit:cover;border-radius:8px;">
                <?php else: ?>
                    <?= Icons::svg('cloud', 16) ?>
                <?php endif; ?>
            </div>
            <span style="font-weight:600;font-size:0.9375rem;"><?= Security::e($appName) ?></span>
        </div>
        <div class="header-actions">
            <a href="/login.php" class="header-link">Sign in</a>
            <?php if ($regEnabled): ?>
                <a href="/register.php" class="btn btn-primary btn-sm">Create account</a>
            <?php endif; ?>
        </div>
    </header>

    <main>
        <section class="hero-split">
            <div class="hero-copy">
                <div class="mono-meta" style="margin-bottom:12px;">Self-hosted &middot; Zero database &middot; Single PHP account</div>
                <h1>Private file storage and link sharing on your own server</h1>
                <p>Organize folders, stream media, and send expiring or one-time download links without external databases or third-party cloud storage.</p>
                <div class="hero-actions">
                    <a href="/login.php" class="btn btn-primary">Open vault</a>
                    <?php if ($regEnabled): ?>
                        <a href="/register.php" class="btn btn-ghost">Create account</a>
                    <?php endif; ?>
                </div>
            </div>

            <div class="vault-preview" aria-label="Vault transfer preview">
                <div class="vp-top">
                    <div style="display:flex;align-items:center;gap:10px;">
                        <span style="color:var(--text-secondary);"><?= Icons::svg('file', 16) ?></span>
                        <span style="font-weight:500;font-size:0.9375rem;">release-archive.tar.gz</span>
                    </div>
                    <span class="mono-meta" style="color:var(--accent-highlight);">Active link</span>
                </div>

                <div class="vp-row">
                    <span style="color:var(--text-muted);">Size &amp; format</span>
                    <span class="mono-meta" style="color:var(--text-primary);">142.8 MiB &middot; GZIP</span>
                </div>
                <div class="vp-row">
                    <span style="color:var(--text-muted);">Expiration</span>
                    <span class="mono-meta" style="color:var(--text-primary);">23h 48m remaining</span>
                </div>
                <div class="vp-row">
                    <span style="color:var(--text-muted);">Access mode</span>
                    <span class="mono-meta" style="color:var(--text-primary);">Password &middot; One-time</span>
                </div>

                <div class="vp-meta-bar">
                    <span class="mono-meta">/s/q3-release</span>
                    <span class="mono-meta" style="color:var(--text-secondary);">private/storage/*.bin</span>
                </div>
            </div>
        </section>

        <section class="cap-grid">
            <div class="cap-item">
                <span style="color:var(--text-secondary);"><?= Icons::svg('upload', 16) ?></span>
                <h3>Queued 500 MiB uploads</h3>
                <p>Concurrent upload queue with per-file progress, speed, remaining time, cancel, and retry.</p>
            </div>
            <div class="cap-item">
                <span style="color:var(--text-secondary);"><?= Icons::svg('share', 16) ?></span>
                <h3>Controlled link sharing</h3>
                <p>Password protection, custom aliases, expiration windows, local QR codes, and atomic one-time links.</p>
            </div>
            <div class="cap-item">
                <span style="color:var(--text-secondary);"><?= Icons::svg('shield', 16) ?></span>
                <h3>Isolated flat-file storage</h3>
                <p>Atomic JSON metadata with file locking and randomized non-executable storage outside the web root.</p>
            </div>
        </section>
    </main>
</body>
</html>
