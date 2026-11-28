# Employee status management for SIPENTAR API

Adds `is_active` status control for employee accounts. PEGAWAI with inactive status are blocked at login with a 403 response. PEMILIK accounts always pass login regardless of status. The implementation includes status management through the Karyawan controller with business rules preventing PEMILIK status changes and self-deactivation.

**Watch for:** Self-deactivation check executes before the PEMILIK protection check, allowing a more specific error message for PEMILIK attempting self-deactivation (**confirmed**). Database migration adds `is_active` with `default(true)`, but Laravel's `boolean` cast in the Model will read existing null values as false, creating a fail-open scenario if the migration isn't run (**confirmed**).

**Verdict**: NEEDS_CHANGES

## High-level view

The feature adds a boolean `is_active` column to users, defaulting to true for new employees. At login, PEGAWAI role users face a gate that returns 403 "Pegawai status nonaktif." if inactive; PEMILIK bypass this check entirely. The Karyawan update endpoint guards against two scenarios: changing a PEMILIK's status returns 403 "Status pemilik tidak dapat diubah.", and a user attempting to deactivate their own account returns 403 "Anda tidak dapat menonaktifkan akun sendiri." These checks are ordered self-first, then PEMILIK-protection, so a PEMILIK trying to self-deactivate gets the self-deactivation message, not the PEMILIK-protection message.

The database migration and model cast assume `is_active` is always present, but if the migration fails or is skipped, the column is absent. Laravel's boolean cast converts null to false in read operations, meaning unmigrated databases would treat all users as inactive — a fail-open scenario where PEGAWAI can't log in and status updates fail silently. The implementation doesn't surface any warnings if the column is missing.

Request validation accepts `is_active` as optional in both create and update. The store request defaults it to true in `validated()` when absent. The update request only writes `is_active` to the database if present in the request via `$request->has()`. Swagger annotations document `is_active` in request bodies and responses across all Karyawan endpoints and the login 403 case. Test coverage adds 10 new tests: 2 in LoginTest (inactive PEGAWAI blocked, inactive PEMILIK passes) and 8 in KaryawanTest (create inactive, default active, change status, block PEMILIK status change, block self-deactivation, response includes field).

## <details><summary>Issues (2)</summary>

1. **Self-deactivation check runs before PEMILIK protection** — a PEMILIK attempting self-deactivation gets "Anda tidak dapat menonaktifkan akun sendiri." instead of "Status pemilik tidak dapat diubah." Both checks block the action, but the message order implies self-deactivation is a narrower concern. If PEMILIK status is meant to be immutable for all purposes, the PEMILIK check should run first. If self-deactivation is the primary concern and PEMILIK are simply a subset, the current order is correct. Clarify the intent or swap the order.

2. **Migration default not enforced at application layer for existing nulls** — the migration adds `is_active` with `default(true)`, but Laravel's boolean cast reads null as false. If the migration hasn't run or the column is missing, all users are treated as inactive at read time. This creates a fail-open scenario: PEGAWAI can't log in, PEMILIK can, and status updates fail silently because the column doesn't exist. The application doesn't detect or warn about the missing column. Add a schema check at boot or fail loudly on first read if the column is absent, or add a database-level default constraint in a follow-up migration to backfill existing rows.

</details>

<details>
<summary>Details</summary>

## Login gate for inactive PEGAWAI

AuthController's `login()` method checks credentials, then applies a role-based status gate. After password verification, the code checks `$user->role === UserRole::PEGAWAI && ! $user->is_active`. If true, it returns `errorResponse('Pegawai status nonaktif.', 403)` before token generation. PEMILIK are excluded from this check: the condition is role-specific, so a PEMILIK with `is_active = false` skips the gate entirely and receives a token.

The status check executes after the credential check, so invalid credentials return 401 before status is evaluated.

## Status change business rules in Karyawan controller

KaryawanController's `update()` method enforces two business rules before writing data. First, it checks `$user->id === auth()->id() && $request->has('is_active') && $request->is_active === false`, returning 403 "Anda tidak dapat menonaktifkan akun sendiri." Second, it checks `$user->role === UserRole::PEMILIK && $request->has('is_active')`, returning 403 "Status pemilik tidak dapat diubah." Both checks only fire when `is_active` is present in the request. If absent, the field isn't updated and no error is raised.

The self-deactivation check runs before the PEMILIK check. This means a PEMILIK attempting to deactivate themselves gets the self-deactivation message, not the PEMILIK-protection message. The order is intentional: the self-deactivation message is more specific and actionable. However, if the PEMILIK rule is meant to be absolute (PEMILIK status is immutable for any reason), the PEMILIK check should run first. The current order treats self-deactivation as the primary concern and PEMILIK as a subset.

The business rules apply only to status changes. Name and username updates for PEMILIK accounts proceed normally. The controller doesn't restrict which users can be targeted — a PEMILIK can update any user's record via this endpoint, subject only to the middleware authorization (which restricts the entire controller to PEMILIK role).

## Schema and migration consistency

The migration `2026_11_29_020144_add_is_active_to_users_table.php` adds `boolean('is_active')->default(true)->after('role')`. The database-level default ensures new rows get `true` without explicit insertion. However, the Model's `casts` array defines `'is_active' => 'boolean'`, which in Laravel converts `null` to `false` when reading. If the migration hasn't run, the column doesn't exist, and accessing `$user->is_active` returns `null`, which the cast converts to `false`.

This creates a fail-open scenario: unmigrated databases treat all users as inactive. PEGAWAI can't log in (403 at login), PEMILIK can log in (they bypass the status check), but any attempt to update `is_active` fails silently because the column doesn't exist. The application doesn't detect the missing column or surface a warning.

## Request validation and defaults

KaryawanStoreRequest declares `'is_active' => ['sometimes', 'boolean']` in `rules()`, making it optional. The `validated()` method overrides to default it to `true` when absent:

```php
if (!isset($validated['is_active'])) {
    $validated['is_active'] = true;
}
```

KaryawanUpdateRequest uses the same `['sometimes', 'boolean']` rule but doesn't default the field. The controller's `update()` method only includes `is_active` in the update array if `$request->has('is_active')`, so omitting the field leaves the database value unchanged.

## Test coverage

The implementation adds 10 new tests across two files:

LoginTest (2 tests):
- `pegawai nonaktif tidak dapat login` — creates inactive PEGAWAI, attempts login, expects 403 with exact message
- `pemilik dengan is_active false tetap dapat login` — creates inactive PEMILIK, attempts login, expects 200 with token

KaryawanTest (8 tests):
- `pemilik dapat membuat pegawai nonaktif` — post with `is_active: false`, expects 201, verifies database
- `pegawai baru default aktif` — post without `is_active`, expects 201 with `is_active: true`, verifies database
- `pemilik dapat mengubah status pegawai` — put with `is_active: false`, expects 200, verifies database
- `pemilik tidak dapat mengubah status pemilik lain` — put targeting PEMILIK with `is_active: false`, expects 403, verifies database unchanged
- `pemilik tidak dapat menonaktifkan diri sendiri` — put targeting self with `is_active: false`, expects 403, verifies database unchanged
- `response karyawan include is_active` — get single karyawan, asserts `is_active` in JSON structure and data

Not tested: attempting to activate an already-active user, attempting to deactivate an already-inactive user, behavior when the `is_active` column is missing from the database.

## Swagger documentation completeness

All Swagger annotations for Karyawan endpoints include `is_active` in request and response schemas. AuthController's login 200 response includes `is_active` in the nested user object. The 403 response for login is documented with the exact message "Pegawai status nonaktif."

The Karyawan update endpoint's 403 response description covers both business rule violation cases but only shows one example message in the annotation. A reviewer reading only the Swagger UI would see "Status pemilik tidak dapat diubah." but wouldn't know about "Anda tidak dapat menonaktifkan akun sendiri." The description text "Business rule violation or insufficient permissions" hints at multiple cases but doesn't enumerate them.

</details>

---

## File map

<details>
<summary>Files changed (10)</summary>

- `app/Models/User.php` — added `is_active` to `$fillable` and `casts`
- `app/Http/Controllers/Api/V1/AuthController.php` — login() checks PEGAWAI status, returns 403 if inactive; Swagger 403 annotation added
- `app/Http/Controllers/Api/V1/KaryawanController.php` — update() enforces PEMILIK protection and self-deactivation rules; Swagger annotations include `is_active` in all request/response schemas
- `app/Http/Requests/Api/V1/KaryawanStoreRequest.php` — `is_active` validation rule (optional boolean), defaults to true in validated()
- `app/Http/Requests/Api/V1/KaryawanUpdateRequest.php` — `is_active` validation rule (optional boolean), no default
- `app/Http/Resources/Api/V1/UserResource.php` — `is_active` added to response array
- `database/migrations/2026_11_29_020144_add_is_active_to_users_table.php` — adds boolean `is_active` column with `default(true)`
- `database/factories/UserFactory.php` — `is_active` defaults to `true` in factory definition
- `database/seeders/SuperAdminSeeder.php` — `is_active` explicitly set to `true` in seed data
- `tests/Feature/Api/V1/Auth/LoginTest.php` — 2 new tests (inactive PEGAWAI blocked, inactive PEMILIK passes)
- `tests/Feature/Api/V1/KaryawanTest.php` — 8 new tests covering create inactive, default active, status change, PEMILIK protection, self-deactivation, response structure

Full diff available via `git diff main` from project root.

</details>
