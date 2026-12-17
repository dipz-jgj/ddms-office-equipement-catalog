# Technical Architecture

## 1. Principles
- Use the existing Laravel version and its conventions.
- Use a conventional Laravel MVC architecture.
- Use Eloquent ORM for persistence.
- Prefer the simplest maintainable design; do not introduce Repository Pattern, CQRS, or microservices without a demonstrated need.
- Keep browser pages and JSON API routes clearly separated while reusing application logic.

## 2. Suggested responsibilities
- Models: relationships, casts, persistence behavior.
- Form Requests: server-side validation and authorization where appropriate.
- Middleware: JWT authentication and role enforcement.
- Policies: resource-level authorization where useful.
- Controllers: coordinate request, application behavior, and response.
- Blade: presentation only.
- JavaScript: call JSON API, render list states, submit forms as appropriate.
- Services: introduce only where token rotation or other multi-step domain behavior becomes too complex for a controller.

## 3. Suggested logical components
Names are illustrative; adapt to repository conventions:
- `AuthController`: login, refresh, logout.
- `EquipmentController`: browser page and CRUD actions, if using web routes.
- `Api/EquipmentController`: authenticated JSON list endpoint and write endpoints if API CRUD is selected.
- `StoreEquipmentRequest`, `UpdateEquipmentRequest`.
- `EnsureUserRole` middleware or equivalent.
- `EquipmentPolicy`.
- `JwtAuthentication` middleware / guard integration.
- `RefreshTokenService` for issue, rotate, revoke, and validate operations.

Avoid duplicating business rules between web and API controllers. Prefer a shared action/service only if both route surfaces need the same write operation.

## 4. Route design
- Browser routes serve login and Blade pages.
- JSON routes use an `/api` prefix and return JSON for all outcomes.
- Cookie-authenticated API routes must also run Laravel's `web` middleware so cookies are decrypted and CSRF is checked on state-changing requests.
- Equipment list page must fetch list data through an HTTP request to the JSON API; it must not render the equipment collection directly from a server-side query.
- All catalog/API routes require authentication.
- Write routes require Admin role.
- Use named routes and HTTP verbs correctly.

## 5. Eloquent and database
- Use Eloquent relationships and eager loading for category display.
- Avoid N+1 queries.
- Use pagination for list endpoints if adopted.
- Use database transactions for refresh-token rotation and other multi-write operations.
- Handle unique-constraint race conditions gracefully; validation is not a substitute for the DB constraint.

## 6. Cache and Redis
- Configure Laravel cache and rate-limiting stores to use Redis in environments where Redis is available.
- Do not cache authentication/authorization decisions or private user-specific data without a carefully reviewed design.
- Equipment list caching is optional. For this small app, begin without caching the live equipment list unless profiling or requirements justify it.
- Category lookup data may be cached because it changes infrequently.
- If equipment list caching is introduced, invalidate it after every create/update/delete and test invalidation.
- Document the fallback store for local development if Redis is unavailable.
- Do not add Redis solely as a dependency if the deployment environment cannot operate it; make the configuration explicit.

## 7. Error handling and response consistency
- Browser requests may redirect to login for unauthenticated page access.
- API requests must return JSON with appropriate status codes; unauthenticated API access returns 401 and must not redirect to HTML.
- Validation failures return 422 JSON for API requests.
- Forbidden authenticated writes return 403.
- Missing resources return 404.
- Unexpected failures return a generic safe message and are logged without secrets or tokens.

## 8. Dependency policy
- Inspect Laravel/PHP compatibility before choosing packages.
- Use a maintained JWT library compatible with the installed versions; document package choice and why.
- Use `firebase/php-jwt` as a focused JWT codec; keep token lifecycle, session tracking, and authorization in the application so refresh rotation follows `SECURITY.md`.
- Do not install packages or upgrade framework dependencies without user approval.
- Prefer framework-provided cache, rate limiter, validation, hashing, and testing features.
