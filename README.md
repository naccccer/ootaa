# OOTAA Chat

OOTAA is a PHP + MySQL real-time style chat app with:

- farsi UI
- direct messages
- room/group conversations
- file/image/voice attachments
- reply/edit/delete message flows
- profile and avatar management
- basic hardening (CSRF, rate limiting, security headers)

The frontend is plain JavaScript and the backend is modular PHP (no framework).

## Tech Stack

- PHP 8.1+ (uses `readonly` properties and strict typing)
- MySQL or MariaDB
- XAMPP/Apache (typical local setup)
- Vanilla JavaScript + CSS

## Project Layout

```text
ootaa/
  app/
    Controllers/      # API use-cases
    Http/             # API kernel/router
    Repositories/     # DB queries
    Security/         # CSRF, validation, rate limiting
    Services/         # File storage
    Support/          # Config, DB connect, JSON response
  assets/chat/
    js/               # Frontend app logic + API client + rendering
      modules/        # App modules (state/core/groups/profile)
    css/              # Chat styles
  public/
    api.php           # Main API entrypoint
  migrations/         # Incremental SQL migrations
  views/
    chat_layout.php   # Main HTML shell
  index.php           # UI entrypoint
  api.php             # Backward-compatible API proxy
```

## Quick Start (XAMPP)

1. Put the project in:
   - `C:\xampp\htdocs\ootaa`
2. Copy config:
   - `config.php.example` -> `config.php`
3. Update DB credentials in `config.php`.
4. Create/import database:
   - Import `MySQL Export from live server/naserz_chat_app.sql`
5. Run migrations in order:
   - `migrations/2026_03_02_iran_local_hardening.sql`
   - `migrations/2026_03_15_message_columns_backfill.sql`
6. Start Apache + MySQL in XAMPP.
7. Open:
   - `http://localhost/ootaa/`

## Config

`config.php` keys:

- `db.host`
- `db.user`
- `db.pass`
- `db.name`
- `db.charset` (default `utf8mb4`)
- `uploads_dir`

Environment fallback is supported for DB fields:

- `OOTAA_DB_HOST`, `OOTAA_DB_USER`, `OOTAA_DB_PASS`, `OOTAA_DB_NAME`
- or generic `DB_HOST`, `DB_USER`, `DB_PASS`, `DB_NAME`

## API Entry Points

- UI page: `index.php`
- API endpoint: `public/api.php`
- Compatibility wrapper: `api.php` -> `public/api.php`

Quick health check:

- `POST api.php` with empty action returns a success ping payload.

## Security Notes

- Session-based auth
- CSRF check for mutating actions
- Per-scope rate limits (`rate_limits` table auto-created if missing)
- File upload validation by MIME + size caps
- Security headers via `App\Support\Response::applySecurityHeaders()`

## Known Operational Notes

- `uploads/` must be writable by web server.
- `index.php.broken_backup_20260304` is a backup artifact and should not be served in production.
- `includes/bootstrap.php` contains older bootstrap helpers not used by the current API kernel.

## AI Coding Docs

For AI-assisted development, read these first:

- `AGENTS.md`
- `docs/ARCHITECTURE.md`
- `docs/API.md`
- `docs/OPTIMIZATION.md`

## Encoding Guardrails

To prevent garbled text (mojibake):

- Project files use UTF-8 and LF (`.editorconfig`, `.gitattributes`).
- `index.php` sends `Content-Type: text/html; charset=utf-8`.
- User-facing UI text must remain Persian (`fa-IR`).
- Run this check before release/merge:

```bash
node scripts/check-mojibake.js
```
