<?php
declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/private/includes/bootstrap.php';

use CloudVault\AdminService;
use CloudVault\AuthMiddleware;
use CloudVault\Environment;
use CloudVault\Security;
use CloudVault\View;

$user = AuthMiddleware::requireAdmin();
$pageTitle = 'Admin overview';
$activeNav = 'admin_overview';
$ov = AdminService::overview();
$pct = $ov['global_quota_bytes'] > 0 ? min(100, (int) round(($ov['global_used_bytes'] / $ov['global_quota_bytes']) * 100)) : 0;

ob_start();
?>
<div class="stats-grid">
    <div class="stat-card">
        <span class="stat-label">Registered users</span>
        <span class="stat-value"><?= (int) $ov['total_users'] ?></span>
        <span class="mono-meta"><?= (int) $ov['active_users'] ?> active &middot; <?= (int) $ov['suspended_users'] ?> suspended</span>
    </div>
    <div class="stat-card">
        <span class="stat-label">Uploaded files</span>
        <span class="stat-value"><?= (int) $ov['total_files'] ?></span>
        <span class="mono-meta"><?= (int) $ov['total_uploads'] ?> total uploads</span>
    </div>
    <div class="stat-card">
        <span class="stat-label">Global storage</span>
        <span class="stat-value"><?= Security::e(Environment::formatBytes($ov['global_used_bytes'])) ?></span>
        <div class="progress-track"><div class="progress-fill" style="width:<?= $pct ?>%;"></div></div>
        <span class="mono-meta">of <?= Security::e(Environment::formatBytes($ov['global_quota_bytes'])) ?></span>
    </div>
    <div class="stat-card">
        <span class="stat-label">Total downloads</span>
        <span class="stat-value"><?= (int) $ov['total_downloads'] ?></span>
        <span class="mono-meta">Across all share links</span>
    </div>
</div>

<div class="glass-card">
    <h2 style="font-size:1rem;margin-bottom:16px;">Recent system uploads</h2>
    <?php if (empty($ov['recent_uploads'])): ?>
        <p style="color:var(--text-muted);margin:0;">No files uploaded yet.</p>
    <?php else: ?>
        <div class="table-wrap">
            <table class="table">
                <thead><tr><th>File</th><th>Owner</th><th>Size</th><th>Uploaded (UTC)</th></tr></thead>
                <tbody>
                <?php foreach ($ov['recent_uploads'] as $f): ?>
                    <tr>
                        <td style="font-weight:500;"><?= Security::e($f['original_name']) ?></td>
                        <td class="mono-meta" style="color:var(--text-secondary);"><?= Security::e($f['owner_username']) ?></td>
                        <td class="mono-meta"><?= Security::e(Environment::formatBytes((int) $f['size'])) ?></td>
                        <td class="mono-meta"><?= Security::e(substr((string) $f['created_at'], 0, 19)) ?></td>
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
