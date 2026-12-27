# Catalog masters: categories, brands, attributes, tax classes (KAN-368)

What products are sorted and described by. Products: [products.md](products.md), pictures: [media-library.md](media-library.md). Code: `app/Modules/Catalog`, tables in the Postgres schema `catalog`. Defaults come from the catalog wireframes (KAN-362 to KAN-367).

## Endpoints

| Method and path | Permission |
|---|---|
| `GET`, `POST /admin/v1/catalog/categories` | `catalog.categories.view`, `.create` |
| `GET`, `PATCH`, `DELETE /admin/v1/catalog/categories/{id}` | `.view`, `.edit`, `.delete` |
| `POST /admin/v1/catalog/categories/reorder` | `catalog.categories.edit` |
| the same five for `/admin/v1/catalog/brands` | `catalog.brands.*` |
| the same five for `/admin/v1/catalog/attributes` | `catalog.attributes.*` |
| the same five for `/admin/v1/catalog/tax-classes` | `catalog.tax.*` |
| `GET /customer/v1/catalog/categories` | none, also without login |

- All cities share the catalog. So every change also needs the scope "All cities" (`CatalogChangeRequest`, else 403); a city role with the permission can only read.
- `PATCH` takes the whole form plus `version`. Every change writes an audit entry; saving without a change writes nothing.
- Deletes are soft.

## Categories

- Three levels at most. Products sit on level 2 or 3, only at the end of a branch.
- The admin list is flat, in display order, with `level`, `path`, `visible` and counts that include everything below.
- `product_group` (which vendors may sell here) is saved on the main category; everything below follows it. It is locked while products are inside.
- `slug` is the web address. It is set once and never given to another category, not even after a delete. The name is unique under one parent.
- `food` (main category) decides if food type and shelf life are asked inside. Default: yes, except medicines.
- `image_id` is a picture of the media library (brands: the logo). Not sent = keep it.
- Hiding a category hides everything below it.
- `reorder` takes all ids of one branch and the version of that order: `children_version` of the parent, or `meta.main_version`.

### Cached customer tree

`CustomerCategoryCache` keeps the active tree in the shared cache. Each change starts a new round after its commit, and the tree is stored under the round it was read in, so a slow reader can never bring the old tree back. `CATALOG_CATEGORY_CACHE_SECONDS` (600) is only the limit if clearing ever fails. **Whoever changes what this tree shows must call `clearAfterCommit()`.**

### Starter tree

`php artisan catalog:seed-categories` adds the first 75 categories (KAN-380): 11 main ones, at least one per product group. The list is `app/Modules/Catalog/Database/Starter/categories.php`. It is run by hand, once per environment.

- It only adds what is missing, so it can run again. A category is known by its web address: one that staff renamed, moved or hid stays as it is, and one they deleted does not come back.
- One added by hand under the same parent with the same name is used, not doubled.
- What can't be added (for example, the parent holds products) is printed, the rest goes on.
- The audit entries have the actor System. No brands or tax classes are added.

## Brands

- The name is unique ignoring case, spaces and dots.
- `price_rule`: `up_to_mrp`, `mrp_only`, or `max_discount` with `max_discount_percent` 1 to 90. It is only saved here; pricing (KAN-83) must apply it.

## Attributes

- Five are built in and read only: pack size, food type, storage, shelf life, country of origin (migration `add_built_in_attributes`).
- Own ones (30 at most) are a choice, number, yes/no or text. `type`, `belongs_to` and `code` never change.
- Values keep their id when they are renamed. A value that products use can't be removed.
- `used_in`: all categories, some main categories, or `food_only` (built in only).
- `products_without_answer` (one opened attribute): products that would have to answer if it became required.

## Tax classes

- HSN code of 4, 6 or 8 digits plus a GST rate. One code can have two rates; the same pair only once.
- Rates to pick from: `CATALOG_GST_RATES` (default 0, 5, 18, 40). A class with a rate that left the list stays editable.
- **The rates are defaults and are not confirmed by a CA yet.** No tax class is seeded.
- A rate change applies at once. The audit entry has the number of products.

## Error codes (409)

| Code | When |
|---|---|
| `CATEGORY_NOT_EMPTY` | delete with sub-categories or products (`sub_categories`, `products`) |
| `CATEGORY_HAS_PRODUCTS` | the parent holds products itself, or a category with products would become a main one |
| `CATEGORY_TOO_DEEP` | more than 3 levels |
| `CATEGORY_GROUP_LOCKED` | the product group would change while products are inside |
| `CATEGORY_USED_BY_ATTRIBUTES` | delete or move below a parent while attributes are used in it (`attributes`) |
| `CATEGORY_ORDER_CONFLICT` | the branch changed since you loaded it |
| `BRAND_IN_USE`, `ATTRIBUTE_IN_USE`, `TAX_CLASS_IN_USE` | delete while products use it (`products`) |
| `ATTRIBUTE_BUILT_IN`, `ATTRIBUTE_VALUE_IN_USE`, `ATTRIBUTE_LIMIT_REACHED` | see Attributes |
| `CATEGORY_`, `BRAND_`, `ATTRIBUTE_`, `TAX_CLASS_VERSION_CONFLICT` | someone else saved it first (`changed_by`, `changed_at`) |

Wrong input is a 400 with `errors` per field, as everywhere.

## One change at a time

Every change runs in `CatalogTransaction`, which takes one lock for all masters. Staff change them rarely and most rules look at several rows. Reads never wait.

## For later tickets

- The customer tree has all active categories, also those with nothing to buy. Menus of a place: [shop.md](shop.md).
- **KAN-83 (pricing):** apply `price_rule`.

Tests: `tests/Feature/Catalog`, helpers in `tests/Support/catalog.php` (`catalogProducts()` fakes the counts of `CountsProducts`).
