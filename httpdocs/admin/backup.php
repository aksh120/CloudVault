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
$pageTitle = 'Backups & Maintenance';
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
        $res['success'] ? ($msg = 'Backup restored successfully.') : ($err = $res['error']);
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

<div class="glass-card" style="margin-bottom:20px;display:flex;gap:12px;flex-wrap:wrap;">
    <form method="post"><input type="hidden" name="csrf_token" value="<?= Security::e($csrf) ?>"><input type="hidden" name="action" value="backup_meta"><button class="btn btn-primary" type="submit">Create Metadata Backup</button></form>
    <form method="post"><input type="hidden" name="csrf_token" value="<?= Security::e($csrf) ?>"><input type="hidden" name="action" value="backup_full"><button class="btn btn-ghost" type="submit">Create Full Backup</button></form>
    <form method="post"><input type="hidden" name="csrf_token" value="<?= Security::e($csrf) ?>"><input type="hidden" name="action" value="cleanup"><button class="btn btn-ghost" type="submit">Run Manual Cleanup</button></form>
</div>

<div class="glass-card">
    <h3 style="margin-bottom:14px;">Available Backups (Stored in <code>private/backups/</code>)</h3>
    <?php if (empty($backups)): ?>
        <p style="color:var(--text-muted);">No backups created yet.</p>
    <?php else: ?>
        <div class="table-wrap">
            <table class="table">
                <thead><tr><th>Filename</th><th>Size</th><th>Created</th><th>Actions</th></tr></thead>
                <tbody>
                <?php foreach ($backups as $b): ?>
                    <tr>
                        <td><code><?= Security::e($b['filename']) ?></code></td>
                        <td><?= Security::e(Environment::formatBytes((int) $b['size'])) ?></td>
                        <td style="font-size:0.82rem;color:var(--text-muted);"><?= Security::e($b['created_at']) ?></td>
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
