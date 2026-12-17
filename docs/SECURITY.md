# Security Design

## 1. Authentication design
Use JWT access and refresh tokens. First inspect the Laravel/PHP versions and select a maintained JWT package compatible with them. Do not assume a package/API version.

Implementation uses `firebase/php-jwt` for signing and verification. The app pins verification to HS256, validates issuer/audience/type and expiration, and derives separate access/refresh signing keys from `JWT_SECRET` or (when blank) `APP_KEY`. Keep either root key secret; rotating it invalidates all outstanding tokens.

Suggested policy:
- Access JWT lifetime: 15 minutes.
- Refresh JWT lifetime: 7 days.
- Distinct token type claim: `access` vs `refresh`.
- Include minimal claims: subject/user ID, issuer, issued-at, expiry, unique token ID (`jti`), and token type. Include audience where appropriate.
- Do not include password, email, role permissions, or sensitive personal data in token claims. Resolve current role from the database for authorization so role changes take effect promptly.

## 2. Refresh token rotation and revocation
A JWT refresh token is not automatically safe merely because it is signed. Implement server-side session tracking:
1. On login, issue access and refresh JWTs with distinct `jti` values.
2. Persist only a hash of the refresh token (or a securely keyed hash of its `jti`) and its metadata in `refresh_token_sessions`.
3. On refresh, verify signature, algorithm, issuer, expiry, token type, user status, session state, and stored hash.
4. In a transaction, revoke the old refresh session and create the replacement session. Issue a new access token and refresh token.
5. Reject replay of a rotated/revoked refresh token and revoke the replacement chain reachable from that session.
6. On logout, revoke the active refresh session and clear cookies.
7. Expired sessions may be pruned by a scheduled cleanup command if needed.

If the chosen JWT package's built-in refresh behavior conflicts with this rotation/session design, implement a reviewed custom refresh-session layer rather than assuming built-in refresh is sufficient.

## 3. Browser token transport
For a same-origin Blade application:
- Prefer Secure, HttpOnly cookies for access and refresh tokens.
- Set `Secure` in HTTPS environments.
- Set `SameSite=Lax` (or stricter where compatible).
- Access and refresh cookies are HttpOnly, Secure on HTTPS/production, and SameSite=Lax. The access cookie uses `/` so the authenticated Blade page can receive it; the refresh cookie uses `/api/auth`.
- JavaScript must not read token values.
- Use CSRF protection for cookie-authenticated state-changing requests. JWT in a cookie is still automatically sent by the browser and therefore requires CSRF defenses.
- Auth endpoints run through Laravel's `web` middleware; obtain the JavaScript-readable `XSRF-TOKEN` cookie from `GET /api/auth/csrf-cookie` and send it as `X-XSRF-TOKEN` on POST requests.
- Avoid localStorage/sessionStorage for long-lived tokens.
- Clear cookies on logout and failed refresh.

If cross-origin clients are later required, revisit CORS, credentialed requests, cookie domain, and CSRF design explicitly.

## 4. Authorization
- Roles: `admin`, `viewer`.
- Default-deny for write actions.
- Enforce authorization in backend middleware/Policy for every create, update, and delete route.
- Viewer write attempts return 403.
- Hiding controls in Blade/JavaScript is only a UX measure, not security.
- Do not trust role values supplied by request payloads or stale token claims.

## 5. Rate limiting
Use Laravel RateLimiter/throttle middleware with Redis as the backing store when configured.
Suggested starting limits (tune after testing):
- Login: 5 attempts per minute per normalized account identifier + IP, with careful key design.
- Refresh: 10 attempts per minute per session/IP.
- Read API: 60 requests per minute per authenticated user (adjust to actual usage).
- Write API: 30 requests per minute per authenticated user.
Return HTTP 429 and a safe message. Avoid permanent account lockout that attackers can exploit for denial of service. Do not rely on IP-only limits for login.

The limiter store is selected with `CACHE_LIMITER` and defaults to `redis`. For local development without Redis, set `CACHE_LIMITER=file`.

## 6. Input validation and sanitization
- Use Form Request classes.
- Trim leading/trailing whitespace for code and name.
- Normalize equipment code consistently (document case handling).
- Validate `code`, `name`, and `category_id` as required. Validate `status` as an optional boolean.
- Validate category existence.
- Interpret status as `true` (active), `false` (inactive), or `null` (not specified).
- Validate unique code on create.
- On update, ignore the current equipment ID in the unique rule.
- Enforce unique constraint in MariaDB as well.
- Do not run blanket HTML stripping or encode data before storing it.
- Use Blade `{{ }}` escaping when displaying user-controlled strings.
- Do not render untrusted strings with `{!! !!}`.
- If rich HTML is introduced in future, use a vetted allow-list sanitizer; rich HTML is not part of current scope.

## 7. Passwords and secrets
- Hash passwords using Laravel's Hash facade.
- Do not store plaintext passwords.
- Do not commit JWT signing keys, app keys, database passwords, or seeded credentials.
- Use environment variables and secure secret management.
- Do not print secrets in logs, exceptions, or Codex summaries.
- Use generic login failure messages.

## 8. Database and operational security
- Use least-privilege database credentials.
- Use HTTPS in production.
- Keep Laravel debug mode disabled in production.
- Validate upload only if image upload is later added; image upload is currently out of scope.
- Keep dependencies patched and inspect package compatibility.
- Use database transactions for refresh rotation and multi-step writes.
- Back up production database before schema changes.

## 9. Cache safety
- Never cache raw tokens, passwords, or sensitive authentication responses.
- Cache only safe catalog/reference data.
- Invalidate relevant cache after equipment mutations.
- Use namespaced cache keys and bounded TTLs.
- Avoid serving stale authorization decisions from cache.
