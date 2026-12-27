<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/*
 * Products vendors ask for (KAN-406). They wait here, outside the master catalog, until staff decide (doc T9).
 * catalog.vendor_listings has only what an approval needs; KAN-371 adds pause, remove and the vendor's own screens.
 */
return new class extends Migration
{
    public function up(): void
    {
        // NP-000214
        DB::statement('CREATE SEQUENCE catalog.product_request_number');

        Schema::create('catalog.product_requests', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->unsignedInteger('number')->unique()->default(DB::raw("nextval('catalog.product_request_number')"));
            $table->string('status', 10)->default('waiting');

            // Partners module: vendor and its locations. An empty list for vendors that keep stock in our dark store.
            $table->ulid('vendor_id')->index();
            $table->jsonb('location_ids')->default('[]');
            $table->ulid('sent_by_id');
            $table->string('sent_by_name', 120);
            $table->timestampTz('sent_at');
            $table->string('vendor_note', 300)->nullable();
            // The rejected or withdrawn request this one repeats.
            $table->foreignUlid('previous_request_id')->nullable()->unique();

            // The answers of the vendor. They never change, also not when staff correct them in the product.
            $table->string('name', 120);
            $table->string('brand_name', 60)->nullable();
            $table->boolean('unbranded')->default(false);
            $table->foreignUlid('category_id')->index()->constrained('catalog.categories');
            $table->string('sold_as', 10);
            // Codes of the built in attributes.
            $table->string('food_type', 20)->nullable();
            $table->string('storage', 20)->nullable();
            $table->unsignedSmallInteger('shelf_life')->nullable();
            $table->string('country_of_origin', 2)->nullable();
            $table->string('label_maker', 300)->nullable();
            $table->string('label_care', 200)->nullable();
            $table->char('label_fssai', 14)->nullable();
            $table->text('label_ingredients')->nullable();

            // Is it in the catalog already? Worked out on arrival and each time staff open the request.
            $table->string('match', 12)->default('none');

            $table->string('decision', 20)->nullable();
            $table->foreignUlid('product_id')->nullable()->index()->constrained('catalog.products');
            $table->string('reject_reason', 30)->nullable();
            $table->string('message', 300)->nullable();
            $table->ulid('decided_by_id')->nullable();
            $table->string('decided_by_name', 120)->nullable();
            $table->timestampTz('decided_at')->nullable();
            $table->timestampsTz();
            $table->index(['status', 'sent_at']);
        });
        // After the primary key it points to.
        Schema::table('catalog.product_requests', fn (Blueprint $table) => $table->foreign('previous_request_id')->references('id')->on('catalog.product_requests'));
        // Belongs to the column, so it goes away with the table (migrate:fresh drops tables, not lone sequences).
        DB::statement('ALTER SEQUENCE catalog.product_request_number OWNED BY catalog.product_requests.number');
        DB::statement("ALTER TABLE catalog.product_requests ADD CONSTRAINT product_requests_status_check CHECK (status IN ('waiting', 'approved', 'rejected', 'withdrawn'))");
        DB::statement("ALTER TABLE catalog.product_requests ADD CONSTRAINT product_requests_decision_check CHECK (
            CASE status WHEN 'approved' THEN decision IN ('new_product', 'added_to_existing') AND product_id IS NOT NULL
                        WHEN 'rejected' THEN decision = 'rejected' AND reject_reason IS NOT NULL AND product_id IS NULL
                        ELSE decision IS NULL AND product_id IS NULL END)");

        Schema::create('catalog.product_request_sizes', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->foreignUlid('request_id')->constrained('catalog.product_requests')->cascadeOnDelete();
            $table->unsignedSmallInteger('position');
            $table->decimal('size', 9, 3);
            $table->string('unit', 10);
            $table->unsignedInteger('mrp_paise');
            $table->string('barcode', 14)->nullable();
            // The pack size it became; null = not decided, or staff left it out.
            $table->foreignUlid('variant_id')->nullable()->index()->constrained('catalog.product_variants');
            // Staff added it to the product. False = the product had it.
            $table->boolean('added')->default(false);
            $table->unique(['request_id', 'position']);
        });

        Schema::create('catalog.product_request_photos', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->foreignUlid('request_id')->constrained('catalog.product_requests')->cascadeOnDelete();
            $table->unsignedSmallInteger('position');
            $table->string('kind', 10);
            $table->string('file_name', 150);
            // Private, on the disk of the media library.
            $table->string('storage_key', 200);
            $table->string('mime_type', 20);
            $table->unsignedInteger('width');
            $table->unsignedInteger('height');
            $table->unsignedInteger('size_bytes');
            $table->char('checksum', 64);
            // Its copy in the media library, made on approval.
            $table->foreignUlid('image_id')->nullable()->index()->constrained('catalog.images')->nullOnDelete();
            $table->unique(['request_id', 'position']);
        });

        Schema::create('catalog.vendor_listings', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->ulid('vendor_id');
            // Null = the vendor keeps its stock in our dark store.
            $table->ulid('location_id')->nullable()->index();
            $table->foreignUlid('variant_id')->index()->constrained('catalog.product_variants');
            // The request it came from; null = picked from the catalog by the vendor (KAN-371).
            $table->foreignUlid('product_request_id')->nullable()->index()->constrained('catalog.product_requests');
            $table->timestampsTz();
        });
        DB::statement("CREATE UNIQUE INDEX vendor_listings_unique ON catalog.vendor_listings (vendor_id, coalesce(location_id, ''), variant_id)");
    }

    public function down(): void
    {
        Schema::dropIfExists('catalog.vendor_listings');
        Schema::dropIfExists('catalog.product_request_photos');
        Schema::dropIfExists('catalog.product_request_sizes');
        Schema::dropIfExists('catalog.product_requests');
    }
};
