# CloudVault

**Your files. Your cloud. Your control.**

CloudVault is a self-hosted, multi-user cloud storage and file-sharing platform built in PHP 8.3+ with a zero-database, flat-file JSON storage architecture. Designed for standard Plesk web hosting and local PHP environments, CloudVault combines personal cloud drive organization, queued multi-file uploads, granular link sharing, temporary auto-expiring file drops, in-browser media/code previews, and administrative governance.

## Key Features

- **Zero Database Required:** Partitioned JSON & JSON Lines storage with `flock()` concurrency locking and atomic writes.
- **Plesk-Ready Isolation:** Public web root in `httpdocs/`, private data/uploads/config/logs/backups in `private/`.
- **Modern Glassmorphism UI:** Dark & Light themes, responsive sidebar, grid/list views, drag-and-drop queued uploader.
- **Advanced File Sharing:** Multiple independent links per file, CSPRNG tokens, custom aliases, passwords, expirations, atomic one-time downloads, QR codes, and image embeds.
- **Temporary File Drops:** Auto-expiring uploads (1h to 30d or custom) with live countdowns and automatic cleanup.
- **Safe Previews & Streaming:** Images, HTTP Range video/audio, PDF, and syntax-escaped code/text previews.
- **Admin Governance:** User & quota management, global analytics, audited file access, security settings, and backup/restore.

## Documentation

- [Master Plan](plan.md)
- [Installation Guide](INSTALL.md)
- [Deployment Guide (Plesk)](DEPLOYMENT.md)
- [Security Architecture](SECURITY.md)
- [Testing Guide](TESTING.md)
- [Task Tracker](task.md)
- [Roadmap](phases.md)
