<?php
declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/private/includes/bootstrap.php';

use CloudVault\AuthMiddleware;
use CloudVault\Logger;
use CloudVault\Security;
use CloudVault\View;

$user = AuthMiddleware::requireAdmin();
$pageTitle = 'Activity & Error Logs';
$activeNav = 'admin_logs';
$channel = ($_GET['channel'] ?? 'activity') === 'error' ? 'error' : 'activity';
$logs = Logger::tail($channel, 100);

ob_start();
?>
<div class="glass-card" style="margin-bottom:18px;display:flex;gap:10px;">
    <a href="?channel=activity" class="btn <?= $channel === 'activity' ? 'btn-primary' : 'btn-ghost' ?>">Activity Logs</a>
    <a href="?channel=error" class="btn <?= $channel === 'error' ? 'btn-primary' : 'btn-ghost' ?>">Error Logs</a>
</div>
<div class="glass-card">
    <div class="table-wrap">
        <table class="table">
            <thead><tr><th>Timestamp</th><th>Event / Message</th><th>User</th><th>IP</th></tr></thead>
            <tbody>
            <?php foreach ($logs as $l): ?>
                <tr>
                    <td style="font-size:0.8rem;color:var(--text-muted);"><?= Security::e((string) ($l['ts'] ?? '')) ?></td>
                    <td><span class="badge"><?= Security::e((string) ($l['event'] ?? ($l['message'] ?? ''))) ?></span></td>
                    <td><?= Security::e((string) ($l['user_id'] ?? 'system')) ?></td>
                    <td style="font-size:0.82rem;"><?= Security::e((string) ($l['ip'] ?? '')) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<?php
$content = ob_get_clean();
View::render('layout', compact('user', 'pageTitle', 'activeNav', 'content'));
