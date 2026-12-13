<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/private/includes/bootstrap.php';

use CloudVault\AuthService;
use CloudVault\Branding;
use CloudVault\Environment;
use CloudVault\FileService;
use CloudVault\Icons;
use CloudVault\JsonStore;
use CloudVault\PreviewService;
use CloudVault\Security;
use CloudVault\ShareService;

Security::sendHeaders(true);

$settings = JsonStore::read('settings', []);
$favicon = Branding::favicon($settings);
$wordmark = Branding::wordmark($settings);
$currentUser = AuthService::currentUser();
$file = null;
$downloadUrl = '';

if (!empty($_GET['file']) && $currentUser !== null) {
    $file = FileService::get($currentUser['id'], (string) $_GET['file']);
    if ($file === null && ($currentUser['role'] ?? '') === 'admin' && !empty($_GET['owner'])) {
        $ownerId = (string) $_GET['owner'];
        $file = FileService::get($ownerId, (string) $_GET['file']);
        if ($file !== null) {
            \CloudVault\Logger::security('admin.file_previewed', ['owner_id' => $ownerId, 'file_id' => $file['id']], $currentUser['id']);
        }
    }
    $downloadUrl = '/preview?file=' . rawurlencode((string) $_GET['file']) . '&raw=1&download=1';
} elseif (!empty($_GET['token'])) {
    $token = (string) $_GET['token'];
    $resolved = ShareService::resolve($token);
    if ($resolved['valid']) {
        $share = $resolved['share'];
        if (($share['visibility'] ?? 'public_link') === 'registered' && $currentUser === null) {
            http_response_code(401);
            exit('Sign in required.');
        }
        if (!empty($share['has_password'])) {
            $pw = $_SESSION['share_unlocked_' . $share['id']] ?? '';
            if (!Security::verifyPassword((string) $pw, (string) $share['password_hash'])) {
                http_response_code(403);
                exit('Unlock the link first.');
            }
        }
        if (empty($share['one_time'])) {
            $file = $resolved['file'];
            $downloadUrl = '/d/' . rawurlencode($token);
        }
    }
}

if ($file === null || !empty($file['trashed'])) {
    http_response_code(404);
    exit('Preview unavailable.');
}

$path = FileService::physicalPath($file);
if (!is_file($path)) {
    http_response_code(404);
    exit('File missing.');
}

$ext = strtolower((string) ($file['extension'] ?? ''));
$category = PreviewService::category($ext);

if (!empty($_GET['raw'])) {
    $asAttach = !empty($_GET['download']) || $category === 'unsupported' || $category === 'text';
    $mime = $asAttach ? 'application/octet-stream' : PreviewService::safeMime($ext, (string) $file['mime_type']);
    PreviewService::streamFile($path, (string) $file['original_name'], $mime, $asAttach);
}

$rawQuery = !empty($_GET['file'])
    ? '/preview?file=' . rawurlencode((string) $_GET['file']) . '&raw=1'
    : '/preview?token=' . rawurlencode((string) $_GET['token']) . '&raw=1';
?>
<!DOCTYPE html>
<html lang="en" data-theme="<?= Security::e($currentUser['theme'] ?? 'dark') ?>">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Preview: <?= Security::e($file['original_name']) ?></title>
    <link rel="icon" href="<?= Security::e($favicon) ?>">
    <link rel="stylesheet" href="/assets/css/theme.css">
    <link rel="stylesheet" href="/assets/css/components.css">
</head>
<body style="padding:24px;">
<div style="max-width:1080px;margin:0 auto;">
    <div style="margin-bottom:16px;">
        <a href="/" style="display:inline-block;">
            <img src="<?= Security::e($wordmark) ?>" alt="CloudVault" style="height:36px;width:auto;display:block;">
        </a>
    </div>
    <div class="glass-card" style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:16px;margin-bottom:16px;padding:16px 24px;">
        <div>
            <h1 style="font-size:1.125rem;margin-bottom:4px;word-break:break-word;"><?= Security::e($file['original_name']) ?></h1>
            <div class="mono-meta">
                <?= Security::e(Environment::formatBytes((int) $file['size'])) ?> &middot; <?= Security::e(strtoupper($ext ?: 'FILE')) ?>
            </div>
        </div>
        <div style="display:flex;gap:8px;">
            <?php if ($currentUser): ?><a href="/files" class="btn btn-ghost btn-sm">Back to files</a><?php endif; ?>
            <a href="<?= Security::e($downloadUrl) ?>" class="btn btn-primary btn-sm"><?= Icons::svg('download', 16) ?><span>Download</span></a>
        </div>
    </div>

    <div class="glass-card" style="text-align:center;padding:20px;">
        <?php if ($category === 'image'): ?>
            <img src="<?= Security::e($rawQuery) ?>" alt="<?= Security::e($file['original_name']) ?>" style="max-width:100%;max-height:76vh;border-radius:8px;display:block;margin:0 auto;">
        <?php elseif ($category === 'video'): ?>
            <video controls style="max-width:100%;max-height:76vh;border-radius:8px;display:block;margin:0 auto;"><source src="<?= Security::e($rawQuery) ?>" type="<?= Security::e(PreviewService::safeMime($ext, '')) ?>"></video>
        <?php elseif ($category === 'audio'): ?>
            <audio controls style="width:100%;"><source src="<?= Security::e($rawQuery) ?>" type="<?= Security::e(PreviewService::safeMime($ext, '')) ?>"></audio>
        <?php elseif ($category === 'pdf'): ?>
            <iframe src="<?= Security::e($rawQuery) ?>" style="width:100%;height:78vh;border:0;border-radius:8px;"></iframe>
        <?php elseif ($category === 'text'): ?>
            <pre style="text-align:left;overflow:auto;max-height:74vh;padding:16px;margin:0;border-radius:8px;background:var(--bg-primary);border:1px solid var(--border-subtle);font-family:var(--font-mono);font-size:0.8125rem;line-height:1.6;"><?= Security::e(PreviewService::readTextSnippet($path)) ?></pre>
        <?php else: ?>
            <div class="empty-state">
                <h3>Preview unavailable for .<?= Security::e($ext) ?></h3>
                <p>Download the file to open it locally.</p>
            </div>
        <?php endif; ?>
    </div>
</div>
</body>
</html>
