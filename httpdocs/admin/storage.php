<?php
declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/private/includes/bootstrap.php';

use CloudVault\AdminService;
use CloudVault\AuthMiddleware;
use CloudVault\Environment;
use CloudVault\JsonStore;
use CloudVault\MaintenanceService;
use CloudVault\Security;
use CloudVault\View;

$user = AuthMiddleware::requireAdmin();
$pageTitle = 'Storage';
$activeNav = 'admin_storage';
$msg = null;
$err = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    AuthMiddleware::requireCsrf(false);
    $act = (string) ($_POST['action'] ?? '');
    if ($act === 'reconcile') {
        $res = MaintenanceService::reconcileStorage();
        $msg = "Storage reconciled. Adjusted {$res['adjusted_users']} account(s).";
    } elseif ($act === 'default_quota') {
        $quotaGb = (float) ($_POST['default_quota_gb'] ?? 10);
        $applyAll = !empty($_POST['apply_to_all_existing']);
        $res = AdminService::setDefaultUserQuota($user['id'], $quotaGb, $applyAll);
        if ($res['success']) {
            $msg = $applyAll
                ? "Default quota set to {$quotaGb} GiB for new registrations and applied to {$res['updated_users']} existing user(s)."
                : "Default quota set to {$quotaGb} GiB for all newly registered users.";
        } else {
            $err = $res['error'] ?? 'Failed to update default quota.';
        }
    }
}

$settings = JsonStore::read('settings', []);
$defaultQuotaGb = round(((int) ($settings['default_user_quota'] ?? 10737418240)) / (1024 * 1024 * 1024), 2);
$ov = AdminService::overview();
$users = AdminService::listUsers();
$csrf = Security::csrfToken();
ob_start();
?>
<?php if ($msg): ?><div class="alert alert-success"><?= Security::e($msg) ?></div><?php endif; ?>
<?php if ($err): ?><div class="alert alert-error"><?= Security::e($err) ?></div><?php endif; ?>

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

<div class="glass-card" style="margin-bottom:16px;padding:20px 24px;">
    <h2 style="font-size:1rem;margin-bottom:4px;">Default storage limit</h2>
    <p style="margin:0 0 16px;color:var(--text-muted);font-size:0.875rem;">Set the default storage quota for newly registered users, or apply it to all existing accounts.</p>
    <form method="post" style="display:flex;flex-wrap:wrap;gap:16px;align-items:flex-end;">
        <input type="hidden" name="csrf_token" value="<?= Security::e($csrf) ?>">
        <input type="hidden" name="action" value="default_quota">
        <div class="field" style="margin:0;min-width:200px;">
            <label for="default_quota_gb">Default user quota (GiB)</label>
            <input class="input" id="default_quota_gb" name="default_quota_gb" type="number" step="0.1" min="0.1" value="<?= Security::e((string) $defaultQuotaGb) ?>" required>
        </div>
        <label style="display:flex;align-items:center;gap:8px;height:40px;cursor:pointer;font-size:0.875rem;">
            <input type="checkbox" name="apply_to_all_existing" value="1">
            <span>Apply to all existing users too</span>
        </label>
        <button class="btn btn-primary" type="submit">Save default limit</button>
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
