<?php
declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/private/includes/bootstrap.php';

use CloudVault\AdminService;
use CloudVault\AuthMiddleware;
use CloudVault\Security;
use CloudVault\View;

$user = AuthMiddleware::requireAdmin();
$pageTitle = 'Analytics';
$activeNav = 'admin_analytics';
$series = AdminService::activitySeries(7);
$maxVal = 1;
$sumUploads = 0;
$sumDownloads = 0;
foreach ($series as $pt) {
    $maxVal = max($maxVal, $pt['uploads'], $pt['downloads']);
    $sumUploads += $pt['uploads'];
    $sumDownloads += $pt['downloads'];
}

ob_start();
?>
<div class="glass-card" style="margin-bottom:16px;">
    <div style="display:flex;justify-content:space-between;align-items:baseline;flex-wrap:wrap;gap:12px;margin-bottom:20px;">
        <h2 style="font-size:1rem;">7-day upload and download activity</h2>
        <div class="mono-meta" style="display:flex;gap:16px;">
            <span style="color:var(--text-primary);"><span style="display:inline-block;width:8px;height:8px;background:#6366F1;border-radius:2px;margin-right:6px;"></span>Uploads (<?= $sumUploads ?>)</span>
            <span><span style="display:inline-block;width:8px;height:8px;background:rgba(148,163,184,0.45);border-radius:2px;margin-right:6px;"></span>Downloads (<?= $sumDownloads ?>)</span>
        </div>
    </div>
    <svg viewBox="0 0 700 220" style="width:100%;max-height:240px;display:block;" role="img" aria-label="7-day activity chart">
        <line x1="36" y1="30" x2="684" y2="30" stroke="rgba(148,163,184,0.12)" stroke-width="1"/>
        <line x1="36" y1="100" x2="684" y2="100" stroke="rgba(148,163,184,0.12)" stroke-width="1"/>
        <line x1="36" y1="170" x2="684" y2="170" stroke="rgba(148,163,184,0.2)" stroke-width="1"/>
        <?php foreach ($series as $idx => $pt): ?>
            <?php
                $x = 44 + ($idx * 92);
                $upH = (int) round(($pt['uploads'] / $maxVal) * 140);
                $dlH = (int) round(($pt['downloads'] / $maxVal) * 140);
            ?>
            <rect x="<?= $x ?>" y="<?= 170 - $upH ?>" width="24" height="<?= max(2, $upH) ?>" rx="3" fill="#6366F1"/>
            <rect x="<?= $x + 28 ?>" y="<?= 170 - $dlH ?>" width="24" height="<?= max(2, $dlH) ?>" rx="3" fill="rgba(148,163,184,0.45)"/>
            <text x="<?= $x + 26 ?>" y="194" text-anchor="middle" fill="#6B7280" font-size="11" font-family="ui-monospace, monospace"><?= Security::e(substr($pt['date'], 5)) ?></text>
        <?php endforeach; ?>
    </svg>
</div>

<div class="glass-card">
    <h2 style="font-size:1rem;margin-bottom:16px;">Daily breakdown</h2>
    <div class="table-wrap">
        <table class="table">
            <thead><tr><th>Date (UTC)</th><th>Uploads</th><th>Downloads</th></tr></thead>
            <tbody>
            <?php foreach ($series as $pt): ?>
                <tr>
                    <td class="mono-meta" style="color:var(--text-primary);"><?= Security::e($pt['date']) ?></td>
                    <td class="mono-meta"><?= (int) $pt['uploads'] ?></td>
                    <td class="mono-meta"><?= (int) $pt['downloads'] ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<?php
$content = ob_get_clean();
View::render('layout', compact('user', 'pageTitle', 'activeNav', 'content'));
