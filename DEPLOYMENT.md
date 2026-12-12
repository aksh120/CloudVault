# CloudVault - Hosting & Deployment Guide

CloudVault is designed to run on **any PHP 8.3+ web hosting environment** (cPanel, DirectAdmin, CyberPanel, shared Apache/Nginx hosting, or VPS) with zero database dependencies.

## Package Options

### 1. Standard Hosting (`CloudVault-v1.0.0.zip`)

Extract at your site's subscription root (one level above the public web root):

```text
/path/to/your-site/
├── httpdocs/    <-- Public document root (or rename/map to public_html/)
└── private/     <-- Non-public data, storage, config, logs, cron
```

### 2. Subdomain / Single-Folder Root (`CloudVault-v1.0.0-Subdomain.zip`)

Extract directly inside your subdomain document root:

```text
/path/to/subdomain.example.com/
├── .htaccess    <-- Blocks /private/ and enables extensionless URLs
├── index.php, install.php, admin/, api/, assets/
└── private/     <-- Protected by .htaccess
```

## Deployment via Hosting File Manager

1. Download the release ZIP from GitHub Releases.
2. Upload and extract it via your hosting File Manager.
3. Verify PHP version is **8.3+** in your hosting PHP Settings with `json`, `session`, `openssl`, `fileinfo`, `mbstring`, and `zip` enabled.
4. Enable SSL/TLS (HTTPS) and redirect HTTP to HTTPS.
5. Open `https://your-domain.com/install` to complete setup.

## Scheduled Tasks (Cron)

Configure the following PHP CLI cron jobs in your hosting control panel:

- `private/cron/cleanup.php` - Every 15 minutes (`*/15 * * * *`)
- `private/cron/maintenance.php` - Daily at 02:00 (`0 2 * * *`)
- `private/cron/backup.php` - Daily at 03:00 (`0 3 * * *`)

## Nginx Configuration Notes

If running Nginx without Apache `.htaccess` support:
- Set `client_max_body_size 550m;` to support 500 MiB uploads.
- Deny access to `/private/`: `location ^~ /private/ { deny all; return 403; }`
- Route extensionless URLs and `/s/`, `/d/`, `/e/` to their `.php` handlers via `try_files`.
