# Product requests of vendors (KAN-370, KAN-406)

A vendor who can't find a product in the catalog sends a request. Staff make it a new product, add the vendor to a product that exists, or reject it. Nothing enters the catalog before that. Code: `app/Modules/Catalog/Application/ProductRequests`. Defaults come from the wireframe KAN-365.

How a vendor sends a request, takes it back and sells the product is in [vendor-listings.md](vendor-listings.md).

## Endpoints

| Method and path (`/admin/v1/catalog/product-requests`) | Permission |
|---|---|
| `GET /`, `GET /{id or NP-000012}` | `catalog.approvals.view` |
| `POST /{id}/approve` | `catalog.approvals.approve` |
| `POST /{id}/merge` with `product_id`, `sizes`, `add_photos` | `catalog.approvals.approve` |
| `POST /{id}/reject` with `reason`, `message` | `catalog.approvals.approve` |

Deciding also needs the scope "All cities". Only super admin and admin have these permissions now (**not confirmed yet**). `catalog.approvals.view` may also read products, to compare.

## Approve

- The body is the product form of [products.md](products.md) without `status`: an approved product is active, so nothing may be missing.
- `pack_sizes.N.request_size_id` says which size of the vendor it is. Staff may leave sizes out and add others, but at least one size of the vendor stays.
- `images.N.image_id` is a library image or the id of a photo of the request. Used photos are copied into the media library; the vendor's file stays with the request.
- A product with the same name, SKU or barcode is a 400 with `duplicates`: merge instead.

## Merge

- Every size of the vendor needs an answer in `sizes`: a `pack_size_id` of the product, or null to add it as a new pack size.
- Name, texts and images of the product stay. `add_photos` puts the vendor's photos at the end.
- The product must be active and sold the same way (packed or loose).

## Once only

- Photos, product, listings and the decision are saved in one transaction with the request row locked. All of it happens once, or not at all.
- The same decision again by the same person (double click, lost answer) is a 200 with what is saved. For anybody else, or another decision, it is a 409.
- `catalog.vendor_listings` gets one row per pack size and vendor location. It has a unique index, so a listing is never doubled. Vendors who sell from our stores have rows without a location.
- The vendor hears about it by SMS after the commit. An SMS that fails undoes nothing.

## Error codes (409)

| Code | When |
|---|---|
| `PRODUCT_REQUEST_ALREADY_DECIDED` | someone else was first (`request_status`, `decided_by`, `decided_at`) |
| `PRODUCT_REQUEST_WITHDRAWN` | the vendor took it back |
| `VENDOR_GROUP_NOT_ALLOWED` | the vendor is not registered for this product group |
| `PRODUCT_NOT_ACTIVE` | merge into a draft or hidden product |

## Good to know

- Photos are under `ImageFiles::requestPhotoKey()`. A request that was sent again may use the same files as the one before it.
- Whether the drug licence is still valid is not checked at approval: the listing is there, but it is `stopped` until the licence is valid.
- An approval is never refused because the vendor has too many listings.

Tests: `tests/Feature/Catalog/ProductRequestsTest.php`; helpers in `tests/Support/product-requests.php`.
