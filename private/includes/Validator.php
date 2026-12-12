<?php
declare(strict_types=1);

namespace CloudVault;

final class Validator
{
    public static function strLen(string $value): int
    {
        return function_exists('mb_strlen') ? mb_strlen($value) : strlen($value);
    }

    public static function username(string $username): bool
    {
        return (bool) preg_match('/^[a-zA-Z0-9_.-]{3,32}$/', $username);
    }

    public static function email(string $email): bool
    {
        $len = function_exists('mb_strlen') ? mb_strlen($email) : strlen($email);
        return filter_var($email, FILTER_VALIDATE_EMAIL) !== false && $len <= 190;
    }

    public static function password(string $password): ?string
    {
        if (strlen($password) < 8) {
            return 'Password must be at least 8 characters long.';
        }
        if (strlen($password) > 128) {
            return 'Password must not exceed 128 characters.';
        }
        return null;
    }

    public static function folderName(string $name): ?string
    {
        $name = trim($name);
        if ($name === '' || $name === '.' || $name === '..') {
            return 'Folder name cannot be empty or reserved.';
        }
        if (preg_match('/[\/\\\\\0<>:"|?*]/', $name)) {
            return 'Folder name contains invalid characters.';
        }
        $len = function_exists('mb_strlen') ? mb_strlen($name) : strlen($name);
        if ($len > 120) {
            return 'Folder name must not exceed 120 characters.';
        }
        return null;
    }

    public static function shareAlias(string $alias): bool
    {
        return (bool) preg_match('/^[a-zA-Z0-9_-]{3,48}$/', $alias);
    }

    public static function id(string $id): bool
    {
        return (bool) preg_match('/^[a-zA-Z0-9_-]{4,64}$/', $id);
    }

    public static function url(string $url): bool
    {
        if ($url === '') {
            return true;
        }
        return filter_var($url, FILTER_VALIDATE_URL) !== false;
    }
}
