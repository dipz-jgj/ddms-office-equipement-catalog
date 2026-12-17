# Testing Strategy

## 1. Test framework
Inspect the repository. Use the existing test framework (Pest or PHPUnit). Do not install or migrate test tooling without approval.

Use an isolated testing database. Never run automated tests against production data.

## 2. Mandatory automated tests
These three tests are explicitly required and must be implemented and executed:

### Test 1 — Viewer cannot modify equipment through backend
- Authenticate as Viewer.
- Attempt create, update, and delete through the actual backend routes.
- Assert HTTP 403 for each write operation.
- Assert database records remain unchanged.
- Do not test only whether buttons are hidden.

### Test 2 — Duplicate equipment code is rejected
- Create an equipment record with a code.
- Attempt to create another record using the same code.
- Assert validation failure (normally HTTP 422 for JSON or a redirect with errors for web form).
- Assert only one record with that code exists.

### Test 3 — Update succeeds without changing code
- Create an equipment record with a code.
- Update another field while submitting the same code.
- Assert successful response/redirect.
- Assert the original code remains and other field changes are saved.

## 3. Additional automated coverage
- Admin can create, list, update, and delete equipment through the JSON routes.
- Viewer write attempts return 403 for create, update, and delete and leave records unchanged.
- Duplicate equipment code is rejected on create and update; updating with the current code succeeds.
- Equipment code comparison is case-sensitive and input code/name are trimmed.
- Equipment API response includes the category relationship; unauthenticated list access returns JSON 401.
- Admin can create equipment.
- Admin can list/read equipment.
- Admin can update equipment.
- Admin can delete equipment.
- Unauthenticated API list request returns 401 JSON.
- Authenticated Viewer and Admin can read list.
- Required code/name/category validation.
- Invalid status rejected.
- Unknown category rejected.
- Login success/failure.
- Access token expiry/rejection.
- Refresh token rotation.
- Reuse of old refresh token rejected.
- Logout revokes refresh session.
- Rate limit returns 429.
- Category seeder is repeatable and does not duplicate categories.
- Database unique constraint protects against duplicate code.
- API response shape and category relationship are correct.
- Login sets scoped HttpOnly cookies and persists only refresh-token hashes.
- Refresh rotation replaces the prior session; replay revokes the replacement chain.
- Logout revokes the active session and clears cookies.
- Access-token expiry and access/refresh token-type separation are enforced.
- API authentication returns JSON 401; role middleware uses the current database role.
- Authentication rate limits return 429; CSRF cookie is available for same-origin requests.

## 4. Manual test checklist
- [ ] Login as Admin.
- [ ] Login as Viewer.
- [ ] Admin creates equipment.
- [ ] Admin views equipment list.
- [ ] Admin edits equipment.
- [ ] Admin deletes equipment after confirmation.
- [ ] Viewer can view equipment list.
- [ ] Viewer cannot write through direct HTTP request/API.
- [ ] Unauthenticated user cannot access protected page/API.
- [ ] Empty list state appears correctly.
- [ ] Loading state appears.
- [ ] API/network failure state appears and retry works.
- [ ] Validation errors appear clearly.
- [ ] Success feedback appears.
- [ ] Duplicate code is rejected.
- [ ] Update with unchanged code succeeds.
- [ ] Confirm deletion can be cancelled.
- [ ] Check desktop layout.
- [ ] Check mobile layout at a narrow viewport.
- [ ] Check keyboard navigation and visible focus.
- [ ] Check browser console for JavaScript errors.

## 5. Reporting
After running tests, report:
- Exact test command(s).
- Number passed/failed/skipped.
- Any environment prerequisite or test not run.
- Do not claim manual testing was performed unless it was actually performed.
