# Prices (KAN-441, with KAN-469 to KAN-472)

Selling prices of our own stores and of vendors. Code: `app/Modules/Pricing`. All money is integer paise **with GST**. The defaults come from the wireframes KAN-437 to KAN-440. Not here: fees, commission and cash on delivery (KAN-442, [fees-and-commission.md](fees-and-commission.md)), coupons ([coupons.md](coupons.md)) and the bill ([quotes.md](quotes.md)).

## Two kinds of prices

| | Own stores | Vendors |
|---|---|---|
| One price per | store + pack size (`pricing.store_prices`) | listing (`pricing.vendor_prices`) |
| Set by | hand, a rule, a file, or the brand (MRP only) | the vendor |
| Never above | MRP | MRP |
| Never below | the brand's largest discount | the brand's largest discount or our limit, the stricter one |
| Saved only in | `WriteStorePrices` | `WriteVendorPrices` |

No price = not on sale there. The shop reads prices through `Catalog\Contracts\StoreGoods\FindsStorePrices` and `Listings\FindsListingPrices`, which this module binds.

**Every change** writes a history line and the outbox event `pricing.price_changed.v1` in the same transaction as the price. An event has up to 100 changes (`Contracts\Events\PriceChanged`). After the commit the same code clears the shop lists through `Catalog\Contracts\StoreGoods\ClearsShopLists`, so customers see a new price at once; that does not wait for the outbox, which has no consumer yet. `pricing.price_history` is append-only: a database trigger refuses updates and deletes. The database also refuses a price above the MRP it was saved with.

## Which price a store has

`Domain\DecidePrice` answers this, and nothing else does:

1. The brand is sold at MRP only: the MRP.
2. Set by hand: that price, until somebody sends it back to the rule.
3. The rule that fits best (`Domain\RuleBook`): brand before the closest category before all products. For the same target: store before city before all stores.
4. No rule: no price. A price whose last rule is deleted stays, as set by hand, so nothing goes off sale by itself.

A rule is a markup on the buying cost (0 to 500%) or a discount off MRP (0 to 90%), then rounding: `none`, `nearest`, `down`, `up` (whole rupees) or `nine` (ends in 9, from ₹20). The result is kept between the brand's floor and the MRP. Without a buying cost a markup gives the MRP.

Up to 500 prices change while staff wait (`pricing.prices_at_once`); more go to the job `RunPriceUpdate` on queue `default`, and the rule shows `progress`.

New products, moved categories, changed brands and new stores get their prices by themselves (`FollowPackSizes`, `FollowNewStores`, `FollowListings`), in the transaction of the change.

## When the MRP changes

One MRP per pack size (**not confirmed yet**).

- **Down:** every price above it comes down at once, for stores and vendors. The vendor gets an SMS.
- **Up:** no price goes up by itself, because packs with the old printed MRP may still be on the shelf. The store price keeps `old_mrp_paise`, and rules stay below it. `POST /prices/{pack_size}/new-packs-only`, or typing a price above the old MRP, ends that.
- A vendor with packs of a higher MRP sends a request with a photo. Staff approve it, and all vendors that asked for the same MRP get the same answer.

## Endpoints

Admin, `/admin/v1/pricing`:

| Method and path | Permission |
|---|---|
| `GET /prices?store_id=`, `/prices/{pack_size}`, `/prices/download`, `/prices/download-size` | `pricing.price-list.view` |
| `PUT /prices/{pack_size}`, `POST /prices/back-to-rule`, `/prices/copy`, `/prices/{pack_size}/new-packs-only` | `pricing.price-list.edit` |
| `GET /history` | `pricing.history.view` |
| `/price-files`, `/{price_file}`, `/rows`, `/file`, `/error-file`, `/check`, `/start`, `/stop` | `pricing.price-list.edit` |
| `/rules`, `/rules/preview`, `/rules/{rule}`, `/rules/{rule}/removal` | `pricing.rules.*` |
| `/vendor-limits` | `pricing.rules.*`, changes need the scope "All cities" |
| `/mrp-requests`, `/approve`, `/reject` | `catalog.products.edit`, scope "All cities" |

Staff see only the stores of their scope; another store is a 404. A rule for all stores can be read by everyone with the permission and changed only with the scope "All cities" (403).

Vendor, `/vendor/v1/pricing` (`prices.view`, `prices.manage`: owner and manager): `GET /prices`, `POST /prices` (up to 100 at once, each works or fails alone), `POST /prices/copy`, `GET /prices/{listing}/history`, `GET` and `POST /mrp-requests`. The vendor always comes from the token. A listing of another vendor is a 404, or `LISTING_NOT_FOUND` in `failed`.

## Two people at once

Each price has a `version` (0 = none yet). Send the one you loaded; 409 `PRICE_VERSION_CONFLICT` says who changed it. A change of more than 50% needs `confirm_unusual`.

`PriceTransaction` takes one lock for all price writes. Lock order: catalog, then listings, then prices.

## Price files

CSV, up to 5,000 lines and 10 MB. Columns `store_code`, `sku`, `selling_price`, and optional `buying_cost`, `note`. Other columns are skipped, so our download can be sent back.

- `store_code` is a store (`BLR-01`) or a city (`BLR`, all its stores). A line for one store goes before one for its city. The same line twice: both are left out.
- An empty price changes nothing. `[rule]` gives the price back to the rule.
- Steps: `POST /price-files` (signed link), `PUT` the file, `/check`, look at `/rows?show=problems|look_again|changes`, `/start`. The check changes no price.
- Good lines are saved, the others are in the error file with `line` and `problem`; correct it and send it again.
- Prices below cost or more than 50% away need `confirm_look_again`.
- The job `RunPriceFile` (queue `files`) saves 200 prices at a time, each part with its history, events and rows in one transaction. So it can stop and go on, and no price changes twice. A price somebody changed after the check is left out.
- Staff without the scope "All cities" see only their own files.
- `pricing:clean-up` (hourly) deletes unfinished uploads after a day, files after 30 days and the list after 90, and restarts lost work.

## Lowest price of the last 30 days

`GET /history` for one pack size in one store (or one vendor listing) has `meta.lowest_30_days_paise`: the lowest price that was valid on any of the last 30 days, also when it began earlier. It is for staff and the vendor. What customers see next to a struck MRP is worked out differently, see [quotes.md](quotes.md) (**a lawyer has to confirm it**).

## Error codes (409 unless noted)

| Code | When |
|---|---|
| `PRICE_ABOVE_MRP`, `PRICE_BELOW_LIMIT`, `PRICE_MRP_ONLY`, `PRICE_WITHOUT_MRP` | not allowed; `highest_price_paise` or `lowest_price_paise` say what is |
| `PRICE_NEEDS_CONFIRMATION` | more than 50% away from the price of now |
| `PRICE_VERSION_CONFLICT`, `PRICE_RULE_VERSION_CONFLICT`, `PRICE_LIMIT_VERSION_CONFLICT` | somebody else was faster |
| `PRICE_WITHOUT_RULE`, `PRICE_NOT_SET` | nothing to go back to, nothing to copy |
| `PRICE_RULE_EXISTS`, `PRICE_LIMIT_EXISTS`, `PRICE_LIMIT_IS_DEFAULT` | one per target and place; the default limit stays |
| `PRICE_FILE_WRONG_STATUS`, `_CHECK_TOO_OLD` (24 h), `_NOTHING_TO_DO`, `_NEEDS_CONFIRMATION`, `_TOO_LARGE`; `FILE_NOT_AVAILABLE` (404) | price files |
| `MRP_NOT_HIGHER`, `MRP_NOT_PRINTED`, `MRP_REQUEST_WAITING`, `MRP_REQUEST_DECIDED` | requests for a new MRP |

## For later modules

- **KAN-84 (stock):** the buying cost is typed or comes from a file until stock inward knows it. Then write it through `WriteStorePrices`, so rules follow it.
- **KAN-85, KAN-444 (cart, bill):** ask the price again at checkout through the two Catalog contracts; never trust a price from the app.
- **Reports, search:** listen to `pricing.price_changed.v1`.
