# Codex Prompt Pack

Use these prompts in order. Review every plan before approving implementation.

## Prompt 1 — Discovery only
```text
Read AGENTS.md and all documents in docs/. Inspect this repository: Laravel/PHP versions, Composer dependencies, current database migrations, models, routes, middleware, frontend tooling, tests, Git status, and Redis configuration availability. Do not reveal secrets from .env. Do not modify files, install dependencies, run migrations, seed, or execute destructive commands. Report the current state, conflicts with the blueprint, unknown decisions, and a proposed implementation plan.
```

## Prompt 2 — Resolve decisions and refine blueprint
```text
Based on discovery, identify any decisions needed before implementation: Laravel/JWT package compatibility, Redis availability, initial category names, secure admin provisioning, code case-sensitivity, and CSS framework. Do not invent business requirements. Ask me for missing decisions. Update documentation only after I approve the decisions.
```

## Prompt 3 — Database migrations and seeders (explicitly required)
```text
Implement the database foundation described in docs/DATABASE.md.

You MUST create Laravel migration files (not manual SQL-only changes) for the required schema: users role if needed, categories, equipments, and refresh-token session storage if required by the approved JWT design. Include foreign keys, unique constraints, indexes, and safe delete behavior. Reuse existing migrations/schema where appropriate; do not create duplicate tables or columns.

You MUST create an idempotent CategorySeeder using the category list I approved, a secure AdminUserSeeder or admin-provisioning command, and register them in DatabaseSeeder in dependency order. Never hardcode a production password or overwrite an existing admin password during repeated seeding.

Before running any migration or seeder, show me the migration/seeder plan, files to be created/changed, and exact commands. Do not run migrate:fresh, db:wipe, or destructive rollback. Wait for approval before mutating the database. After approval, run migrations and seeders only against the confirmed development database, verify the schema and seeded records, and report results.
```

## Prompt 4 — Authentication and security
```text
Implement authentication according to docs/SECURITY.md and docs/API_SPECIFICATION.md, using a maintained JWT package compatible with the installed Laravel and PHP versions. Do not upgrade framework dependencies without approval. Implement short-lived access JWT, refresh JWT, server-side refresh-session tracking, rotation, replay rejection, logout/revocation, secure HttpOnly cookies, CSRF protections, API JSON 401 behavior, Admin/Viewer authorization, and rate limiting. Add tests. Present the plan and dependency choice before changing files or installing packages.
```

## Prompt 5 — Equipment backend
```text
Implement equipment CRUD according to PRD, DATABASE, ARCHITECTURE, and SECURITY docs. Use Eloquent, Form Requests, policies/middleware, database constraints, and transactions where appropriate. Required fields: code, name, and category. Status is an optional nullable boolean (`true` active, `false` inactive). Duplicate code must be rejected. On update, the unique validation rule must ignore the current equipment record so saving without changing its code succeeds. Viewer must receive 403 for all backend write routes. Add automated tests. Do not add out-of-scope features.
```

## Prompt 6 — Authenticated JSON API
```text
Implement GET /api/equipments as an authenticated JSON endpoint available to Admin and Viewer. Unauthenticated requests must return 401 JSON, not a redirect. Include category data and a consistent response envelope. If pagination is used, document and test it. The Blade list page must retrieve records through an actual HTTP request to this endpoint. Add API feature tests.
```

## Prompt 7 — Blade frontend
```text
Implement the responsive Blade UI described in docs/FRONTEND_GUIDELINES.md. Build login, equipment list, create, and edit pages only. The list page MUST fetch data from GET /api/equipments through HTTP. Include loading, empty, error/retry, validation, success, and delete-confirmation states. Admin controls may be displayed conditionally, but backend authorization remains authoritative. Do not add search, filters, registration, forgot password, or detail page.
```

## Prompt 8 — Required tests and review
```text
Run the mandatory tests in docs/TESTING.md:
1. Viewer cannot modify equipment through backend (create, update, delete return 403 and data is unchanged).
2. Duplicate equipment code is rejected.
3. Updating equipment without changing its code succeeds.

Also run the relevant full test suite. Review security, token rotation/replay handling, CSRF, rate limiting, unique constraints, Eloquent query efficiency, cache invalidation, API status codes, and responsive frontend behavior. Do not claim tests or manual checks passed unless actually performed. Report exact commands, results, changed files, migrations, seeders, and remaining issues.
```
