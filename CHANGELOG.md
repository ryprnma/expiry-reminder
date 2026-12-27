# Changelog

## [0.1.2] - 2026-12-27

### Changed

- The desktop sidebar can be collapsed to icons with a menu button, which gives the content more space.
- New look: light sidebar, blue accent, Inter font, status counts in one row and a denser asset table.
- Tidier sidebar: the menu button stays in place when the sidebar collapses, and a line separates "Log out".
- Tests run on GitHub Actions with PHP 8.3 and 8.4.

No database or `.env` changes. See "Updating" in the README.

## [0.1.1] - 2026-12-27

### Changed

- New interface: sidebar on desktop, bottom navigation on phones, new typography, icons and logo.
- The dashboard shows the next 90 days on a timeline, and asset lists show the time left as a bar.
- Type filter as tabs, a grouped asset form and an in-page delete confirmation.

No database or `.env` changes. See "Updating" in the README.

## [0.1.0] - 2026-12-27

First release.

### Added

- Single admin account, created with `php artisan admin:create`, with login rate limiting.
- SSL, domain and subscription assets with search and filters.
- Daily and on-demand SSL checks that also read expired and self-signed certificates.
- Telegram reminders 30, 7 and 1 days before expiry, and once after expiry.
- Dashboard with status counts, upcoming expiries and renewal costs per currency.
- Fictional sample data.
