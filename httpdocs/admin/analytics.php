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
foreach ($series as $pt) {
    $maxVal = max($maxVal, $pt['uploads'], $pt['downloads']);
}

ob_start();
?>
<div class="glass-card" style="margin-bottom:20px;">
    <h3 style="margin-bottom:14px;">7-Day Upload &amp; Download Activity</h3>
    <svg viewBox="0 0 700 220" style="width:100%;max-height:240px;display:block;" role="img" aria-label="7-Day Activity Chart">
        <?php foreach ($series as $idx => $pt): ?>
            <?php
                $x = 40 + ($idx * 94);
                $upH = (int) round(($pt['uploads'] / $maxVal) * 140);
                $dlH = (int) round(($pt['downloads'] / $maxVal) * 140);
            ?>
            <rect x="<?= $x ?>" y="<?= 170 - $upH ?>" width="26" height="<?= max(2, $upH) ?>" rx="4" fill="#8B5CF6"/>
            <rect x="<?= $x + 30 ?>" y="<?= 170 - $dlH ?>" width="26" height="<?= max(2, $dlH) ?>" rx="4" fill="#6366F1"/>
            <text x="<?= $x + 28 ?>" y="196" text-anchor="middle" fill="#94A3B8" font-size="11"><?= Security::e(substr($pt['date'], 5)) ?></text>
        <?php endforeach; ?>
    </svg>
    <div style="display:flex;gap:18px;margin-top:10px;font-size:0.85rem;color:var(--text-muted);">
        <span><span style="display:inline-block;width:10px;height:10px;background:#8B5CF6;border-radius:2px;"></span> Uploads</span>
        <span><span style="display:inline-block;width:10px;height:10px;background:#6366F1;border-radius:2px;"></span> Downloads</span>
    </div>
</div>
<?php
$content = ob_get_clean();
View::render('layout', compact('user', 'pageTitle', 'activeNav', 'content'));
