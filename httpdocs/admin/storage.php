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
$pageTitle = 'Storage Management';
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
<div class="glass-card" style="margin-bottom:20px;display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:12px;">
    <div>
        <h3>Global Capacity: <?= Security::e(Environment::formatBytes($ov['global_used_bytes'])) ?> / <?= Security::e(Environment::formatBytes($ov['global_quota_bytes'])) ?></h3>
        <p style="margin:4px 0 0;color:var(--text-muted);font-size:0.88rem;">Reconcile recalculates exact disk usage from JSON metadata.</p>
    </div>
    <form method="post">
        <input type="hidden" name="csrf_token" value="<?= Security::e($csrf) ?>">
        <input type="hidden" name="action" value="reconcile">
        <button class="btn btn-primary" type="submit">Reconcile Storage</button>
    </form>
</div>
<div class="glass-card">
    <div class="table-wrap">
        <table class="table">
            <thead><tr><th>User</th><th>Used</th><th>Quota</th><th>Usage %</th></tr></thead>
            <tbody>
            <?php foreach ($users as $u): ?>
                <?php $p = $u['quota_bytes'] > 0 ? min(100, (int) round(($u['used_bytes'] / $u['quota_bytes']) * 100)) : 0; ?>
                <tr>
                    <td><?= Security::e($u['username']) ?></td>
                    <td><?= Security::e(Environment::formatBytes((int) $u['used_bytes'])) ?></td>
                    <td><?= Security::e(Environment::formatBytes((int) $u['quota_bytes'])) ?></td>
                    <td><div class="progress-track" style="max-width:180px;"><div class="progress-fill" style="width:<?= $p ?>%;"></div></div></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<?php
$content = ob_get_clean();
View::render('layout', compact('user', 'pageTitle', 'activeNav', 'content'));
