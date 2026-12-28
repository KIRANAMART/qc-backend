# API conventions (KAN-72)

Rules for every HTTP endpoint in qc-backend. `tests/Feature/Api/RouteConventionTest.php` enforces the route rules, so a route that breaks them fails CI.

## 1. URL shape

```
/{app}/v1/{module-prefix}/{resource}/{param}/{action}
```

| Part | Rule | Example |
|---|---|---|
| `{app}` | One API group per app: `admin`, `customer`, `vendor` (later `rider`, `store`, `partner`). Defined in `App\Http\Api\ApiGroup`. | `/admin/v1` |
| `v1` | Major version. Breaking change = new version; old one lives 6 more months (doc 07). | |
| `{module-prefix}` | The first segment belongs to one module, listed in `config/api.php` (`modules`). | `catalog`, `orders` |
| `{resource}` | Plural, kebab-case noun. Leave it out when the module's main resource has the module's name. | `catalog/products`, `orders` |
| `{param}` | Route model binding name in snake_case. | `{product}`, `{order}`, `{stock_item}` |
| `{action}` | Only when a REST verb does not fit: a kebab-case verb, always `POST`. | `orders/{order}/cancel` |

Examples:

| Method and path | Route name |
|---|---|
| `GET /admin/v1/catalog/products` | `admin.v1.catalog.products.index` |
| `POST /admin/v1/catalog/products` | `admin.v1.catalog.products.store` |
| `GET /admin/v1/catalog/products/{product}` | `admin.v1.catalog.products.show` |
| `PATCH /admin/v1/catalog/products/{product}` | `admin.v1.catalog.products.update` |
| `DELETE /admin/v1/catalog/products/{product}` | `admin.v1.catalog.products.destroy` |
| `POST /admin/v1/orders/{order}/cancel` | `admin.v1.orders.cancel` |
| `POST /customer/v1/auth/otp/request` | `customer.v1.auth.otp.request` |

Not allowed: camelCase or snake_case path segments, verbs as resources (`/getOrders`), closures as route actions, a route outside `/{app}/v1`, a module using another module's prefix.

## 2. Module prefixes

| Module | Prefixes |
|---|---|
| Identity | `auth` (login, OTP, tokens), `access` (staff users, roles), `addresses` (customer address book) |
| Catalog | `catalog` |
| Inventory | `inventory` |
| Stores | `stores` |
| Pricing | `pricing` |
| Cart | `cart`, `checkout` |
| Orders | `orders` |
| Payments | `payments`, `wallet` |
| Delivery | `delivery` |
| Partners | `partners` |
| Notifications | `notifications` |
| Support | `support` |
| Reporting | `reports` |

`health` is reserved for the group itself (`GET /{app}/v1/health`). A new module (`php artisan make:module`) must be added to `config/api.php`; a test checks that the list matches `app/Modules`.

Note: doc 07's endpoint catalogue lists paths without the module segment (`/admin/v1/products`). The module segment wins: `/admin/v1/catalog/products`. Same grouping as the admin web routes (`/dashboard/catalog/products`).

## 3. Where routes live

```
routes/api/{app}_v1.php                          group routes only (health)
app/Modules/<Module>/Http/routes/{app}_v1.php    the module's endpoints for that app
```

`App\Http\Api\ApiRoutes` loads both inside the group, so the prefix `/{app}/v1`, the name prefix `{app}.v1.` and the middleware group are added for you. A module file looks like this:

```php
<?php

declare(strict_types=1);

use App\Modules\Orders\Http\Controllers\Admin\CancelOrderController;
use App\Modules\Orders\Http\Controllers\Admin\OrderController;
use Illuminate\Support\Facades\Route;

// app/Modules/Orders/Http/routes/admin_v1.php  ->  /admin/v1/orders/...
Route::prefix('orders')->name('orders.')->group(function (): void {
    Route::get('/', [OrderController::class, 'index'])->name('index');
    Route::get('{order}', [OrderController::class, 'show'])->name('show');
    Route::post('{order}/cancel', CancelOrderController::class)->name('cancel');
});
```

Controllers stay thin: Form Request for validation, then an action/service in `Application`.

## 4. Middleware

| Layer | Middleware | Where |
|---|---|---|
| Every response | `AssignRequestId` (`X-Request-Id` in and out, in log context and queued jobs), `SecurityHeaders` | global, `bootstrap/app.php` |
| API group `admin.v1` / `customer.v1` / `vendor.v1` | `ForceJsonResponse`, `throttle:{app}.v1`, `SubstituteBindings` (+ auth and permission, added by the auth tickets) | `bootstrap/app.php` |
| Probes `/health`, `/ready` | `ForceJsonResponse` only, never throttled | group `probes` |
| Per route | `throttle:auth.login`, `throttle:auth.otp` on login/OTP endpoints | module route file |

Security headers: `X-Content-Type-Options: nosniff`, `X-Frame-Options: DENY`, `Referrer-Policy: no-referrer`, `Permissions-Policy`, `Cross-Origin-Opener-Policy`; API responses also get `Content-Security-Policy: default-src 'none'`; production and staging add HSTS.

An incoming `X-Request-Id` (from the admin web proxy or the gateway) is kept when it is 8 to 128 characters of `A-Z a-z 0-9 . _ -`; otherwise a new `req_<ulid>` is created.

## 5. Rate limits

Counters live in Redis (`CACHE_LIMITER_STORE=redis`), so all API pods share them. Values in `config/api.php`, override with env vars:

| Limiter | Default | Key |
|---|---|---|
| `admin.v1` | 120 / minute (`RATE_LIMIT_ADMIN_PER_MINUTE`) | user id, or IP for guests |
| `customer.v1` | 60 / minute (`RATE_LIMIT_CUSTOMER_PER_MINUTE`) | user id, or IP |
| `vendor.v1` | 120 / minute (`RATE_LIMIT_VENDOR_PER_MINUTE`) | user id, or IP |
| `auth.login` | 20 / minute per IP + 5 / minute per identifier | IP; sha256 of `identifier`/`email`/`phone` |
| `auth.otp` | 20 / hour per IP + 5 / hour per phone | IP; sha256 of `phone` |
| `auth.password` | 20 / hour per IP + 3 / hour per identifier | IP; sha256 of `identifier`/`email`/`phone` |
| `service-requests` | 5 / hour per IP (`RATE_LIMIT_SERVICE_REQUESTS_PER_IP`) | IP |
| `partners.uploads` | 60 / hour (`RATE_LIMIT_VENDOR_UPLOADS_PER_HOUR`) | applicant session |
| `catalog.request-photos` | 200 / hour (`RATE_LIMIT_VENDOR_REQUEST_PHOTOS_PER_HOUR`) | vendor user |
| `catalog.suggestions` | 60 / minute (`RATE_LIMIT_SUGGESTIONS_PER_MINUTE`), instead of `customer.v1` | user id, or IP |
| `inventory.stock-alerts` | 20 / minute (`RATE_LIMIT_STOCK_ALERTS_PER_MINUTE`) | user id, or IP |
| `coupons.wrong-codes` | 10 unknown codes / 10 minutes (`config/pricing.php`), answer 429 `COUPON_TOO_MANY_TRIES` | user id, or IP |

Blocked requests do not count. Identifiers are hashed, so no phone numbers or emails end up in Redis keys. Later, Kong (KAN-39) adds limits at the edge; these stay as the inner guard.

## 6. Errors (doc 07)

API errors are RFC 9457 `application/problem+json` (`App\Http\Api\ProblemRenderer`):

```json
{
  "type": "about:blank",
  "title": "Too Many Requests",
  "status": 429,
  "code": "RATE_LIMITED",
  "detail": "Too many requests. Try again after 60 seconds.",
  "request_id": "req_01m9qbvv9ez2xejny7sznpqc1s"
}
```

| HTTP | code |
|---|---|
| 400 | `VALIDATION_FAILED` (with `errors: [{field, message}]`) |
| 401 | `UNAUTHENTICATED` |
| 403 | `FORBIDDEN` |
| 404 | `NOT_FOUND` |
| 429 | `RATE_LIMITED` (+ `Retry-After`, `X-RateLimit-*` headers) |
| 503 | `DEPENDENCY_UNAVAILABLE` |
| others | HTTP name in UPPER_SNAKE, e.g. `METHOD_NOT_ALLOWED`, `INTERNAL_SERVER_ERROR` |

Business errors (`STOCK_UNAVAILABLE`, `INVALID_STATE`, ...) come with their modules: throw `App\Http\Api\ProblemException` (or a subclass) with a status and its own `code`, e.g. `ACCOUNT_LOCKED` in docs/staff-auth.md. It can carry extra members for the screen (`extensions`), e.g. which stores overlap in `SERVICE_AREA_OVERLAP`. A 500 never shows the exception message unless `APP_DEBUG=true`.

## 7. API contract and typed clients (KAN-46)

- `openapi/{app}-v1.json` is the contract, generated from the code with `php artisan api:openapi` and committed, so every API change shows up in the PR diff. `OpenApiContractTest` fails when the files are out of date.
- The documents are the same on every machine: fixed title, version `v1`, relative server `/{app}/v1`.
- `clients/` builds `@kiranamart/api-admin`, `@kiranamart/api-customer` and `@kiranamart/api-vendor` from those files and publishes them on merge. Breaking change = new major version. Details: `clients/README.md`.
- Frontends never write API types or fetch calls by hand; they use these clients.
