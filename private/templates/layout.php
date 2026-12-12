<?php
declare(strict_types=1);

use CloudVault\Environment;
use CloudVault\Icons;
use CloudVault\JsonStore;
use CloudVault\Security;

$settings = JsonStore::read('settings', []);
$appName = (string) ($settings['app_name'] ?? 'CloudVault');
$theme = (string) ($user['theme'] ?? ($settings['default_theme'] ?? 'dark'));
$pageTitle = $pageTitle ?? $appName;
$activeNav = $activeNav ?? 'overview';
$csrf = Security::csrfToken();
$usedBytes = (int) ($user['used_bytes'] ?? 0);
$quotaBytes = max(1, (int) ($user['quota_bytes'] ?? 10737418240));
$pct = min(100, (int) round(($usedBytes / $quotaBytes) * 100));
$favicon = !empty($settings['custom_favicon']) ? '/assets/images/' . basename((string) $settings['custom_favicon']) : null;
$logo = !empty($settings['custom_logo']) ? '/assets/images/' . basename((string) $settings['custom_logo']) : null;
?>
<!DOCTYPE html>
<html lang="en" data-theme="<?= Security::e($theme) ?>">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="<?= Security::e($csrf) ?>">
    <title><?= Security::e($pageTitle) ?> — <?= Security::e($appName) ?></title>
    <?php if ($favicon): ?>
        <link rel="icon" href="<?= Security::e($favicon) ?>">
    <?php endif; ?>
    <link rel="stylesheet" href="/assets/css/theme.css">
    <link rel="stylesheet" href="/assets/css/layout.css">
    <link rel="stylesheet" href="/assets/css/components.css">
</head>
<body>
<div class="app-shell">
    <div id="cv-mobile-backdrop" class="mobile-backdrop"></div>
    <aside id="cv-sidebar" class="sidebar" aria-label="Primary Navigation">
        <a href="/dashboard.php" class="brand-link">
            <div class="brand-mark">
                <?php if ($logo): ?>
                    <img src="<?= Security::e($logo) ?>" alt="<?= Security::e($appName) ?>" style="width:100%;height:100%;object-fit:cover;border-radius:8px;">
                <?php else: ?>
                    <?= Icons::svg('cloud', 16) ?>
                <?php endif; ?>
            </div>
            <div class="brand-text">
                <strong><?= Security::e($appName) ?></strong>
                <span>Personal vault</span>
            </div>
        </a>

        <div class="nav-scroll">
            <div class="nav-section-title">Workspace</div>
            <a class="nav-item <?= $activeNav === 'overview' ? 'active' : '' ?>" href="/dashboard.php"><?= Icons::svg('home', 16) ?><span class="nav-label">Overview</span></a>
            <a class="nav-item <?= $activeNav === 'files' ? 'active' : '' ?>" href="/files.php"><?= Icons::svg('folder', 16) ?><span class="nav-label">My files</span></a>
            <a class="nav-item <?= $activeNav === 'shared' ? 'active' : '' ?>" href="/shared.php"><?= Icons::svg('share', 16) ?><span class="nav-label">Shared links</span></a>
            <a class="nav-item <?= $activeNav === 'temporary' ? 'active' : '' ?>" href="/temporary.php"><?= Icons::svg('clock', 16) ?><span class="nav-label">Temporary drops</span></a>
            <a class="nav-item <?= $activeNav === 'trash' ? 'active' : '' ?>" href="/trash.php"><?= Icons::svg('trash', 16) ?><span class="nav-label">Trash</span></a>
            <a class="nav-item <?= $activeNav === 'settings' ? 'active' : '' ?>" href="/settings.php"><?= Icons::svg('settings', 16) ?><span class="nav-label">Settings</span></a>

            <?php if (($user['role'] ?? '') === 'admin'): ?>
                <div class="nav-section-title">Administration</div>
                <a class="nav-item <?= $activeNav === 'admin_overview' ? 'active' : '' ?>" href="/admin/index.php"><?= Icons::svg('shield', 16) ?><span class="nav-label">Admin overview</span></a>
                <a class="nav-item <?= $activeNav === 'admin_users' ? 'active' : '' ?>" href="/admin/users.php"><?= Icons::svg('users', 16) ?><span class="nav-label">Users</span></a>
                <a class="nav-item <?= $activeNav === 'admin_files' ? 'active' : '' ?>" href="/admin/files.php"><?= Icons::svg('file', 16) ?><span class="nav-label">All files</span></a>
                <a class="nav-item <?= $activeNav === 'admin_shares' ? 'active' : '' ?>" href="/admin/shares.php"><?= Icons::svg('share', 16) ?><span class="nav-label">Sharing links</span></a>
                <a class="nav-item <?= $activeNav === 'admin_storage' ? 'active' : '' ?>" href="/admin/storage.php"><?= Icons::svg('hard-drive', 16) ?><span class="nav-label">Storage</span></a>
                <a class="nav-item <?= $activeNav === 'admin_analytics' ? 'active' : '' ?>" href="/admin/analytics.php"><?= Icons::svg('bar-chart', 16) ?><span class="nav-label">Analytics</span></a>
                <a class="nav-item <?= $activeNav === 'admin_logs' ? 'active' : '' ?>" href="/admin/logs.php"><?= Icons::svg('eye', 16) ?><span class="nav-label">Activity logs</span></a>
                <a class="nav-item <?= $activeNav === 'admin_security' ? 'active' : '' ?>" href="/admin/security.php"><?= Icons::svg('lock', 16) ?><span class="nav-label">Security</span></a>
                <a class="nav-item <?= $activeNav === 'admin_settings' ? 'active' : '' ?>" href="/admin/settings.php"><?= Icons::svg('settings', 16) ?><span class="nav-label">Website settings</span></a>
                <a class="nav-item <?= $activeNav === 'admin_backup' ? 'active' : '' ?>" href="/admin/backup.php"><?= Icons::svg('download', 16) ?><span class="nav-label">Backups</span></a>
            <?php endif; ?>
        </div>

        <div class="sidebar-quota">
            <div style="display:flex;justify-content:space-between;margin-bottom:8px;">
                <span style="color:var(--text-secondary);">Storage</span>
                <span class="mono-meta" style="color:var(--text-primary);"><?= $pct ?>%</span>
            </div>
            <div class="progress-track"><div class="progress-fill" style="width:<?= $pct ?>%;"></div></div>
            <div class="mono-meta" style="margin-top:8px;font-size:0.75rem;">
                <?= Security::e(Environment::formatBytes($usedBytes)) ?> / <?= Security::e(Environment::formatBytes($quotaBytes)) ?>
            </div>
        </div>
    </aside>

    <div class="main-area">
        <header class="topbar">
            <div class="topbar-left">
                <button type="button" id="cv-sidebar-toggle" class="btn btn-icon" aria-label="Toggle sidebar"><?= Icons::svg('menu', 16) ?></button>
                <h1 style="font-size:1.0625rem;"><?= Security::e($pageTitle) ?></h1>
            </div>
            <div class="topbar-right">
                <button type="button" id="cv-theme-toggle" class="btn btn-icon" aria-label="Toggle theme" title="Toggle theme"><?= Icons::svg('sun', 16) ?></button>
                <a href="/profile.php" class="btn btn-ghost btn-sm"><?= Icons::svg('user', 16) ?><span><?= Security::e($user['username']) ?></span></a>
                <form method="post" action="/logout.php" style="margin:0;">
                    <input type="hidden" name="csrf_token" value="<?= Security::e($csrf) ?>">
                    <button type="submit" class="btn btn-icon" aria-label="Sign out" title="Sign out"><?= Icons::svg('log-out', 16) ?></button>
                </form>
            </div>
        </header>
        <main class="page-content">
            <?= $content ?? '' ?>
        </main>
    </div>
</div>
<script src="/assets/js/app.js"></script>
<?php if (!empty($extraScripts)): ?>
    <?php foreach ((array) $extraScripts as $src): ?>
        <script src="<?= Security::e($src) ?>"></script>
    <?php endforeach; ?>
<?php endif; ?>
</body>
</html>
