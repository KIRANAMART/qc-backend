# Shop pages (KAN-372)

What customers see: home feed, category page, product page and "About this seller". Code: `app/Modules/Catalog/Application/Shop`, `Http/Controllers/Customer`. Defaults come from the wireframe CAT-W5. No login needed.

| Endpoint | Answer |
|---|---|
| `GET /customer/v1/catalog/home` | main categories, best offers, one row per main category |
| `GET /customer/v1/catalog/categories/{slug}/products` | cards in `data`, pages in `meta`, category, menus and filters in `meta.details` |
| `GET /customer/v1/catalog/products/{id or PR-number}` | sizes with sellers, label, photos, similar products |
| `GET /customer/v1/partners/sellers/{vendor}` | name, address, contact and licences of a vendor; 404 when suspended |

## Which place

Send `X-Delivery-Location: 12.978400,77.640800` (latitude,longitude). It is a header, so the exact place of a customer is never in a URL or an access log; `HideDeliveryLocation` takes it out of Sentry. A wrong value is a 400. Controllers use `App\Http\Api\DeliveryLocation` and `Stores\Contracts\Serviceability\FindsShopPlace`.

| `place.kind` | When | Can order |
|---|---|---|
| `delivers` | our store or a vendor delivers there (`store` is null when only vendors do) | yes |
| `nearest_store` | nobody delivers, but the city has a store | no |
| `main_store` | no place sent, or no store in that city | no |

The main store is `STORES_MAIN_STORE` (a store code). Empty or unknown = the oldest open store.

## What is sold, and by whom

`FindsOffers` answers this for every page, for our own store and for vendors. The cart and checkout must ask it again.

- First seller = default: can sell now, then in stock, then fastest, then cheapest, then we ourselves.
- `listing_id` and `vendor_id` are null when we sell it. A vendor with two shops counts once, with its best offer.
- Own prices and stock: Pricing binds `Contracts\StoreGoods\FindsStorePrices` (KAN-441, [pricing.md](pricing.md)), Inventory binds `FindsStoreStock` (KAN-500, [stock.md](stock.md)). A store shows what it keeps and has a price for. The same goes for vendors with `Contracts\Listings\FindsListingPrices` and `FindsListingStock`.

## Rules

- One card per product. It shows the smallest size in stock, else the smallest.
- Sold out products are last in every order. Orders: `ShopSort`. Customers are told how we sort, so change that text too.
- Home: up to 6 rows of 12, only products in stock. A row needs 4 products, or 1 where only vendors deliver. The offers row starts at 5% off.
- Category page: 24 per page (max 48). A filter with one choice is left out, except the country. Counts follow the other filters.
- Product page: not sold here is a 200 with `availability: not_sold_here`; unknown, draft or hidden is a 404. Similar products: 4 to 12 or none, and never for medicines.
- Loose items have no MRP and no label.
- The GSTIN of a seller is not shown: it contains the PAN. Whether the law asks for it is not checked yet.

## Cache and speed

`LoadRange` keeps the list of what is sold in a main category for 60 seconds (`CATALOG_RANGE_SECONDS`), per store, delivering vendor shops and open state. Orders, filters and counts use it, so stock in them can be a minute old. Prices and stock on the cards are always read fresh. A changed price clears the lists of its store, vendor shop or city at once (`Contracts\StoreGoods\ClearsShopLists`, KAN-449); Inventory does the same when something is sold out or back (KAN-500).

`ShopSpeedTest` checks a category page under 200 ms with 2,000 products of 2 sizes and 5 vendor shops.

Search uses the same cards, filters and place: [search.md](search.md).

## For later tickets

- **KAN-592:** "sold most here" goes into `ShopSort::Recommended` and the home rows.

Tests: `tests/Feature/Catalog/Shop*Test.php`, `tests/Feature/Stores/ShopPlaceTest.php`, `tests/Unit/Catalog/ShopRulesTest.php`. Helpers in `tests/Support/shop.php`: `ourStore()`, `onShelf()`, `stockUp()`, `shopNear()`, `visitor()`.
