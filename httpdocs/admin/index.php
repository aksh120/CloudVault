<?php
declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/private/includes/bootstrap.php';

use CloudVault\AdminService;
use CloudVault\AuthMiddleware;
use CloudVault\Environment;
use CloudVault\Security;
use CloudVault\View;

$user = AuthMiddleware::requireAdmin();
$pageTitle = 'Admin Overview';
$activeNav = 'admin_overview';
$ov = AdminService::overview();
$pct = $ov['global_quota_bytes'] > 0 ? min(100, (int) round(($ov['global_used_bytes'] / $ov['global_quota_bytes']) * 100)) : 0;

ob_start();
?>
<div class="stats-grid">
    <div class="stat-card">
        <span class="stat-label">Registered Users</span>
        <span class="stat-value"><?= (int) $ov['total_users'] ?></span>
        <span style="font-size:0.8rem;color:var(--text-muted);"><?= (int) $ov['active_users'] ?> active &bull; <?= (int) $ov['suspended_users'] ?> suspended</span>
    </div>
    <div class="stat-card">
        <span class="stat-label">Total Uploaded Files</span>
        <span class="stat-value"><?= (int) $ov['total_files'] ?></span>
        <span style="font-size:0.8rem;color:var(--text-muted);"><?= (int) $ov['total_uploads'] ?> total uploads</span>
    </div>
    <div class="stat-card">
        <span class="stat-label">Global Storage</span>
        <span class="stat-value"><?= Security::e(Environment::formatBytes($ov['global_used_bytes'])) ?></span>
        <div class="progress-track"><div class="progress-fill" style="width:<?= $pct ?>%;"></div></div>
        <span style="font-size:0.8rem;color:var(--text-muted);">of <?= Security::e(Environment::formatBytes($ov['global_quota_bytes'])) ?></span>
    </div>
    <div class="stat-card">
        <span class="stat-label">Total Downloads</span>
        <span class="stat-value"><?= (int) $ov['total_downloads'] ?></span>
        <span style="font-size:0.8rem;color:var(--text-muted);">Across all share links</span>
    </div>
</div>

<div class="glass-card">
    <h3 style="margin-bottom:14px;">Recent System Uploads</h3>
    <?php if (empty($ov['recent_uploads'])): ?>
        <p style="color:var(--text-muted);">No files uploaded yet.</p>
    <?php else: ?>
        <div class="table-wrap">
            <table class="table">
                <thead><tr><th>File</th><th>Owner</th><th>Size</th><th>Uploaded</th></tr></thead>
                <tbody>
                <?php foreach ($ov['recent_uploads'] as $f): ?>
                    <tr>
                        <td><?= Security::e($f['original_name']) ?></td>
                        <td><span class="badge"><?= Security::e($f['owner_username']) ?></span></td>
                        <td><?= Security::e(Environment::formatBytes((int) $f['size'])) ?></td>
                        <td style="color:var(--text-muted);font-size:0.82rem;"><?= Security::e(substr((string) $f['created_at'], 0, 19)) ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>
<?php
$content = ob_get_clean();
View::render('layout', compact('user', 'pageTitle', 'activeNav', 'content'));
