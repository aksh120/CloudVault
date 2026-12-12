<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/private/includes/bootstrap.php';

use CloudVault\AuthMiddleware;
use CloudVault\Environment;
use CloudVault\Icons;
use CloudVault\Security;
use CloudVault\TemporaryService;
use CloudVault\FileService;
use CloudVault\View;

$user = AuthMiddleware::requireAuth();
TemporaryService::purgeExpired($user['id']);

$pageTitle = 'Temporary drops';
$activeNav = 'temporary';
$extraScripts = ['/assets/js/uploader.js'];
$tempFiles = FileService::list($user['id'], ['is_temporary' => true, 'trashed' => false]);

ob_start();
?>
<div class="glass-card" style="margin-bottom:16px;padding:20px;">
    <h2 style="font-size:1rem;margin-bottom:4px;">Upload temporary file</h2>
    <p style="margin:0 0 16px;color:var(--text-muted);font-size:0.875rem;">Temporary files are deleted automatically once their expiration timer reaches zero.</p>

    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:12px;margin-bottom:16px;">
        <div class="field" style="margin:0;">
            <label for="cv-temp-expiry">Expiration preset</label>
            <select id="cv-temp-expiry" class="select">
                <option value="1">1 hour</option>
                <option value="3">3 hours</option>
                <option value="6">6 hours</option>
                <option value="12">12 hours</option>
                <option value="24" selected>24 hours</option>
                <option value="48">48 hours</option>
                <option value="168">7 days</option>
                <option value="720">30 days</option>
                <option value="custom">Custom date/time</option>
            </select>
        </div>
        <div class="field" id="cv-custom-exp-wrap" style="margin:0;display:none;">
            <label for="cv-temp-custom">Custom expiration</label>
            <input id="cv-temp-custom" class="input" type="datetime-local">
        </div>
        <div style="display:flex;align-items:flex-end;">
            <label class="btn btn-primary" style="width:100%;cursor:pointer;">
                <?= Icons::svg('upload', 16) ?><span>Select temporary files</span>
                <input id="cv-temp-input" type="file" multiple hidden>
            </label>
        </div>
    </div>

    <div id="cv-temp-drop" style="border:1px dashed var(--border-strong);border-radius:8px;padding:16px;text-align:center;color:var(--text-muted);font-size:0.875rem;">
        Drop temporary files here
    </div>
    <div id="cv-temp-queue" style="margin-top:12px;"></div>
</div>

<div class="glass-card">
    <h2 style="font-size:1rem;margin-bottom:16px;">Active temporary files</h2>
    <?php if (empty($tempFiles)): ?>
        <div class="empty-state">
            <h3>No active temporary files</h3>
            <p>Uploaded temporary drops appear here with live expiration countdowns.</p>
        </div>
    <?php else: ?>
        <div class="table-wrap">
            <table class="table">
                <thead><tr><th>Name</th><th>Size</th><th>Expires in</th><th>Actions</th></tr></thead>
                <tbody>
                <?php foreach ($tempFiles as $f): ?>
                    <tr>
                        <td style="font-weight:500;"><?= Security::e($f['original_name']) ?></td>
                        <td class="mono-meta"><?= Security::e(Environment::formatBytes((int) $f['size'])) ?></td>
                        <td><span class="badge badge-warning cv-countdown" data-expires="<?= Security::e((string) $f['expires_at']) ?>">Calculating</span></td>
                        <td style="display:flex;gap:8px;">
                            <button class="btn btn-sm btn-ghost cv-temp-share" data-id="<?= Security::e($f['id']) ?>" data-one-time="0">Share link</button>
                            <button class="btn btn-sm btn-ghost cv-temp-share" data-id="<?= Security::e($f['id']) ?>" data-one-time="1">1x link</button>
                            <button class="btn btn-sm btn-danger cv-temp-del" data-id="<?= Security::e($f['id']) ?>">Delete</button>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
  const presetEl = document.getElementById('cv-temp-expiry');
  const customWrap = document.getElementById('cv-custom-exp-wrap');
  const customEl = document.getElementById('cv-temp-custom');

  presetEl.onchange = () => {
    customWrap.style.display = presetEl.value === 'custom' ? 'block' : 'none';
  };

  window.CloudVaultUploader.create({
    dropZoneId: 'cv-temp-drop',
    fileInputId: 'cv-temp-input',
    queueListId: 'cv-temp-queue',
    getExtraParams: () => ({
      is_temporary: '1',
      expires_in_hours: presetEl.value === 'custom' ? '' : presetEl.value,
      custom_expires_at: presetEl.value === 'custom' ? customEl.value : '',
    }),
    onUploaded: () => window.location.reload(),
  });

  function updateCountdowns() {
    const now = Date.now();
    document.querySelectorAll('.cv-countdown').forEach((el) => {
      const target = Date.parse(el.dataset.expires || '');
      const diff = Math.max(0, Math.floor((target - now) / 1000));
      if (diff <= 0) {
        el.textContent = 'Expired';
        return;
      }
      const d = Math.floor(diff / 86400);
      const h = Math.floor((diff % 86400) / 3600);
      const m = Math.floor((diff % 3600) / 60);
      const s = diff % 60;
      el.textContent = (d > 0 ? d + 'd ' : '') + `${h}h ${m}m ${s}s`;
    });
  }
  updateCountdowns();
  setInterval(updateCountdowns, 1000);

  document.querySelectorAll('.cv-temp-share').forEach((btn) => {
    btn.onclick = async () => {
      try {
        const res = await window.CloudVault.api('/api/share.php', {
          method: 'POST',
          body: { action: 'create', file_id: btn.dataset.id, one_time: btn.dataset.oneTime === '1', expires_hours: 24 },
        });
        window.CloudVault.openModal('Temporary share link', `<p style="color:var(--text-secondary);margin:0 0 8px;">Share URL</p><input class="input" value="${window.CloudVault.escapeHtml(res.data.share.share_url)}" readonly onclick="this.select()">`);
      } catch (e) { window.CloudVault.toast(e.message, 'error'); }
    };
  });

  document.querySelectorAll('.cv-temp-del').forEach((btn) => {
    btn.onclick = async () => {
      try {
        await window.CloudVault.api('/api/delete.php', { method: 'POST', body: { type: 'file', id: btn.dataset.id, permanent: true } });
        window.location.reload();
      } catch (e) { window.CloudVault.toast(e.message, 'error'); }
    };
  });
});
</script>
<?php
$content = ob_get_clean();
View::render('layout', compact('user', 'pageTitle', 'activeNav', 'content', 'extraScripts'));
