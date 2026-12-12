<?php
declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/private/includes/bootstrap.php';

use CloudVault\AuthMiddleware;
use CloudVault\Branding;
use CloudVault\JsonStore;
use CloudVault\Security;
use CloudVault\View;

$user = AuthMiddleware::requireAdmin();
$pageTitle = 'Website settings';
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
        if (isset($_POST['default_user_quota_gb']) && (float) $_POST['default_user_quota_gb'] >= 0.1) {
            $s['default_user_quota'] = (int) round(((float) $_POST['default_user_quota_gb']) * 1024 * 1024 * 1024);
        }
        $exts = array_filter(array_map(static fn (string $e): string => strtolower(trim($e)), explode(',', (string) ($_POST['allowed_extensions'] ?? ''))));
        if (!empty($exts)) {
            $s['allowed_extensions'] = array_values($exts);
        }
        if (!empty($_POST['reset_default_logos'])) {
            $s['custom_logo_wordmark'] = null;
            $s['custom_logo_icon'] = null;
            $s['custom_favicon'] = null;
        } else {
            if (!empty($_FILES['logo_wordmark']) && ($fn = Branding::saveUploadedVariation($_FILES['logo_wordmark'], 'wordmark'))) {
                $s['custom_logo_wordmark'] = $fn;
            }
            if (!empty($_FILES['logo_icon']) && ($fn = Branding::saveUploadedVariation($_FILES['logo_icon'], 'icon'))) {
                $s['custom_logo_icon'] = $fn;
            }
            if (!empty($_FILES['logo_favicon']) && ($fn = Branding::saveUploadedVariation($_FILES['logo_favicon'], 'favicon'))) {
                $s['custom_favicon'] = $fn;
            }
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
<div class="glass-card" style="max-width:640px;">
    <h2 style="font-size:1rem;margin-bottom:16px;">Site configuration and branding</h2>
    <form method="post" enctype="multipart/form-data">
        <input type="hidden" name="csrf_token" value="<?= Security::e($csrf) ?>">
        <div class="field"><label for="app_name">Application name</label><input class="input" id="app_name" name="app_name" value="<?= Security::e((string) ($settings['app_name'] ?? 'CloudVault')) ?>"></div>
        <div class="field"><label for="tagline">Tagline</label><input class="input" id="tagline" name="tagline" value="<?= Security::e((string) ($settings['tagline'] ?? '')) ?>"></div>
        <div class="field">
            <label for="default_theme">Default theme</label>
            <select class="select" id="default_theme" name="default_theme">
                <option value="dark" <?= ($settings['default_theme'] ?? 'dark') === 'dark' ? 'selected' : '' ?>>Dark</option>
                <option value="light" <?= ($settings['default_theme'] ?? 'dark') === 'light' ? 'selected' : '' ?>>Light</option>
            </select>
        </div>
        <div class="field"><label for="default_user_quota_gb">Default storage limit for new users (GiB)</label><input class="input" id="default_user_quota_gb" name="default_user_quota_gb" type="number" step="0.1" min="0.1" value="<?= Security::e((string) round(((int) ($settings['default_user_quota'] ?? 10737418240)) / (1024 * 1024 * 1024), 2)) ?>"></div>
        <div class="field"><label for="allowed_ext">Allowed file extensions (comma-separated)</label><input class="input mono-meta" style="color:var(--text-primary);" id="allowed_ext" name="allowed_extensions" value="<?= Security::e(implode(', ', (array) ($settings['allowed_extensions'] ?? []))) ?>"></div>
        <div class="field"><label style="display:flex;align-items:center;gap:8px;cursor:pointer;"><input type="checkbox" name="registration_enabled" value="1" <?= !empty($settings['registration_enabled']) ? 'checked' : '' ?>><span>Enable public registration</span></label></div>
        <div class="field"><label style="display:flex;align-items:center;gap:8px;cursor:pointer;"><input type="checkbox" name="admin_approval_required" value="1" <?= !empty($settings['admin_approval_required']) ? 'checked' : '' ?>><span>Require administrator approval for new accounts</span></label></div>
        <div class="field"><label style="display:flex;align-items:center;gap:8px;cursor:pointer;"><input type="checkbox" name="maintenance_mode" value="1" <?= !empty($settings['maintenance_mode']) ? 'checked' : '' ?>><span>Enable maintenance mode</span></label></div>
        <div class="field"><label for="logo_wordmark">Custom wordmark logo (PNG/JPG/WEBP)</label><input class="input" id="logo_wordmark" name="logo_wordmark" type="file" accept=".png,.jpg,.jpeg,.webp" style="padding:8px;"></div>
        <div class="field"><label for="logo_icon">Custom icon mark (PNG/JPG/WEBP)</label><input class="input" id="logo_icon" name="logo_icon" type="file" accept=".png,.jpg,.jpeg,.webp" style="padding:8px;"></div>
        <div class="field"><label for="logo_favicon">Custom favicon (PNG/ICO/WEBP)</label><input class="input" id="logo_favicon" name="logo_favicon" type="file" accept=".png,.ico,.webp" style="padding:8px;"></div>
        <div class="field"><label style="display:flex;align-items:center;gap:8px;cursor:pointer;"><input type="checkbox" name="reset_default_logos" value="1"><span>Restore default CloudVault logos</span></label></div>
        <button class="btn btn-primary" type="submit">Save settings</button>
    </form>
</div>
<?php
$content = ob_get_clean();
View::render('layout', compact('user', 'pageTitle', 'activeNav', 'content'));
