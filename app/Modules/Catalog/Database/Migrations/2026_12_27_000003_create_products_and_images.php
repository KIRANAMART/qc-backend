<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/*
 * Products with their pack sizes, answers and images (KAN-369). The unique indexes back up the checks in the code,
 * which run one at a time (Application\Products\ProductTransaction).
 */
return new class extends Migration
{
    public function up(): void
    {
        $this->createImages();
        $this->createProducts();
        $this->createProductParts();

        Schema::table('catalog.categories', function (Blueprint $table): void {
            $table->foreignUlid('image_id')->nullable()->index()->constrained('catalog.images');
            // Main categories only, like the product group: is what is inside food? Decides which attributes are asked.
            $table->boolean('food')->nullable();
        });
        DB::statement("UPDATE catalog.categories SET food = (product_group <> 'basic_medicines') WHERE parent_id IS NULL");
        DB::statement('ALTER TABLE catalog.categories ADD CONSTRAINT categories_food_check CHECK ((parent_id IS NULL) = (food IS NOT NULL))');

        Schema::table('catalog.brands', function (Blueprint $table): void {
            $table->foreignUlid('image_id')->nullable()->index()->constrained('catalog.images');
        });

        // The product form asks every food for it (CAT-W2).
        DB::table('catalog.attributes')->where('built_in', true)->where('code', 'shelf_life')->update(['required' => true]);
    }

    public function down(): void
    {
        DB::table('catalog.attributes')->where('built_in', true)->where('code', 'shelf_life')->update(['required' => false]);
        Schema::table('catalog.brands', fn (Blueprint $table) => $table->dropColumn('image_id'));
        Schema::table('catalog.categories', fn (Blueprint $table) => $table->dropColumn(['image_id', 'food']));
        Schema::dropIfExists('catalog.product_images');
        Schema::dropIfExists('catalog.product_answers');
        Schema::dropIfExists('catalog.product_variants');
        Schema::dropIfExists('catalog.products');
        Schema::dropIfExists('catalog.image_uploads');
        Schema::dropIfExists('catalog.images');
    }

    private function createImages(): void
    {
        Schema::create('catalog.images', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->string('file_name', 150);
            $table->string('alt_text', 125)->nullable();
            $table->string('status', 12)->default('processing');

            // The original, upright. Private: customers only ever get the shop sizes.
            $table->string('original_key', 200);
            $table->boolean('original_cleaned')->default(false);
            $table->string('mime_type', 20);
            $table->unsignedInteger('width');
            $table->unsignedInteger('height');
            $table->unsignedInteger('size_bytes');
            // Of the uploaded bytes, to notice the same file twice.
            $table->char('checksum', 64)->index();

            // {x, y, size, rotate} on the upright original; null = the whole picture on a white square.
            $table->jsonb('crop')->nullable();
            // Goes up with every new picture or crop and is part of the address, so a cache never shows an old one.
            $table->unsignedInteger('revision')->default(1);
            $table->unsignedInteger('rendered_revision')->nullable();

            $table->ulid('created_by_id')->nullable();
            $table->string('created_by_name', 120)->nullable();
            $this->recordColumns($table);
            $table->index('created_at');
        });
        DB::statement("ALTER TABLE catalog.images ADD CONSTRAINT images_status_check CHECK (status IN ('processing', 'ready', 'failed'))");

        Schema::create('catalog.image_uploads', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->string('file_name', 150);
            $table->string('used_for', 10);
            $table->string('storage_key', 200);
            $table->ulid('staff_id')->nullable();
            $table->timestampTz('expires_at')->index();
            $table->timestampsTz();
        });
    }

    private function createProducts(): void
    {
        // PR-000482. Never used again, also not after a delete.
        DB::statement('CREATE SEQUENCE catalog.product_number');

        Schema::create('catalog.products', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->unsignedInteger('number')->unique()->default(DB::raw("nextval('catalog.product_number')"));
            $table->string('name', 120);
            $table->foreignUlid('brand_id')->nullable()->index()->constrained('catalog.brands');
            // "No brand" is an answer; no brand picked yet is not.
            $table->boolean('unbranded')->default(false);
            $table->foreignUlid('category_id')->index()->constrained('catalog.categories');
            $table->foreignUlid('tax_class_id')->nullable()->index()->constrained('catalog.tax_classes');
            $table->text('description')->nullable();
            $table->string('sold_as', 10);
            $table->string('status', 10);
            $table->timestampTz('status_changed_at');
            $table->string('status_changed_by_name', 120)->nullable();

            // Medicines only: a pharmacist checked that it may be sold without a prescription.
            $table->timestampTz('no_prescription_at')->nullable();
            $table->ulid('no_prescription_by_id')->nullable();
            $table->string('no_prescription_by_name', 120)->nullable();

            // As printed on the pack; packed goods only.
            $table->string('label_role', 12)->nullable();
            $table->string('label_maker', 300)->nullable();
            $table->string('label_care', 200)->nullable();
            $table->string('label_importer', 300)->nullable();
            $table->char('label_fssai', 14)->nullable();
            $table->text('label_ingredients')->nullable();
            $table->text('label_nutrition')->nullable();

            $table->string('created_by_name', 120)->nullable();
            $this->recordColumns($table);
            $table->index('updated_at');
        });
        // Belongs to the column, so it goes away with the table (migrate:fresh drops tables, not lone sequences).
        DB::statement('ALTER SEQUENCE catalog.product_number OWNED BY catalog.products.number');
        DB::statement("CREATE UNIQUE INDEX products_brand_name_unique ON catalog.products (coalesce(brand_id, ''), lower(name)) WHERE deleted_at IS NULL");
        DB::statement("ALTER TABLE catalog.products ADD CONSTRAINT products_status_check CHECK (status IN ('draft', 'active', 'hidden'))");
        DB::statement("ALTER TABLE catalog.products ADD CONSTRAINT products_sold_as_check CHECK (sold_as IN ('packed', 'loose'))");
        DB::statement('ALTER TABLE catalog.products ADD CONSTRAINT products_brand_check CHECK (NOT (unbranded AND brand_id IS NOT NULL))');
    }

    private function createProductParts(): void
    {
        Schema::create('catalog.product_variants', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->foreignUlid('product_id')->constrained('catalog.products');
            $table->unsignedSmallInteger('position');
            $table->decimal('size', 9, 3);
            $table->string('unit', 10);
            $table->unsignedInteger('mrp_paise')->nullable();
            $table->string('sku', 32);
            $table->string('barcode', 14)->nullable();
            $table->string('status', 10)->default('active');
            $table->timestampsTz();
            // Set together with the product, so its SKUs and barcodes are free again.
            $table->softDeletesTz();
            $table->index(['product_id', 'position']);
        });
        DB::statement('CREATE UNIQUE INDEX product_variants_sku_unique ON catalog.product_variants (sku) WHERE deleted_at IS NULL');
        // 012345678905 and 0012345678905 are the same code.
        DB::statement("CREATE UNIQUE INDEX product_variants_barcode_unique ON catalog.product_variants (lpad(barcode, 14, '0')) WHERE deleted_at IS NULL AND barcode IS NOT NULL");
        DB::statement("ALTER TABLE catalog.product_variants ADD CONSTRAINT product_variants_status_check CHECK (status IN ('active', 'hidden'))");
        DB::statement('ALTER TABLE catalog.product_variants ADD CONSTRAINT product_variants_numbers_check CHECK (size > 0 AND (mrp_paise IS NULL OR mrp_paise > 0))');

        Schema::create('catalog.product_answers', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->foreignUlid('product_id')->constrained('catalog.products');
            // Only for attributes that belong to each pack size.
            $table->foreignUlid('variant_id')->nullable()->index()->constrained('catalog.product_variants');
            $table->foreignUlid('attribute_id')->index()->constrained('catalog.attributes');
            // One of these four, by the type of the attribute.
            $table->foreignUlid('value_id')->nullable()->index()->constrained('catalog.attribute_values');
            $table->decimal('number', 9, 3)->nullable();
            $table->boolean('boolean')->nullable();
            $table->string('text', 60)->nullable();
        });
        DB::statement("CREATE UNIQUE INDEX product_answers_unique ON catalog.product_answers (product_id, coalesce(variant_id, ''), attribute_id)");
        DB::statement('ALTER TABLE catalog.product_answers ADD CONSTRAINT product_answers_one_check CHECK (num_nonnulls(value_id, number, "boolean", text) = 1)');

        Schema::create('catalog.product_images', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->foreignUlid('product_id')->constrained('catalog.products');
            $table->foreignUlid('image_id')->index()->constrained('catalog.images');
            // Null = shown for all pack sizes.
            $table->foreignUlid('variant_id')->nullable()->index()->constrained('catalog.product_variants');
            $table->unsignedSmallInteger('position');
            $table->unique(['product_id', 'image_id']);
        });
    }

    /** The columns of Domain\Models\CatalogRecord. */
    private function recordColumns(Blueprint $table): void
    {
        $table->unsignedInteger('version')->default(1);
        $table->ulid('updated_by_id')->nullable();
        $table->string('updated_by_name', 120)->nullable();
        $table->timestampsTz();
        $table->softDeletesTz();
    }
};
