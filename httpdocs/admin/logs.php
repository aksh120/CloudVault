<?php
declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/private/includes/bootstrap.php';

use CloudVault\AuthMiddleware;
use CloudVault\Logger;
use CloudVault\Security;
use CloudVault\View;

$user = AuthMiddleware::requireAdmin();
$pageTitle = 'Activity logs';
$activeNav = 'admin_logs';
$channel = ($_GET['channel'] ?? 'activity') === 'error' ? 'error' : 'activity';
$logs = Logger::tail($channel, 100);

ob_start();
?>
<div style="display:flex;gap:8px;margin-bottom:16px;">
    <a href="?channel=activity" class="btn btn-sm <?= $channel === 'activity' ? 'btn-primary' : 'btn-ghost' ?>">Activity logs</a>
    <a href="?channel=error" class="btn btn-sm <?= $channel === 'error' ? 'btn-primary' : 'btn-ghost' ?>">Error logs</a>
</div>
<div class="glass-card">
    <?php if (empty($logs)): ?>
        <p style="color:var(--text-muted);margin:0;">No entries recorded for today.</p>
    <?php else: ?>
        <div class="table-wrap">
            <table class="table">
                <thead><tr><th>Timestamp (UTC)</th><th>Event / message</th><th>User</th><th>IP</th></tr></thead>
                <tbody>
                <?php foreach ($logs as $l): ?>
                    <tr>
                        <td class="mono-meta"><?= Security::e(substr((string) ($l['ts'] ?? ''), 0, 19)) ?></td>
                        <td class="mono-meta" style="color:var(--text-primary);"><?= Security::e((string) ($l['event'] ?? ($l['message'] ?? ''))) ?></td>
                        <td class="mono-meta"><?= Security::e((string) ($l['user_id'] ?? 'system')) ?></td>
                        <td class="mono-meta"><?= Security::e((string) ($l['ip'] ?? '')) ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>
<?php
$content = ob_get_clean();
View::render('layout', compact('user', 'pageTitle', 'activeNav', 'content'));
