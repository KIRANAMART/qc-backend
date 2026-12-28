# Stock of vendors

What a vendor has on its own shelves, under `/vendor/v1/inventory` (KAN-502). It uses the same stock items, ledger, batches and event as our own stores ([stock.md](stock.md)). Code: `app/Modules/Inventory/Application/VendorStock` and `Application/StockFiles`.

Rules that are not confirmed yet are marked with (?).

## The numbers

| Name | Meaning |
|---|---|
| `on_hand` | all pieces on the shelf, also those in orders that are not packed. The vendor types this one. `null` = never counted |
| `reserved` | promised to orders that are not packed, or held while a customer pays |
| `to_sell` | `on_hand - reserved`, or 0 while the product is marked as sold out |

Pieces leave the shelf when the order is packed (?), as in our own stores.

One stock item is one listing: one pack size at one location. `stock_items` has a `store_id` (our store) **or** a `location_id` (own location of a vendor), never both.

## Status

The first that fits, worked out in `ListingStock::status()` and never stored:

| Status | When |
|---|---|
| `stopped` | we took the product off sale. The vendor can look, not change |
| `not_counted` | no number yet, so it is not on sale |
| `paused` | paused by the vendor under Products |
| `sold_out` | the vendor's switch |
| `out` | nothing to sell |
| `low` | at or below its level |
| `in_stock` | everything else |

## Endpoints

View needs `inventory.view`, changes need `inventory.manage`; owners and managers have both, packers neither (?).

| Endpoint | What |
|---|---|
| `GET /stock` | list with filters; `meta.status_counts` for the tabs, never narrowed by the search |
| `POST /stock` | save up to 100 numbers, each on its own (`done`, `failed`) |
| `PUT /stock/levels` | low stock levels, all or nothing; `all_locations` for the same product everywhere |
| `POST /stock/{listing}/mark-sold-out`, `/sell-again` | the switch. Twice changes nothing |
| `POST /stock/{listing}/add` | new goods on top, once per `idempotency_key`; `sell_again` also takes the sold out mark away |
| `POST /additions/{id}/undo` | takes new goods back, for 15 minutes |
| `GET /stock/{listing}/reserved` | which orders hold the pieces; empty until KAN-503 |
| `GET /stock/{listing}/history` | the ledger of one product, newest first |
| `GET /low-stock` | low, out and sold out products, the emptiest first |
| `GET /stock/download`, `/download-size` | the stock of one location as CSV |
| `/stock-files` | send a CSV back, see below |

## Rules

- **Typed numbers.** 0 is a number too. The first one puts a product with a price on sale. `seen_on_hand` is what the screen showed: when it moved since, only that row fails. A new reservation moves nothing on the shelf, so it does not get in the way. Not below `reserved`. More than 500 on top asks once (?).
- **Sold out switch.** Stays until somebody switches it back; a number, typed or from a file, never does that. Orders that are placed can still be packed, new ones are refused by `ChangeStock`. It changes no pieces, so it is in the audit log and not in the ledger.
- **Undo of new goods** writes a second line in the ledger. Not possible when orders have the pieces, or when somebody typed a number since.
- **Low stock.** No level at the start. Exactly at the level counts as low. Never counted, paused and stopped products are not on the list.
- **Taken off the list.** At an own location the pieces that are left go out of the ledger, and the level is deleted. Adding the product again starts without a number.
- **Goods in our dark stores.** Our staff count them, so the vendor can only look and set the level: other changes are 409 `STOCK_COUNTED_BY_US`. Numbers are the sum of our stores, with each store in `stores`. The history shows that KiranaMart did it, never who. Nobody can receive goods of vendors in our stores yet: there is no ticket for it (?). Whoever builds it makes the stock items with `vendor_id` **and** `listing_id`.

## Stock files

CSV, UTF-8, comma or semicolon, up to 5,000 rows and 10 MB, for one location.

| Column | Needed | Rule |
|---|---|---|
| `sku` | yes | or the barcode, when only one of the vendor's products has it |
| `stock` | yes | 0 to 99,999. Empty = no change |
| `stock_now` | no | the number at download. Equal to `stock` = nobody touched the row, so it stays as it is |
| `sold_out` | no | `yes` or `no`, empty = no change |
| `low_at` | no | 0 to 9,999, empty = no change, `[none]` = no warning |
| `location` | no | must be the chosen location, else the whole file is refused |

The download leaves `sold_out` empty for products on sale. A `no` that nobody touched would sell a product again that was marked meanwhile.

1. `POST /stock-files` gives a link for the upload, `/check` reads the file and checks the rows in the background.
2. `/rows?show=problems|look_again|changes` is the result per row. `look_again`: the number moved since the download, or more than 500 on top. Those need `confirm_look_again`.
3. `/start` within an hour saves the good rows in the background, 200 at a time in one transaction with the ledger, the event and the rows. A number that moved after the check is left out.
4. `/error-file` has the rows that were left out, with the reason, ready to correct and send again.

Files of one vendor are saved one after the other: `waits_for` names the one before, and whoever ends a file wakes up the next. When saving breaks off, `/start` saves the rest and nothing twice. `inventory:clean-up-files` runs every hour: files are kept 30 days, the list 90, and work a dead worker left behind starts again. The job stops when the shop is suspended or the person may not change stock any more.

Files are on the disk of the catalog files (`CATALOG_MEDIA_DISK`); the job runs on queue `files`.

## Error codes

| Code | When |
|---|---|
| 404 `LISTING_NOT_FOUND` | also for a product of another vendor |
| 409 `LISTING_STOPPED` | we took it off sale; `stopped_because` |
| 409 `STOCK_COUNTED_BY_US` | the stock is in our dark stores |
| `STOCK_CHANGED`, `STOCK_BELOW_RESERVED`, `STOCK_NEEDS_CONFIRMATION` | in `failed` of `POST /stock`, with the numbers of now |
| 409 `STOCK_NOT_COUNTED` | the switch before the first number |
| 409 `STOCK_TOO_LARGE` | new goods would make more than 99,999 |
| 409 `IDEMPOTENCY_KEY_REUSED` | the key belongs to other goods |
| 409 `GOODS_IN_ORDERS`, `GOODS_UNDO_TOO_LATE` | undo is not possible |
| 409 `STOCK_FILE_WRONG_STATUS`, `STOCK_FILE_CHECK_TOO_OLD`, `STOCK_FILE_NOTHING_TO_DO`, `STOCK_FILE_NEEDS_CONFIRMATION`, `STOCK_FILE_TOO_LARGE` | stock files |
| 404 `FILE_NOT_AVAILABLE` | no error file, or older than 30 days |

## For other modules

- **Shop, cart:** `Catalog\Contracts\Listings\FindsListingStock` is bound here. In our stores a vendor's product is only offered where its goods are.
- **Orders (KAN-503):** reserve, free and pack with `ChangeStock` like our own goods; lock the item by `listing_id` (own location) or `listing_id` + `store_id`. Add the orders to `ListReservedPieces`, and the vendor sees them too.
- **Event** `inventory.stock_changed.v1`: `store_id` is `null` for own locations, then `location_id` is there; `listing_id` for all goods of vendors.
