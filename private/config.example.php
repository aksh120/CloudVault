<?php
declare(strict_types=1);

/**
 * CloudVault Configuration Example
 * Copy or generate as private/config.php via the installer.
 */
return [
    'app_name' => 'CloudVault',
    'tagline' => 'Your files. Your cloud. Your control.',
    'base_url' => '',
    'timezone' => 'UTC',
    'debug' => false,
    'secret_key' => 'CHANGE_ME_TO_A_64_CHAR_HEX_RANDOM_KEY',
    'session_name' => 'CLOUDVAULT_SESSID',
    'session_lifetime' => 86400,
    'session_idle_timeout' => 7200,
    'max_upload_bytes' => 524288000, // 500 MiB
    'default_user_quota' => 10737418240, // 10 GiB
    'global_storage_quota' => 107374182400, // 100 GiB
    'trash_retention_days' => 30,
    'default_share_expiry_hours' => 24,
    'max_concurrent_uploads' => 2,
    'upload_rate_limit_per_hour' => 30,
    'login_rate_limit_attempts' => 10,
    'login_rate_limit_window' => 900,
];
