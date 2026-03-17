# Structure and Optimization Review

This file answers three questions:

1. Is the structure good?
2. Is it optimized for AI coding?
3. Which docs are needed?

## Snapshot (March 15, 2026)

Structure quality: **good baseline, improving**

- Backend: good layering (`Http -> Controller -> Repository/Service -> Support`)
- Frontend: modularized runtime (`modules/app-state|core|groups|profile`)
- Docs before this pass: none

AI coding readiness: **good and improving**

- Good:
  - clear API switchboard in `ApiKernel`
  - clear file/folder naming
  - migrations exist
- Missing before this pass:
  - root README
  - architecture map
  - API contract document
  - agent workflow guardrails

## What Was Added

- `README.md`
- `AGENTS.md`
- `docs/ARCHITECTURE.md`
- `docs/API.md`
- `docs/OPTIMIZATION.md` (this file)
- `.gitignore`
- frontend modular split:
  - `assets/chat/js/modules/app-state.js`
  - `assets/chat/js/modules/app-core.js`
  - `assets/chat/js/modules/app-groups.js`
  - `assets/chat/js/modules/app-profile.js`

## Priority Optimization Backlog

### P1 (high impact, low risk)

1. Continue reducing module size:
   - split `app-core.js` into smaller focused units (messages/auth/ui helpers)
2. Move legacy artifacts out of runtime path:
   - archive `index.php.broken_backup_20260304`
   - mark `includes/bootstrap.php` as legacy or remove if unused
3. Tighten `.gitignore` policy as needed per deployment process.

### P2 (medium impact)

1. Add basic smoke tests:
   - auth flow
   - send/get message flow
   - room CRUD access checks
2. Add CI checks:
   - PHP lint
   - SQL migration sanity script
3. Add an API action compatibility checklist for PRs.

### P3 (longer-term)

1. Introduce autoloading/composer for class loading.
2. Add environment-based config loading (`.env`).
3. Add typed DTOs for API payload parsing/validation.

## Practical Guidance For AI Agents

- Prefer touching one layer per patch when possible.
- Keep UI copy in Persian (`fa-IR`) across frontend modules.
- If action payload changes, update:
  - `app/Http/ApiKernel.php`
  - `app/Controllers/ApiController.php`
  - `assets/chat/js/api.js` and relevant UI handlers
  - `docs/API.md`
- For DB column changes:
  - add migration first
  - preserve old schema behavior when feasible
- Before merge, run:
  - `node scripts/check-mojibake.js`
