# API Specification

## 1. General
- Prefix: `/api` (unless existing repository conventions require otherwise).
- Content type: `application/json`.
- All endpoints below require authentication except login and refresh.
- API middleware must return JSON errors, never browser redirects.
- Use consistent response envelopes.

Suggested success envelope:
```json
{
  "data": [],
  "message": "Success"
}
```

Suggested error envelope:
```json
{
  "message": "The given data was invalid.",
  "errors": {
    "code": ["The code has already been taken."]
  }
}
```

## 2. Authentication endpoints
Exact paths can follow Laravel conventions, but document the final paths:
- `GET /api/auth/csrf-cookie` — starts/uses the browser CSRF session and sets `XSRF-TOKEN`.
- `POST /api/auth/login`
- `POST /api/auth/refresh`
- `POST /api/auth/logout`

Login accepts email and password. Do not expose whether an email exists in a way that enables account enumeration. On success, issue access and refresh JWTs according to `SECURITY.md`, preferably through HttpOnly cookies for the same-origin Blade app.

Refresh rotates the refresh token. Reuse of an already-rotated/revoked refresh token must be rejected and handled according to the session-revocation policy.

Logout revokes the current refresh session and clears cookies.

Browser access and refresh JWTs are returned only as HttpOnly cookies. The JSON login response includes the user's id, name, and current role. Refresh and logout require the Laravel CSRF header. Refresh rotates the refresh JWT and the linked access JWT; replaying a rotated token returns 401 and revokes its replacement chain.

## 3. Equipment endpoints
Minimum required endpoint:
- `GET /api/equipments`

Authentication: required. Roles: Admin and Viewer.

Suggested response:
```json
{
  "data": [
    {
      "id": 1,
      "code": "EQ-001",
      "name": "Office Chair",
      "status": "active",
      "category": {
        "id": 1,
        "name": "Furniture"
      }
    }
  ],
  "meta": {
    "current_page": 1,
    "last_page": 1,
    "per_page": 15,
    "total": 1
  }
}
```

Pagination is recommended. If implemented, the frontend must support next/previous pages. Do not add search or filters.

The current endpoint returns the complete list without pagination, with eager-loaded category data in the `data` envelope. Create, update, and delete are exposed as authenticated JSON routes; all writes require the Admin role and CSRF protection for cookie-authenticated browser requests.

If CRUD writes are exposed through JSON API, use:
- `POST /api/equipments` — Admin only; 201 on success.
- `PUT /api/equipments/{equipment}` — Admin only; 200 on success.
- `DELETE /api/equipments/{equipment}` — Admin only; 204 or 200 on success.

If browser forms use web routes for writes, enforce the same policy there. In either case, no write path may bypass authorization.

## 4. Status codes
| Situation | HTTP |
|---|---:|
| Successful list | 200 |
| Created | 201 |
| Updated | 200 |
| Deleted | 204 (or documented 200) |
| Invalid input | 422 |
| Unauthenticated | 401 |
| Authenticated but Viewer attempts write | 403 |
| Resource not found | 404 |
| Rate limit exceeded | 429 |
| Unexpected server error | 500 |

## 5. API list requirement
The Blade list page must make a real HTTP request to `GET /api/equipments`, using the browser's same-origin credentials/cookies. It must render loading, empty, success, and failure states. Do not inject a server-rendered equipment collection into the page as a substitute for the API request.

## 6. API security
- Require valid, unexpired access JWT.
- Validate issuer, audience (if configured), signature, algorithm, expiry, and token type.
- Reject refresh tokens when an access token is required.
- Never accept an unsigned token or algorithm selected by untrusted token header.
- Do not log Authorization headers, cookies, JWTs, passwords, or refresh secrets.
