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
        .hero-nav { max-width:1160px; margin:0 auto; padding:22px 20px; display:flex; align-items:center; justify-content:space-between; }
        .hero { max-width:1160px; margin:48px auto 64px; padding:0 20px; text-align:center; }
        .hero h1 { font-size:clamp(2.2rem, 5vw, 3.8rem); line-height:1.1; margin-bottom:18px; }
        .hero p { max-width:660px; margin:0 auto 30px; color:var(--text-secondary); font-size:1.1rem; }
        .hero-actions { display:flex; gap:14px; justify-content:center; flex-wrap:wrap; }
        .features { max-width:1160px; margin:0 auto 80px; padding:0 20px; display:grid; grid-template-columns:repeat(auto-fit, minmax(260px, 1fr)); gap:18px; }
        .feature-icon { width:44px; height:44px; border-radius:12px; background:rgba(139,92,246,0.16); color:var(--accent-highlight); display:grid; place-items:center; margin-bottom:14px; }
    </style>
</head>
<body>
    <header class="hero-nav">
        <div style="display:flex;align-items:center;gap:12px;">
            <div style="width:38px;height:38px;border-radius:12px;background:linear-gradient(135deg,#8B5CF6,#6366F1);display:grid;place-items:center;color:#fff;">
                <?= Icons::svg('cloud', 20) ?>
            </div>
            <strong style="font-size:1.15rem;"><?= Security::e($appName) ?></strong>
        </div>
        <div style="display:flex;gap:10px;align-items:center;">
            <a href="/login.php" class="btn btn-ghost">Sign In</a>
            <?php if ($regEnabled): ?>
                <a href="/register.php" class="btn btn-primary">Create Account</a>
            <?php endif; ?>
        </div>
    </header>

    <section class="hero">
        <span class="badge" style="margin-bottom:16px;">Self-Hosted &bull; Zero-Database &bull; Plesk Ready</span>
        <h1><?= Security::e($tagline) ?></h1>
        <p>Store, organize, preview, and share files with expiring links, password protection, one-time downloads, and temporary drops — all on a single PHP hosting account.</p>
        <div class="hero-actions">
            <a href="/login.php" class="btn btn-primary">Open My Vault</a>
            <?php if ($regEnabled): ?>
                <a href="/register.php" class="btn btn-ghost">Get Started Free</a>
            <?php endif; ?>
        </div>
    </section>

    <section class="features">
        <div class="glass-card">
            <div class="feature-icon"><?= Icons::svg('upload') ?></div>
            <h3>Queued 500 MiB Uploads</h3>
            <p style="color:var(--text-muted);margin:8px 0 0;">Drag-and-drop multiple files with live progress bars, speed, ETA, cancel, and retry controls.</p>
        </div>
        <div class="glass-card">
            <div class="feature-icon"><?= Icons::svg('share') ?></div>
            <h3>Granular Link Sharing</h3>
            <p style="color:var(--text-muted);margin:8px 0 0;">Create password-protected, expiring, or atomic one-time links with custom aliases and QR codes.</p>
        </div>
        <div class="glass-card">
            <div class="feature-icon"><?= Icons::svg('clock') ?></div>
            <h3>Temporary File Drops</h3>
            <p style="color:var(--text-muted);margin:8px 0 0;">Upload files with automatic 1-hour to 30-day expiration and automatic cleanup.</p>
        </div>
        <div class="glass-card">
            <div class="feature-icon"><?= Icons::svg('shield') ?></div>
            <h3>Zero-Database Isolation</h3>
            <p style="color:var(--text-muted);margin:8px 0 0;">Atomic JSON storage with <code>flock()</code> locking and private storage outside <code>httpdocs/</code>.</p>
        </div>
    </section>
</body>
</html>
