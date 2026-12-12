# CloudVault — Installation Guide

## Requirements

- **PHP:** 8.3 or newer
- **Required PHP Extensions:** `json`, `session`, `openssl`, `fileinfo`, `mbstring`, `zip`
- **Optional PHP Extensions:** `gd` (for image thumbnails)
- **Web Server:** Apache (with `mod_rewrite` recommended) or Nginx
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

1. Upload the contents of `httpdocs/` to your domain's `httpdocs/` directory and `private/` to the parent directory outside `httpdocs/`.
2. Ensure `private/data/`, `private/storage/`, `private/logs/`, and `private/backups/` are writable by PHP.
3. Open `https://your-domain.com/install.php` in your browser.
4. Follow the system requirements check, configure website & storage capacity, authorize with the generated installation token (stored in `private/data/install.token` or displayed for CLI/Plesk File Manager verification), and create the first administrator account.
5. After completion, `install.php` is automatically locked via `private/data/install.lock`.
6. Configure Plesk Scheduled Tasks for `private/cron/cleanup.php`, `maintenance.php`, and `backup.php` (see [DEPLOYMENT.md](DEPLOYMENT.md)).
