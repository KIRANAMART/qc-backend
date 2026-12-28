# Stock for the shop and for orders

What customers see of the stock, the pieces that an order keeps, and "Notify me" (KAN-503). Code: `app/Modules/Inventory`. The stock itself: [stock.md](stock.md), of vendors: [vendor-stock.md](vendor-stock.md). Rules marked with (?) are not confirmed yet; most are one number in `config/inventory.php`.

## An order and its pieces

The cart reserves nothing. Other modules use only the interfaces in `Contracts\Stock`; an architecture test looks after that. Call each inside the DB transaction of the order.

| Moment | Contract | What happens |
|---|---|---|
| cart, checkout | `CheckAvailability::of($lines)` | what can be had of each line; keeps nothing |
| order placed, before the payment | `ReserveStock::reserve($order)` | all lines or none, for 15 minutes (?) (`INVENTORY_HOLD_MINUTES`) |
| paid, or paid on delivery | `CommitStock::commit($orderId)` | the pieces stay reserved, now without an end |
| packed | `PackStock::pack($orderId, $lines)` | they leave the stock (?), one ledger line per batch |
| cancelled | `ReleaseStock::release($orderId)` | what is not packed can be sold again |

- A `StockLine` names a pack size and its seller like an `Offer` of the catalog: `listingId` (null = our own goods) and `storeId` (null = the vendor's own location). Take both from the offer, never from the app.
- **Every call can be repeated.** The same order with the same lines answers like the first time, and its 15 minutes do not start again. Other lines for the same order are a bug: `LogicException`.
- **Refused:** `StockRefused`, 409 `STOCK_NOT_ENOUGH`. `lines` has every short line with `wanted`, `left` and `reason`: `sold_out`, `not_enough_stock` or `over_limit`. Nothing was reserved.
- **Unpaid:** `inventory:release-unpaid` runs every minute. A payment that comes later takes the pieces again if they are still there, else `StockRefused`: cancel the order and give the money back.
- **Cancelled** is final: 409 `STOCK_RESERVATION_ENDED`.
- **Packing in parts** works, for orders with several sellers. Send what is really in the bag. The rest of that line is free again; if the pieces are not on the shelf either, staff correct the stock with an adjustment.
- Orders appear in "who keeps these pieces" for staff and vendors, as `payment` (the customer is paying) or `order`.
- Goods that a vendor took off its list stay for the orders that have them. Pieces that become free again are written off.

### No piece is sold twice

`HoldPieces` locks the stock items in the order of their ids, then looks at the numbers, then reserves. The reservation row is always locked before the items. The database has the last word: a check refuses `reserved > on_hand`. `ManyOrdersAtOnceTest` tries it with 12 real processes.

### If stock should go down at confirmation (?)

The ticket says "commit on order confirm", KAN-500 chose packing. To change it: `CommitReservation` moves the pieces out like `PackReservation` does now, `PackReservation` only writes down what was packed and brings missing pieces back, and `ExpectedOnShelf` adds the confirmed orders that are not packed, because a count still finds them on the shelf. Contracts, tables and endpoints stay.

## What customers see

`GET /customer/v1/inventory/availability?pack_size_ids[]=`, at most 100, no login. The place comes in the header `X-Delivery-Location`, as in [shop.md](shop.md).

- For each seller: `state`, `left`, `most`, `open_now`. Never add up sellers: an order line has one seller.
- `left` is the real number, and only from 5 down (?). Above that customers get no number.
- `most` = the stock, at most 10 (?). The bill has the same limit; both come from `SHOP_MAX_PER_ORDER`.
- A closed seller is `open_now: false`, not sold out.
- A pack size that nobody sells there is left out.

## "Notify me"

| Call, `/customer/v1/inventory`, login needed (?) | |
|---|---|
| `GET /stock-alerts` | waiting ones first; finished ones stay 7 days |
| `POST /stock-alerts` `{pack_size_id, place_name?}` + `X-Delivery-Location` | turn on; 200 also when it was on |
| `DELETE /stock-alerts/{id}` | turn off, always 204. Undo = turn on again |

| Error | When |
|---|---|
| 409 `IN_STOCK` | somebody has it; `sellers` as in availability |
| 409 `ALERT_LIMIT_REACHED` | 30 open ones (?) |
| 409 `ALERT_NOT_POSSIBLE` | `reason`: `no_location`, `no_store` (none of our stores serves the address), `store_closed`, `not_sold_here` |
| 409 `ALERT_NEEDS_CONTACT` | neither the mobile number nor the email is confirmed |
| 429 | more than 20 changes per minute (`RATE_LIMIT_STOCK_ALERTS_PER_MINUTE`) |

- One per customer, pack size and store. One SMS, or one email without a confirmed mobile number. It ends after 30 days.
- `inventory:send-stock-alerts` runs every minute. It looks for goods that somebody has again (`NoticeRestock`), and **10 minutes later** asks the shop whether this address can really buy it now (`SendDueAlerts`). So a typing mistake, a hidden product, a closed store or a vendor that does not deliver there sends nothing.
- Only from 09:00 to 21:00 in India (?). What comes back at night is looked at again in the morning.
- Everybody who can buy it gets the message at once (?), also when there are fewer pieces than people.
- Who buys the product meanwhile gets no message.
- **Event** `inventory.back_in_stock.v1`: pack size, product, store, city and `alerts` (`alert_id`, `customer_id`, `channel`, `place_name`). One per pack size and store, more only above 1,000 people. Engagement (KAN-89) looks up the number or address and sends it. Nothing is sent before that is built. SMS texts need a DLT template and a legal check.
- `inventory:clean-up-alerts` deletes finished ones after 7 days. `inventory.stock_alert_totals` keeps only how many people asked, without a screen.

## Not here

- Orders, cart and payments: KAN-85, KAN-86, KAN-87.
- "Notify me" where only vendors deliver and none of our stores does.
