<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/private/includes/bootstrap.php';

use CloudVault\AuthMiddleware;
use CloudVault\View;

$user = AuthMiddleware::requireAuth();
$pageTitle = 'Trash';
$activeNav = 'trash';
$extraScripts = ['/assets/js/files.js'];

ob_start();
?>
<div class="glass-card" style="margin-bottom:18px;display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:12px;">
    <div>
        <h3 style="margin-bottom:4px;">Trash</h3>
        <p style="margin:0;color:var(--text-muted);font-size:0.9rem;">Items in Trash count toward your quota until permanently deleted.</p>
    </div>
    <div id="cv-bulk-bar" style="display:none;gap:8px;align-items:center;">
        <span id="cv-bulk-count" style="font-weight:600;"></span>
        <button type="button" id="cv-bulk-restore" class="btn btn-sm btn-primary">Restore Selected</button>
        <button type="button" id="cv-bulk-purge" class="btn btn-sm btn-danger">Delete Permanently</button>
    </div>
</div>
<div id="cv-file-container" data-folder-id="" data-mode="trash"></div>
<?php
$content = ob_get_clean();
View::render('layout', compact('user', 'pageTitle', 'activeNav', 'content', 'extraScripts'));
