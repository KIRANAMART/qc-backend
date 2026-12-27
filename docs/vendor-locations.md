# The vendor's own profile and locations (KAN-317)

What an approved vendor sees and changes in the vendor portal, and how customers get to its locations. Code: `app/Modules/Partners` (`Application/Profile`, `Application/Locations`). Our staff's side is in [vendors.md](vendors.md). Defaults come from the wireframes VND-W3 and VND-W4.

## Endpoints (`/vendor/v1/partners`, guard `auth:vendor`)

| Method and path | Permission | Who | Notes |
|---|---|---|---|
| `GET /profile` | `profile.view` | owner, manager | owner login and bank account are null for a manager; the account number is always masked |
| `PATCH /profile` | `profile.manage` | owner | shop name, shop phone, shop email + `version` |
| `GET /locations` | `locations.view` | owner, manager | all of them, A to Z; `meta.limit` = 20 |
| `POST /locations` | `locations.manage` | owner | the whole form, 201 |
| `GET /locations/{id}` | `locations.view` | owner, manager | |
| `PATCH /locations/{id}` | `locations.manage` | owner | the whole form + `version` |
| `DELETE /locations/{id}` | `locations.manage` | owner | 204 |
| `POST /locations/{id}/switch-on`, `/switch-off` | `locations.switch` | owner, manager | start or stop new orders; twice is fine |

A packer gets 403. The vendor always comes from the token. A location of another vendor is a 404 on every route (`BelongsToVendor`).

**Read only for the vendor:** legal name, tax numbers, licences, bank, owner, what it sells, delivery mode. These were checked with documents or belong to our staff. There is no way yet to send a renewed licence or a new bank account.

## Location rules

- **Name:** unique within the vendor, ignoring case. **Pin:** within 50 km of the centre of the vendor's city (`CitySummary::reaches`). A pin that was not moved stays valid.
- **Setup:** address and pin are enough to save. Hours, radius and delivery time can follow. The status is worked out, not stored: `setup`, `closed`, `open`.
- **Delivery area:** a circle around the pin, 0.5 to 10 km in steps of 0.1, with a delivery time of 15 to 120 minutes in steps of 5. Both or neither.
- **Hours and closed days:** same rules as our dark stores (`WeeklyHoursInput`, `ClosedDaysInput` in `app/Support/OpeningHours`). `closures` is the full list of running and planned ones: a missing one is removed, past ones stay in the table.
- **Switch:** a new location is off. It can be switched on after setup. While it is on, hours and area can't be emptied. The switch does not change `version`.
- **`dark_store_stock` vendors** save only address, contact and pin. When our staff move a vendor to this mode, all its locations are switched off, so going back does not start orders by surprise.
- Changes apply to new orders at once; open orders go on.
- Every write locks the vendor row first, then the location.

## Error codes (409)

| Code | When |
|---|---|
| `VENDOR_VERSION_CONFLICT` | the profile changed since you loaded it |
| `LOCATION_VERSION_CONFLICT` | the location changed since you loaded it |
| `LOCATION_LIMIT_REACHED` | already 20 locations |
| `LOCATION_NOT_READY` | switch on before setup is done |
| `LOCATION_TAKES_NO_ORDERS` | switch with stock in our dark stores |
| `LOCATION_SWITCHED_ON` | remove while it takes orders |
| `LOCATION_HAS_OPEN_ORDERS` | remove while orders are open (`open_orders`) |

## Serviceability

The Stores module asks `Stores\Contracts\Serviceability\FindsVendorLocations`; `FindDeliveringLocations` answers. A location is in `vendor_locations` when its circle covers the point (edge included), it is switched on and set up, the vendor is active and delivers from its own shops, and its city is live. Outside its hours it is still in the list with `open_now: false`. Details: [stores.md](stores.md#serviceability-kan-261).

## History and audit

- Vendor history (admin vendor page): `edited`, `location_added`, `location_edited`, `location_removed`, with `by_vendor: true`. The switch is not in the history, it would fill it.
- Audit: `vendor.updated`, `vendor_location.created|updated|removed|switched_on|switched_off`, with `changed_by_vendor_user`.

## For later tickets

- **Orders (KAN-86):** `CountsOpenVendorOrders` got `byLocation()`; it blocks removing a location.
- **Removing a location** also removes what other modules keep for it, in the same transaction: tag a class with `Contracts\CleansUpRemovedLocation`. Catalog removes the listings there (KAN-371).
- **Inventory (KAN-84):** delete or move the stock that way; the row is really deleted.
- **Catalog and cart (KAN-82, KAN-85):** use `Serviceability::$vendorLocations`. `serviceable` speaks only about our own stores. Check again at checkout.

Tests: `tests/Feature/Partners/OwnProfileTest.php`, `OwnLocationsTest.php`, `VendorServiceabilityTest.php`.
