# Stores module

Cities and dark stores; service areas and timings (KAN-261) follow. Code: `app/Modules/Stores`, tables in the Postgres schema `stores`. Defaults come from the wireframes STR-W1 (KAN-255) and STR-W2 (KAN-256).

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
- **Location**: `geography(Point, 4326)`, GiST index, distances in metres. In PHP it is a `GeoPoint` (cast `PostgisPoint`). Longitude is x, latitude is y. The pin must be within 50 km of the city centre; a pin that was not moved is not checked again.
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

### For later tickets
- **KAN-261**: bind a real `Application/Stores/FindsStoreSetup` in `StoresServiceProvider` instead of `NoStoreSetupYet`. Until then no store can open and no city can go live.
- **Orders module**: lock `type` after the first order of a store, and show the number of orders in progress in the close dialog.

## Tests
`tests/Feature/Stores/CitiesTest.php`, `DarkStoresTest.php`, `tests/Unit/Stores/GeoPointTest.php`. `Tests\Fakes\FakeStoreSetup` gives stores a service area and timings.
