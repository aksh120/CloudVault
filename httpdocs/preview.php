<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/private/includes/bootstrap.php';

use CloudVault\AuthService;
use CloudVault\FileService;
use CloudVault\PreviewService;
use CloudVault\Security;
use CloudVault\ShareService;

Security::sendHeaders(true);

$currentUser = AuthService::currentUser();
$file = null;
$downloadUrl = '';

if (!empty($_GET['file']) && $currentUser !== null) {
    $file = FileService::get($currentUser['id'], (string) $_GET['file']);
    if ($file === null && ($currentUser['role'] ?? '') === 'admin' && !empty($_GET['owner'])) {
        $file = FileService::get((string) $_GET['owner'], (string) $_GET['file']);
    }
    $downloadUrl = '/preview.php?file=' . rawurlencode((string) $_GET['file']) . '&raw=1&download=1';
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
            $downloadUrl = '/download.php?token=' . rawurlencode($token);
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

// Raw stream for media/images/pdf/direct download
if (!empty($_GET['raw'])) {
    $asAttach = !empty($_GET['download']) || $category === 'unsupported' || $category === 'text';
    $mime = $asAttach ? 'application/octet-stream' : PreviewService::safeMime($ext, (string) $file['mime_type']);
    PreviewService::streamFile($path, (string) $file['original_name'], $mime, $asAttach);
}

$rawQuery = !empty($_GET['file'])
    ? '/preview.php?file=' . rawurlencode((string) $_GET['file']) . '&raw=1'
    : '/preview.php?token=' . rawurlencode((string) $_GET['token']) . '&raw=1';
?>
<!DOCTYPE html>
<html lang="en" data-theme="<?= Security::e($currentUser['theme'] ?? 'dark') ?>">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Preview: <?= Security::e($file['original_name']) ?></title>
    <link rel="stylesheet" href="/assets/css/theme.css">
    <link rel="stylesheet" href="/assets/css/components.css">
</head>
<body style="padding:24px;">
<div style="max-width:1080px;margin:0 auto;">
    <div class="glass-card" style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:12px;margin-bottom:18px;">
        <div>
            <h2 style="font-size:1.15rem;"><?= Security::e($file['original_name']) ?></h2>
            <span class="badge"><?= Security::e(strtoupper($ext ?: 'FILE')) ?></span>
        </div>
        <div style="display:flex;gap:10px;">
            <a href="<?= Security::e($downloadUrl) ?>" class="btn btn-primary">Download</a>
            <?php if ($currentUser): ?><a href="/files.php" class="btn btn-ghost">Back to Files</a><?php endif; ?>
        </div>
    </div>

    <div class="glass-card" style="text-align:center;">
        <?php if ($category === 'image'): ?>
            <img src="<?= Security::e($rawQuery) ?>" alt="<?= Security::e($file['original_name']) ?>" style="max-width:100%;max-height:75vh;border-radius:12px;">
        <?php elseif ($category === 'video'): ?>
            <video controls style="max-width:100%;max-height:75vh;border-radius:12px;"><source src="<?= Security::e($rawQuery) ?>" type="<?= Security::e(PreviewService::safeMime($ext, '')) ?>"></video>
        <?php elseif ($category === 'audio'): ?>
            <audio controls style="width:100%;"><source src="<?= Security::e($rawQuery) ?>" type="<?= Security::e(PreviewService::safeMime($ext, '')) ?>"></audio>
        <?php elseif ($category === 'pdf'): ?>
            <iframe src="<?= Security::e($rawQuery) ?>" style="width:100%;height:78vh;border:0;border-radius:12px;"></iframe>
        <?php elseif ($category === 'text'): ?>
            <pre style="text-align:left;overflow:auto;max-height:72vh;padding:18px;border-radius:12px;background:rgba(0,0,0,0.35);font-family:var(--font-mono);font-size:0.86rem;line-height:1.55;"><?= Security::e(PreviewService::readTextSnippet($path)) ?></pre>
        <?php else: ?>
            <div class="empty-state">
                <h3>Preview not supported for .<?= Security::e($ext) ?></h3>
                <p>You can still download this file safely using the button above.</p>
            </div>
        <?php endif; ?>
    </div>
</div>
</body>
</html>
