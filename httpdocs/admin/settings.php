<?php
declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/private/includes/bootstrap.php';

use CloudVault\AuthMiddleware;
use CloudVault\JsonStore;
use CloudVault\Security;
use CloudVault\View;

$user = AuthMiddleware::requireAdmin();
$pageTitle = 'Website Settings';
$activeNav = 'admin_settings';
$msg = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    AuthMiddleware::requireCsrf(false);
    JsonStore::update('settings', static function (array $s): array {
        $s['app_name'] = trim((string) ($_POST['app_name'] ?? 'CloudVault')) ?: 'CloudVault';
        $s['tagline'] = trim((string) ($_POST['tagline'] ?? 'Your files. Your cloud. Your control.'));
        $s['registration_enabled'] = !empty($_POST['registration_enabled']);
        $s['admin_approval_required'] = !empty($_POST['admin_approval_required']);
        $s['maintenance_mode'] = !empty($_POST['maintenance_mode']);
        $s['default_theme'] = in_array($_POST['default_theme'] ?? 'dark', ['dark', 'light'], true) ? $_POST['default_theme'] : 'dark';
        $exts = array_filter(array_map(static fn (string $e): string => strtolower(trim($e)), explode(',', (string) ($_POST['allowed_extensions'] ?? ''))));
        if (!empty($exts)) {
            $s['allowed_extensions'] = array_values($exts);
        }
        return $s;
    });
    $msg = 'Website settings saved.';
}

$settings = JsonStore::read('settings', []);
$csrf = Security::csrfToken();
ob_start();
?>
<?php if ($msg): ?><div class="alert alert-success"><?= Security::e($msg) ?></div><?php endif; ?>
<div class="glass-card" style="max-width:680px;">
    <form method="post">
        <input type="hidden" name="csrf_token" value="<?= Security::e($csrf) ?>">
        <div class="field"><label>Application Name</label><input class="input" name="app_name" value="<?= Security::e((string) ($settings['app_name'] ?? 'CloudVault')) ?>"></div>
        <div class="field"><label>Tagline</label><input class="input" name="tagline" value="<?= Security::e((string) ($settings['tagline'] ?? '')) ?>"></div>
        <div class="field">
            <label>Default Theme</label>
            <select class="select" name="default_theme">
                <option value="dark" <?= ($settings['default_theme'] ?? 'dark') === 'dark' ? 'selected' : '' ?>>Dark</option>
                <option value="light" <?= ($settings['default_theme'] ?? 'dark') === 'light' ? 'selected' : '' ?>>Light</option>
            </select>
        </div>
        <div class="field"><label>Allowed File Extensions (comma-separated)</label><input class="input" name="allowed_extensions" value="<?= Security::e(implode(', ', (array) ($settings['allowed_extensions'] ?? []))) ?>"></div>
        <div class="field"><label><input type="checkbox" name="registration_enabled" value="1" <?= !empty($settings['registration_enabled']) ? 'checked' : '' ?>> Enable Public Registration</label></div>
        <div class="field"><label><input type="checkbox" name="admin_approval_required" value="1" <?= !empty($settings['admin_approval_required']) ? 'checked' : '' ?>> Require Admin Approval for New Users</label></div>
        <div class="field"><label><input type="checkbox" name="maintenance_mode" value="1" <?= !empty($settings['maintenance_mode']) ? 'checked' : '' ?>> Enable Maintenance Mode</label></div>
        <button class="btn btn-primary" type="submit">Save Settings</button>
    </form>
</div>
<?php
$content = ob_get_clean();
View::render('layout', compact('user', 'pageTitle', 'activeNav', 'content'));
