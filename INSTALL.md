# CloudVault - Installation Guide

CloudVault works on **any web hosting with PHP 8.3+** (shared hosting, cPanel, DirectAdmin, CyberPanel, Apache, Nginx, or VPS). No database, SSH, or root access is required.

## Requirements

- **PHP:** 8.3 or newer
- **Required PHP Extensions:** `json`, `session`, `openssl`, `fileinfo`, `mbstring`, `zip`
- **Optional PHP Extensions:** `gd`
- **Web Server:** Apache (`mod_rewrite` recommended for extensionless URLs) or Nginx
- **Database:** None required

## Recommended `php.ini` Settings

```ini
file_uploads = On
upload_max_filesize = 500M
post_max_size = 550M
max_execution_time = 900
max_input_time = 900
memory_limit = 256M
max_file_uploads = 20
display_errors = Off
log_errors = On
session.cookie_httponly = 1
session.cookie_secure = 1
session.use_strict_mode = 1
```

## Installation Steps

1. Download **`CloudVault-v1.0.0.zip`** (standard `httpdocs/` + `private/` layout) or **`CloudVault-v1.0.0-Subdomain.zip`** (single-folder subdomain root layout) from GitHub Releases.
2. Upload and extract the ZIP in your hosting File Manager.
3. Ensure `private/data/`, `private/storage/`, `private/logs/`, and `private/backups/` are writable by PHP.
4. Open `https://your-domain.com/install` in your browser.
5. Check system requirements, configure website & global storage capacity, choose default or custom logo variations, and enter the authorization token from `private/data/install.token`.
6. Create your administrator account and finish setup. The installer locks automatically via `private/data/install.lock`.
7. Optionally configure Scheduled Tasks / Cron for `private/cron/cleanup.php`, `maintenance.php`, and `backup.php` (see [DEPLOYMENT.md](DEPLOYMENT.md)).
