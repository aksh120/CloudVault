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
$pageTitle = 'User Management';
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

<div class="glass-card" style="margin-bottom:20px;">
    <h3 style="margin-bottom:14px;">Create User Account</h3>
    <form method="post" style="display:grid;grid-template-columns:repeat(auto-fit,minmax(170px,1fr));gap:12px;align-items:end;">
        <input type="hidden" name="csrf_token" value="<?= Security::e($csrf) ?>">
        <input type="hidden" name="action" value="create">
        <div class="field" style="margin:0;"><label>Username</label><input class="input" name="username" required></div>
        <div class="field" style="margin:0;"><label>Email</label><input class="input" type="email" name="email" required></div>
        <div class="field" style="margin:0;"><label>Password</label><input class="input" type="password" name="password" minlength="8" required></div>
        <div class="field" style="margin:0;"><label>Role</label><select class="select" name="role"><option value="user">User</option><option value="admin">Admin</option></select></div>
        <div class="field" style="margin:0;"><label>Quota (GiB)</label><input class="input" type="number" step="0.5" min="0.5" name="quota_gb" value="10"></div>
        <button class="btn btn-primary" type="submit">Create User</button>
    </form>
</div>

<div class="glass-card">
    <h3 style="margin-bottom:14px;">All Accounts</h3>
    <div class="table-wrap">
        <table class="table">
            <thead><tr><th>Username</th><th>Email</th><th>Role</th><th>Status</th><th>Storage</th><th>Quota (GiB)</th><th>Actions</th></tr></thead>
            <tbody>
            <?php foreach ($users as $u): ?>
                <?php $qGb = round(((int) $u['quota_bytes']) / (1024 * 1024 * 1024), 2); ?>
                <tr>
                    <td><strong><?= Security::e($u['username']) ?></strong></td>
                    <td><?= Security::e($u['email']) ?></td>
                    <td><span class="badge"><?= Security::e($u['role']) ?></span></td>
                    <td><span class="badge <?= $u['status'] === 'active' ? 'badge-success' : 'badge-danger' ?>"><?= Security::e($u['status']) ?></span></td>
                    <td><?= Security::e(Environment::formatBytes((int) $u['used_bytes'])) ?></td>
                    <td>
                        <form method="post" style="display:flex;gap:6px;align-items:center;">
                            <input type="hidden" name="csrf_token" value="<?= Security::e($csrf) ?>">
                            <input type="hidden" name="action" value="update">
                            <input type="hidden" name="target_id" value="<?= Security::e($u['id']) ?>">
                            <input class="input" style="width:80px;padding:6px;" type="number" step="0.5" min="0.5" name="quota_gb" value="<?= Security::e((string) $qGb) ?>">
                            <select class="select" style="width:auto;padding:6px;" name="status">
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
