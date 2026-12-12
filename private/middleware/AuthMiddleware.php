<?php
declare(strict_types=1);

namespace CloudVault;

final class AuthMiddleware
{
    public static function requireInstalled(bool $api = false): void
    {
        if (!Config::isInstalled()) {
            if ($api) {
                Response::error('Application is not installed.', 'NOT_INSTALLED', 503);
            }
            Response::redirect('/install.php');
        }
    }

    public static function requireAuth(bool $api = false): array
    {
        self::requireInstalled($api);
        $user = AuthService::currentUser();
        if ($user === null) {
            if ($api) {
                Response::error('Authentication required.', 'UNAUTHORIZED', 401);
            }
            Response::redirect('/login.php');
        }

        $settings = JsonStore::read('settings', []);
        if (!empty($settings['maintenance_mode']) && ($user['role'] ?? '') !== 'admin') {
            if ($api) {
                Response::error('CloudVault is currently in maintenance mode.', 'MAINTENANCE_MODE', 503);
            }
            http_response_code(503);
            echo '<!DOCTYPE html><html><head><meta charset="utf-8"><title>Maintenance</title></head><body style="background:#0C0B15;color:#F8FAFC;font-family:system-ui;display:grid;place-items:center;min-height:100vh;"><div><h1>Scheduled Maintenance</h1><p>CloudVault is temporarily undergoing maintenance. Please check back shortly.</p></div></body></html>';
            exit;
        }

        return $user;
    }

    public static function requireAdmin(bool $api = false): array
    {
        $user = self::requireAuth($api);
        if (($user['role'] ?? '') !== 'admin') {
            Logger::security('auth.forbidden_admin_access', ['uri' => $_SERVER['REQUEST_URI'] ?? ''], $user['id']);
            if ($api) {
                Response::error('Administrator access required.', 'FORBIDDEN', 403);
            }
            http_response_code(403);
            echo '<!DOCTYPE html><html><head><meta charset="utf-8"><title>403 Forbidden</title></head><body style="background:#0C0B15;color:#F8FAFC;font-family:system-ui;display:grid;place-items:center;min-height:100vh;"><div><h1>403 — Forbidden</h1><p>You do not have permission to access this resource.</p><a href="/dashboard.php" style="color:#A78BFA;">Return to Dashboard</a></div></body></html>';
            exit;
        }
        return $user;
    }

    public static function requireCsrf(bool $api = true): void
    {
        $token = Security::csrfFromRequest();
        if (!Security::verifyCsrf($token)) {
            Logger::security('security.csrf_failed', ['uri' => $_SERVER['REQUEST_URI'] ?? ''], $_SESSION['user_id'] ?? null);
            if ($api) {
                Response::error('Invalid or expired CSRF token.', 'CSRF_INVALID', 403);
            }
            http_response_code(403);
            exit('Invalid CSRF token.');
        }
    }
}
