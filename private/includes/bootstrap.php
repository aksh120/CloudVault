<?php
declare(strict_types=1);

if (!defined('CLOUDVAULT_ROOT')) {
    define('CLOUDVAULT_ROOT', dirname(__DIR__, 2));
}
if (!defined('CLOUDVAULT_PRIVATE')) {
    define('CLOUDVAULT_PRIVATE', CLOUDVAULT_ROOT . '/private');
}
if (!defined('CLOUDVAULT_PUBLIC')) {
    define('CLOUDVAULT_PUBLIC', CLOUDVAULT_ROOT . '/httpdocs');
}
if (!defined('CLOUDVAULT_VERSION')) {
    define('CLOUDVAULT_VERSION', '1.0.0');
}

spl_autoload_register(static function (string $class): void {
    $prefix = 'CloudVault\\';
    if (strncmp($class, $prefix, strlen($prefix)) !== 0) {
        return;
    }
    $relative = substr($class, strlen($prefix));
    $relativePath = str_replace('\\', '/', $relative) . '.php';

    $bases = [
        CLOUDVAULT_PRIVATE . '/includes/',
        CLOUDVAULT_PRIVATE . '/services/',
        CLOUDVAULT_PRIVATE . '/middleware/',
    ];

    foreach ($bases as $base) {
        $file = $base . $relativePath;
        if (is_file($file)) {
            require_once $file;
            return;
        }
    }
});

date_default_timezone_set('UTC');

$config = \CloudVault\Config::load();
$debug = (bool) ($config['debug'] ?? false);

if (PHP_SAPI !== 'cli') {
    ini_set('display_errors', $debug ? '1' : '0');
    ini_set('log_errors', '1');
}

set_exception_handler(static function (\Throwable $e) use ($debug): void {
    \CloudVault\Logger::error('Uncaught exception: ' . $e->getMessage(), [
        'file' => $e->getFile(),
        'line' => $e->getLine(),
        'trace' => $debug ? $e->getTraceAsString() : null,
    ]);

    if (PHP_SAPI === 'cli') {
        fwrite(STDERR, 'Error: ' . $e->getMessage() . PHP_EOL);
        exit(1);
    }

    if (!headers_sent()) {
        http_response_code(500);
        $isApi = str_starts_with($_SERVER['REQUEST_URI'] ?? '', '/api/');
        if ($isApi) {
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode([
                'success' => false,
                'message' => $debug ? $e->getMessage() : 'An unexpected server error occurred.',
                'error_code' => 'INTERNAL_ERROR',
            ]);
        } else {
            echo '<!DOCTYPE html><html><head><meta charset="utf-8"><title>Server Error</title></head><body><h1>500 - Internal Server Error</h1><p>' . ($debug ? htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8') : 'An unexpected error occurred.') . '</p></body></html>';
        }
    }
    exit(1);
});

set_error_handler(static function (int $severity, string $message, string $file, int $line): bool {
    if (!(error_reporting() & $severity)) {
        return false;
    }
    throw new \ErrorException($message, 0, $severity, $file, $line);
});

if (PHP_SAPI !== 'cli' && !defined('CLOUDVAULT_NO_SESSION')) {
    \CloudVault\Security::sendHeaders();
    \CloudVault\Security::startSession();
}
