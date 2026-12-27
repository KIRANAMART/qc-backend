# Stores module

Cities, dark stores, service areas, timings and the serviceability check. Code: `app/Modules/Stores`, tables in the Postgres schema `stores`. Defaults come from the wireframes STR-W1 to STR-W4 (KAN-255 to KAN-258).

## Cities (KAN-259)

| Method and path (`/admin/v1`) | Permission | Notes |
|---|---|---|
| `GET /stores/cities` | `stores.cities.view` | `search` (name, state, code), `status`, `sort` (`name`, `status`, `updated_at`), `direction`, `page`, `per_page` |
| `POST /stores/cities` | `stores.cities.create` + "All cities" scope | always starts as `coming_soon` |
| `GET /stores/cities/{city}` | `stores.cities.view` | |
| `PATCH /stores/cities/{city}` | `stores.cities.edit` | every field of the form + `status` + `version` |

- **Status**: `coming_soon` or `live`. Going live needs one store that is ready (open, with a service area and timings), else 409 `CITY_NOT_READY`. Switching back is always allowed.
- **Unique**: the name inside its state (ignoring case), the code everywhere. Checked first, and by unique indexes when two people save at once. Both give 400 `VALIDATION_FAILED` on the field.
- **Code**: 3 capital letters, used in store codes (`BLR-01`). Locked once the city has a store: 409 `CITY_CODE_LOCKED`.
- **Version**: send back the `version` you loaded. If someone changed the city since, the answer is 409 `CITY_VERSION_CONFLICT`.
- **Expected launch**: today or later (Indian time); an old date that is not touched does not block an edit.
- **City heads** in the response are read from staff users (active, role `city_head`, city in their scope).
- **No delete** in Release 1. Every create and change writes an audit entry (`city.created`, `city.updated`) with the city id, so the city's own head can read it.

### Scope
A city head sees and edits only their own cities (404 for others) and gets 403 on create, although the role holds `stores.cities.create`. Staff limited to single stores see no cities.

Other modules use the Identity contracts for this:
- `BelongsToCityOrStore` on a model: `staff.permission` answers 404 when the bound record is outside the scope.
- `CurrentStaffScope`: `cityIds()` for list queries (null = every city), `storeIds()` for staff limited to single stores (null = not limited) and `coversAllCities()`.
- `CurrentStaffMember`: id and name of who makes the change, and `can('<permission>')` for single fields.

Store numbers in the response come from `Application/Cities/CountDarkStores` (total, open, ready = open + service area + timings).

## Dark stores (KAN-260)

| Method and path (`/admin/v1`) | Permission | Notes |
|---|---|---|
| `GET /stores` | `stores.list.view` | `search` (name, code, start of pincode), `city_id`, `type`, `status`, `sort` (`name`, `city`, `status`), `direction`, `page`, `per_page`; `meta.status_counts` counts all matching stores |
| `POST /stores` | `stores.list.create` + a whole city in scope | starts in `setup` |
| `GET /stores/{store}` | `stores.list.view` | with the last 3 open / close changes |
| `PATCH /stores/{store}` | `stores.list.edit` | every field of the form + `version`; not the city, code or status |
| `POST /stores/{store}/open` | `stores.timings.edit` | no body |
| `POST /stores/{store}/close` | `stores.timings.edit` | `reason`, `note` (required for `other`) |

- **Tables**: `stores.dark_stores` and `stores.store_status_changes` (append-only, one row per use of the switch).
- **Code**: city code + next number (`BLR-07`), given on create, never changed or reused. `CreateStore` locks the city row, so two new stores can't get the same number and the city code can't change meanwhile.
- **Location**: `geography(Point, 4326)`, GiST index, distances in metres. In PHP it is a `GeoPoint` (cast `App\Support\Geo\PostgisPoint`). Longitude is x, latitude is y. The pin must be within 50 km of the city centre; a pin that was not moved is not checked again.
- **Unique**: the name inside its city, ignoring case (400 on `name`, the message has the code of the other store).
- **Status**: `setup` (never opened), `open`, `closed`. Only the switch changes it, timings never do.
  - Open needs a service area and timings, else 409 `STORE_NOT_READY`. Already open: 409 `STORE_ALREADY_OPEN`.
  - Close needs a reason. Already closed: 409 `STORE_ALREADY_CLOSED`. Never opened: 409 `STORE_NOT_OPEN`.
  - It does not raise `version`, so an edit form that is open at the same time stays valid.
- **Event**: `stores.store_status_changed.v1` (`Contracts/Events/StoreStatusChanged`) through the outbox, in the same transaction. The staff note is not in it.
- **Audit**: `store.created`, `store.updated`, `store.opened`, `store.closed` with city and store id.
- **Version**: 409 `STORE_VERSION_CONFLICT` when someone else saved first.
- **Phone and email**: masked in the list, and on the store page for staff who can neither edit the store nor open and close it (`contact_masked`).
- **No delete** in Release 1.

Scope: platform staff see every store, a city head the stores of their cities, a store manager their own stores (`CurrentStaffScope::storeIds()`), 404 for others. The system role `store_manager` got `stores.list.view`.

## Service areas (KAN-261)

| Method and path (`/admin/v1`) | Permission | Notes |
|---|---|---|
| `GET /stores/{store}/service-area` | `stores.area.view` | the saved area (or null) and `neighbours`: areas of the other stores in the city, and of another city within 10 km |
| `PUT /stores/{store}/service-area` | `stores.area.edit` | `mode` `radius` (`radius_km` 0.5 to 10, steps of 0.1) or `shape` (`points`, 3 to 100), `version` (null the first time) |

- **One area per store**, table `stores.service_areas`, column `boundary` (`geometry(Polygon, 4326)`, GiST index). A circle is saved as a polygon with 64 corners, so the lookup and the overlap check know one kind of area.
- **Shape rules** (400 on `points`): lines do not cross, the store pin is inside, every point within 10 km of the store.
- **Overlap** with any other store, also closed ones and ones in setup: 409 `SERVICE_AREA_OVERLAP` with `overlaps` (`store_id`, `code`, `name`, `area_km2`). Touching borders are fine: points are rounded to 10 cm, so an overlap counts once it is wider than about 1 metre.
- Saves wait for each other (advisory lock), so two new areas can't overlap by being saved at the same moment.
- **Moving the pin** of a store leaves the area where it is; `store_moved` is true until the area is saved again. A radius is then drawn around the new pin.
- An area is replaced, never removed. 409 `SERVICE_AREA_VERSION_CONFLICT` when someone else saved first. Audit: `store.service_area_saved` with the old and new area.
- The system role `store_manager` has no `stores.area.*`.

## Timings (KAN-261)

| Method and path (`/admin/v1`) | Permission | Notes |
|---|---|---|
| `GET /stores/{store}/timings` | `stores.timings.view` | `hours`, running and planned `closures`, and `now` (within the hours, taking orders, closes at, opens at) |
| `PUT /stores/{store}/timings` | `stores.timings.edit` | all seven `days` + `version` (null the first time) |
| `POST /stores/{store}/closures` | `stores.timings.edit` | `name`, `starts_on`, `ends_on` |
| `PATCH /stores/{store}/closures/{closure}` | `stores.timings.edit` | the same fields + `version` |
| `DELETE /stores/{store}/closures/{closure}` | `stores.timings.edit` | a running closure ends now |

- **Hours**: one period per weekday (1 = Monday), steps of 15 minutes, closing later than opening. `00:00` as closing time = midnight at the end of that day. `all_day` = 24 hours. At least one day open. No hours past midnight; end at 00:00 and start the next day at 00:00, that runs through.
- **Closures**: whole days, last day included, from today to 365 days ahead, at most 30 days long, 50 planned per store, no shared days (400 on `starts_on`). A closure that is over can't change (409 `CLOSURE_IS_OVER`).
- **Indian time** always: `App\Support\OpeningHours\OpeningCalendar` (shared with vendor locations) turns hours + closures into "open now" and "opens next at". The server clock stays UTC.
- Timings never change the open / close switch of the store.
- Conflicts: 409 `TIMINGS_VERSION_CONFLICT`, `CLOSURE_VERSION_CONFLICT`, `CLOSURE_LIMIT_REACHED`. Audit: `store.hours_saved`, `store.closure_added`, `store.closure_updated`, `store.closure_removed`.

## Serviceability (KAN-261)

`POST /customer/v1/stores/serviceability/check` with `latitude`, `longitude`; no login. Always 200:

| `serviceable` | `reason` | When | Also filled |
|---|---|---|---|
| true | null | area covers the point, city live, store switched on, within the hours, no closure today | `store`, `city`, `eta_minutes` |
| false | `closed` | the area covers the point, but the store takes no orders now | `store`, `city`, `next_opening_at` (null when staff switched it off), `closure_name` |
| false | `coming_soon` | the nearest city within 50 km is not live yet | `city` with `expected_launch_month` |
| false | `outside` | everything else, also a store that never opened | `city` when one is near |

- These fields speak only about our own stores. `vendor_locations` lists the vendors that deliver to the point too, also when `serviceable` is false (KAN-317): `id`, `vendor_id`, `shop_name`, `open_now`, `eta_minutes`, `next_opening_at`, `closure_name`; open now first, then the nearest. Only in live cities. The Partners module answers through `FindsVendorLocations`: [vendor-locations.md](vendor-locations.md).
- Other modules (Cart, Orders) use the contract `Stores\Contracts\Serviceability\ChecksServiceability`. Check again at checkout.
- Pages that also work without a place (home, category, product) use `FindsShopPlace`: [shop.md](shop.md).
- `eta_minutes` is the promise for own stores: `STORES_DELIVERY_MINUTES` (default 15, `config/stores.php`).
- It is a POST so the exact location of a customer never lands in a URL or access log. Sentry gets no request bodies either (`config/sentry.php`).
- A test with 500 stores keeps the median under 50 ms.

## Service requests, "Notify me" (KAN-262)

`POST /customer/v1/stores/service-requests` with `phone`, `latitude`, `longitude`, `area`, `city` (or null), `pincode` and `consent_text` (the words next to the button). No login, 5 per hour per IP address (`throttle:service-requests`).

- Table `stores.service_requests`, one row per mobile and pincode. Asking again renews the consent text and the 12 months.
- A place that a store delivers to, also one that is closed now: 409 `PLACE_ALREADY_SERVED`.
- `already_requested` is true only for a signed-in customer with that verified mobile (`Identity\Contracts\CurrentCustomer`). Guests always get false, so nobody can test whether a number is known.
- `model:prune` deletes numbers after 12 months (daily, `routes/console.php`).
- Not built: sending the SMS and deleting the number after it, and an admin list. Find who waits inside a new area with `ST_Covers(boundary, location::geometry)`.

## City names for other modules (KAN-314)

`Stores\Contracts\Cities\FindsCities::byIds()` gives name, state and GST state code for city ids that another module holds (vendor applications).

### For later tickets
- **Orders module**: lock `type` after the first order of a store, and show the number of orders in progress in the close, timings and closure dialogs.
- **Service area screen**: count the saved addresses (`identity.customer_addresses.location`) that a smaller area leaves out, for the "Make the area smaller?" dialog. Needs an Identity contract and a preview endpoint; not built yet.

## Tests
`tests/Feature/Stores/` (`CitiesTest`, `DarkStoresTest`, `ServiceAreaTest`, `TimingsTest`, `ServiceabilityTest`, `ServiceRequestsTest`), `tests/Unit/Stores/`. Shared helpers: `tests/Support/stores.php`. `DarkStore::factory()->open()->servingWithin(3)->openDaily()` makes a store that takes orders; `Tests\Fakes\FakeStoreSetup` only fakes the setup steps.
