# CloudVault — Production Plesk Deployment Guide

## Directory Layout on Plesk

Place CloudVault so your Plesk subscription root contains:

```text
/var/www/vhosts/your-domain.com/
├── httpdocs/    <-- Public document root
└── private/     <-- Non-public data, storage, config, logs, cron
```

## Deployment via Plesk File Manager

1. Download `CloudVault-v1.0.0-Plesk.zip`.
2. In Plesk, open **File Manager** at the subscription root (one level above `httpdocs/`).
3. Upload and extract `CloudVault-v1.0.0-Plesk.zip` so `httpdocs/` and `private/` merge into the subscription root.
4. Verify PHP version is **8.3+** in **PHP Settings** and configure recommended upload/timeout limits.
5. Enable SSL/TLS (Let's Encrypt) and **Permanent SEO-safe 301 redirect from HTTP to HTTPS**.
6. Run the web installer at `https://your-domain.com/install.php`.

## Plesk Scheduled Tasks (Cron)

Configure the following **Run a PHP script** tasks in **Tools & Settings / Websites & Domains -> Scheduled Tasks**:

- `private/cron/cleanup.php` — Every 15 minutes (`*/15 * * * *`)
- `private/cron/maintenance.php` — Daily at 02:00 (`0 2 * * *`)
- `private/cron/backup.php` — Daily at 03:00 (`0 3 * * *`)

## Nginx Reverse Proxy / PHP-FPM Notes

If using Nginx with Apache or standalone Nginx in Plesk:
- Increase `client_max_body_size 550m;` in Additional Nginx Directives to allow 500 MiB uploads.
- Ensure `private/` is never exposed under any virtual host alias.
