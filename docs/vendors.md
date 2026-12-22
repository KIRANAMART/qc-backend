# Vendors and vendor locations for admins (KAN-315)

What our staff see and change after a vendor was approved ([vendor-applications.md](vendor-applications.md)). Code: `app/Modules/Partners` (`Application/Vendors`), tables in the Postgres schema `partners`. Defaults come from the wireframe VND-W2 (KAN-311).

## Endpoints (`/admin/v1`)

| Method and path | Permission | Notes |
|---|---|---|
| `GET /partners/vendors` | `partners.vendors.view` | `search` (shop or legal name, VN number, full owner mobile), `city_id`, `delivery_mode`, `status`, `sort` (`name`, `locations`, `joined`), `direction`, `page`, `per_page` |
| `GET /partners/vendors/{id}` | `partners.vendors.view` | the vendor page; audit entry when private details are shown in full |
| `PATCH /partners/vendors/{id}` | `partners.vendors.edit` | the whole edit form + `version` |
| `POST /partners/vendors/{id}/suspend` | `partners.vendors.approve` | `reason`, `note` (staff only; required for `other`) |
| `POST /partners/vendors/{id}/reactivate` | `partners.vendors.approve` | `note` optional |
| `POST /partners/vendors/{id}/resend-owner-invite` | `partners.vendors.edit` | only for an owner who never set a password |
| `POST /partners/vendors/{id}/reveal-bank-account` | `partners.onboarding.approve` | full account number, writes an audit entry |
| `GET /partners/vendors/{id}/staff` | `partners.vendors.view` | read only, mobiles always masked |
| `GET /partners/vendors/{id}/locations` | `partners.vendor-locations.view` | read only, with hours and delivery area |

There is no create (vendors come from approved applications) and no delete.

**Scope:** a city head sees and changes only vendors of their own city; any other vendor is a 404. Without `partners.onboarding.approve`, tax, licence, bank and owner details are masked (`private_masked`). The shop contact is not masked, because the edit form needs it; right after the approval it is the owner's mobile and email.

## Suspend and reactivate

- At once, in one transaction: status, all vendor sessions ended (`Identity\Contracts\EndsVendorSessions`), history, audit and the event `partners.vendor_suspended.v1`. Login and refresh answer 403 `VENDOR_SUSPENDED`, old tokens 401 (`VendorPortalAccess`).
- The owner gets an SMS and email with the reason, never the note. They go to the owner's login mobile, not to the shop contact.
- **Orders already placed are not cancelled.** The vendor can't work on them any more, so our staff finish or cancel them. This is a default that is still to be confirmed.
- Reactivate (`partners.vendor_reactivated.v1`) brings everything back: old passwords work, locations keep their switch. An ended licence does not block it.
- The row lock lets only one of two people win; the other gets a 409.

## Edit

Shop name, what it sells, shop contact, delivery mode. Everything else was checked with documents. A suspended vendor can be edited.

- Shop name: unique in the city, ignoring case. Checked here only; approving an application does not check it yet.
- `basic_medicines` needs a drug licence that has not ended, food an FSSAI licence. Only checked for what is added.
- The delivery mode changes only when no order is open. The owner gets an SMS and email. A change to `dark_store_stock` switches all locations off.

## Error codes (409)

| Code | When |
|---|---|
| `VENDOR_ALREADY_SUSPENDED`, `VENDOR_NOT_SUSPENDED` | someone was first; `detail` has the name |
| `VENDOR_HAS_OPEN_ORDERS` | delivery mode change while orders are open |
| `VENDOR_VERSION_CONFLICT` | someone else saved the vendor since you loaded it |
| `VENDOR_OWNER_NOT_INVITED` | new link for an owner who has a password, or no owner |
| `VENDOR_SUSPENDED` | new link while the vendor is suspended |

## Locations

- `partners.vendor_locations`: address, pin, contact, the vendor's switch, one radius (km), delivery minutes, weekly hours. `vendor_location_closures`: closed days.
- The status is worked out, not stored (`VendorLocation::status`): `setup` when hours, radius or delivery time are missing, else `open` or `closed` by the switch.
- For `dark_store_stock` the status, hours and area are null: the areas of our dark stores apply.
- `attention` in the list is one hint, most urgent first (`VendorAttention`): suspended, licence ended, licence ends within 30 days, no location, none open, some not open.

## For later tickets

- **KAN-317 (done):** the vendor writes its own profile and locations: [vendor-locations.md](vendor-locations.md).
- **Catalog (KAN-82):** hide the products of a vendor on `partners.vendor_suspended.v1`, show them again on `partners.vendor_reactivated.v1`. There are no products yet, so nothing is hidden today.
- **Orders (KAN-86):** bind `Partners\Contracts\CountsOpenVendorOrders`. Until then `open_orders` is 0. It also counts for each location (`byLocation`).
- **KAN-319:** `open_orders`, `licence_ends_on` and `suspension` feed the dialogs. `history` starts after the approval and has the vendor's own changes too (`by_vendor`, `location_name`); `approved_at` and `approved_by_name` are its last line.

Tests: `tests/Feature/Partners/VendorsTest.php`, `SuspendVendorTest.php`, `VendorLocationsTest.php`.
