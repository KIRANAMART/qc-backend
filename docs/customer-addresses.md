# Customer addresses (KAN-262)

Address book of a signed-in customer, for the location picker and checkout. Code: Identity module (`Application/CustomerAddresses`), table `identity.customer_addresses` (doc 06). Defaults come from wireframe STR-W4 (KAN-258).

| Method and path (`/customer/v1`) | Notes |
|---|---|
| `GET /addresses` | default first, then last used, then newest; `meta.limit` = 10; no pages |
| `POST /addresses` | 201; the first one becomes the default; 409 `ADDRESS_LIMIT_REACHED` at 10 |
| `GET /addresses/{address}` | |
| `PATCH /addresses/{address}` | send every field of the form |
| `DELETE /addresses/{address}` | 204; when it was the default, the first of the list order takes over |
| `POST /addresses/{address}/make-default` | |
| `POST /addresses/{address}/use` | chosen in the picker or at checkout: sets `last_used_at` |

All need `auth:customer`.

## Fields
| Field | Rule |
|---|---|
| `label`, `custom_label` | `home`, `work`, `other`; other needs a name of 2 to 20 characters |
| `house` | flat, house or floor, up to 60 |
| `building_street` | 2 to 100 |
| `landmark` | optional, up to 100 |
| `area`, `city`, `pincode` | from the pin, not typed. `city` may be null, `pincode` has 6 digits |
| `latitude`, `longitude` | the pin, inside India |
| `receiver_name`, `receiver_phone` | 2 to 60 characters; Indian mobile, no OTP |
| `is_default` | true makes it the default; false changes nothing |

## Rules
- **Only your own**: `{address}` is looked up among the addresses of the signed-in customer (`IdentityServiceProvider`), so the address of someone else answers the same 404 as an unknown id, on every route. The owner always comes from the token.
- **One default** as long as there is an address: writes hold the customer row (`AddressBook::change`), and a partial unique index allows only one.
- **Delivery** in every response is checked at that moment with `ChecksServiceability`, with the same fields as `stores/serviceability/check`. The result of the last save is also in the table (`store_id`, `city_id`, `not_serviceable_reason`, `serviceability_checked_at`), only for reports: areas and hours change. Checkout must check again.
- A place we do not deliver to can be saved. It works by itself once a store covers it.
- **Delete removes the row** (personal data). Orders keep their own copy of the address.

Tests: `tests/Feature/Identity/CustomerAddressesTest.php`; the dataset `address routes` runs the "someone else" test on every route with an id, and a test fails when a new route is missing from it.
