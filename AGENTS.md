# AGENTS.md

This file defines how coding agents should work in this repository.

## Objective

Keep behavior stable while making the codebase easier to maintain, test, and extend.

## Start Here

1. Read `README.md` for setup and migration order.
2. Read `docs/ARCHITECTURE.md` for module boundaries.
3. Read `docs/API.md` before changing action payloads/responses.
4. Read `docs/OPTIMIZATION.md` for current refactor priorities.

## Critical Entrypoints

- UI shell: `index.php`
- API router/kernel: `public/api.php` -> `app/Http/ApiKernel.php`
- Controller orchestration: `app/Controllers/ApiController.php`
- Frontend runtime: `assets/chat/js/app.js`

## Guardrails

- Keep JSON response shape consistent:
  - success: `{status,data,msg?}`
  - error: `{status,error_code,msg,data?}`
- Do not break existing `action` names in `ApiKernel` without a migration plan.
- Preserve CSRF validation for mutating actions.
- Preserve rate limiting checks for auth and send-message flows.
- Validate uploads through `App\Services\FileStorage`.
- Keep `utf8mb4` and Unicode-safe behavior.

## Data and Migration Rules

- Never assume all environments have latest schema columns.
- For `messages` table changes, keep backward compatibility where possible.
- Add SQL migrations to `migrations/` with date prefix:
  - `YYYY_MM_DD_short_description.sql`
- Migrations should be re-runnable when possible.

## Frontend Rules

- Avoid large behavioral rewrites in one patch.
- Keep DOM IDs stable unless changing both renderer and handlers together.
- Keep user-visible text in Persian (`fa-IR`). Do not introduce English UI labels/messages.
- If changing message rendering, verify:
  - text
  - image/file/voice attachments
  - reply previews
  - edit/delete menu behavior

## Security Rules

- Use prepared statements for DB writes/reads.
- Keep `Response::applySecurityHeaders()` active for API responses.
- Avoid exposing absolute filesystem paths in API output.

## Encoding Rules

- Keep text files UTF-8.
- Do not copy/paste mojibake text from non-UTF8 terminals.
- After changing user-visible strings, run:
  - `node scripts/check-mojibake.js`

## Out of Scope For Small Tasks

- Full framework migration
- Massive folder renames
- Replacing session auth with token auth

Prefer incremental improvements with low regression risk.
