<?php
declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/private/includes/bootstrap.php';

use CloudVault\AuthMiddleware;
use CloudVault\Response;
use CloudVault\Router;
use CloudVault\UploadService;

Router::requireMethod('POST');
$user = AuthMiddleware::requireAuth(true);
AuthMiddleware::requireCsrf(true);

if (empty($_FILES['file'])) {
    Response::error('No file received.', 'NO_FILE', 400);
}

$options = [
    'folder_id' => (string) ($_POST['folder_id'] ?? ''),
    'duplicate_action' => (string) ($_POST['duplicate_action'] ?? 'rename'),
    'is_temporary' => !empty($_POST['is_temporary']) && $_POST['is_temporary'] !== '0',
    'expires_in_hours' => (int) ($_POST['expires_in_hours'] ?? 24),
    'custom_expires_at' => (string) ($_POST['custom_expires_at'] ?? ''),
];

$result = UploadService::handleUpload($user, $_FILES['file'], $options);
if (!$result['success']) {
    $status = match ($result['error_code'] ?? '') {
        'RATE_LIMITED' => 429,
        'QUOTA_EXCEEDED' => 413,
        'FILE_TOO_LARGE' => 413,
        default => 422,
    };
    Response::error($result['error'], $result['error_code'] ?? 'UPLOAD_FAILED', $status);
}

Response::success('File uploaded successfully.', ['file' => $result['file']], 201);
