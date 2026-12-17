# Database Design

## 1. General rules
- Database engine: MariaDB.
- Use Laravel Eloquent and Laravel migrations.
- Use InnoDB and `utf8mb4` where supported by the installed Laravel/MariaDB versions.
- Use foreign keys and database-level unique constraints.
- Use `created_at` and `updated_at` for application-owned records unless there is a documented reason not to.
- Migration files are the source of truth; do not rely on manually executed SQL.

## 2. Tables

### 2.1 `users`
Use Laravel's existing users table if present; create/alter it through migrations only.

Suggested fields:
| Column | Type / rule |
|---|---|
| id | Primary key |
| name | String, required |
| email | String, unique, required |
| password | Hash, required |
| role | String/enum-compatible value: `admin` or `viewer` |
| timestamps | Laravel timestamps |

Do not add a public registration flow. Confirm whether the existing Laravel user schema can be extended safely.

### 2.2 `categories`
| Column | Type / rule |
|---|---|
| id | Primary key |
| name | String, required |
| slug | String, unique, required |
| timestamps | Laravel timestamps |

Categories are provisioned by seeder. No category management UI is required. Initial category names are to be confirmed with the product owner. Do not invent a final category taxonomy without approval.

### 2.3 `equipments`
| Column | Type / rule |
|---|---|
| id | Primary key |
| code | String, required, unique |
| name | String, required |
| category_id | Foreign key to categories.id, required |
| status | Nullable boolean: `true` active, `false` inactive, `null` not specified |
| timestamps | Laravel timestamps |

Recommended indexes:
- Unique index on `code`.
- Index on `category_id`.
- Index on `status`.
- Add only indexes justified by query patterns.

Foreign-key delete behavior:
- Prefer `RESTRICT`/`NO ACTION` for category deletion while equipment references it. Category deletion UI is out of scope; do not cascade-delete equipment.

### 2.4 `refresh_token_sessions` (or equivalent)
Track refresh-token sessions server-side to support rotation and revocation. Final column design should be aligned with the selected JWT implementation.

Minimum logical data:
- id
- user_id foreign key
- token identifier (`jti`) or token hash, unique
- token hash (never store raw refresh token)
- expires_at
- revoked_at nullable
- replaced_by_token_id nullable, if rotation chain is recorded
- created_at / updated_at

Do not store raw JWT refresh tokens in the database or logs. Index user, token identifier/hash, expiry, and revocation lookup fields as appropriate.

## 3. Relationships
- `Category hasMany Equipment`
- `Equipment belongsTo Category`
- `User hasMany RefreshTokenSession`
- `RefreshTokenSession belongsTo User`

## 4. Eloquent models
Create or update:
- `User`
- `Category`
- `Equipment`
- `RefreshTokenSession` (if used by the chosen design)

Define relationships and casts. Protect mass assignment with `$fillable` or `$guarded` appropriately. Do not accept `id`, timestamps, or privileged fields from ordinary form payloads.

## 5. Required migrations
Codex MUST create migration files for:
1. Adding/adjusting the `role` column on users, if it does not already exist.
2. Creating `categories`.
3. Creating `equipments`.
4. Creating refresh-token session storage, if the selected JWT design requires persistent rotation/revocation.
5. Any required indexes or constraints not included in the table-creation migrations.

Migration requirements:
- Must be reversible where practical.
- Must account for existing Laravel default migrations and existing schema.
- Must not duplicate an existing users table or column.
- Must not drop or rewrite existing data unexpectedly.
- Must use the correct migration syntax for the installed Laravel version.

## 6. Required seeders
Create:
- `CategorySeeder`: insert the approved initial category list using `firstOrCreate` or `updateOrCreate`; safe to run repeatedly.
- `AdminUserSeeder` or a secure admin-provisioning command: create an initial admin without committing a known production password. Prefer environment-provided credentials or an interactive command; never overwrite an existing password on repeated seeding.
- Update `DatabaseSeeder` to call the appropriate seeders in dependency order.

A Viewer account may be created for local/demo testing only if credentials are provided securely and clearly marked as development-only. Never seed a production-known default password.

## 7. Migration and seeding execution
After reviewing migration files and confirming the target database:
- Run `php artisan migrate` against the intended database.
- Run `php artisan db:seed` or the specific seeders.
- Verify tables, foreign keys, unique constraints, category records, and initial admin.
- Run tests using an isolated test database.

Never run `migrate:fresh`, `db:wipe`, or destructive rollback on a database containing user data without explicit approval.

## 8. Unique equipment code
Enforce uniqueness twice:
1. Form Request validation (`Rule::unique('equipments', 'code')->ignore($equipment)` on update).
2. Database unique index on `equipments.code`.

Normalize code consistently before validation/storage (at minimum trim whitespace). Decide and document whether codes are case-sensitive or case-insensitive for the selected MariaDB collation. Avoid a mismatch between validation and database comparison semantics.
