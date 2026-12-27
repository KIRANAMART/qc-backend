# Import and export of products (KAN-370, KAN-407)

Staff add or change up to 5,000 lines with one CSV file, and download the catalog as CSV. CSV only, no Excel files (**not confirmed yet**). Code: `app/Modules/Catalog/Application/Imports`, `Exports` and `FileJobs`. Defaults come from the wireframe KAN-366.

## Endpoints

| Method and path (`/admin/v1/catalog`) | Permission |
|---|---|
| `GET /file-jobs` (all imports and exports) | `catalog.import.view` |
| `GET /imports/template`, `/imports/{id}`, `/products`, `/file`, `/error-file` | `catalog.import.view` |
| `POST /imports`, `/imports/{id}/check`, `/start`, `/stop` | `catalog.import.create` + `catalog.products.create` + `.edit`, scope "All cities" |
| `GET /exports/count`, `POST /exports`, `GET /exports/{id}`, `/exports/{id}/file` | `catalog.import.view` |

`{id}` is the id or the number (`IM-000031`, `EX-000032`). Files open with links that end after 5 minutes.

## An import, step by step

1. `POST /imports` with `file_name`, `size_bytes`, `mode` gives a signed link. `PUT` the file there. The bucket has no CORS, so the admin web server sends it, not the browser.
2. `POST /imports/{id}/check` reads the file. A file that can't be used at all is a 400 on `file`.
3. A job checks every product: `checking` → `checked`. **Nothing in the catalog changes.** `counts` and `/products?show=` tell what would happen; `/error-file` has the lines that would be left out.
4. `POST /imports/{id}/start`: `running` → `done`. Only good products are saved, the others are left out.

`mode`: `add_new` leaves out products that exist, `add_and_change` changes them.

## The file

- UTF-8, comma or semicolon. The first line has the column names, in any order. Unknown columns are skipped and reported.
- One line per pack size. Lines with the same product number, or the same name and brand, are one product. What belongs to the whole product may be empty on its other lines.
- A product is saved whole or not at all: one bad line leaves out all its lines.
- Which product: `product_number`, else `sku`, else it is new. Which pack size: `sku`, else the size.
- **An empty cell changes nothing.** `[empty]` empties an optional field.
- Pictures: file names of the media library in `image_files`, split with `;`.
- Attributes of our own are columns `attr_<code>`.
- A new product that is `active` in the file but not complete comes in as a draft, with `missing`. A change that would make an active product incomplete is left out.
- All other rules are those of the product form: the import runs the same request and the same `CreateProduct` / `UpdateProduct`.

The error file has the sent columns with `line` and `problem` in front. Correct it and send it again as it is.

An export can be imported again. Unchanged lines do nothing.

## The job

- `RunFileJob` on Horizon queue `files`, one worker, so files wait for each other. It works 40 seconds, then goes to the back of the queue.
- Each product is saved together with its row in `catalog.import_products`, so a job that dies goes on where it was and makes nothing twice.
- It acts as the person who started it (`Identity\Contracts\ActsAsStaff`). Rights are looked up at every run; without them the job fails.
- A product that someone changed after the check is left out.
- An email tells the person when an import or export is done.
- `catalog:clean-up-files` (hourly) deletes unfinished uploads after a day, files after 30 days and jobs after 90, and restarts lost jobs.

## Error codes

| Code | When |
|---|---|
| `FILE_JOB_WRONG_STATUS` (409) | for example start before the check is done (`job_status`) |
| `IMPORT_CHECK_TOO_OLD` (409) | checked more than 24 hours ago |
| `IMPORT_NOTHING_TO_DO` (409) | no line can be imported |
| `EXPORT_TOO_LARGE` (409) | more than 50,000 lines (`rows`) |
| `FILE_NOT_AVAILABLE` (404) | deleted, or never made |

## Starter products

`app/Modules/Catalog/Database/Starter/products.csv` has 527 everyday products with 801 pack sizes for the starter categories (KAN-382). Run `php artisan catalog:seed-categories` first, then choose the file on Catalog > Import and export with "Add new products only". Expected: 527 new, 0 left out.

- All products are drafts, so customers see none of them.
- **The MRPs are samples, not real prices.** All products are "No brand".
- What only the pack or a CA can tell is empty: tax class, shelf life, country of origin, maker, FSSAI licence, ingredients, barcode and photos.
- Medicines are left out on purpose; "First aid" has only things like cotton and bandages.
- To complete them: export the drafts, fill the columns, set `status` to `active` and import the file with "Add and change products".
- Importing the file again adds nothing twice.

`StarterProductsTest` checks that every line can be imported into the starter categories.

## Settings

`config/catalog.php`, block `files`. `CATALOG_FILES_URL` is the page of the admin web in the email. Files are on `CATALOG_MEDIA_DISK`, so API and worker must share it.

Cells that start with `=`, `+`, `-` or `@` get a `'` in front in every file we make, so Excel never runs them; an import takes it off.

Tests: `tests/Feature/Catalog/ImportsTest.php`, `ExportsTest.php`; helpers in `tests/Support/product-files.php`.
