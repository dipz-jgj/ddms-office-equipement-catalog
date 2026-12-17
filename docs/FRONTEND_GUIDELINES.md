# Frontend Guidelines

## 1. Stack
- Laravel Blade templates.
- Plain JavaScript or the frontend tooling already installed in the repository.
- Choose one CSS framework (Bootstrap or Tailwind) after inspecting the project. Do not add both.
- Avoid a SPA framework for this small application unless the repository already uses one and there is a strong reason.

## 2. Pages
- Login page.
- Authenticated equipment list page.
- The current browser routes are `/login` and authenticated `/equipments`; the list page fetches `/api/equipments` using same-origin cookies.
- Admin create/edit forms are available at `/equipments/create` and `/equipments/{equipment}/edit`; mutations use the authenticated JSON API.
- Create equipment form.
- Edit equipment form.
- No separate equipment detail page.
- No registration, forgot-password, search, or filter pages.

## 3. Equipment list behavior
The list page MUST fetch data through an HTTP request to `GET /api/equipments`.
It must not receive the equipment collection as server-rendered data and merely pretend to use the API.

UI states:
- Loading indicator/skeleton.
- Successful list.
- Empty state with helpful text.
- Network/server/API failure with retry.
- Pagination controls if API pagination is implemented.

Display code, name, category, and status. Show a clear “Not specified” label when status is null. Admin sees action controls; Viewer does not. Backend authorization remains mandatory regardless of UI.

## 4. Forms
- Clearly label required fields.
- Show field-level validation errors returned by backend.
- Preserve safe form values after validation errors.
- Show success/failure feedback.
- Disable submit while request is in progress to prevent accidental duplicate submissions.
- Use accessible focus states and keyboard navigation.
- Confirm before deletion; confirmation must identify the equipment being deleted.
- Do not rely on browser validation alone.

## 5. Responsive design and accessibility
- Design mobile-first.
- On narrow screens, avoid forcing a wide table; use a responsive table or stacked card/list presentation.
- Ensure readable contrast, adequate touch targets, semantic headings, labels, and button text.
- Provide visible focus indicators.
- Use status text as well as color so active/inactive/not specified is not communicated by color alone.

## 6. Security
- Do not read or store JWTs in JavaScript.
- Use same-origin requests with credentials/cookies as configured.
- Include CSRF token/header for cookie-authenticated state-changing requests.
- Render untrusted text with `textContent` or safe DOM APIs, not `innerHTML`.
- Never construct executable HTML from equipment values.
- Do not expose admin-only actions as a substitute for backend enforcement.
