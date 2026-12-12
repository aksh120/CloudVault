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
<div class="glass-card" style="margin-bottom:16px;padding:16px 24px;display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:12px;">
    <div>
        <h2 style="font-size:1rem;margin-bottom:4px;">Trash</h2>
        <p style="margin:0;color:var(--text-muted);font-size:0.875rem;">Items in Trash count toward your storage quota until permanently deleted.</p>
    </div>
    <div id="cv-bulk-bar" style="display:none;gap:8px;align-items:center;">
        <span id="cv-bulk-count" class="mono-meta" style="color:var(--text-primary);"></span>
        <button type="button" id="cv-bulk-restore" class="btn btn-sm btn-primary">Restore selected</button>
        <button type="button" id="cv-bulk-purge" class="btn btn-sm btn-danger">Delete permanently</button>
    </div>
</div>
<div id="cv-file-container" data-folder-id="" data-mode="trash"></div>
<?php
$content = ob_get_clean();
View::render('layout', compact('user', 'pageTitle', 'activeNav', 'content', 'extraScripts'));
