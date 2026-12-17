# Product Requirements Document (PRD)

## 1. Product overview
**Product:** Office Equipment Catalog  
**Purpose:** Provide an authenticated web application for maintaining and viewing a simple catalog of office equipment.

The application is not an inventory or asset-lifecycle system. It records catalog information only.

## 2. User roles
| Role | Permissions |
|---|---|
| Admin | View equipment; create, update, and delete equipment |
| Viewer | View equipment only |

There is no public registration. User accounts are provisioned by an administrator/seed process outside the public UI.

## 3. Functional requirements

### 3.1 Authentication
- Users authenticate through a login page.
- The application supports exactly the `admin` and `viewer` roles.
- Logout revokes the current refresh session/token.
- Access to the catalog and JSON API requires authentication.
- No registration or forgot-password flow.

### 3.2 Equipment data
Each equipment record contains:
- `id`
- `code`: required and unique
- `name`: required
- `category_id`: required and references a seeded category
- `status`: optional boolean; `true` means active, `false` means inactive, and `null` means not specified
- timestamps

The category list is provided through database seeders. Category management UI is out of scope.

### 3.3 Equipment management
- Admin can view the equipment list.
- Admin can create equipment.
- Admin can edit equipment.
- Admin can delete equipment after confirming the action.
- No separate equipment detail page.
- Viewer can view the list but cannot create, update, or delete equipment.
- Backend authorization must enforce permissions independently of frontend visibility.

### 3.4 Catalog list and API
- The list page must retrieve equipment rows by making an HTTP request to the application's authenticated JSON API endpoint.
- The endpoint returns a JSON list with the relevant equipment fields and category information.
- Unauthenticated API requests are rejected with HTTP 401 JSON.
- Authenticated Viewer and Admin may read the list.
- No search or filter functionality.
- Pagination may be used for usability and scalability; if used, document the response format and have the Blade page consume it.

### 3.5 Validation and feedback
- Validate all fields on the backend.
- Reject duplicate equipment codes.
- Updating a record without changing its code must succeed.
- Show validation errors and operation results.
- Show a useful empty state when no equipment exists.
- Show loading and failed-to-load states on the list.
- Ask for confirmation before deletion.

## 4. Non-functional requirements
- Responsive and accessible UI for desktop and mobile.
- Secure authentication, authorization, validation, and session/token handling.
- Consistent JSON error responses for API requests.
- Maintainable Laravel conventions and Eloquent ORM.
- MariaDB as the relational database.
- Redis for cache and rate-limiting where configured.
- Automated tests for critical security and business rules.

## 5. Explicitly out of scope
- Registration and forgot password.
- Search and filtering.
- External API integrations.
- Inventory quantity, stock movements, stock opname, asset assignment, borrowing/returning, purchase orders, suppliers, and procurement.
- Category CRUD UI.
- Separate equipment detail page.
- Multi-tenancy.
- Mobile native application.

## 6. Acceptance criteria
1. Admin can perform all equipment CRUD actions.
2. Viewer can read the catalog but receives HTTP 403 when attempting any write operation.
3. Unauthenticated API requests receive HTTP 401 JSON.
4. Required fields are enforced server-side.
5. Duplicate code is rejected on create and update.
6. Updating other fields while retaining the current code succeeds.
7. Initial categories can be created using the provided seeder.
8. Equipment list rows are loaded from the JSON API using an HTTP request.
9. UI supports loading, empty, error, validation, success, and delete confirmation states.
10. Three mandatory automated tests are implemented and run.
11. CRUD is manually checked and layout is checked at desktop and mobile widths.
