# Vendor login and vendor staff (KAN-163, IAM-B6)

Vendor portal users sign in against the Identity module. Each user belongs to exactly one vendor; the vendor id always comes from the access token, never from the request. Code: `app/Modules/Identity` (`Application/VendorAuth`, `Application/VendorStaff`), settings: `config/identity.php` key `vendor`. Defaults come from wireframe IAM-W6 (KAN-157).

## Endpoints

| Method and path | Auth | What it does | Errors (problem+json `code`) |
|---|---|---|---|
| `POST /vendor/v1/auth/login` | none, `throttle:auth.login` | `identifier` (10-digit mobile or email) + `password` (+ `remember`). Tokens + profile. | 401 `INVALID_CREDENTIALS`, 423 `ACCOUNT_LOCKED`, 403 `ACCOUNT_DISABLED`, 403 `VENDOR_SUSPENDED` |
| `POST /vendor/v1/auth/refresh` | none | `refresh_token` -> new pair (single use). | 401 `INVALID_REFRESH_TOKEN`, 401 `REFRESH_TOKEN_REUSED`, 403 `VENDOR_SUSPENDED` |
| `POST /vendor/v1/auth/logout` | Bearer | Ends this device's session. 204. | 401 |
| `GET /vendor/v1/auth/me` | Bearer | Profile, role, permissions, `vendor.id`. | 401 |
| `POST /vendor/v1/auth/password/forgot` | none, `throttle:auth.password` | Reset link by SMS (+ email if set), 30 min. An invited user gets a new invite link (48 h). Always 202. | 429 |
| `POST /vendor/v1/auth/password/reset` | none, `throttle:auth.password` | `token`, `password`, `password_confirmation`. Also finishes an invite. 204. | 400 `RESET_TOKEN_INVALID`, 400 `VALIDATION_FAILED` |
| `GET /vendor/v1/access/staff` | `staff.view` | Own vendor's staff; `search`, `status`, `role`, `per_page`. Owner first. | 403 |
| `GET /vendor/v1/access/staff/{id}` | `staff.view` | One staff member. | 404 for another vendor |
| `POST /vendor/v1/access/staff` | `staff.manage` | `name`, `phone`, `email?`, `role` (manager/packer). Invited + SMS set-password link (48 h). 201. | 409 `VENDOR_STAFF_LIMIT_REACHED` |
| `PATCH /vendor/v1/access/staff/{id}` | `staff.manage` | Same fields. A new mobile for someone still invited sends the invite there; the old link stops working. | 409 `VENDOR_OWNER_PROTECTED`, 404 |
| `POST /vendor/v1/access/staff/{id}/deactivate` | `staff.manage` | `reason` required; signs out all devices. | 409 `VENDOR_OWNER_PROTECTED`, 409 `VENDOR_STAFF_ALREADY_INACTIVE`, 404 |
| `POST /vendor/v1/access/staff/{id}/reactivate` | `staff.manage` | Back to active (or invited + new SMS if no password was ever set). | 409 `VENDOR_STAFF_NOT_INACTIVE`, 404 |

## Roles and permissions (`VendorRole`)

| Role | Permissions |
|---|---|
| owner (one per vendor, DB unique index) | `staff.view`, `staff.manage`, `orders.view`, `orders.manage`, `orders.pack`, `inventory.view`, `inventory.manage`, `profile.view`, `profile.manage`, `locations.view`, `locations.switch`, `locations.manage`, `listings.view`, `listings.manage`, `prices.view`, `prices.manage` |
| manager | everything except `staff.manage`, `profile.manage` and `locations.manage` |
| packer | `orders.view`, `orders.pack` (no Staff page) |

Only the owner adds, edits, deactivates or reactivates staff (ticket AC; the wireframe let managers add packers, the AC wins). The owner account can't be changed or deactivated from the portal: owner change goes through support.

## Vendor scoping (for every later vendor endpoint)

- Routes: `->middleware(['auth:vendor', 'vendor.permission:<code>'])`.
- A record owned by a vendor implements `App\Modules\Identity\Contracts\BelongsToVendor`. If a bound route parameter belongs to another vendor, the middleware answers 404 `NOT_FOUND` (not 403, so ids can't be probed).
- Lists filter by `$request->user('vendor')->vendor_id` in the query. Never accept `vendor_id` from the client.
- Suspended vendor: `Identity\Contracts\ChecksVendorStatus` is asked on login, refresh and every request. The Partners module answers (KAN-315, [vendors.md](vendors.md)). Suspending also ends all sessions of the vendor (`EndsVendorSessions`).

## Rules

- Tokens `qcva_` (access, 15 min) / `qcvr_` (refresh, 7 days, single use, reuse revokes the session); SHA-256 hashes only.
- Session 7 days, or 30 days with "Remember me"; without it, 8 hours idle ends it.
- 5 wrong passwords lock for 15 minutes. Password: 10+ characters, upper + lower case + number, not one of the last 3.
- Mobile number is the login id, unique across all vendor users (one login = one vendor). Email optional and unique.
- At most 20 invited + active users per vendor (`VENDOR_MAX_ACTIVE_STAFF`).
- Links: `VENDOR_INVITE_URL` / `VENDOR_PASSWORD_RESET_URL` `?token=...`, sent after commit by SMS (`SmsSender`, `SMS_DRIVER=log` locally) and email when set.
- Audit log: `vendor_user.created|updated|deactivated|reactivated`, `vendor_auth.login|login_failed (lock)|password_reset`. The audit actor column holds staff ids, so the vendor actor is in `changes.changed_by_vendor_user`.

## First owner

Approving a vendor application creates the owner (docs/vendor-applications.md), through the contract `Identity\Contracts\CreatesVendorOwner`. The SMS and email then say that the shop is approved. For a quick local login without an application:

```bash
php artisan migrate
php artisan identity:create-vendor-owner 01JVENDOR00000000000000000 "Ravi Stores" 9876543210
# set-password link is in storage/logs/laravel.log (SMS_DRIVER=log)
```

On dev the log goes to stderr, so the command prints the SMS with the link itself:

```bash
kubectl -n kiranamart-dev exec deploy/qc-backend-api -- php artisan identity:create-vendor-owner 01JVENDOR00000000000000000 "Ravi Stores" 9876543210
```

## Vendor web on dev (KAN-175)

The vendor web (`AUTH_MODE=laravel`) calls these endpoints through Kong with the browser IP in `X-Forwarded-For` (trusted from the pod network, `TRUSTED_PROXIES`), its `User-Agent` and `X-Request-Id`, so the per-IP limits count each person and sessions show the real device. SMS links are in the API log (`SMS (log driver)`), emails in the worker log.

## Tests

`tests/Feature/Identity/VendorAuthTest.php`, `VendorStaffTest.php` (IDOR, owner-only, limit, suspended vendor, refresh reuse), `VendorPortalJourneyTest.php` (owner adds packer, packer blocked from staff, vendor A and B apart, reset email, client IP). Against dev: `pnpm test:e2e:dev` in qc-vendor-web.
