<p align="center">
  <img src="httpdocs/assets/images/logo-wordmark.jpg" alt="CloudVault" width="380">
</p>

<h3 align="center">Your files. Your cloud. Your control.</h3>

<p align="center">
  Self-hosted, multi-user cloud storage and file-sharing platform built in PHP 8.3+ with zero database requirements.<br>
  <strong>Works on any web hosting with PHP 8.3+</strong> (shared hosting, cPanel, DirectAdmin, CyberPanel, Plesk, Apache, Nginx, or VPS).
</p>

---

## Why CloudVault

- **Works on Any PHP Hosting:** No MySQL, MariaDB, PostgreSQL, SQLite, Redis, Node.js, or Docker required. Upload, extract, and run on a single standard hosting account with no SSH or root access needed.
- **Zero-Database Atomic JSON Storage:** Partitioned JSON metadata and JSON Lines (`.jsonl`) audit logs protected by dedicated `flock()` lock files, canonical lock ordering, atomic temp-file replacement, and `.bak` corruption recovery.
- **Isolation by Design:** Sensitive configuration, JSON records, uploaded blobs (`.bin` with randomized names), logs, and backups are isolated in `private/`, completely separated from public web files.
- **Clean Extensionless URLs:** All pages and API endpoints run without `.php` extensions (`/login`, `/dashboard`, `/files`, `/s/<alias>`, `/d/<token>`).
- **Local Assets Only:** Zero external CDNs or third-party tracking. Bundled local Poppins fonts, local SVG icons, and local QR code SVG generation.

---

## Core Features

| Area | Capabilities |
|---|---|
| **File Manager** | Nested folders, breadcrumbs, rename, move, copy (with cycle prevention), Trash & Restore, search, filter, sort, Grid/List views, bulk actions, multi-file & folder ZIP downloads |
| **Queued Uploads** | Drag-and-drop multi-file uploader, concurrent queue (2 parallel), progress bar, speed, ETA, cancel, retry, 500 MiB (`524,288,000` bytes) cap, MIME & extension validation |
| **Advanced Sharing** | Multiple independent links per file, CSPRNG tokens, custom aliases (`/s/alias`), password protection, expiration dates, atomic one-time links, local QR codes, image embeds (`/e/token`) |
| **Previews & Streaming** | Inline preview for JPG/PNG/GIF/WEBP, HTTP `206` Range streaming for MP4/WebM/MP3/WAV/OGG, inline PDF viewer, and escaped source-code/text preview |
| **Temporary File Drops** | Auto-expiring uploads (1h, 3h, 6h, 12h, 24h, 48h, 7d, 30d, or custom) with live countdown timers and automatic cleanup |
| **User & Admin Portals** | Live storage & download analytics, Dark & Light themes, user CRUD, per-user & default registration quotas, audited global file governance, JSONL logs, maintenance mode, and ZIP backups |
| **Setup Wizard** | Token-authorized installer (`/install`) with environment checks, custom logo/favicon upload (or default CloudVault branding), and automatic installation lock |

---

## Hosting Requirements

CloudVault runs on **any standard web hosting with PHP 8.3 or newer**:

- **PHP Version:** `8.3+` (tested on PHP `8.3` and `8.4`)
- **Required PHP Extensions:** `json`, `session`, `openssl`, `fileinfo`, `mbstring`, `zip`
- **Optional PHP Extension:** `gd` (for thumbnail support)
- **Web Server:** Apache (with `mod_rewrite` for extensionless URLs) or Nginx
- **Database:** None

### Recommended `php.ini` Settings (for 500 MiB uploads)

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

---

## Quick Installation

Download the release package from **[GitHub Releases](https://github.com/aksh120/CloudVault/releases)**:

- **`CloudVault-v1.0.0.zip`** - Standard hosting layout (`httpdocs/` + `private/`). Extract in your site/subscription root so `httpdocs/` is your web root and `private/` sits one level above it.
- **`CloudVault-v1.0.0-Subdomain.zip`** - Subdomain / single-folder root layout. Extract directly into your subdomain document root (e.g., `/cloudvault.example.com/`), where `private/` is protected by `.htaccess`.

### Setup Steps

1. Upload and extract the appropriate ZIP via your hosting File Manager (or FTP/SFTP).
2. Ensure `private/data/`, `private/storage/`, `private/logs/`, and `private/backups/` are writable by PHP.
3. Open `https://your-domain.com/install` in your browser.
4. Copy the auto-generated authorization token from `private/data/install.token` (visible in your hosting File Manager).
5. Configure your site name, global storage capacity, branding/logo (keep default or upload custom variations), and administrator account.
6. Once complete, the installer locks itself automatically via `private/data/install.lock`.

---

## Scheduled Maintenance (Optional Cron)

Set up recurring PHP tasks in your hosting control panel's Cron / Scheduled Tasks manager:

- `private/cron/cleanup.php` - Every 15 minutes (`*/15 * * * *`) - Purges expired temporary files, expired share links, old trash, and ZIP cache.
- `private/cron/maintenance.php` - Daily at 02:00 (`0 2 * * *`) - Reconciles storage usage, checks JSON integrity, and rotates old logs.
- `private/cron/backup.php` - Daily at 03:00 (`0 3 * * *`) - Creates metadata backups in `private/backups/`.

Manual cleanup and backup/restore triggers are also available inside `/admin/backup`.

---

## Documentation

- [Installation Guide](INSTALL.md)
- [Hosting & Deployment Guide](DEPLOYMENT.md)
- [Security Architecture](SECURITY.md)
- [Changelog](CHANGELOG.md)
