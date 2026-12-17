# Development Plan

## Phase 0 — Repository discovery and design confirmation
- Inspect Laravel/PHP versions, dependencies, current routes, migrations, tests, frontend stack, Git status, and Redis availability.
- Read this blueprint and identify conflicts.
- Confirm initial category list, admin provisioning approach, code case-sensitivity, and CSS framework.
- No code changes until plan is approved.

## Phase 1 — Foundation and configuration
- Configure database connection for MariaDB.
- Configure Redis cache and rate limiter where available.
- Configure environment examples without secrets.
- Confirm test database setup.
- Do not commit `.env`.

## Phase 2 — Database migrations, models, and seeders (MANDATORY)
- Create/adjust migrations for users role, categories, equipments, and refresh-token session storage as required.
- Add foreign keys, unique constraints, and indexes.
- Create Eloquent models and relationships.
- Create `CategorySeeder` with the approved initial categories.
- Create secure admin provisioning seeder/command; do not hardcode a production password.
- Register seeders in `DatabaseSeeder` in safe dependency order.
- Ensure seeders are idempotent.
- Review migration SQL/behavior before running.
- Run `php artisan migrate` and seed against the confirmed development database only after approval.
- Verify resulting schema and seeded data.
- Add migration/seeder tests where practical.

**Exit criteria:** migrations run successfully on a clean test database; seeders can run repeatedly without duplicate categories or password reset; constraints and relationships are verified.

## Phase 3 — Authentication and authorization
- Implement JWT access/refresh token flow.
- Implement refresh rotation, server-side tracking, logout/revocation.
- Configure secure HttpOnly cookies and CSRF protections for browser requests.
- Implement login/logout UI.
- Implement Admin and Viewer role enforcement.
- Implement rate limiting.
- Add authentication and authorization tests.

## Phase 4 — Equipment backend
- Implement Eloquent CRUD.
- Implement Form Requests and normalization.
- Enforce unique code on create and update (ignore current record on update).
- Enforce backend authorization for every write route.
- Add database constraint error handling.
- Add automated tests.

## Phase 5 — JSON API
- Implement authenticated `GET /api/equipments`.
- Return consistent JSON and category relationship.
- Ensure unauthenticated requests return 401 JSON.
- Add pagination if selected.
- Add API feature tests.

## Phase 6 — Blade frontend
- Build responsive login, list, create, and edit pages.
- Make list page fetch data using HTTP request to JSON API.
- Implement loading, empty, error, success, validation, and confirmation states.
- Hide admin controls for Viewer as a UX convenience only.
- Add CSRF handling and safe DOM rendering.

## Phase 7 — Cache and performance review
- Use Redis for cache/rate-limiter stores where configured.
- Cache reference data only where beneficial.
- Add invalidation if equipment data is cached.
- Review eager loading and query count.
- Avoid premature caching of the main list.

## Phase 8 — Verification and handoff
- Run the three mandatory tests and additional tests.
- Perform manual CRUD and role checks.
- Check desktop and mobile layouts.
- Review security, API status codes, logs, and configuration.
- Update README and docs to match actual implementation.
- Provide a summary of files, migrations, seeders, tests, commands, and remaining issues.

## General phase rule
Before each phase, Codex must state the plan, affected files, commands, and risks. Wait for approval before dependency installation, database mutation, destructive commands, or broad architectural changes.
