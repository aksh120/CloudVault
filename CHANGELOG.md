# Changelog

All notable changes to CloudVault will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [Unreleased]

### Added
- Phase 02 Installer: `InstallerService` with token-authorized first-admin setup, JSON store initialization, `config.php` generation, `install.lock`, and `httpdocs/install.php` wizard.
- Phase 01 Foundation: Directory structure, `.htaccess` protections, `bootstrap.php`, `Config`, `Environment`, `JsonStore` (atomic writes + `flock()` + `.bak` recovery), `Logger` (JSONL), `Security`, `Validator`, `Response`, `Router`, `View`, `scripts/lint.php`, and unit tests.
- Initial project architecture, master plan (`plan.md`), task tracker (`task.md`), development roadmap (`phases.md`), agent instructions (`AGENTS.md`), and documentation suite.
