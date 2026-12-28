<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Stock of vendors (KAN-502): at their own locations, or in our dark stores. The same items, ledger and batches as our own goods. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('inventory.stock_items', function (Blueprint $table): void {
            $table->ulid('store_id')->nullable()->change();
            // Of the vendor, instead of one of our stores.
            $table->ulid('location_id')->nullable();
            // What the vendor sells in its portal. Empty again when it takes the product off its list.
            $table->ulid('listing_id')->nullable()->index();
            // The first count or movement. Before it nobody knows how many there are.
            $table->timestampTz('counted_at')->nullable();
            $table->timestampTz('sold_out_at')->nullable();
            $table->ulid('sold_out_by_id')->nullable();
            $table->string('sold_out_by_name', 120)->nullable();
            $table->index('vendor_id');
        });
        DB::statement('UPDATE inventory.stock_items i SET counted_at = coalesce(i.stock_changed_at, i.created_at) WHERE EXISTS (SELECT 1 FROM inventory.stock_movements m WHERE m.stock_item_id = i.id)');
        DB::statement('ALTER TABLE inventory.stock_items ADD CONSTRAINT stock_items_place_check CHECK (num_nonnulls(store_id, location_id) = 1 AND (location_id IS NULL OR vendor_id IS NOT NULL))');
        DB::statement('CREATE UNIQUE INDEX stock_items_listing_unique ON inventory.stock_items (listing_id) WHERE location_id IS NOT NULL');

        Schema::table('inventory.stock_movements', function (Blueprint $table): void {
            $table->ulid('store_id')->nullable()->change();
            $table->ulid('location_id')->nullable()->index();
        });
        DB::statement('ALTER TABLE inventory.stock_movements ADD CONSTRAINT stock_movements_place_check CHECK (num_nonnulls(store_id, location_id) = 1)');
        Schema::table('inventory.stock_batches', fn (Blueprint $table) => $table->ulid('store_id')->nullable()->change());

        // "Tell me when 10 are left", also for products nobody counted yet and for those in our stores.
        Schema::create('inventory.listing_levels', function (Blueprint $table): void {
            $table->ulid('listing_id')->primary();
            $table->ulid('vendor_id')->index();
            $table->unsignedInteger('low_at');
            $table->string('changed_by_name', 120);
            $table->timestampsTz();
        });

        // "Add new goods", so that it is added once and can be taken back.
        Schema::create('inventory.vendor_goods', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->foreignUlid('stock_item_id')->constrained('inventory.stock_items')->restrictOnDelete();
            $table->ulid('vendor_id');
            $table->ulid('listing_id');
            $table->unsignedInteger('pieces');
            // It was marked as sold out before, and this put it back on sale.
            $table->boolean('sold_again')->default(false);
            $table->string('idempotency_key', 64);
            $table->ulid('created_by_id');
            $table->string('created_by_name', 120);
            $table->timestampTz('undone_at')->nullable();
            $table->timestampsTz();
            $table->unique(['vendor_id', 'idempotency_key']);
        });

        Schema::create('inventory.stock_files', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->bigInteger('number')->generatedAs()->always()->unique();
            $table->ulid('vendor_id');
            $table->ulid('location_id');
            // As it was called then.
            $table->string('location_name', 120);
            $table->string('status', 10);
            $table->string('file_name', 150);
            $table->jsonb('columns')->default('[]');
            $table->unsignedInteger('rows')->default(0);
            $table->jsonb('counts')->nullable();
            $table->string('problem', 300)->nullable();
            $table->boolean('has_file')->default(false);
            $table->boolean('has_error_file')->default(false);
            $table->ulid('created_by_id');
            $table->string('created_by_name', 120);
            $table->timestampTz('checked_at')->nullable();
            $table->timestampTz('started_at')->nullable();
            // Files of one vendor are saved one after the other, in this order.
            $table->timestampTz('queued_at')->nullable();
            $table->timestampTz('finished_at')->nullable();
            // Sign of life of the worker.
            $table->timestampTz('worked_at')->nullable();
            $table->timestampTz('cleaned_at')->nullable();
            $table->timestampsTz();
            $table->index(['vendor_id', 'status']);
            $table->index(['status', 'created_at']);
        });

        Schema::create('inventory.stock_file_rows', function (Blueprint $table): void {
            $table->id();
            $table->foreignUlid('stock_file_id')->constrained('inventory.stock_files')->cascadeOnDelete();
            $table->unsignedInteger('line');
            // As it was sent, for the error file.
            $table->jsonb('cells');
            // left_out | unchanged | checked | saved
            $table->string('status', 10);
            $table->string('problem_column', 20)->nullable();
            $table->string('problem', 300)->nullable();
            $table->ulid('listing_id')->nullable();
            // What the check saw. Null = never counted. The row is left out when this changed.
            $table->unsignedInteger('old_on_hand')->nullable();
            // Null = the number stays.
            $table->unsignedInteger('new_on_hand')->nullable();
            // Null = the switch stays.
            $table->boolean('sold_out')->nullable();
            $table->boolean('changes_low_at')->default(false);
            // Null together with changes_low_at = no warning any more.
            $table->unsignedInteger('low_at')->nullable();
            // Pieces customers can buy after this row.
            $table->unsignedInteger('to_sell')->nullable();
            // moved | large
            $table->string('look_again', 10)->nullable();
            $table->index(['stock_file_id', 'status', 'line']);
        });
    }

    public function down(): void
    {
        foreach (['stock_file_rows', 'stock_files', 'vendor_goods', 'listing_levels'] as $table) {
            Schema::dropIfExists("inventory.{$table}");
        }
        DB::statement('ALTER TABLE inventory.stock_movements DROP CONSTRAINT stock_movements_place_check');
        DB::statement('ALTER TABLE inventory.stock_items DROP CONSTRAINT stock_items_place_check');
        // Works only while no vendor has stock at an own location: the ledger is never deleted.
        Schema::table('inventory.stock_batches', fn (Blueprint $table) => $table->ulid('store_id')->nullable(false)->change());
        Schema::table('inventory.stock_movements', function (Blueprint $table): void {
            $table->ulid('store_id')->nullable(false)->change();
            $table->dropColumn('location_id');
        });
        Schema::table('inventory.stock_items', function (Blueprint $table): void {
            $table->ulid('store_id')->nullable(false)->change();
            $table->dropIndex(['vendor_id']);
            $table->dropColumn(['location_id', 'listing_id', 'counted_at', 'sold_out_at', 'sold_out_by_id', 'sold_out_by_name']);
        });
    }
};
