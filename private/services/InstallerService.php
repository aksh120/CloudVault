<?php
declare(strict_types=1);

namespace CloudVault;

final class InstallerService
{
    public static function isLocked(): bool
    {
        return Config::isInstalled();
    }

    public static function tokenPath(): string
    {
        return Config::dataPath('install.token');
    }

    public static function lockFilePath(): string
    {
        return Config::dataPath('install.lock');
    }

    public static function configFilePath(): string
    {
        return defined('CLOUDVAULT_CONFIG_PATH') ? CLOUDVAULT_CONFIG_PATH : CLOUDVAULT_PRIVATE . '/config.php';
    }

    public static function ensureInstallToken(): string
    {
        $path = self::tokenPath();
        if (is_file($path)) {
            $existing = trim((string) @file_get_contents($path));
            if (strlen($existing) >= 16) {
                return $existing;
            }
        }
        $dir = dirname($path);
        if (!is_dir($dir)) {
            @mkdir($dir, 0750, true);
        }
        $token = bin2hex(random_bytes(16));
        file_put_contents($path, $token . "\n", LOCK_EX);
        @chmod($path, 0600);
        return $token;
    }

    public static function verifyToken(string $submitted): bool
    {
        $path = self::tokenPath();
        if (!is_file($path)) {
            return false;
        }
        $expected = trim((string) @file_get_contents($path));
        if ($expected === '' || $submitted === '') {
            return false;
        }
        return hash_equals($expected, trim($submitted));
    }

    public static function defaultSettings(string $appName = 'CloudVault', int $globalQuotaBytes = 107374182400): array
    {
        return [
            'schema_version' => JsonStore::SCHEMA_VERSION,
            'app_name' => $appName,
            'tagline' => 'Your files. Your cloud. Your control.',
            'registration_enabled' => true,
            'admin_approval_required' => false,
            'default_theme' => 'dark',
            'max_upload_bytes' => 524288000,
            'default_user_quota' => 10737418240,
            'global_storage_quota' => $globalQuotaBytes,
            'trash_retention_days' => 30,
            'default_share_expiry_hours' => 24,
            'max_concurrent_uploads' => 2,
            'upload_rate_limit_per_hour' => 30,
            'login_rate_limit_attempts' => 10,
            'login_rate_limit_window' => 900,
            'auto_cleanup_enabled' => true,
            'maintenance_mode' => false,
            'default_visibility' => 'private',
            'activity_logging_enabled' => true,
            'allowed_extensions' => [
                'jpg', 'jpeg', 'png', 'gif', 'webp', 'svg',
                'mp4', 'webm', 'mp3', 'wav', 'ogg',
                'pdf', 'txt', 'log', 'csv', 'md',
                'zip', 'tar', 'gz', '7z',
                'doc', 'docx', 'xls', 'xlsx', 'ppt', 'pptx',
                'php', 'html', 'css', 'js', 'json', 'py',
            ],
            'blocked_extensions' => ['exe', 'bat', 'cmd', 'com', 'scr', 'pif', 'msi', 'vbs', 'ps1'],
            'custom_logo' => null,
            'custom_logo_icon' => null,
            'custom_logo_wordmark' => null,
            'custom_favicon' => null,
        ];
    }

    public static function install(array $input, array $files = []): array
    {
        if (self::isLocked()) {
            return ['success' => false, 'error' => 'CloudVault is already installed and locked.'];
        }

        $token = (string) ($input['install_token'] ?? '');
        if (!self::verifyToken($token)) {
            return ['success' => false, 'error' => 'Invalid installation authorization token.'];
        }

        $appName = trim((string) ($input['app_name'] ?? 'CloudVault'));
        if ($appName === '' || Validator::strLen($appName) > 60) {
            return ['success' => false, 'error' => 'Application name must be between 1 and 60 characters.'];
        }

        $baseUrl = rtrim(trim((string) ($input['base_url'] ?? '')), '/');
        if (!Validator::url($baseUrl)) {
            return ['success' => false, 'error' => 'Invalid Base URL format.'];
        }

        $globalQuotaGb = (float) ($input['global_quota_gb'] ?? 100);
        if ($globalQuotaGb < 1 || $globalQuotaGb > 1000000) {
            return ['success' => false, 'error' => 'Global storage quota must be at least 1 GiB.'];
        }
        $globalQuotaBytes = (int) round($globalQuotaGb * 1024 * 1024 * 1024);

        $username = trim((string) ($input['admin_username'] ?? ''));
        $email = trim((string) ($input['admin_email'] ?? ''));
        $password = (string) ($input['admin_password'] ?? '');

        if (!Validator::username($username)) {
            return ['success' => false, 'error' => 'Admin username must be 3-32 characters (letters, numbers, _, ., -).'];
        }
        if (!Validator::email($email)) {
            return ['success' => false, 'error' => 'Please enter a valid admin email address.'];
        }
        if ($pwErr = Validator::password($password)) {
            return ['success' => false, 'error' => $pwErr];
        }

        $env = Environment::check();
        if (!$env['php_ok'] || !$env['all_directories_ok'] || !$env['private_writable']) {
            return ['success' => false, 'error' => 'System environment requirements are not satisfied.'];
        }

        $adminId = Security::randomId('usr_');
        $now = gmdate('c');

        $adminUser = [
            'id' => $adminId,
            'username' => $username,
            'email' => strtolower($email),
            'password_hash' => Security::hashPassword($password),
            'role' => 'admin',
            'status' => 'active',
            'quota_bytes' => 10737418240,
            'used_bytes' => 0,
            'theme' => 'dark',
            'created_at' => $now,
            'updated_at' => $now,
            'last_login_at' => null,
        ];

        JsonStore::write('users', [
            'schema_version' => JsonStore::SCHEMA_VERSION,
            'users' => [$adminId => $adminUser],
        ]);

        JsonStore::write('metadata/' . $adminId, [
            'schema_version' => JsonStore::SCHEMA_VERSION,
            'files' => [],
        ]);

        JsonStore::write('folders/' . $adminId, [
            'schema_version' => JsonStore::SCHEMA_VERSION,
            'folders' => [],
        ]);

        JsonStore::write('shares/index', [
            'schema_version' => JsonStore::SCHEMA_VERSION,
            'tokens' => [],
            'aliases' => [],
        ]);

        $settings = self::defaultSettings($appName, $globalQuotaBytes);
        if (($input['logo_mode'] ?? 'default') === 'custom') {
            if (!empty($files['logo_icon'])) {
                $settings['custom_logo_icon'] = Branding::saveUploadedVariation($files['logo_icon'], 'icon');
            }
            if (!empty($files['logo_wordmark'])) {
                $settings['custom_logo_wordmark'] = Branding::saveUploadedVariation($files['logo_wordmark'], 'wordmark');
            }
            if (!empty($files['logo_favicon'])) {
                $settings['custom_favicon'] = Branding::saveUploadedVariation($files['logo_favicon'], 'favicon');
            }
        }
        JsonStore::write('settings', $settings);

        JsonStore::write('statistics', [
            'schema_version' => JsonStore::SCHEMA_VERSION,
            'total_uploads' => 0,
            'total_downloads' => 0,
            'total_bytes_uploaded' => 0,
            'updated_at' => $now,
        ]);

        $userStorage = Config::storagePath('users/' . $adminId);
        if (!is_dir($userStorage)) {
            @mkdir($userStorage, 0750, true);
        }

        $configData = [
            'app_name' => $appName,
            'tagline' => 'Your files. Your cloud. Your control.',
            'base_url' => $baseUrl,
            'timezone' => 'UTC',
            'debug' => false,
            'secret_key' => Security::randomToken(32),
            'session_name' => 'CLOUDVAULT_SESSID',
            'session_lifetime' => 86400,
            'session_idle_timeout' => 7200,
            'max_upload_bytes' => 524288000,
            'default_user_quota' => 10737418240,
            'global_storage_quota' => $globalQuotaBytes,
            'trash_retention_days' => 30,
            'default_share_expiry_hours' => 24,
            'max_concurrent_uploads' => 2,
            'upload_rate_limit_per_hour' => 30,
            'login_rate_limit_attempts' => 10,
            'login_rate_limit_window' => 900,
        ];

        $configPhp = "<?php\ndeclare(strict_types=1);\n\nreturn " . var_export($configData, true) . ";\n";
        $configPath = self::configFilePath();
        $tmpCfg = $configPath . '.tmp.' . bin2hex(random_bytes(4));
        file_put_contents($tmpCfg, $configPhp, LOCK_EX);
        rename($tmpCfg, $configPath);
        @chmod($configPath, 0640);

        $lockContent = json_encode([
            'installed_at' => $now,
            'version' => CLOUDVAULT_VERSION,
            'admin_id' => $adminId,
        ], JSON_PRETTY_PRINT);
        file_put_contents(self::lockFilePath(), $lockContent . "\n", LOCK_EX);
        @chmod(self::lockFilePath(), 0640);

        @unlink(self::tokenPath());

        Logger::activity('system.installed', ['admin_username' => $username, 'global_quota_bytes' => $globalQuotaBytes], $adminId);

        return ['success' => true, 'admin_id' => $adminId];
    }
}
