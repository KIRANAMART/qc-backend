# Staff login and sessions (KAN-158, IAM-B1)

Admin web staff sign in against the Identity module. Code: `app/Modules/Identity`, settings: `config/identity.php`.

## Endpoints (`/admin/v1/auth`)

| Method and path | Auth | What it does | Errors (problem+json `code`) |
|---|---|---|---|
| `POST /login` | none, `throttle:auth.login` | `identifier` (email or 10-digit mobile) + `password` (+ `remember`). Returns access + refresh token and the profile. | 401 `INVALID_CREDENTIALS`, 423 `ACCOUNT_LOCKED` (+ `Retry-After`), 403 `ACCOUNT_DISABLED`, 429 `RATE_LIMITED` |
| `POST /refresh` | none | `refresh_token` -> new pair. Each refresh token works once. | 401 `INVALID_REFRESH_TOKEN`, 401 `REFRESH_TOKEN_REUSED` |
| `POST /logout` | `Bearer` | Ends this device's session. 204. | 401 `UNAUTHENTICATED` |
| `GET /me` | `Bearer` | Profile, roles, permissions, scope. | 401 `UNAUTHENTICATED` |
| `POST /password/forgot` | none, `throttle:auth.password` | Emails a reset link. Always 202. | 429 `RATE_LIMITED` |
| `POST /password/reset` | none, `throttle:auth.password` | `token`, `password`, `password_confirmation`. 204. | 400 `RESET_TOKEN_INVALID`, 400 `VALIDATION_FAILED` |

## Rules (defaults from wireframe IAM-W1)

- Tokens are opaque random strings (`qcsa_...` access, `qcsr_...` refresh). The database keeps only SHA-256 hashes.
- Access token 15 minutes. Refresh token 7 days, single use: each refresh returns a new one. Presenting a used refresh token again revokes the whole session (stolen-token protection).
- Session: one row in `identity.staff_sessions` per device. Without "Remember me" it ends after 8 hours idle (checked on refresh); with it, it lasts up to 30 days.
- Lockout: 5 wrong passwords in a row lock the account for 15 minutes; a successful login or a password reset clears it.
- Rate limits: login 20/min per IP + 5/min per identifier; forgot/reset 20/h per IP + 3/h per identifier.
- Passwords: bcrypt (Laravel `hashed` cast), at least 10 characters with upper and lower case and a number, none of the last 3. Never logged, never in a response.
- Reset link: `STAFF_PASSWORD_RESET_URL?token=...`, single use, 30 minutes. A reset signs out every session.
- Deactivated staff cannot log in and their tokens stop working at once.
- Roles, permissions and scope in `/me` come from `ResolvesStaffAccess`. Until IAM-B3 (KAN-160) the binding returns none.

## First staff user

```bash
php artisan migrate
php artisan identity:create-staff admin@kiranamart.test "Super Admin" --phone=9876543210   # asks for the password
```

## Tests

`tests/Feature/Identity/` (login, lockout, rate limit, refresh rotation and reuse, logout, me, forgot/reset, no passwords in logs).

## Staff users (KAN-159, IAM-B2)

`/admin/v1/access/users` (auth:staff + `staff.permission:<code>`):

| Method | Path | Permission | Notes |
|---|---|---|---|
| GET | `/access/users?search=&status=&role_id=&per_page=` | `access.users.view` | newest first, 20/page (max 100); search name/email/mobile; only users in your scope |
| GET | `/access/users/{id}` | `access.users.view` | |
| POST | `/access/users` | `access.users.create` | status `invited`, emails a set-password link (48 h, single use); optional `role_ids` + `scope` (default: your scope) |
| PATCH | `/access/users/{id}` | `access.users.edit` | name, email, phone |
| POST | `/access/users/{id}/deactivate` | `access.users.delete` | reason required, revokes all sessions, cancels open links; not yourself (409) |
| POST | `/access/users/{id}/resend-invite` | `access.users.create` | only for `invited` users (else 409 `STAFF_USER_NOT_INVITED`): new 48 h link, the old one stops working (KAN-171) |
| POST | `/access/users/{id}/reactivate` | `access.users.delete` | back to active (or invited + new link if no password was ever set) |
| PUT | `/access/users/{id}/access` | `access.scope.edit` | `{role_ids: [], scope: {level, city_ids, store_ids}}` (KAN-160) |

- The invite link is a reset token: the admin web finishes it with `POST /auth/password/reset`, which turns `invited` into `active`. Link URL: `STAFF_INVITE_URL` (admin web `/set-password?token=`).
- No hard delete. Every write adds a row to `identity.audit_entries` (actor, action, changes, reason, IP, request id); the audit log API is below (KAN-161).
- The last active super admin can't be deactivated or lose the role (409 `LAST_SUPER_ADMIN`).

## Roles, permissions and scope (KAN-160, IAM-B3)

- **Permission code** = `<module>.<entry>.<action>`, e.g. `orders.cancel.edit`. Modules and entries copy the admin web registry (`src/config/modules.ts`); actions per module are in `Application/Access/PermissionCatalog.php`. Any action implies `view`. After a registry change: edit `PermissionCatalog`, run `php artisan identity:sync-access` (also resets the system roles) and `php artisan api:openapi`. The catalog is published as the schema `PermissionCode` in `openapi/admin-v1.json` (KAN-172); the admin web's CI test `src/config/modules.permissions.test.ts` reads it from `@kiranamart/api-admin` and fails when a registry entry has no permission here (or the other way round).
- **System roles** (seeded by the migration, read-only, duplicate only): `super_admin`, `admin`, `city_head` (city scope), `store_manager` (stores scope), `support`, `finance`. Definitions: `Application/Access/SystemRoles.php`.
- **`GET /auth/me` `permissions`** = action codes (`orders.list.view`) + page codes the admin web checks with `requireAccess` (`orders.list`, any action on the entry) + `account.*`. No roles = empty list.
- **Scope**: `platform` (all cities) > `city` (`city_ids`) > `stores` (one city + `store_ids`). A role's `scope_level` is the widest scope its holders may get.
- **Middleware** `staff.permission:<code>` on every admin endpoint (several codes with `|` between them: one is enough) (test `protects every admin endpoint`): 403 without the permission; 404 when a bound record implementing `InStaffScope` is outside your scope. Lists filter by scope in their query. New modules: make scoped models implement `InStaffScope` and filter list queries by `StaffAccess::scope()`.
- **No escalation**: you only grant permissions you hold and scope inside yours; nobody edits their own access or a role they hold. Changes apply on the next request (no sign-out) and are audited.

| Method | Path | Permission | Notes |
|---|---|---|---|
| GET | `/access/permissions` | `access.roles.view` | matrix: modules > entries > codes |
| GET | `/access/roles` | `access.roles.view` | system first, with `users_count` |
| GET | `/access/roles/{id}` | `access.roles.view` | with `permissions` |
| POST | `/access/roles` | `access.roles.create` | `{name, description?, scope_level, permissions[]}` |
| PATCH | `/access/roles/{id}` | `access.roles.edit` | system role 409 `SYSTEM_ROLE_READ_ONLY`; own role 409 |
| DELETE | `/access/roles/{id}` | `access.roles.delete` | system 409; in use 409 `ROLE_IN_USE` |

First super admin: `php artisan identity:create-staff you@example.com "Your Name" --role=super_admin`.
Scope from the command line (KAN-172): `--city=blr` (city scope, comma list) or `--city=blr --store=s1,s2` (stores scope); never wider than the role, so `--role=city_head` needs `--city`.

## Audit log (KAN-161, IAM-B4)
- One shared, append-only table `identity.audit_entries` for every module: actor (null = System), module, action, subject type/id, changes `{field: {from, to}}`, reason, city/store, IP, user agent, request id.
- Other modules write through the contract `App\Modules\Identity\Contracts\RecordAudit::record($module, $action, $entityType, $entityId, before: [...], after: [...], reason:, cityId:, storeId:)`, inside the same DB transaction as the change. Only changed fields are kept.
- Secrets never stored: any field named like password, token, secret, otp, pin, api key, cookie, card number becomes `[redacted]` (`AuditRedactor`).
- Second net on values (KAN-173): in every string value and in `reason`, our session tokens (`qc?a_` / `qc?r_`), password hashes, JWTs and `Bearer ...` become `[redacted]`. `AuditIntegrationTest` runs every staff, vendor and customer sign-in flow and checks no password, token, link token or OTP reaches the table or the API.
- Retention (KAN-173): `AUDIT_RETENTION_DAYS` (default 365, minimum 90). `identity:archive-audit` (daily 02:30 IST, scheduler) writes older entries as gzip JSON lines to `AUDIT_ARCHIVE_DISK` (`audit-archive/YYYY/MM/...jsonl.gz`), checks the file, then removes them from the table, and records `audit.archived` (System). `--dry-run` only counts. Keep archives 7 years (bucket lifecycle) once the disk is object storage.
- Identity writes it for: `auth.login`, `auth.login_failed` (known accounts only, with reason), `auth.logout`, `auth.password_reset`, `staff_user.*`, `role.*`.
- `GET /admin/v1/access/audit-log` (permission `access.audit.view`): newest first, cursor paging 50 (max 100), last 7 days by default, max 90 days per query; filters `from`, `to`, `actor_id` (`system`), `module`, `action` (`auth.*` prefix), `subject_type`, `subject_id`, `city_id`, `store_id`.
- `GET /admin/v1/access/audit-log/{id}`: one entry; outside your scope = 404.
- Scope: entries without a city are platform-only; a city head sees entries of their cities, a store manager of their stores. Email and mobile are masked unless you are a super admin.
