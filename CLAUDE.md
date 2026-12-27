# CLAUDE.md

Expiry Reminder: a small self-hosted app that tracks SSL certificate, domain and subscription expiry dates and sends Telegram reminders.

Stack: Laravel 13, PHP 8.4, SQLite, Blade with prebuilt CSS. No Node.js, no Docker.

See `README.md` for setup and commands, `ASSUMPTIONS.md` for decisions, `CHANGELOG.md` for releases.

## Rules

- Reply to the user in Indonesian, briefly. Write code, comments, UI and docs in English.
- Do not add features the user did not ask for. Record small decisions in `ASSUMPTIONS.md`.
- Never read, show or commit `.env`, tokens, passwords or the database.
- Do not use code or data from the user's workplace.
- Run `composer test` after every code change.
