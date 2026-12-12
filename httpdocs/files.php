<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/private/includes/bootstrap.php';

use CloudVault\AuthMiddleware;
use CloudVault\Icons;
use CloudVault\Security;
use CloudVault\View;

$user = AuthMiddleware::requireAuth();
$pageTitle = 'My files';
$activeNav = 'files';
$folderId = isset($_GET['folder']) ? (string) $_GET['folder'] : '';
$extraScripts = ['/assets/js/uploader.js', '/assets/js/files.js'];

ob_start();
?>
<div class="glass-card" style="margin-bottom:16px;padding:20px;">
    <div style="display:flex;flex-wrap:wrap;gap:12px;align-items:center;justify-content:space-between;margin-bottom:16px;">
        <div id="cv-breadcrumbs" style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;font-size:0.875rem;"></div>
        <div style="display:flex;gap:8px;flex-wrap:wrap;">
            <label class="btn btn-primary btn-sm" style="cursor:pointer;">
                <?= Icons::svg('upload', 16) ?><span>Upload files</span>
                <input id="cv-file-input" type="file" multiple hidden>
            </label>
            <button type="button" id="cv-new-folder-btn" class="btn btn-ghost btn-sm"><?= Icons::svg('plus', 16) ?><span>New folder</span></button>
            <button type="button" id="cv-view-toggle" class="btn btn-ghost btn-sm" title="Toggle Grid/List">Grid / List</button>
        </div>
    </div>

    <div style="display:flex;flex-wrap:wrap;gap:8px;align-items:center;justify-content:space-between;">
        <div style="display:flex;gap:8px;flex:1;min-width:240px;">
            <input id="cv-search-input" class="input" type="search" placeholder="Search files">
            <input id="cv-ext-filter" class="input" type="text" placeholder="Extension" style="max-width:120px;">
        </div>
        <div style="display:flex;gap:8px;align-items:center;">
            <select id="cv-sort-select" class="select" style="width:auto;">
                <option value="created_at:desc">Newest first</option>
                <option value="created_at:asc">Oldest first</option>
                <option value="name:asc">Name (A–Z)</option>
                <option value="name:desc">Name (Z–A)</option>
                <option value="size:desc">Largest first</option>
                <option value="size:asc">Smallest first</option>
            </select>
        </div>
    </div>

    <div id="cv-drop-zone" style="margin-top:16px;border:1px dashed var(--border-strong);border-radius:8px;padding:16px;text-align:center;color:var(--text-muted);font-size:0.875rem;">
        Drop files here to upload into this folder (max 500 MiB per file)
    </div>
    <div id="cv-upload-queue" style="margin-top:12px;"></div>
</div>

<div id="cv-bulk-bar" class="glass-card" style="display:none;margin-bottom:16px;padding:12px 16px;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:12px;">
    <span id="cv-bulk-count" class="mono-meta" style="color:var(--text-primary);">0 selected</span>
    <div style="display:flex;gap:8px;">
        <button type="button" id="cv-bulk-zip" class="btn btn-sm btn-ghost">Download ZIP</button>
        <button type="button" id="cv-bulk-delete" class="btn btn-sm btn-danger">Move to trash</button>
        <button type="button" id="cv-bulk-clear" class="btn btn-sm btn-ghost">Clear</button>
    </div>
</div>

<div id="cv-file-container" data-folder-id="<?= Security::e($folderId) ?>" data-mode="files"></div>
<?php
$content = ob_get_clean();
View::render('layout', compact('user', 'pageTitle', 'activeNav', 'content', 'extraScripts'));
