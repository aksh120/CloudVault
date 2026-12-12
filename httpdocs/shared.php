<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/private/includes/bootstrap.php';

use CloudVault\AuthMiddleware;
use CloudVault\Security;
use CloudVault\ShareService;
use CloudVault\View;

$user = AuthMiddleware::requireAuth();
$pageTitle = 'Shared links';
$activeNav = 'shared';
$shares = ShareService::listByUser($user['id']);

ob_start();
?>
<div class="glass-card">
    <div style="margin-bottom:16px;">
        <h2 style="font-size:1rem;">Active and past share links</h2>
        <p style="margin:4px 0 0;color:var(--text-muted);font-size:0.875rem;">Manage tokens, custom aliases, expiration, and one-time links.</p>
    </div>

    <?php if (empty($shares)): ?>
        <div class="empty-state">
            <h3>No shared links</h3>
            <p>Share any file from <a href="/files.php">My files</a> to generate a link or QR code.</p>
        </div>
    <?php else: ?>
        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr>
                        <th>File</th>
                        <th>Link / alias</th>
                        <th>Protection</th>
                        <th>Downloads</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($shares as $s): ?>
                    <?php
                        $expired = !empty($s['expires_at']) && strtotime((string) $s['expires_at']) <= time();
                        $status = !empty($s['revoked']) ? 'Revoked' : (!empty($s['consumed']) ? 'Used (1x)' : ($expired ? 'Expired' : 'Active'));
                        $badge = $status === 'Active' ? 'badge-success' : 'badge-danger';
                    ?>
                    <tr>
                        <td style="font-weight:500;"><?= Security::e($s['file_name']) ?></td>
                        <td class="mono-meta"><a href="<?= Security::e($s['share_url']) ?>" target="_blank"><?= Security::e($s['alias'] ?: substr((string) $s['token'], 0, 12) . '...') ?></a></td>
                        <td class="mono-meta">
                            <?php
                                $prot = [];
                                if (!empty($s['has_password'])) $prot[] = 'Password';
                                if (!empty($s['one_time'])) $prot[] = 'One-time';
                                echo Security::e($prot ? implode(' · ', $prot) : 'Public');
                            ?>
                        </td>
                        <td class="mono-meta" style="color:var(--text-primary);"><?= (int) $s['download_count'] ?></td>
                        <td><span class="badge <?= $badge ?>"><?= Security::e($status) ?></span></td>
                        <td>
                            <?php if ($status === 'Active'): ?>
                                <button class="btn btn-sm btn-danger cv-revoke-share" data-id="<?= Security::e($s['id']) ?>">Revoke</button>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>
<script>
document.querySelectorAll('.cv-revoke-share').forEach((btn) => {
  btn.onclick = async () => {
    if (!await window.CloudVault.confirmDialog('Revoke link', 'Anyone with this link will immediately lose access.')) return;
    try {
      await window.CloudVault.api('/api/share.php', { method: 'POST', body: { action: 'revoke', share_id: btn.dataset.id } });
      window.location.reload();
    } catch (e) { window.CloudVault.toast(e.message, 'error'); }
  };
});
</script>
<?php
$content = ob_get_clean();
View::render('layout', compact('user', 'pageTitle', 'activeNav', 'content'));
