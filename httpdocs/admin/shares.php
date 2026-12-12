<?php
declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/private/includes/bootstrap.php';

use CloudVault\AdminService;
use CloudVault\AuthMiddleware;
use CloudVault\Security;
use CloudVault\ShareService;
use CloudVault\View;

$user = AuthMiddleware::requireAdmin();
$pageTitle = 'Sharing links';
$activeNav = 'admin_shares';
$msg = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    AuthMiddleware::requireCsrf(false);
    if (($_POST['action'] ?? '') === 'revoke') {
        ShareService::revoke($user['id'], (string) ($_POST['share_id'] ?? ''), true);
        $msg = 'Share link revoked.';
    }
}

$shares = AdminService::allShares();
$csrf = Security::csrfToken();
ob_start();
?>
<?php if ($msg): ?><div class="alert alert-success"><?= Security::e($msg) ?></div><?php endif; ?>
<div class="glass-card">
    <div class="table-wrap">
        <table class="table">
            <thead><tr><th>Owner</th><th>Token / alias</th><th>Downloads</th><th>Status</th><th>Actions</th></tr></thead>
            <tbody>
            <?php foreach ($shares as $s): ?>
                <?php $active = empty($s['revoked']) && empty($s['consumed']); ?>
                <tr>
                    <td class="mono-meta" style="color:var(--text-secondary);"><?= Security::e($s['owner_username']) ?></td>
                    <td class="mono-meta"><?= Security::e($s['alias'] ?: substr((string) $s['token'], 0, 14) . '...') ?></td>
                    <td class="mono-meta" style="color:var(--text-primary);"><?= (int) $s['download_count'] ?></td>
                    <td><span class="badge <?= $active ? 'badge-success' : 'badge-danger' ?>"><?= $active ? 'Active' : 'Inactive' ?></span></td>
                    <td>
                        <?php if ($active): ?>
                            <form method="post">
                                <input type="hidden" name="csrf_token" value="<?= Security::e($csrf) ?>">
                                <input type="hidden" name="action" value="revoke">
                                <input type="hidden" name="share_id" value="<?= Security::e($s['id']) ?>">
                                <button class="btn btn-sm btn-danger" type="submit">Revoke</button>
                            </form>
                        <?php endif; ?>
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
