<?php
declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/private/includes/bootstrap.php';

use CloudVault\AdminService;
use CloudVault\AuthMiddleware;
use CloudVault\AuthService;
use CloudVault\Environment;
use CloudVault\Security;
use CloudVault\View;

$user = AuthMiddleware::requireAdmin();
$pageTitle = 'Users';
$activeNav = 'admin_users';
$msg = null;
$err = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    AuthMiddleware::requireCsrf(false);
    $act = (string) ($_POST['action'] ?? '');
    if ($act === 'create') {
        $res = AdminService::createUser($user['id'], $_POST);
        $res['success'] ? ($msg = 'User created.') : ($err = $res['error']);
    } elseif ($act === 'update') {
        $res = AdminService::updateUser($user['id'], (string) $_POST['target_id'], $_POST);
        $res['success'] ? ($msg = 'User updated.') : ($err = $res['error']);
    } elseif ($act === 'reset_password') {
        $res = AuthService::adminResetPassword($user['id'], (string) $_POST['target_id'], (string) $_POST['new_password']);
        $res['success'] ? ($msg = 'Password reset.') : ($err = $res['error']);
    } elseif ($act === 'delete') {
        $res = AdminService::deleteUser($user['id'], (string) $_POST['target_id']);
        $res['success'] ? ($msg = 'User deleted.') : ($err = $res['error']);
    }
}

$users = AdminService::listUsers();
$csrf = Security::csrfToken();
ob_start();
?>
<?php if ($msg): ?><div class="alert alert-success"><?= Security::e($msg) ?></div><?php endif; ?>
<?php if ($err): ?><div class="alert alert-error"><?= Security::e($err) ?></div><?php endif; ?>

<div class="glass-card" style="margin-bottom:16px;padding:20px;">
    <h2 style="font-size:1rem;margin-bottom:16px;">Create user account</h2>
    <form method="post" style="display:grid;grid-template-columns:repeat(auto-fit,minmax(160px,1fr));gap:12px;align-items:end;">
        <input type="hidden" name="csrf_token" value="<?= Security::e($csrf) ?>">
        <input type="hidden" name="action" value="create">
        <div class="field" style="margin:0;"><label>Username</label><input class="input" name="username" required></div>
        <div class="field" style="margin:0;"><label>Email</label><input class="input" type="email" name="email" required></div>
        <div class="field" style="margin:0;"><label>Password</label><input class="input" type="password" name="password" minlength="8" required></div>
        <div class="field" style="margin:0;"><label>Role</label><select class="select" name="role"><option value="user">User</option><option value="admin">Admin</option></select></div>
        <div class="field" style="margin:0;"><label>Quota (GiB)</label><input class="input" type="number" step="0.5" min="0.5" name="quota_gb" value="10"></div>
        <button class="btn btn-primary" type="submit">Create user</button>
    </form>
</div>

<div class="glass-card">
    <h2 style="font-size:1rem;margin-bottom:16px;">All accounts</h2>
    <div class="table-wrap">
        <table class="table">
            <thead><tr><th>Username</th><th>Email</th><th>Role</th><th>Status</th><th>Used</th><th>Quota (GiB) &amp; status</th><th>Actions</th></tr></thead>
            <tbody>
            <?php foreach ($users as $u): ?>
                <?php $qGb = round(((int) $u['quota_bytes']) / (1024 * 1024 * 1024), 2); ?>
                <tr>
                    <td style="font-weight:500;"><?= Security::e($u['username']) ?></td>
                    <td class="mono-meta"><?= Security::e($u['email']) ?></td>
                    <td class="mono-meta" style="color:var(--text-secondary);"><?= Security::e($u['role']) ?></td>
                    <td><span class="badge <?= $u['status'] === 'active' ? 'badge-success' : 'badge-danger' ?>"><?= Security::e($u['status']) ?></span></td>
                    <td class="mono-meta"><?= Security::e(Environment::formatBytes((int) $u['used_bytes'])) ?></td>
                    <td>
                        <form method="post" style="display:flex;gap:8px;align-items:center;">
                            <input type="hidden" name="csrf_token" value="<?= Security::e($csrf) ?>">
                            <input type="hidden" name="action" value="update">
                            <input type="hidden" name="target_id" value="<?= Security::e($u['id']) ?>">
                            <input class="input" style="width:84px;height:32px;" type="number" step="0.5" min="0.5" name="quota_gb" value="<?= Security::e((string) $qGb) ?>">
                            <select class="select" style="width:auto;height:32px;" name="status">
                                <option value="active" <?= $u['status'] === 'active' ? 'selected' : '' ?>>Active</option>
                                <option value="suspended" <?= $u['status'] === 'suspended' ? 'selected' : '' ?>>Suspended</option>
                                <option value="pending" <?= $u['status'] === 'pending' ? 'selected' : '' ?>>Pending</option>
                            </select>
                            <button class="btn btn-sm btn-ghost" type="submit">Save</button>
                        </form>
                    </td>
                    <td>
                        <?php if ($u['id'] !== $user['id']): ?>
                            <form method="post" style="display:inline;" onsubmit="return confirm('Delete this user and all their files?');">
                                <input type="hidden" name="csrf_token" value="<?= Security::e($csrf) ?>">
                                <input type="hidden" name="action" value="delete">
                                <input type="hidden" name="target_id" value="<?= Security::e($u['id']) ?>">
                                <button class="btn btn-sm btn-danger" type="submit">Delete</button>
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
