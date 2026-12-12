<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/private/includes/bootstrap.php';

use CloudVault\AuthMiddleware;
use CloudVault\Environment;
use CloudVault\Security;
use CloudVault\StatisticsService;
use CloudVault\View;

$user = AuthMiddleware::requireAuth();
$pageTitle = 'Overview';
$activeNav = 'overview';
$stats = StatisticsService::userStats($user['id']);
$pct = $stats['quota_bytes'] > 0 ? min(100, (int) round(($stats['used_bytes'] / $stats['quota_bytes']) * 100)) : 0;

ob_start();
?>
<div class="stats-grid">
    <div class="stat-card">
        <span class="stat-label">Files</span>
        <span class="stat-value"><?= (int) $stats['total_files'] ?></span>
        <span class="mono-meta"><?= (int) $stats['total_folders'] ?> folders</span>
    </div>
    <div class="stat-card">
        <span class="stat-label">Storage used</span>
        <span class="stat-value"><?= Security::e(Environment::formatBytes($stats['used_bytes'])) ?></span>
        <div class="progress-track"><div class="progress-fill" style="width:<?= $pct ?>%;"></div></div>
        <span class="mono-meta"><?= Security::e(Environment::formatBytes($stats['available_bytes'])) ?> free</span>
    </div>
    <div class="stat-card">
        <span class="stat-label">Downloads</span>
        <span class="stat-value"><?= (int) $stats['total_downloads'] ?></span>
        <span class="mono-meta"><?= (int) $stats['active_shares'] ?> active links &middot; <?= (int) $stats['expiring_shares'] ?> expiring</span>
    </div>
    <div class="stat-card">
        <span class="stat-label">Temporary &amp; trash</span>
        <span class="stat-value"><?= (int) $stats['temporary_files'] ?> / <?= (int) $stats['trashed_files'] ?></span>
        <span class="mono-meta">Active drops / Trashed</span>
    </div>
</div>

<div style="display:grid;grid-template-columns:1.3fr 0.7fr;gap:20px;align-items:start;">
    <div class="glass-card">
        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:16px;">
            <h2 style="font-size:1rem;">Recent uploads</h2>
            <a href="/files.php" class="btn btn-sm btn-primary">Upload or browse</a>
        </div>
        <?php if (empty($stats['recent_uploads'])): ?>
            <p style="color:var(--text-muted);margin:0;">No uploads yet.</p>
        <?php else: ?>
            <div class="table-wrap">
                <table class="table">
                    <thead><tr><th>File</th><th>Size</th><th>Uploaded</th></tr></thead>
                    <tbody>
                    <?php foreach ($stats['recent_uploads'] as $f): ?>
                        <tr>
                            <td><a href="/preview.php?file=<?= Security::e(rawurlencode($f['id'])) ?>"><?= Security::e($f['original_name']) ?></a></td>
                            <td class="mono-meta"><?= Security::e(Environment::formatBytes((int) $f['size'])) ?></td>
                            <td class="mono-meta"><?= Security::e(substr((string) $f['created_at'], 0, 10)) ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>

    <div class="glass-card">
        <h2 style="font-size:1rem;margin-bottom:16px;">Recent activity</h2>
        <?php if (empty($stats['recent_activity'])): ?>
            <p style="color:var(--text-muted);margin:0;">No recent activity recorded.</p>
        <?php else: ?>
            <div class="table-wrap">
                <table class="table">
                    <thead><tr><th>Event</th><th>UTC</th></tr></thead>
                    <tbody>
                    <?php foreach ($stats['recent_activity'] as $act): ?>
                        <tr>
                            <td class="mono-meta" style="color:var(--text-primary);"><?= Security::e((string) ($act['event'] ?? '')) ?></td>
                            <td class="mono-meta"><?= Security::e(substr((string) ($act['ts'] ?? ''), 11, 8)) ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>
<style>
@media (max-width: 960px) {
  .page-content > div[style*="1.3fr"] { grid-template-columns: 1fr !important; }
}
</style>
<?php
$content = ob_get_clean();
View::render('layout', compact('user', 'pageTitle', 'activeNav', 'content'));
