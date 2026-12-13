<?php
declare(strict_types=1);

namespace CloudVault;

final class AuthService
{
    public static function register(string $username, string $email, string $password): array
    {
        $settings = JsonStore::read('settings', []);
        if (empty($settings['registration_enabled'])) {
            return ['success' => false, 'error' => 'Public registration is currently disabled.'];
        }

        $username = trim($username);
        $email = strtolower(trim($email));

        if (!Validator::username($username)) {
            return ['success' => false, 'error' => 'Username must be 3-32 characters (letters, numbers, _, ., -).'];
        }
        if (!Validator::email($email)) {
            return ['success' => false, 'error' => 'Please provide a valid email address.'];
        }
        if ($pwErr = Validator::password($password)) {
            return ['success' => false, 'error' => $pwErr];
        }

        $requiresApproval = !empty($settings['admin_approval_required']);
        $defaultQuota = (int) ($settings['default_user_quota'] ?? Config::get('default_user_quota', 10737418240));
        $defaultTheme = (string) ($settings['default_theme'] ?? 'dark');

        $userId = Security::randomId('usr_');
        $now = gmdate('c');
        $error = null;

        $newUser = [
            'id' => $userId,
            'username' => $username,
            'email' => $email,
            'password_hash' => Security::hashPassword($password),
            'role' => 'user',
            'status' => $requiresApproval ? 'pending' : 'active',
            'quota_bytes' => $defaultQuota,
            'used_bytes' => 0,
            'theme' => $defaultTheme,
            'created_at' => $now,
            'updated_at' => $now,
            'last_login_at' => null,
        ];

        JsonStore::update('users', static function (array $data) use ($newUser, $username, $email, &$error): array {
            $users = (array) ($data['users'] ?? []);
            foreach ($users as $existing) {
                if (strcasecmp((string) ($existing['username'] ?? ''), $username) === 0) {
                    $error = 'Username is already taken.';
                    return $data;
                }
                if (strcasecmp((string) ($existing['email'] ?? ''), $email) === 0) {
                    $error = 'An account with this email already exists.';
                    return $data;
                }
            }
            $users[$newUser['id']] = $newUser;
            $data['schema_version'] = JsonStore::SCHEMA_VERSION;
            $data['users'] = $users;
            return $data;
        }, ['schema_version' => JsonStore::SCHEMA_VERSION, 'users' => []]);

        if ($error !== null) {
            return ['success' => false, 'error' => $error];
        }

        JsonStore::write('metadata/' . $userId, ['schema_version' => JsonStore::SCHEMA_VERSION, 'files' => []]);
        JsonStore::write('folders/' . $userId, ['schema_version' => JsonStore::SCHEMA_VERSION, 'folders' => []]);

        $storageDir = Config::storagePath('users/' . $userId);
        if (!is_dir($storageDir)) {
            @mkdir($storageDir, 0750, true);
        }

        Logger::activity('auth.register', ['username' => $username, 'status' => $newUser['status']], $userId);

        return ['success' => true, 'user' => self::publicUser($newUser), 'pending' => $requiresApproval];
    }

    public static function login(string $identifier, string $password, ?string $ip = null): array
    {
        $ip = $ip ?? (PHP_SAPI === 'cli' ? 'cli' : (string) ($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0'));
        $settings = JsonStore::read('settings', []);
        $maxAttempts = (int) ($settings['login_rate_limit_attempts'] ?? Config::get('login_rate_limit_attempts', 10));
        $window = (int) ($settings['login_rate_limit_window'] ?? Config::get('login_rate_limit_window', 900));

        $rate = RateLimiter::check('login', $ip, $maxAttempts, $window);
        if (!$rate['allowed']) {
            Logger::security('auth.login_rate_limited', ['identifier' => $identifier, 'retry_after' => $rate['retry_after']]);
            return [
                'success' => false,
                'error' => "Too many login attempts. Try again in {$rate['retry_after']} seconds.",
                'rate_limited' => true,
            ];
        }

        $identifier = trim($identifier);
        $usersData = JsonStore::read('users', ['users' => []]);
        $matched = null;

        foreach ((array) ($usersData['users'] ?? []) as $u) {
            if (strcasecmp((string) ($u['username'] ?? ''), $identifier) === 0
                || strcasecmp((string) ($u['email'] ?? ''), $identifier) === 0) {
                $matched = $u;
                break;
            }
        }

        if ($matched === null || !Security::verifyPassword($password, (string) ($matched['password_hash'] ?? ''))) {
            RateLimiter::hit('login', $ip, $maxAttempts, $window);
            Logger::security('auth.login_failed', ['identifier' => $identifier]);
            return ['success' => false, 'error' => 'Invalid username/email or password.'];
        }

        if (($matched['status'] ?? 'active') === 'suspended') {
            Logger::security('auth.login_suspended', ['user_id' => $matched['id']], $matched['id']);
            return ['success' => false, 'error' => 'Your account has been suspended. Please contact an administrator.'];
        }

        if (($matched['status'] ?? 'active') === 'pending') {
            return ['success' => false, 'error' => 'Your account is pending administrator approval.'];
        }

        RateLimiter::reset('login', $ip);

        $now = gmdate('c');
        $userId = (string) $matched['id'];
        JsonStore::update('users', static function (array $data) use ($userId, $now): array {
            if (isset($data['users'][$userId])) {
                $data['users'][$userId]['last_login_at'] = $now;
            }
            return $data;
        });

        if (PHP_SAPI !== 'cli') {
            if (session_status() !== PHP_SESSION_ACTIVE) {
                Security::startSession();
            }
            session_regenerate_id(true);
        }
        $_SESSION['user_id'] = $userId;
        $_SESSION['role'] = $matched['role'];
        $_SESSION['logged_in_at'] = time();
        $_SESSION['_csrf_token'] = Security::randomToken(32);

        Logger::activity('auth.login', ['username' => $matched['username']], $userId);

        return ['success' => true, 'user' => self::publicUser($matched)];
    }

    public static function logout(): void
    {
        $userId = $_SESSION['user_id'] ?? null;
        if ($userId) {
            Logger::activity('auth.logout', [], (string) $userId);
        }
        if (PHP_SAPI !== 'cli' && session_status() === PHP_SESSION_ACTIVE) {
            $_SESSION = [];
            if (ini_get('session.use_cookies')) {
                $params = session_get_cookie_params();
                setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], (bool) $params['secure'], (bool) $params['httponly']);
            }
            session_destroy();
        } else {
            $_SESSION = [];
        }
    }

    public static function currentUser(): ?array
    {
        $userId = $_SESSION['user_id'] ?? null;
        if (!is_string($userId) || $userId === '') {
            return null;
        }
        $users = JsonStore::read('users', ['users' => []]);
        $user = $users['users'][$userId] ?? null;
        if (!is_array($user) || ($user['status'] ?? 'active') !== 'active') {
            return null;
        }
        return self::publicUser($user);
    }

    public static function updateProfile(string $userId, array $input): array
    {
        $email = isset($input['email']) ? strtolower(trim((string) $input['email'])) : null;
        $theme = isset($input['theme']) ? (string) $input['theme'] : null;

        if ($email !== null && !Validator::email($email)) {
            return ['success' => false, 'error' => 'Invalid email address.'];
        }
        if ($theme !== null && !in_array($theme, ['dark', 'light'], true)) {
            return ['success' => false, 'error' => 'Invalid theme selection.'];
        }

        $error = null;
        $updatedUser = null;
        JsonStore::update('users', static function (array $data) use ($userId, $email, $theme, &$error, &$updatedUser): array {
            if (!isset($data['users'][$userId])) {
                $error = 'User not found.';
                return $data;
            }
            if ($email !== null) {
                foreach ($data['users'] as $id => $u) {
                    if ($id !== $userId && strcasecmp((string) ($u['email'] ?? ''), $email) === 0) {
                        $error = 'Email is already in use by another account.';
                        return $data;
                    }
                }
                $data['users'][$userId]['email'] = $email;
            }
            if ($theme !== null) {
                $data['users'][$userId]['theme'] = $theme;
            }
            $data['users'][$userId]['updated_at'] = gmdate('c');
            $updatedUser = $data['users'][$userId];
            return $data;
        });

        if ($error !== null) {
            return ['success' => false, 'error' => $error];
        }
        Logger::activity('auth.profile_updated', [], $userId);
        return ['success' => true, 'user' => self::publicUser($updatedUser)];
    }

    public static function changePassword(string $userId, string $currentPassword, string $newPassword): array
    {
        if ($err = Validator::password($newPassword)) {
            return ['success' => false, 'error' => $err];
        }

        $error = null;
        JsonStore::update('users', static function (array $data) use ($userId, $currentPassword, $newPassword, &$error): array {
            if (!isset($data['users'][$userId])) {
                $error = 'User not found.';
                return $data;
            }
            if (!Security::verifyPassword($currentPassword, (string) $data['users'][$userId]['password_hash'])) {
                $error = 'Current password is incorrect.';
                return $data;
            }
            $data['users'][$userId]['password_hash'] = Security::hashPassword($newPassword);
            $data['users'][$userId]['updated_at'] = gmdate('c');
            return $data;
        });

        if ($error !== null) {
            return ['success' => false, 'error' => $error];
        }
        Logger::security('auth.password_changed', [], $userId);
        return ['success' => true];
    }

    public static function adminResetPassword(string $adminId, string $targetUserId, string $newPassword): array
    {
        if ($err = Validator::password($newPassword)) {
            return ['success' => false, 'error' => $err];
        }
        $error = null;
        JsonStore::update('users', static function (array $data) use ($targetUserId, $newPassword, &$error): array {
            if (!isset($data['users'][$targetUserId])) {
                $error = 'User not found.';
                return $data;
            }
            $data['users'][$targetUserId]['password_hash'] = Security::hashPassword($newPassword);
            $data['users'][$targetUserId]['updated_at'] = gmdate('c');
            return $data;
        });
        if ($error !== null) {
            return ['success' => false, 'error' => $error];
        }
        Logger::security('admin.password_reset', ['target_user_id' => $targetUserId], $adminId);
        return ['success' => true];
    }

    public static function publicUser(array $user): array
    {
        unset($user['password_hash']);
        return $user;
    }
}
