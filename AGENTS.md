# AGENTS.md — Office Equipment Catalog

## Project context
Build a small, maintainable office equipment catalog using the existing Laravel application, Blade, MariaDB, and Redis where available. Treat `docs/` as the product and technical source of truth.

## Mandatory first steps
1. Inspect the repository, `composer.json`, `composer.lock`, PHP version, Laravel version, existing routes, migrations, tests, frontend tooling, and current Git status.
2. Read all relevant files in `docs/`.
3. Report existing conventions and any conflicts with this blueprint.
4. Do not modify files, install packages, run migrations, seed, or change environment configuration during discovery.
5. Never print secrets from `.env`; report only whether required keys/configuration appear to exist.

## Scope control
- Implement only the features in `docs/PRD.md`.
- Roles are `admin` and `viewer`.
- Admin can create, read, update, and delete equipment.
- Viewer can only read equipment.
- No registration, forgot-password, search, filter, external API integration, inventory/stock management, borrowing, purchasing, supplier module, or unrelated features.
- Do not add a separate equipment detail page.
- Do not invent additional business rules without asking.

## Architecture and coding
- Follow the Laravel version and conventions already present in the repository; do not upgrade Laravel/PHP as part of feature work.
- Use Laravel MVC, Eloquent ORM, Form Request validation, named routes, middleware and/or Policies.
- Keep controllers focused; avoid unnecessary Repository, Service, or interface layers.
- Use Blade escaped output by default (`{{ }}`); do not use `{!! !!}` for untrusted data.
- Use CSRF protection for browser state-changing requests.
- Keep secrets out of source control and logs.
- Use database constraints as the final integrity boundary, not validation alone.
- Use transactions where multiple related writes must succeed or fail together.
- Use Redis for configured cache and rate-limiting stores when available. Provide a documented local fallback if Redis is not configured; do not silently claim Redis is active.
- Cache only data that benefits from caching. Invalidate relevant cache keys after mutations.

## Database — mandatory
- Create Laravel migration files for every new/changed table and index.
- Create seeders for the initial categories and an initial admin account or a documented secure admin-provisioning mechanism.
- Register seeders in `DatabaseSeeder` in a safe, repeatable manner.
- Use foreign keys, unique constraints, appropriate indexes, and explicit delete behavior.
- Never rely on manual SQL as the only schema setup.
- Run migrations and seeders only against the intended local/test database after verifying its connection and obtaining approval for commands that alter data.
- Never run `migrate:fresh`, `db:wipe`, or destructive rollback against a database with potentially valuable data without explicit approval.
- Seeders must be idempotent (`updateOrCreate`, `firstOrCreate`, or equivalent) and must not overwrite an existing password with a known default.
- Do not commit real credentials or production secrets.

## Authentication and authorization
- Implement short-lived JWT access and refresh tokens as specified in `docs/SECURITY.md`.
- Store browser tokens in appropriately configured HttpOnly cookies; JavaScript must not read tokens.
- Implement refresh-token rotation, server-side revocation/session tracking, logout, and expiry checks.
- Protect API routes with authentication middleware.
- Enforce admin-only writes on the backend for every create/update/delete route; hiding buttons is not authorization.
- Viewer must receive 403 for authenticated write attempts.
- Unauthenticated API requests must receive 401 JSON, not an HTML login redirect.
- Do not put sensitive information in JWT claims.

## Validation and input handling
- Validate all input server-side with Form Requests.
- Equipment code must be unique on create and unique except the current record on update.
- Normalize equipment code consistently (trim; apply documented case policy).
- Do not apply destructive blanket sanitization to ordinary text.
- Rely on Blade escaping; sanitize HTML only if rich HTML input is explicitly introduced (it is out of scope).

## Frontend
- The equipment list page must load its rows through an HTTP request to the authenticated JSON API endpoint.
- Handle loading, empty, success, validation, server/network failure, and delete-confirmation states.
- Use accessible labels, keyboard-friendly controls, responsive layouts, and clear feedback.
- Do not add search or filter UI.

## Tests and verification
- Write and run the three mandatory automated tests in `docs/TESTING.md`.
- Add coverage for authentication, CRUD, validation, API response shape, and viewer read-only access.
- Run relevant test suite and report exact command and result.
- Do not claim tests passed unless they were actually run.
- Perform code review after each phase and report changed files, migrations, seeders, tests, and known limitations.

## Workflow
- Before each implementation phase, inspect relevant files and present a concise plan and expected file changes.
- Wait for user approval before broad or destructive changes, dependency installation, migration/seed execution, or changes to architecture.
- Implement one phase at a time.
- Update docs when an approved design decision changes.
- Keep changes limited to the requested phase.
