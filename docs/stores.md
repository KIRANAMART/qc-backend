# Stores module

Cities now; dark stores (KAN-260), service areas and timings (KAN-261) follow. Code: `app/Modules/Stores`, tables in the Postgres schema `stores`. Defaults come from wireframe STR-W1 (KAN-255).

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
- `CurrentStaffScope`: `cityIds()` for list queries (null = every city) and `coversAllCities()`.

### For KAN-260 and KAN-261
Store numbers come from `Application/Cities/CountsCityStores`. Until stores exist `NoStoresYet` answers 0, so no city can go live. Bind the real one in `StoresServiceProvider`. When a store is created, lock its city row first (`lockForUpdate`), so the city code can't change at the same moment.

## Tests
`tests/Feature/Stores/CitiesTest.php`
