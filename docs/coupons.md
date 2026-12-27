# Coupons (KAN-443, with KAN-476 to KAN-478)

Coupons that staff make on the screens of KAN-447 and customers use in the cart. Code: `app/Modules/Pricing` (`Domain/Coupons`, `Application/Coupons`, `Contracts/Coupons`). All money is integer paise **with GST**. Not here: the bill ([quotes.md](quotes.md)) and placing orders (KAN-86).

## A coupon

| Value | Rule |
|---|---|
| `code` | 4 to 15 letters and numbers, in capitals; one coupon per code |
| `type` | `flat`: `amount_paise` ₹1 to ₹5,000, less than the minimum. `percent`: 1 to 90 with `max_discount_paise` ₹1 to ₹5,000 |
| `min_order_paise` | ₹0 to ₹50,000, of the item total before the coupon and without fees |
| `starts_at`, `ends_at` | to the minute, with a time zone; `ends_at` is the last second it works; at most 1 year |
| `total_limit` | orders of all customers, 1 to 10,00,000, null = no limit |
| `per_customer_limit` | orders of each customer, 1 to 10, null = no limit |
| `scope_type`, `place_ids` | all cities, 1 to 50 cities, or 1 to 50 stores |
| `is_listed` | false = only for people who know the code |

**Discount:** a percentage is rounded down to whole rupees, then the maximum counts (20% of ₹327 = ₹65). It never lowers fees. A percentage coupon always needs an item total that gives at least ₹1, so nobody loses a use for ₹0.

**Not confirmed:** KiranaMart pays every coupon, also on vendor goods; coupons count for medicines too; there is no coupon for first orders only; at most 90%.

## Does it work?

Only `Domain\Coupons\CouponTerms` decides, for the cart, the bill and the order. The first rule that fails gives the reason:

1. `COUPON_NOT_FOUND`, 2. `COUPON_INACTIVE` (switched off), 3. `COUPON_NOT_STARTED`, 4. `COUPON_EXPIRED`, 5. `COUPON_NOT_HERE`, 6. `COUPON_USED_UP`, 7. `COUPON_ALREADY_USED`, 8. `COUPON_MIN_ORDER`

## Uses

- `ReserveCoupon` (for Orders) runs **inside the DB transaction of the order**. It locks the row of the coupon, checks every rule again and takes one use. Orders with the same coupon wait for each other, so neither limit can be passed. Call it as late as possible in the transaction. A CHECK in the database is the second guard for the total.
- A refusal is a 409 with one of the codes above (`CouponRefused`). Let it roll back the order.
- `ReleaseCoupon` gives the use back when the whole order is cancelled or was never paid. An ended coupon stays ended.
- Both are safe to call twice for the same order.
- A use does not change `version` or `changed_at` of the coupon.

## Endpoints, `/admin/v1/pricing/coupons`

| Method and path | Permission |
|---|---|
| `GET /`, `GET /{coupon}`, `/{coupon}/history`, `/{coupon}/uses`, `GET /report` | `pricing.coupons.view` |
| `POST /` | `pricing.coupons.create` |
| `PATCH /{coupon}`, `POST /{coupon}/switch-off`, `/{coupon}/switch-on` | `pricing.coupons.edit` |
| `DELETE /{coupon}` | `pricing.coupons.delete` |

**Scope:** coupons for all cities are seen by everybody and changed with "All cities" (else 403). Those of cities and stores are seen by staff of one of the places (else 404) and changed by staff who look after all of them. The report and the uses show city heads only orders of their own cities; `used_count` and `discount_given_paise` of a coupon are always of all cities.

**After the first use** the code, discount, minimum and start are locked, also when that order was cancelled. Limits, end, places, `is_listed` and the note stay open; the total can't go below the uses so far.

**Every change** writes, in one transaction, a line in `pricing.coupon_history` (append-only, a database trigger refuses changes) and an entry in the audit log. Send the `version` you loaded.

**Report and uses:** Indian days, default the last 30, at most 90. Amounts are without cancelled orders. Names are shortened and mobile numbers masked.

| 409 code | When |
|---|---|
| `COUPON_VERSION_CONFLICT` | somebody else was faster; `changed_by` says who |
| `COUPON_OFFER_LOCKED` | a locked value would change after the first use |
| `COUPON_HAS_USES` | delete after the first use |
| `COUPON_ENDED`, `COUPON_LIMIT_REACHED` | switch on, but nobody could use it |

## Endpoints, `/customer/v1/pricing/coupons` (no login needed)

- `GET /?item_total_paise=`: what works now, the largest saving first, then what only needs a bigger cart. At most 20 (`pricing.coupons.list_max`).
- `POST /check` with `code` and `item_total_paise`: always 200 with `works`, `saving_paise` and `problem`.

The place comes in the header `X-Delivery-Location`; without it the main store counts. The item total of the app is only for showing: the order uses the total of the server. The limit for each customer is checked after login.

After 10 unknown codes in 10 minutes (`pricing.coupons.wrong_codes`, per customer, or per IP for guests) typed codes get a 429 `COUPON_TOO_MANY_TRIES` with `Retry-After`. Coupons from the list still work then.
