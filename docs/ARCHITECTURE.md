# Architecture

## High-Level Flow

1. Browser loads `index.php`.
2. `index.php` prepares boot payload (session + CSRF) and renders `views/chat_layout.php`.
3. Frontend JS (`assets/chat/js/*.js`) calls `api.php` with `action`.
4. `api.php` proxies to `public/api.php`.
5. `public/api.php` runs `App\Http\ApiKernel::run()`.
6. `ApiKernel` handles auth/CSRF/rate-limit gates, then dispatches action to `ApiController`.
7. `ApiController` uses repositories/services and returns JSON via `App\Support\Response`.

## Backend Boundaries

- `app/Http/ApiKernel.php`
  - routing by `action`
  - auth gates
  - CSRF enforcement on mutating actions
  - controller wiring
- `app/Controllers/ApiController.php`
  - use-case logic for auth, messaging, room management, profile updates
- `app/Repositories/*`
  - SQL access and query organization
- `app/Services/FileStorage.php`
  - upload validation and storage
- `app/Security/*`
  - `Csrf`, `Validator`, `RateLimiter`
- `app/Support/*`
  - `Config`, `Database`, `Response`

## Frontend Boundaries

- `assets/chat/js/api.js`
  - request helpers (`post`, `postForm`)
- `assets/chat/js/render.js`
  - HTML rendering helpers
- `assets/chat/js/modules/app-state.js`
  - shared state and DOM refs
- `assets/chat/js/modules/app-core.js`
  - auth/chat/timer/message core logic
- `assets/chat/js/modules/app-groups.js`
  - room and member management flows
- `assets/chat/js/modules/app-profile.js`
  - profile/settings flows
- `assets/chat/js/app.js`
  - assembles public app context consumed by events
- `assets/chat/js/app-events.js`
  - event binding / UI interactions

## Data Model (Current Core)

- `users`
- `rooms`
- `room_members`
- `messages`
- `rate_limits` (created automatically if missing)

Recent migrations add message metadata columns:

- `message_kind`
- `mime_type`
- `file_size`
- `duration_ms`

## Current Structure Quality

Strengths:

- Backend is already split into clear layers.
- Security concerns are centralized.
- Migration files exist for production-safe evolution.

Weaknesses:

- Legacy artifacts are still present (`includes/bootstrap.php`, backup index file).
- No test suite or CI checks currently in-repo.
