<?php
declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/private/includes/bootstrap.php';

use CloudVault\AuthMiddleware;
use CloudVault\BackupService;
use CloudVault\Environment;
use CloudVault\MaintenanceService;
use CloudVault\Security;
use CloudVault\View;

$user = AuthMiddleware::requireAdmin();
$pageTitle = 'Backups';
$activeNav = 'admin_backup';
$msg = null;
$err = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    AuthMiddleware::requireCsrf(false);
    $act = (string) ($_POST['action'] ?? '');
    if ($act === 'backup_meta' || $act === 'backup_full') {
        $res = BackupService::create($user['id'], $act === 'backup_full');
        $res['success'] ? ($msg = "Backup created: {$res['filename']}") : ($err = $res['error']);
    } elseif ($act === 'restore') {
        $res = BackupService::restore($user['id'], (string) ($_POST['filename'] ?? ''));
        $res['success'] ? ($msg = 'Backup restored.') : ($err = $res['error']);
    } elseif ($act === 'cleanup') {
        $res = MaintenanceService::runCleanup();
        $msg = "Cleanup completed: {$res['temp_purged']} temp files, {$res['expired_shares']} shares, {$res['zip_purged']} zip cache, {$res['trash_purged']} old trash.";
    }
}

$backups = BackupService::listBackups();
$csrf = Security::csrfToken();
ob_start();
?>
<?php if ($msg): ?><div class="alert alert-success"><?= Security::e($msg) ?></div><?php endif; ?>
<?php if ($err): ?><div class="alert alert-error"><?= Security::e($err) ?></div><?php endif; ?>

<div class="glass-card" style="margin-bottom:16px;padding:16px 24px;display:flex;gap:8px;flex-wrap:wrap;">
    <form method="post"><input type="hidden" name="csrf_token" value="<?= Security::e($csrf) ?>"><input type="hidden" name="action" value="backup_meta"><button class="btn btn-primary btn-sm" type="submit">Create metadata backup</button></form>
    <form method="post"><input type="hidden" name="csrf_token" value="<?= Security::e($csrf) ?>"><input type="hidden" name="action" value="backup_full"><button class="btn btn-ghost btn-sm" type="submit">Create full backup</button></form>
    <form method="post"><input type="hidden" name="csrf_token" value="<?= Security::e($csrf) ?>"><input type="hidden" name="action" value="cleanup"><button class="btn btn-ghost btn-sm" type="submit">Run manual cleanup</button></form>
</div>

<div class="glass-card">
    <div style="display:flex;justify-content:space-between;align-items:baseline;margin-bottom:16px;">
        <h2 style="font-size:1rem;">Available backups</h2>
        <span class="mono-meta">private/backups/</span>
    </div>
    <?php if (empty($backups)): ?>
        <p style="color:var(--text-muted);margin:0;">No backups created yet.</p>
    <?php else: ?>
        <div class="table-wrap">
            <table class="table">
                <thead><tr><th>Filename</th><th>Size</th><th>Created (UTC)</th><th>Actions</th></tr></thead>
                <tbody>
                <?php foreach ($backups as $b): ?>
                    <tr>
                        <td class="mono-meta" style="color:var(--text-primary);"><?= Security::e($b['filename']) ?></td>
                        <td class="mono-meta"><?= Security::e(Environment::formatBytes((int) $b['size'])) ?></td>
                        <td class="mono-meta"><?= Security::e(substr((string) $b['created_at'], 0, 19)) ?></td>
                        <td>
                            <form method="post" onsubmit="return confirm('Restore this backup? Current JSON metadata will be replaced.');">
                                <input type="hidden" name="csrf_token" value="<?= Security::e($csrf) ?>">
                                <input type="hidden" name="action" value="restore">
                                <input type="hidden" name="filename" value="<?= Security::e($b['filename']) ?>">
                                <button class="btn btn-sm btn-danger" type="submit">Restore</button>
                            </form>
                        </td>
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
