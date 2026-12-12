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
        <span class="stat-label">Total Files</span>
        <span class="stat-value"><?= (int) $stats['total_files'] ?></span>
        <span style="font-size:0.8rem;color:var(--text-muted);"><?= (int) $stats['total_folders'] ?> folders</span>
    </div>
    <div class="stat-card">
        <span class="stat-label">Storage Used</span>
        <span class="stat-value"><?= Security::e(Environment::formatBytes($stats['used_bytes'])) ?></span>
        <div class="progress-track"><div class="progress-fill" style="width:<?= $pct ?>%;"></div></div>
        <span style="font-size:0.8rem;color:var(--text-muted);"><?= Security::e(Environment::formatBytes($stats['available_bytes'])) ?> available</span>
    </div>
    <div class="stat-card">
        <span class="stat-label">Total Downloads</span>
        <span class="stat-value"><?= (int) $stats['total_downloads'] ?></span>
        <span style="font-size:0.8rem;color:var(--text-muted);"><?= (int) $stats['active_shares'] ?> active links (<?= (int) $stats['expiring_shares'] ?> expiring)</span>
    </div>
    <div class="stat-card">
        <span class="stat-label">Temporary &amp; Trash</span>
        <span class="stat-value"><?= (int) $stats['temporary_files'] ?> / <?= (int) $stats['trashed_files'] ?></span>
        <span style="font-size:0.8rem;color:var(--text-muted);">Temp active / In trash</span>
    </div>
</div>

<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(340px,1fr));gap:20px;">
    <div class="glass-card">
        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:14px;">
            <h3>Recent Uploads</h3>
            <a href="/files.php" class="btn btn-sm btn-primary">Upload / Browse</a>
        </div>
        <?php if (empty($stats['recent_uploads'])): ?>
            <p style="color:var(--text-muted);">No uploads yet.</p>
        <?php else: ?>
            <div class="table-wrap">
                <table class="table">
                    <thead><tr><th>File</th><th>Size</th><th>Uploaded</th></tr></thead>
                    <tbody>
                    <?php foreach ($stats['recent_uploads'] as $f): ?>
                        <tr>
                            <td><a href="/preview.php?file=<?= Security::e(rawurlencode($f['id'])) ?>"><?= Security::e($f['original_name']) ?></a></td>
                            <td><?= Security::e(Environment::formatBytes((int) $f['size'])) ?></td>
                            <td style="color:var(--text-muted);font-size:0.82rem;"><?= Security::e(substr((string) $f['created_at'], 0, 10)) ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>

    <div class="glass-card">
        <h3 style="margin-bottom:14px;">Recent Activity</h3>
        <?php if (empty($stats['recent_activity'])): ?>
            <p style="color:var(--text-muted);">No recent activity recorded.</p>
        <?php else: ?>
            <div class="table-wrap">
                <table class="table">
                    <thead><tr><th>Event</th><th>Time (UTC)</th></tr></thead>
                    <tbody>
                    <?php foreach ($stats['recent_activity'] as $act): ?>
                        <tr>
                            <td><span class="badge"><?= Security::e((string) ($act['event'] ?? '')) ?></span></td>
                            <td style="color:var(--text-muted);font-size:0.82rem;"><?= Security::e(substr((string) ($act['ts'] ?? ''), 0, 19)) ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>
<?php
$content = ob_get_clean();
View::render('layout', compact('user', 'pageTitle', 'activeNav', 'content'));
