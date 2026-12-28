# qc-backend

KiranaMart quick commerce backend: one **Laravel 13** codebase (PHP 8.4) run as three images: `api` (Octane/FrankenPHP), `realtime` (Reverb, later) and `worker` (Horizon queues). PostgreSQL is the database, Redis is cache/queue.

## Commands
| Task | Command |
|---|---|
| Install | `composer install` then `cp .env.example .env && php artisan key:generate` |
| Run (dev) | `php artisan serve` (needs PostgreSQL `qc_backend` and Redis; Docker Compose comes in KAN-44) |
| Migrate | `php artisan migrate` |
| **Tests** | `php artisan test` (Pest; uses PostgreSQL database `qc_test`, see `phpunit.xml`) |
| One test file | `php artisan test tests/Feature/ExampleTest.php` |
| Code style | `vendor/bin/pint` (CI runs `vendor/bin/pint --test`) |
| Static analysis | `vendor/bin/phpstan analyse` (Larastan, level 6 in `phpstan.neon`) |
| Queues | `php artisan horizon` (queues `default`, `outbox`, `media`, `files`); scheduler `php artisan schedule:work` |
| Outbox | `php artisan outbox:dispatch` (send pending events now); see [docs/outbox-and-queues.md](docs/outbox-and-queues.md) |
| Starter categories | `php artisan catalog:seed-categories` (once per environment, safe to run again); see [docs/catalog.md](docs/catalog.md) |
| OpenAPI contract | `php artisan api:openapi` (writes `openapi/*.json`; commit them when an endpoint changes) |
| API clients | `cd clients && pnpm install && pnpm generate && pnpm build && pnpm test` (see `clients/README.md`) |

CI (`.github/workflows/pr-checks.yml`) calls the shared `php-quality.yml@v1` from qc-ci-templates (required check "quality / PHP quality (Pint, Larastan, Pest)"): Pint, Larastan and Pest with coverage on PHP 8.4 + PostGIS 17, then exports OpenAPI per API group as the `openapi` artifact. Run all three before pushing. The job "API clients (generate, build, version check)" builds the typed clients; `release-api-clients.yml` publishes `@kiranamart/api-*` after merge (KAN-46).

Images (KAN-28): the PR job `image / Image (build, scan, sign)` builds the image and fails on CRITICAL vulnerabilities; `.github/workflows/image.yml` pushes to `ghcr.io/kiranamart/qc-backend` on main and `v*` tags (tag = commit SHA), signs it with cosign keyless and attaches the SBOM. Shared workflow: qc-ci-templates `container-image.yml`.

## Architecture rules (modular monolith, doc 04)
- Business code lives in modules: Identity/Auth, Catalog, Inventory, Stores, Pricing and Offers, Cart and Checkout, Orders, Payments and Wallet, Delivery, Partners, Notifications, Support, Reporting. Module folder layout and architecture tests come in KAN-42; follow them once they land.
- A module owns its tables. **No cross-module joins or Eloquent relations across modules.** Talk to another module only through its public interface (service/contract) or internal events.
- API groups per app with URL versioning: `/customer/v1`, `/vendor/v1`, `/admin/v1`, later `/rider/v1`, `/store/v1`, `/partner/v1`. Every endpoint is described in OpenAPI.
- Routes, middleware, rate limits and error format: [docs/api-conventions.md](docs/api-conventions.md) (KAN-72). URL shape `/{app}/v1/{module-prefix}/{resource}`; module endpoints live in `app/Modules/<Module>/Http/routes/{app}_v1.php` with a prefix from `config/api.php`; `RouteConventionTest` enforces it. Errors are problem+json from `App\Http\Api\ProblemRenderer`. Rate limit counters need Redis (`CACHE_LIMITER_STORE`).
- Staff auth (KAN-158): `/admin/v1/auth/*`, guard `auth:staff` (opaque bearer tokens, `identity.staff_sessions`), lockout and refresh-token rotation: [docs/staff-auth.md](docs/staff-auth.md). First user: `php artisan identity:create-staff`.
- Vendor auth + vendor staff (KAN-163): `/vendor/v1/auth/*` and `/vendor/v1/access/staff`, guard `auth:vendor`, roles owner/manager/packer, middleware `vendor.permission:<code>` (403 + 404 for another vendor's records via `BelongsToVendor`). The vendor id always comes from the token: [docs/vendor-auth.md](docs/vendor-auth.md). Owner: `php artisan identity:create-vendor-owner`.
- Stores (KAN-259 to KAN-261): cities under `/admin/v1/stores/cities`, dark stores under `/admin/v1/stores` (location = PostGIS point), per store `service-area`, `timings`, `closures`: [docs/stores.md](docs/stores.md). "Notify me" is `POST /customer/v1/stores/service-requests` (KAN-262). "Do we deliver here, now?" is only `Stores\Contracts\Serviceability\ChecksServiceability` (customer endpoint, cart, checkout); store hours are always Indian time (`OpeningCalendar`). Records of a city or store implement `Identity\Contracts\BelongsToCityOrStore` (404 outside the staff scope); lists filter with `CurrentStaffScope`; `CurrentStaffMember` tells who is signed in.
- Customer addresses (KAN-262): `/customer/v1/addresses`, `{address}` is bound among the signed-in customer's own addresses only (404 for others); delivery is checked on every read: [docs/customer-addresses.md](docs/customer-addresses.md). Map points everywhere: `App\Support\Geo\GeoPoint` + cast `PostgisPoint`.
- Module tables live in their own Postgres schema (`identity.staff_users`); `config/database.php` `search_path` lists every module schema so `migrate:fresh` drops them too.
- Events between modules go through the transactional outbox (KAN-45): `RecordOutboxEvent` inside the DB transaction, consumers extend `IdempotentConsumer`. Never call SQS or another module's listener directly after a write.
- Vendor applications (KAN-314, `app/Modules/Partners`): status changes only through `ApplicationFlow`; rules in [docs/vendor-applications.md](docs/vendor-applications.md).
- Vendors (KAN-315, `app/Modules/Partners`): list, edit, suspend and reactivate for admins, vendor locations read only; rules in [docs/vendors.md](docs/vendors.md). Shared opening hours: `app/Support/OpeningHours`.
- Vendor registration and KYC files (KAN-316, `app/Modules/Partners`): `/vendor/v1/partners/registration/*` and `/application/*`, guard `auth:vendor-applicant` (SMS code, no login yet); the application always comes from the session. Rules of a complete application only in `ApplicationProblems`; files are private, opened only with 5-minute links: [docs/vendor-registration.md](docs/vendor-registration.md).
- Vendor profile and locations (KAN-317, `app/Modules/Partners`): `/vendor/v1/partners/profile` and `/locations`; the signed-in vendor comes from `Http/CurrentVendor`, other modules use `Identity\Contracts\CurrentVendorUser`. The serviceability answer has `vendor_locations`; `serviceable` means our own stores only: [docs/vendor-locations.md](docs/vendor-locations.md).
- Catalog masters (KAN-368, `app/Modules/Catalog`): categories, brands, attributes, tax classes under `/admin/v1/catalog/*`; changes need the scope "All cities" and run in `CatalogTransaction` (one lock). The customer category tree is cached: clear it with `CustomerCategoryCache::clearAfterCommit()`. Rules and 409 codes: [docs/catalog.md](docs/catalog.md).
- Products (KAN-369): `/admin/v1/catalog/products`, saved with pack sizes, answers and images in one `ProductTransaction`; what an active product needs only in `ProductGaps`; events `catalog.product_created/updated.v1`: [docs/products.md](docs/products.md).
- Media library (KAN-369): `/admin/v1/catalog/media`, signed upload, then `ResizeImage` on Horizon queue `media` (needs PHP `gd` + `exif`): [docs/media-library.md](docs/media-library.md). Point to an image by id; addresses only from `ImageFiles::urls()`.
- Product requests of vendors (KAN-406): `/admin/v1/catalog/product-requests`, approve, merge or reject exactly once through `DecideRequest`; vendor listings only through `LinkVendorListings`: [docs/product-requests.md](docs/product-requests.md).
- Vendor listings and own product requests (KAN-371): `/vendor/v1/catalog/*`; the status of a listing is worked out only in `ListingQuery`, never stored; who sells what at a place only through `Catalog\Contracts\Listings\FindsOffers`; Pricing, Inventory and Orders bind the contracts in the same folder: [docs/vendor-listings.md](docs/vendor-listings.md).
- Shop pages (KAN-372): `/customer/v1/catalog/home`, `/categories/{slug}/products`, `/products/{product}`; the place comes in the header `X-Delivery-Location` (never in a URL), through `FindsShopPlace`; own prices and stock through `Catalog\Contracts\StoreGoods` (stock from Inventory): [docs/shop.md](docs/shop.md).
- Search (KAN-373): `/customer/v1/catalog/search`, `/search/suggestions`, `/search/popular`; PostgreSQL full-text + `pg_trgm`, index written by `IndexProducts` with every product event; word lists in `config/catalog-search.php`, then `php artisan catalog:refresh-search`: [docs/search.md](docs/search.md).
- Import and export (KAN-407): `/admin/v1/catalog/imports`, `/exports`, CSV, `RunFileJob` on Horizon queue `files`; it runs the product form for each product, so new product rules need no change here, a new product field needs a column in `ProductColumns`. Work in a job in the name of staff: `Identity\Contracts\ActsAsStaff`: [docs/catalog-files.md](docs/catalog-files.md).
- Prices (KAN-441, `app/Modules/Pricing`): `/admin/v1/pricing/*` and `/vendor/v1/pricing/*`; which price a store has is decided only in `DecidePrice`, prices are saved only through `WriteStorePrices` / `WriteVendorPrices` (history + event `pricing.price_changed.v1` in the same transaction); the shop reads them through the Catalog contracts, and `RecordPriceChanges` clears its lists (`Catalog\Contracts\StoreGoods\ClearsShopLists`, KAN-449): [docs/pricing.md](docs/pricing.md).
- Fees, commission and cash on delivery (KAN-442, same module): store wins over city over default only in `FeeBook`; every change goes through `RecordSettingChange` (history + audit log + cache clear); other modules ask through `Pricing\Contracts\Commission` and `Pricing\Contracts\Cod`: [docs/fees-and-commission.md](docs/fees-and-commission.md).
- Coupons (KAN-443, same module): `/admin/v1/pricing/coupons` and `/customer/v1/pricing/coupons`; whether a coupon works is decided only in `CouponTerms`; Orders take and give back a use through `Pricing\Contracts\Coupons\ReserveCoupon` (inside the DB transaction of the order, row lock) and `ReleaseCoupon`: [docs/coupons.md](docs/coupons.md).
- The bill (KAN-444, same module): every amount of a cart, checkout or order is worked out only in `BillCalculator`, behind `Pricing\Contracts\Quotes\QuotePrices`; `HoldsPrices` keeps a bill 10 minutes for the checkout (Redis); customer endpoints `/customer/v1/pricing/prices` and `/quotes`: [docs/quotes.md](docs/quotes.md).
- Stock of our stores (KAN-500, `app/Modules/Inventory`): `/admin/v1/inventory/*`; on hand and reserved are written only by `ChangeStock` (row lock through `LockStock`, movement + event `inventory.stock_changed.v1` in the same transaction), the ledger is append-only and always sums up to on hand; counts add the difference, never overwrite; `ExpectedOnShelf` is the only place that depends on when an order leaves the shelf: [docs/stock.md](docs/stock.md).
- Suppliers, purchase orders, goods receipts and batches (KAN-501, same module): `/admin/v1/inventory/suppliers`, `/purchase-orders`, `/goods-receipts`, `/batches`; status steps only in `PurchaseOrderStatus::next()`, goods come in only through `FinishReceipt` (one ledger line per batch, buying cost through `Pricing\Contracts\Costs\TakesInGoods`); batch order only in `StockBatch::firstOut()`, last day to sell only in `SellUntil`; `inventory:block-expired` runs every night: [docs/purchasing.md](docs/purchasing.md).
- Stock of vendors (KAN-502, same module): `/vendor/v1/inventory/*`; same items, ledger and event, an item has a `store_id` or a `location_id`. What a vendor says is saved only by `WriteVendorStock`, with the listings and items locked by `LockVendorListings`; the status only in `ListingStock::status()`. CSV files on queue `files`, one per vendor at a time: [docs/vendor-stock.md](docs/vendor-stock.md).
- Stock for the shop and orders (KAN-503, same module): other modules check, reserve, commit, pack and release pieces only through `Inventory\Contracts\Stock`, inside the DB transaction of the order; `HoldPieces` is the only place that decides whether an order gets its pieces, stock leaves only in `PackReservation`. Customers see `/customer/v1/inventory/availability` and "Notify me" (`/stock-alerts`); the restock event is `inventory.back_in_stock.v1`: [docs/availability.md](docs/availability.md).
- Payments and Orders are critical modules: write tests first, keep money in integer paise, make webhook handlers idempotent.
- Follow SOLID; keep controllers thin (validate with Form Requests, delegate to actions/services).

## Coding standards
- PSR-12 via Pint (Laravel preset). Strict types in new files. Typed properties and return types everywhere (Larastan must pass).
- Tests: Pest. Feature tests for every endpoint, unit tests for business rules.
- Config through `config/*.php` and env vars only; never read `env()` outside config files.

## How we work (all KiranaMart repos)
- Every change starts from a Jira ticket in project **KAN** (kiranamartshop.atlassian.net).
- Branch: `KAN-123-short-name` from `main`. PR title (= squash commit) is a conventional commit with the key as scope: `feat(KAN-123): ...`, `fix(KAN-123): ...` (KAN-21).
- Releases (KAN-21): after a feat/fix merge, release-please opens `chore(main): release X.Y.Z`; merging it tags `vX.Y.Z` and updates `CHANGELOG.md`. Never edit versions or tags by hand.
- Never push to `main`. Open a PR and fill the template: paste the Jira acceptance criteria the bot posts, tick only what is really done, tick the Definition of Done.
- PR checks that must be green: Jira key in branch/title, Jira acceptance criteria ticked, Definition of Done ticked, secret scan (gitleaks), plus this repo's own quality job.
- Rules: [CONTRIBUTING.md](CONTRIBUTING.md) and the [working agreement](https://github.com/KIRANAMART/qc-ci-templates/blob/main/WORKING_AGREEMENT.md).

## Design docs (source of truth for requirements)
| Doc | Link |
|---|---|
| 01 BRD | https://claude.ai/artifact/JTCgwKczSLmZze9zcMJ43w |
| 02 Questionnaire and decision register | https://claude.ai/artifact/R8cbQzzZYrVgCoAWe9CrpC |
| 03 SRS | https://claude.ai/artifact/6rgPpw854w5VnDjYR7HTc4 |
| 04 Solution architecture HLD/LLD | https://claude.ai/artifact/1MQMzWm4Z4xTzq8EPTjha4 |
| 05 App architecture web and mobile | https://claude.ai/artifact/HMGKFegPAH3rUNrb1WpBnM |
| 06 DB design and ERD | https://claude.ai/artifact/79VxMBMY1ZtptHvjjP1XgG |
| 07 API and integration contracts | https://claude.ai/artifact/SrZXjdhHknnDG26tfYYETu |
| 08 Business workflows and state machines | https://claude.ai/artifact/NW66Hq5jYQi6ZNrWCbZSsp |
| 09 Security and privacy | https://claude.ai/artifact/9VoP5hiviHzfj2SzLc8iim |
| 10 DevOps and deployment | https://claude.ai/artifact/Hf4o6Vg9S92mU7pN2972Nd |
| 11 Roadmap and milestones | https://claude.ai/artifact/PvrnXChC1ZoqnMXayCXooi |
| 12 Claude Code skills and plugins | https://claude.ai/artifact/Jgd5AU6LWepc7fUMK91z93 |
| 13 Admin web modules and theme | https://claude.ai/artifact/7Y8944sJj8UgRVEte1MGqF |
| 14 Sprint 0 kickoff plan | https://claude.ai/artifact/Bq1ZFCtqpp8H64za8uCxFi |

## Never do
- **This repo is public.** Never commit secrets, API keys, tokens, passwords, `.env` files or customer data. Secrets live in AWS Secrets Manager; local values go in `.env` (git-ignored).
- Never push to `main`, force-push shared branches, or merge without green checks and a review.
- Never edit generated code by hand (generated API clients, lockfiles except through the package manager).
- Never disable, skip or delete a test or check to make CI pass. Fix the cause.
- Never add a dependency without saying why in the PR.
