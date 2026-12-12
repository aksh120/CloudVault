<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/private/includes/bootstrap.php';

use CloudVault\AuthMiddleware;
use CloudVault\AuthService;
use CloudVault\Environment;
use CloudVault\Security;
use CloudVault\View;

$user = AuthMiddleware::requireAuth();
$pageTitle = 'Profile and security';
$activeNav = 'settings';

$msg = null;
$err = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    AuthMiddleware::requireCsrf(false);
    $action = (string) ($_POST['action'] ?? '');
    if ($action === 'profile') {
        $res = AuthService::updateProfile($user['id'], [
            'email' => $_POST['email'] ?? '',
            'theme' => $_POST['theme'] ?? 'dark',
        ]);
        if ($res['success']) {
            $user = $res['user'];
            $msg = 'Profile updated.';
        } else {
            $err = $res['error'];
        }
    } elseif ($action === 'password') {
        $new = (string) ($_POST['new_password'] ?? '');
        $confirm = (string) ($_POST['confirm_password'] ?? '');
        if ($new !== $confirm) {
            $err = 'New passwords do not match.';
        } else {
            $res = AuthService::changePassword($user['id'], (string) ($_POST['current_password'] ?? ''), $new);
            if ($res['success']) {
                $msg = 'Password changed.';
            } else {
                $err = $res['error'];
            }
        }
    }
}

$csrf = Security::csrfToken();
ob_start();
?>
<?php if ($msg): ?><div class="alert alert-success"><?= Security::e($msg) ?></div><?php endif; ?>
<?php if ($err): ?><div class="alert alert-error"><?= Security::e($err) ?></div><?php endif; ?>

<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(320px,1fr));gap:20px;align-items:start;">
    <div class="glass-card">
        <h2 style="font-size:1rem;margin-bottom:16px;">Account profile</h2>
        <form method="post">
            <input type="hidden" name="csrf_token" value="<?= Security::e($csrf) ?>">
            <input type="hidden" name="action" value="profile">
            <div class="field">
                <label>Username</label>
                <input class="input" type="text" value="<?= Security::e($user['username']) ?>" disabled>
            </div>
            <div class="field">
                <label for="email">Email address</label>
                <input class="input" id="email" name="email" type="email" value="<?= Security::e($user['email']) ?>" required>
            </div>
            <div class="field">
                <label for="theme">Interface theme</label>
                <select class="select" id="theme" name="theme">
                    <option value="dark" <?= ($user['theme'] ?? 'dark') === 'dark' ? 'selected' : '' ?>>Dark</option>
                    <option value="light" <?= ($user['theme'] ?? 'dark') === 'light' ? 'selected' : '' ?>>Light</option>
                </select>
            </div>
            <div class="field">
                <label>Storage quota</label>
                <input class="input mono-meta" style="color:var(--text-primary);" type="text" value="<?= Security::e(Environment::formatBytes((int) $user['used_bytes'])) ?> / <?= Security::e(Environment::formatBytes((int) $user['quota_bytes'])) ?>" disabled>
            </div>
            <button class="btn btn-primary" type="submit">Save profile</button>
        </form>
    </div>

    <div class="glass-card">
        <h2 style="font-size:1rem;margin-bottom:16px;">Change password</h2>
        <form method="post">
            <input type="hidden" name="csrf_token" value="<?= Security::e($csrf) ?>">
            <input type="hidden" name="action" value="password">
            <div class="field">
                <label for="current_password">Current password</label>
                <input class="input" id="current_password" name="current_password" type="password" required>
            </div>
            <div class="field">
                <label for="new_password">New password (min 8 characters)</label>
                <input class="input" id="new_password" name="new_password" type="password" minlength="8" required>
            </div>
            <div class="field">
                <label for="confirm_password">Confirm new password</label>
                <input class="input" id="confirm_password" name="confirm_password" type="password" minlength="8" required>
            </div>
            <button class="btn btn-primary" type="submit">Update password</button>
        </form>
    </div>
</div>
<?php
$content = ob_get_clean();
View::render('layout', compact('user', 'pageTitle', 'activeNav', 'content'));
