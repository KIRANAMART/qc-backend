# Products and pack sizes (KAN-369, KAN-404)

A master product is shared by all cities and sellers. What a customer picks and pays for is a pack size (variant). Code: `app/Modules/Catalog/Application/Products`. Defaults come from the wireframe KAN-363. Masters: [catalog.md](catalog.md), images: [media-library.md](media-library.md).

## Endpoints

| Method and path (`/admin/v1/catalog`) | Permission |
|---|---|
| `GET`, `POST /products` | `catalog.products.view`, `.create` |
| `GET`, `PATCH`, `DELETE /products/{id or PR-000482}` | `.view`, `.edit`, `.delete` |
| `POST /products/{id}/activate`, `/hide` with `version` | `.edit` |

- Changes also need the scope "All cities". `POST` and `PATCH` save the product, pack sizes, answers and image list together, all or nothing.
- `PATCH` needs every field plus `version`, so a forgotten field never empties something. `POST` needs only `name`, `category_id`, `sold_as`, `status`.
- Search: part of name or brand, the product number, the start of a SKU or barcode. A whole SKU or barcode comes first and the row says which size (`matched_pack_size`).

## Status

`draft` → `active` ⇄ `hidden`. Never back to draft. Only a draft can be deleted; its name, SKUs and barcodes are free again, its number is not.

- `missing` lists what a product needs to be active, with the field name of the form. The rules are only in `ProductGaps`.
- `hidden_because` says why customers don't see it: `draft`, `hidden`, `category` or `brand`.

## Rules

- The category is at the end of a branch, on level 2 or 3. The name is unique per brand, ignoring case.
- "No brand" (`unbranded`) is an answer. Brand empty and `unbranded` false means nobody picked yet.
- `sold_as`: `packed`, or `loose` (weighed; no barcode, no label). It never changes. Medicines are only packed.
- Pack size: up to 3 decimals in g, kg, ml, l, piece or pack; 20 at most. 0.5 l and 500 ml are the same, unless another answer (flavour) differs.
- MRP is in paise and includes GST; for loose items it is the highest price.
- **SKU**: unique, never changes after it was saved. Empty = made for you (`PR-000482-1`).
- **Barcode**: 8, 12, 13 or 14 digits with the right check digit. Unique in every length: `012345678905` = `0012345678905`.
- A saved pack size can be hidden, not removed: stock and orders point to it.
- 1 to 8 images, the first is the main one. `pack_size_index` ties an image to a size.
- Label (packed only): name and address, customer care; food also FSSAI number and ingredients; imported goods the importer. **Not checked by a lawyer yet.**
- Medicines need the tick "no prescription needed"; who ticked it and when is kept.

A duplicate name, SKU or barcode is a 400 on its field, plus `duplicates` with the product that has it. Unique indexes stand behind the checks.

## Answers to attributes

Which ones are asked: `ProductContext::askedIn()`. `used_in = food_only` follows `food` of the main category (default: everything but medicines; switch it off for cleaning products).

- `value` is the id of a choice, a number, true/false or a text. Errors are named by the code: `attributes.storage`, `pack_sizes.0.attributes.flavour`.
- Pack size itself is not sent as an answer.
- An answer that is not asked any more (attribute hidden, other category) stays in the database and comes back when it is asked again.
- An attribute that becomes required leaves products on sale; the next save asks for it. `products_without_answer` of the attribute says how many.

## Error codes (409)

| Code | When |
|---|---|
| `PRODUCT_INCOMPLETE` | activate, and something is missing (`missing`) |
| `PRODUCT_IS_DRAFT` | hide a draft |
| `PRODUCT_NOT_DRAFT` | delete a product that was on sale |
| `PRODUCT_VERSION_CONFLICT` | someone else saved it first (`changed_by`, `changed_at`) |

## Events

`catalog.product_created.v1` and `catalog.product_updated.v1` (outbox), classes in `Contracts/Events`. Payload: ids, number, version, status and the pack sizes with SKU, MRP and status; `updated` also has `changed`. New shop sizes of an image send `changed: ["images"]` with the same version. Deleting a draft sends nothing: it was never on sale.

## One change at a time

Saves run in `ProductTransaction`: it shares the lock of the masters (nothing is deleted under a product) and takes its own, so two people can't take the same SKU. Reads never wait.

Tests: `tests/Feature/Catalog/ProductsTest.php`, `ProductListTest.php`; helpers in `tests/Support/products.php`.

Many products at once: [catalog-files.md](catalog-files.md). Products that vendors ask for: [product-requests.md](product-requests.md).
