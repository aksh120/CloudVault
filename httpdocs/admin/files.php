<?php
declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/private/includes/bootstrap.php';

use CloudVault\AdminService;
use CloudVault\AuthMiddleware;
use CloudVault\Environment;
use CloudVault\FileService;
use CloudVault\Security;
use CloudVault\View;

$user = AuthMiddleware::requireAdmin();
$pageTitle = 'All files';
$activeNav = 'admin_files';
$msg = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    AuthMiddleware::requireCsrf(false);
    if (($_POST['action'] ?? '') === 'delete') {
        $ownerId = (string) ($_POST['owner_id'] ?? '');
        $fileId = (string) ($_POST['file_id'] ?? '');
        if (FileService::deletePermanent($ownerId, $fileId)['success']) {
            $msg = 'File permanently deleted.';
        }
    }
}

$files = AdminService::allFiles($user['id']);
$csrf = Security::csrfToken();
ob_start();
?>
<?php if ($msg): ?><div class="alert alert-success"><?= Security::e($msg) ?></div><?php endif; ?>
<div class="glass-card">
    <p class="mono-meta" style="margin:0 0 16px;">Administrative access to user files is recorded in the audit log.</p>
    <div class="table-wrap">
        <table class="table">
            <thead><tr><th>File</th><th>Owner</th><th>Size</th><th>Status</th><th>Actions</th></tr></thead>
            <tbody>
            <?php foreach ($files as $f): ?>
                <tr>
                    <td style="font-weight:500;"><?= Security::e($f['original_name']) ?></td>
                    <td class="mono-meta" style="color:var(--text-secondary);"><?= Security::e($f['owner_username']) ?></td>
                    <td class="mono-meta"><?= Security::e(Environment::formatBytes((int) $f['size'])) ?></td>
                    <td><?= !empty($f['trashed']) ? '<span class="badge badge-danger">Trashed</span>' : (!empty($f['is_temporary']) ? '<span class="badge badge-warning">Temporary</span>' : '<span class="badge badge-success">Active</span>') ?></td>
                    <td style="display:flex;gap:8px;">
                        <a class="btn btn-sm btn-ghost" href="/preview.php?file=<?= Security::e(rawurlencode($f['id'])) ?>&owner=<?= Security::e(rawurlencode($f['user_id'])) ?>">Preview</a>
                        <form method="post" onsubmit="return confirm('Permanently delete this file?');">
                            <input type="hidden" name="csrf_token" value="<?= Security::e($csrf) ?>">
                            <input type="hidden" name="action" value="delete">
                            <input type="hidden" name="owner_id" value="<?= Security::e($f['user_id']) ?>">
                            <input type="hidden" name="file_id" value="<?= Security::e($f['id']) ?>">
                            <button class="btn btn-sm btn-danger" type="submit">Delete</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<?php
$content = ob_get_clean();
View::render('layout', compact('user', 'pageTitle', 'activeNav', 'content'));
