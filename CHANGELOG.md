# Changelog

All notable changes to CloudVault will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [Unreleased]

### Added
- Phase 10 User Dashboard: `StatisticsService`, `dashboard.php`, `settings.php`, `api/statistics.php`, and `TempStatsTest`.
- Phase 09 Temporary Files: `TemporaryService` (auto-purge expired temp drops) and `temporary.php` (preset/custom expirations, live countdowns, 1x share).
- Phase 08 File Preview: `PreviewService` (HTTP 206 Range streaming, safe MIME, escaped text/code) and `preview.php`.
- Phase 07 File Sharing: `ShareService` (CSPRNG tokens, custom aliases, passwords, expirations, atomic one-time links), `QrCodeService` (local SVG), `api/share.php`, `shared.php`, `share.php`, `download.php`, `embed.php`, and `SharePreviewTest`.
- Phase 06 File Management: `FolderService` (nested folders, breadcrumbs, cycle prevention), `FileService` (CRUD, trash/restore, search/filter/sort), `ZipService` (multi-file/folder ZIP streaming), `files.php`, `trash.php`, `files.js`, all file-management APIs, and `FileManagerTest`.
- Phase 05 File Upload: `QuotaService` (atomic user + global capacity reservation), `UploadService` (500 MiB cap, MIME/extension validation, duplicate handling, random `.bin` storage), `api/upload.php`, `assets/js/uploader.js` (queued XHR uploader with speed/ETA/cancel/retry), and `UploadTest`.
- Phase 04 UI/UX System: Dark & Light Glassmorphism CSS (`theme.css`, `layout.css`, `components.css`), vanilla JS UI engine (`app.js`), local Lucide-style SVG icons (`Icons.php`), shared layout shell, landing page (`index.php`), and `404.php`.
- Phase 03 Authentication: `AuthService`, `RateLimiter`, `AuthMiddleware`, `login.php`, `register.php`, `logout.php`, `profile.php`, `api/profile.php`, and `AuthTest`.
- Phase 02 Installer: `InstallerService` with token-authorized first-admin setup, JSON store initialization, `config.php` generation, `install.lock`, and `httpdocs/install.php` wizard.
- Phase 01 Foundation: Directory structure, `.htaccess` protections, `bootstrap.php`, `Config`, `Environment`, `JsonStore` (atomic writes + `flock()` + `.bak` recovery), `Logger` (JSONL), `Security`, `Validator`, `Response`, `Router`, `View`, `scripts/lint.php`, and unit tests.
- Initial project architecture, master plan (`plan.md`), task tracker (`task.md`), development roadmap (`phases.md`), agent instructions (`AGENTS.md`), and documentation suite.
