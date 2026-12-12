# CloudVault — Security Architecture & Policy

## Core Security Controls

- **Storage Isolation:** All JSON metadata, configuration (`private/config.php`), uploaded files (`private/storage/`), logs, and backups reside outside `httpdocs/`.
- **Non-Executable Uploads:** Uploaded files are stored with cryptographically random `.bin` filenames. Original filenames are stored only as JSON metadata and sanitized on download/preview.
- **Authentication & Sessions:** Passwords hashed with `password_hash(..., PASSWORD_DEFAULT)`. Sessions enforce `HttpOnly`, `SameSite=Lax`, `use_strict_mode=1`, `Secure` (HTTPS), and ID regeneration on login.
- **CSRF & XSS:** Synchronizer CSRF tokens validated on all state-changing requests. Strict output escaping and Content Security Policy (`default-src 'self'`).
- **Concurrency & Race Conditions:** Dedicated `flock()` locks with canonical lock ordering protect storage quotas and atomic one-time download link consumption.
- **Rate Limiting:** Brute-force protection on login and upload endpoints.

## Known Limitations & Operational Notes

- In shared Plesk hosting, `open_basedir` must allow PHP in `httpdocs/` to access `../private/`.
- HTTPS must be enabled in Plesk (Let's Encrypt / SSL) for `session.cookie_secure` and transport security.
- Admin access to user files is explicitly logged in the activity audit log (`private/logs/`).

## Reporting Vulnerabilities

If you discover a security issue, please report it privately to the repository maintainer rather than opening a public issue.
