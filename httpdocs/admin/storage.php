<?php
declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/private/includes/bootstrap.php';

use CloudVault\AdminService;
use CloudVault\AuthMiddleware;
use CloudVault\Environment;
use CloudVault\MaintenanceService;
use CloudVault\Security;
use CloudVault\View;

$user = AuthMiddleware::requireAdmin();
$pageTitle = 'Storage';
$activeNav = 'admin_storage';
$msg = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    AuthMiddleware::requireCsrf(false);
    if (($_POST['action'] ?? '') === 'reconcile') {
        $res = MaintenanceService::reconcileStorage();
        $msg = "Storage reconciled. Adjusted {$res['adjusted_users']} account(s).";
    }
}

$ov = AdminService::overview();
$users = AdminService::listUsers();
$csrf = Security::csrfToken();
ob_start();
?>
<?php if ($msg): ?><div class="alert alert-success"><?= Security::e($msg) ?></div><?php endif; ?>
<div class="glass-card" style="margin-bottom:16px;padding:20px 24px;display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:12px;">
    <div>
        <h2 style="font-size:1rem;font-variant-numeric:tabular-nums;">Global capacity: <?= Security::e(Environment::formatBytes($ov['global_used_bytes'])) ?> / <?= Security::e(Environment::formatBytes($ov['global_quota_bytes'])) ?></h2>
        <p style="margin:4px 0 0;color:var(--text-muted);font-size:0.875rem;">Recalculate exact disk usage from JSON file metadata.</p>
    </div>
    <form method="post">
        <input type="hidden" name="csrf_token" value="<?= Security::e($csrf) ?>">
        <input type="hidden" name="action" value="reconcile">
        <button class="btn btn-primary btn-sm" type="submit">Reconcile storage</button>
    </form>
</div>
<div class="glass-card">
    <div class="table-wrap">
        <table class="table">
            <thead><tr><th>User</th><th>Used</th><th>Quota</th><th>Usage</th></tr></thead>
            <tbody>
            <?php foreach ($users as $u): ?>
                <?php $p = $u['quota_bytes'] > 0 ? min(100, (int) round(($u['used_bytes'] / $u['quota_bytes']) * 100)) : 0; ?>
                <tr>
                    <td style="font-weight:500;"><?= Security::e($u['username']) ?></td>
                    <td class="mono-meta"><?= Security::e(Environment::formatBytes((int) $u['used_bytes'])) ?></td>
                    <td class="mono-meta"><?= Security::e(Environment::formatBytes((int) $u['quota_bytes'])) ?></td>
                    <td style="min-width:160px;"><div class="progress-track"><div class="progress-fill" style="width:<?= $p ?>%;"></div></div></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<?php
$content = ob_get_clean();
View::render('layout', compact('user', 'pageTitle', 'activeNav', 'content'));
