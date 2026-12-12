<?php
declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/private/includes/bootstrap.php';

use CloudVault\AuthMiddleware;
use CloudVault\JsonStore;
use CloudVault\Security;
use CloudVault\View;

$user = AuthMiddleware::requireAdmin();
$pageTitle = 'Security Settings';
$activeNav = 'admin_security';
$msg = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    AuthMiddleware::requireCsrf(false);
    JsonStore::update('settings', static function (array $s): array {
        $s['login_rate_limit_attempts'] = max(3, (int) ($_POST['login_rate_limit_attempts'] ?? 10));
        $s['upload_rate_limit_per_hour'] = max(1, (int) ($_POST['upload_rate_limit_per_hour'] ?? 30));
        $s['activity_logging_enabled'] = !empty($_POST['activity_logging_enabled']);
        return $s;
    });
    $msg = 'Security settings updated.';
}

$settings = JsonStore::read('settings', []);
$csrf = Security::csrfToken();
ob_start();
?>
<?php if ($msg): ?><div class="alert alert-success"><?= Security::e($msg) ?></div><?php endif; ?>
<div class="glass-card" style="max-width:620px;">
    <h3 style="margin-bottom:14px;">Rate Limits &amp; Auditing</h3>
    <form method="post">
        <input type="hidden" name="csrf_token" value="<?= Security::e($csrf) ?>">
        <div class="field">
            <label>Max Login Attempts per 15 min</label>
            <input class="input" type="number" min="3" name="login_rate_limit_attempts" value="<?= (int) ($settings['login_rate_limit_attempts'] ?? 10) ?>">
        </div>
        <div class="field">
            <label>Upload Requests per Hour (per user)</label>
            <input class="input" type="number" min="1" name="upload_rate_limit_per_hour" value="<?= (int) ($settings['upload_rate_limit_per_hour'] ?? 30) ?>">
        </div>
        <div class="field">
            <label><input type="checkbox" name="activity_logging_enabled" value="1" <?= !empty($settings['activity_logging_enabled']) ? 'checked' : '' ?>> Enable Activity Logging</label>
        </div>
        <button class="btn btn-primary" type="submit">Save Security Policy</button>
    </form>
</div>
<?php
$content = ob_get_clean();
View::render('layout', compact('user', 'pageTitle', 'activeNav', 'content'));
