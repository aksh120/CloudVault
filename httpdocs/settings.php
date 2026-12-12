<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/private/includes/bootstrap.php';

use CloudVault\AuthMiddleware;
use CloudVault\AuthService;
use CloudVault\Security;
use CloudVault\View;

$user = AuthMiddleware::requireAuth();
$pageTitle = 'Settings';
$activeNav = 'settings';
$msg = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    AuthMiddleware::requireCsrf(false);
    $res = AuthService::updateProfile($user['id'], ['theme' => (string) ($_POST['theme'] ?? 'dark')]);
    if ($res['success']) {
        $user = $res['user'];
        $msg = 'Preferences saved.';
    }
}

$csrf = Security::csrfToken();
ob_start();
?>
<?php if ($msg): ?><div class="alert alert-success"><?= Security::e($msg) ?></div><?php endif; ?>
<div class="glass-card" style="max-width:520px;">
    <h2 style="font-size:1rem;margin-bottom:16px;">Workspace preferences</h2>
    <form method="post">
        <input type="hidden" name="csrf_token" value="<?= Security::e($csrf) ?>">
        <div class="field">
            <label for="theme">Theme</label>
            <select id="theme" name="theme" class="select">
                <option value="dark" <?= ($user['theme'] ?? 'dark') === 'dark' ? 'selected' : '' ?>>Dark</option>
                <option value="light" <?= ($user['theme'] ?? 'dark') === 'light' ? 'selected' : '' ?>>Light</option>
            </select>
        </div>
        <div style="display:flex;gap:12px;">
            <button type="submit" class="btn btn-primary">Save preferences</button>
            <a href="/profile.php" class="btn btn-ghost">Account and password</a>
        </div>
    </form>
</div>
<?php
$content = ob_get_clean();
View::render('layout', compact('user', 'pageTitle', 'activeNav', 'content'));
