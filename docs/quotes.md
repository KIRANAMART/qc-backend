# The bill (KAN-444, with KAN-479 to KAN-481)

One service works out every bill: for the cart, the checkout and orders. Code: `app/Modules/Pricing` (`Contracts/Quotes`, `Domain/Quotes`, `Application/Quotes`). All money is integer paise **with GST**. The rules come from the wireframes KAN-440. Not here: the cart itself (KAN-85), stock (KAN-84), GST per rate on the invoice (KAN-87).

## How a bill is made

| Line | Rule |
|---|---|
| Item total | selling prices x quantity, before the coupon. It decides the fees and the minimum of the coupon |
| Coupon | takes something off the items, never off the fees ([coupons.md](coupons.md)) |
| Delivery fee | one per order, also with two sellers (**not confirmed**): the last step not above the item total; 0 from "free from" |
| Small cart fee | when it is on and the item total is **below** the limit |
| Handling fee | when it is on |
| To pay | the sum, to the paisa, also with cash (**not confirmed**) |
| You save | MRP minus price, plus the coupon. Free delivery is not counted |

The arithmetic is only in `Domain\Quotes\BillCalculator`. An empty bill has no fees. The fees are those of our store there, else of the city ([fees-and-commission.md](fees-and-commission.md)).

**Items** are a pack size and a seller: `listing_id`, null = we sell it ourselves, as in the shop.

| `status` | On the bill | Meaning |
|---|---|---|
| `ok` | yes | |
| `not_enough_stock` | yes | `available` says how many are left |
| `closed` | yes | the shop takes no orders now |
| `sold_out`, `not_sold_here` | no | nobody can get it |

`can_order` = the address is known and every line is `ok`. Our own stock comes from Inventory ([stock.md](stock.md)); stock of vendors too ([vendor-stock.md](vendor-stock.md)).

**MRP:** loose items have none. After a higher MRP the old one is shown as long as old packs may be on the shelf, so a saving is never too high. The product cards of the catalog show the new one until they use the prices of this module (KAN-448).

## Worked example (KAN-452)

A store with these own fees: delivery ₹25, ₹17 from ₹600, free from ₹700; small cart ₹20 below ₹150; handling ₹7. The coupon gives 12% off, at most ₹100.

| Line | By hand | Amount |
|---|---|---|
| 3 x 1 kg, ₹89.50 each (MRP ₹100) | 3 x 89.50 | ₹268.50 |
| 1 x 5 kg, ₹399 (MRP ₹450) | | ₹399.00 |
| **Item total** | 268.50 + 399 | **₹667.50** |
| Coupon | 12% of 667.50 = 80.10, rounded down to whole rupees | - ₹80.00 |
| Delivery fee | 667.50 is from ₹600 and below ₹700. After the coupon it would be 587.50 and ₹25, but the coupon does not count here | ₹17.00 |
| Small cart fee | not below ₹150 | none |
| Handling fee | | ₹7.00 |
| **To pay** | 667.50 - 80 + 17 + 7 | **₹611.50** |
| You save | (300 + 450 - 667.50) + 80 | ₹162.50 |
| Missing for free delivery | 700 - 667.50 | ₹32.50 |

One 1 kg pack alone: 89.50 + 25 delivery + 20 small cart + 7 handling = **₹141.50**.

Then staff raise the 1 kg pack to ₹94.50. The item total is 682.50, the coupon 81 (12% = 81.90), to pay 682.50 - 81 + 17 + 7 = **₹625.50**. The customer must say yes, because it was ₹611.50. A checkout that started before still pays ₹611.50, for 10 minutes.

`WorkedExampleTest` and the dev test `customer-prices` of qc-admin-web check these numbers.

## What changed

Send the prices the customer saw last (`seen_price_paise` per item, and `seen_fees` = the `fees` of the last answer). The same cart is worked out once more with them and compared. So a fee that rose because the customer took something out is no change, and one that rose because an item got cheaper is.

`needs_yes`: a price or fee is higher, or the whole bill is. Lower amounts are only shown. Coupons have their own `problem`.

## Keeping the prices for the checkout

`keep_prices: true` at the start of the checkout keeps the bill in Redis for 10 minutes (`pricing.quotes`), with an id and `expires_at`. A change by staff does not touch it.

- Only a bill with `can_order` is kept, else `kept` is null.
- It belongs to the customer who made it. A bill of a guest is gone after login, because the coupon must be checked again.
- Afterwards, and for unknown ids or those of somebody else: 409 `PRICE_QUOTE_EXPIRED` (problem+json). Ask for a new bill and compare.
- It keeps **prices only**. Stock and the use of the coupon are not reserved.

## Prices on product pages

`GET /prices` gives per seller the price, the MRP, `off_percent` and `lowest_price`. The app works out nothing.

- `lowest_price` is the lowest price of the same pack size and seller in the same store in the 30 days before today's price started (`before_this_price`). Price 30 days old or older: today's price (`last_30_days`). On sale for less than 30 days before: the days there are (`since_first_price`). First price: null.
- It comes only with a struck MRP. The dates come with it, so write "in the 30 days before", not "in the last 30 days", when the kind is `before_this_price`.
- `off_percent` is null when the price was lower in those days, or for the first price. **A lawyer has to confirm these rules** (E-Commerce Amendment Rules 2026, from 1 January 2027).
- "Best offers", the offer filter and the order "discount" of the shop pages still use the plain % off MRP.

## Endpoints, `/customer/v1/pricing` (no login needed)

| Method and path | What |
|---|---|
| `GET /prices?pack_size_ids[]=` | prices of up to 100 pack sizes; place as on the shop pages |
| `POST /quotes` | the bill; 100 items, 10 of each (`SHOP_MAX_PER_ORDER`, [availability.md](availability.md)). Always 200 |
| `GET /quotes/{id}` | a bill that is kept, or 409 `PRICE_QUOTE_EXPIRED` |

The place comes in the header `X-Delivery-Location`; without it the prices and fees of the main store count and nothing can be ordered. A wrong coupon code counts for the limit of 10 in 10 minutes (429 `COUPON_TOO_MANY_TRIES`), so take an unknown code out of the cart.

`QuoteSpeedTest` checks the bill of 30 items under 150 ms (p95). `SHOW_SPEED=1` prints the times.

## For other modules

Use only the contracts (`ModuleBoundariesTest` checks it):

- **Cart (KAN-85):** `QuotePrices::quote(new CartToQuote(...))`. Keep per line the price the customer saw, and `FeeTable::toArray()`. A coupon code in a `CartToQuote` is not counted as a try, so check typed codes with `POST /coupons/check` first.
- **Checkout (KAN-85):** `HoldsPrices::hold()` at the start.
- **Orders (KAN-86):** `HoldsPrices::find()` with the id. Check that the address still belongs to the same `storeId` and `cityId`, check the stock, copy all amounts to the order, and call `ReserveCoupon` last. If its `discountPaise` differs from the bill, or it refuses, the customer decides again. `feesGstPercent` is for the invoice.

Tests: `tests/Unit/Pricing/{BillCalculator,CompareBills,PriorPrice}Test.php`, `tests/Feature/Pricing/{QuoteCart,HeldQuote,ShopPrices,QuoteSpeed,WorkedExample}Test.php`. Helpers: `tests/Support/quotes.php`.
