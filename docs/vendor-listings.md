# Vendor listings and own product requests (KAN-371)

What a vendor sells, and products it asks for, under `/vendor/v1/catalog`. A listing is one pack size of our catalog at one location of the vendor. Vendors who keep their stock in our dark stores have listings without a location. Code: `app/Modules/Catalog/Application/Listings`, `VendorCatalog` and `VendorRequests`. How our staff decide on requests: [product-requests.md](product-requests.md).

The vendor always comes from the token. A listing, request, photo or location of another vendor is a 404, or an error on that field in a form.

## Endpoints

| Method and path (`/vendor/v1/catalog`) | Permission |
|---|---|
| `GET /products`, `/products/{id}`, `/categories`, `/brands` | `listings.view` |
| `GET /listings`, `/listings/{id}` | `listings.view` |
| `POST /listings` with `product_id`, `pack_size_ids`, `location_ids` | `listings.manage` |
| `POST /listings/{id}/pause`, `/resume`, `DELETE /listings/{id}` | `listings.manage` |
| `POST /listings/pause`, `/resume`, `/remove` with `listing_ids` (up to 100) | `listings.manage` |
| `POST /listings/copy` with `listing_ids`, `location_ids` | `listings.manage` |
| `GET /product-check?search=` (do you have it?), `/request-options` (choices of the form) | `listings.view` |
| `GET /product-requests`, `/product-requests/{id or NP-000012}` | `listings.view` |
| `POST /product-requests/uploads`, `/uploads/{id}/complete` | `listings.manage` |
| `POST /product-requests`, `/{id}/send-again`, `/{id}/take-back` | `listings.manage` |

Owners and managers have both permissions, packers none. That managers may send requests is **not confirmed yet**.

## Status of a listing

It is worked out when it is read, only in `ListingQuery`. The first one that fits counts:

| Status | When |
|---|---|
| `stopped` | we don't allow it: `stopped_because` is `product`, `pack_size`, `brand`, `category`, `product_group` or `drug_licence`. It comes back by itself. |
| `to_finish` | the first price or the first stock count is missing |
| `paused` | the vendor switched it off |
| `live` | customers can buy it; stock 0 shows as "Out of stock" |

- Adding a listing that exists changes nothing and is a 200. A double click never doubles it (lock per vendor + unique index).
- Bulk calls do what they can: `done` and `failed` with a code per listing.
- Remove really deletes the row; it is refused while orders are open. Removing a location removes its listings.
- When our staff change how a vendor delivers, the listings of the other way stay in the table but nobody sees them.

## What customers get

`FindsOffers::at($serviceability)` gives the offers per pack size, the default seller first (decision A17): can sell now, then fastest, then cheapest. Suspended vendors, paused, unfinished and stopped listings are never in it. Since KAN-372 our own store is in it too, with `listingId` and `vendorId` null. Customer pages: [shop.md](shop.md).

## Asking for a new product

1. `GET /product-check` with the barcode or name, so nobody asks for what we have.
2. For each photo: `POST /uploads`, `PUT` the file to the link, `POST /uploads/{id}/complete`. The file is checked (JPG, PNG or WebP, 800 px or more, 10 MB) and moved, so the link can't change it any more.
3. `POST /product-requests`. The same photos again (double click) give the same request with a 200.

- Packed: photos of front and back. Loose: front only, no label and no barcode. Medicines: packed only, and `no_prescription_needed` must be ticked.
- Food needs the food type and shelf life, everything needs storage and country.
- A barcode of an active product is a 400 with `duplicates`. A draft or hidden product does not block: our staff decide.
- Take back works only while it waits. Send again works after a take back, or after a rejection the vendor can fix; old photos go along as `photo_id`. Each request can be sent again once.
- Answers never name our staff.
- `catalog:clean-up-media` (every hour) deletes photos that were not sent within 7 days.

Limits (`config/catalog.php`, `vendors`): 5,000 listings and 50 waiting requests per vendor, 200 photo uploads per hour.

## Error codes

| Code | When |
|---|---|
| 403 `VENDOR_GROUP_NOT_ALLOWED` | not registered for this product group |
| 403 `DRUG_LICENCE_NOT_VALID` | medicines without a valid licence |
| 409 `PRODUCT_NOT_ON_SALE` | taken out of the catalog meanwhile |
| 409 `LISTING_LIMIT_REACHED`, `PRODUCT_REQUEST_LIMIT_REACHED` | too many |
| 409 `LISTING_STOPPED` | resume while we stopped it (`stopped_because`) |
| 409 `LISTING_HAS_OPEN_ORDERS` | remove while orders are open (`open_orders`) |
| 409 `LISTING_WITHOUT_LOCATION` | copy, but the stock is in our dark stores |
| 409 `PRODUCT_REQUEST_ALREADY_DECIDED` | take back too late (`request_status`) |
| 409 `PRODUCT_REQUEST_CANT_SEND_AGAIN`, `PRODUCT_REQUEST_ALREADY_SENT_AGAIN` | see above (`next` is the newer one) |

## For other modules (`Contracts/Listings`)

- **Pricing (KAN-441, done, [pricing.md](pricing.md)):** binds `FindsListingPrices`, and calls `MarksListingsReady::priceSet()` in the transaction that saves the first price. `FindsListings` has the MRP and the price rule of the brand.
- **Inventory (KAN-502, [vendor-stock.md](vendor-stock.md)):** binds `FindsListingStock`, and calls `stockCounted()` with the first count, 0 too.
- **Orders (KAN-86):** bind `CountsOpenListingOrders`.
- **Cart and checkout (KAN-85):** ask `FindsOffers` again at checkout.
- Until they do, nobody has a price or stock, so every listing is `to_finish` and customers see no vendor offers.
- Event `catalog.vendor_listings_changed.v1` goes out when listings are `added`, `paused`, `resumed` or `removed`. It is not sent when a listing gets its first price or stock, or when we stop it.
- `POST /listings/copy` copies no price. Its answer has `copied_from` per new listing, so the vendor web can save the same price there.

Tests: `tests/Feature/Catalog/VendorListingsTest.php`, `VendorCatalogTest.php`, `OffersTest.php`, `VendorProductRequestsTest.php`; helpers in `tests/Support/listings.php`.
