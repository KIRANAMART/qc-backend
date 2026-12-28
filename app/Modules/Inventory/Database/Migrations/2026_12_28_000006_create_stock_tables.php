<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/*
 * Stock of our dark stores, every movement of it, adjustments and stock counts (KAN-500, KAN-528).
 * Pieces are whole packs of one pack size. Ids of other modules have no foreign key: their tables are not ours.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('inventory.stock_items', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->ulid('store_id');
            // The city of the store never changes. It is here for the access check.
            $table->ulid('city_id');
            // Whose goods they are. Null = ours; a vendor that keeps its goods in our store has its own row.
            $table->ulid('vendor_id')->nullable();
            $table->ulid('pack_size_id');
            $table->ulid('product_id');
            // Always the sum of the movements. Only Application\Stock\ChangeStock writes the two numbers.
            $table->integer('on_hand')->default(0);
            // Still on the shelf, but promised: orders, or an adjustment that waits for approval.
            $table->integer('reserved')->default(0);
            // Null = no warning.
            $table->unsignedInteger('reorder_level')->nullable();
            // False = the store does not keep this product any more.
            $table->boolean('kept')->default(true);
            // Of the reorder level only: orders change the stock all day and must not disturb who edits the level.
            $table->unsignedInteger('version')->default(1);
            $table->string('level_changed_by_name', 120)->nullable();
            $table->timestampTz('stock_changed_at')->nullable();
            $table->timestampsTz();
            $table->index('pack_size_id');
            $table->index('city_id');
        });
        DB::statement("CREATE UNIQUE INDEX stock_items_place_unique ON inventory.stock_items (store_id, pack_size_id, coalesce(vendor_id, ''))");
        // The last guard, behind the row lock.
        DB::statement('ALTER TABLE inventory.stock_items ADD CONSTRAINT stock_items_on_hand_check CHECK (on_hand >= 0)');
        DB::statement('ALTER TABLE inventory.stock_items ADD CONSTRAINT stock_items_reserved_check CHECK (reserved BETWEEN 0 AND on_hand)');
        DB::statement('ALTER TABLE inventory.stock_items ADD CONSTRAINT stock_items_kept_check CHECK (kept OR on_hand = 0)');

        Schema::create('inventory.stock_movements', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            // The order things happened in: given out while the stock item is locked.
            $table->bigInteger('seq')->generatedAs()->always()->unique();
            $table->foreignUlid('stock_item_id')->constrained('inventory.stock_items')->restrictOnDelete();
            $table->ulid('store_id');
            $table->ulid('city_id');
            $table->ulid('vendor_id')->nullable();
            $table->ulid('pack_size_id');
            $table->ulid('product_id');
            // See Domain\Enums\MovementType.
            $table->string('type', 10);
            $table->integer('quantity');
            $table->integer('balance_after');
            // What it belongs to: adjustment, count, later order and goods receipt.
            $table->string('ref_type', 20);
            $table->ulid('ref_id');
            $table->string('ref_number', 40);
            // Null = the system.
            $table->ulid('actor_id')->nullable();
            $table->string('actor_name', 120)->nullable();
            $table->string('approved_by_name', 120)->nullable();
            $table->string('note', 200)->nullable();
            $table->timestampTz('created_at');
            $table->index(['stock_item_id', 'seq']);
            $table->index(['store_id', 'seq']);
            $table->index(['store_id', 'created_at']);
            $table->index(['ref_type', 'ref_id']);
        });
        DB::statement('ALTER TABLE inventory.stock_movements ADD CONSTRAINT stock_movements_quantity_check CHECK (quantity <> 0 AND balance_after >= 0)');
        // Nobody corrects the ledger afterwards, also not by hand in the database. A mistake gets a second movement.
        DB::unprepared(<<<'SQL'
            CREATE OR REPLACE FUNCTION inventory.stock_movements_is_append_only() RETURNS trigger LANGUAGE plpgsql AS $$
            BEGIN
                RAISE EXCEPTION 'inventory.stock_movements is append-only';
            END $$;
            CREATE TRIGGER stock_movements_append_only BEFORE UPDATE OR DELETE ON inventory.stock_movements
                FOR EACH ROW EXECUTE FUNCTION inventory.stock_movements_is_append_only();
            SQL);

        // AD-000214
        DB::statement('CREATE SEQUENCE inventory.stock_adjustment_number');
        Schema::create('inventory.stock_adjustments', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->unsignedInteger('number')->unique()->default(DB::raw("nextval('inventory.stock_adjustment_number')"));
            $table->foreignUlid('stock_item_id')->constrained('inventory.stock_items')->restrictOnDelete();
            $table->ulid('store_id');
            $table->ulid('city_id');
            $table->ulid('pack_size_id');
            $table->ulid('product_id');
            // damaged | expired | missing | found | correction
            $table->string('reason', 10);
            // Below 0 = taken out.
            $table->integer('quantity');
            // Of one piece on that day: buying cost, else MRP. Null when neither was known.
            $table->unsignedBigInteger('piece_value_paise')->nullable();
            // cost | mrp
            $table->string('value_basis', 4)->nullable();
            $table->string('note', 200)->nullable();
            // saved | waiting | rejected | reversed
            $table->string('status', 10);
            // The same key again is the same adjustment, not a second one.
            $table->string('idempotency_key', 64);
            $table->ulid('created_by_id');
            $table->string('created_by_name', 120);
            $table->ulid('decided_by_id')->nullable();
            $table->string('decided_by_name', 120)->nullable();
            $table->timestampTz('decided_at')->nullable();
            // Why it was rejected.
            $table->string('decision_note', 200)->nullable();
            $table->ulid('reversed_by_id')->nullable();
            $table->string('reversed_by_name', 120)->nullable();
            $table->timestampTz('reversed_at')->nullable();
            $table->timestampsTz();
            $table->unique(['created_by_id', 'idempotency_key']);
            $table->index(['store_id', 'status', 'created_at']);
        });
        DB::statement('ALTER SEQUENCE inventory.stock_adjustment_number OWNED BY inventory.stock_adjustments.number');
        DB::statement("ALTER TABLE inventory.stock_adjustments ADD CONSTRAINT stock_adjustments_status_check CHECK (CASE status
            WHEN 'saved' THEN reversed_at IS NULL
            WHEN 'waiting' THEN num_nonnulls(decided_at, reversed_at) = 0
            WHEN 'rejected' THEN decided_at IS NOT NULL AND decision_note IS NOT NULL AND reversed_at IS NULL
            WHEN 'reversed' THEN reversed_at IS NOT NULL
            ELSE false END)");
        DB::statement("ALTER TABLE inventory.stock_adjustments ADD CONSTRAINT stock_adjustments_quantity_check CHECK (CASE
            WHEN reason = 'found' THEN quantity > 0
            WHEN reason = 'correction' THEN quantity <> 0 AND note IS NOT NULL
            ELSE quantity < 0 END)");

        // SC-000015
        DB::statement('CREATE SEQUENCE inventory.stock_count_number');
        Schema::create('inventory.stock_counts', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->unsignedInteger('number')->unique()->default(DB::raw("nextval('inventory.stock_count_number')"));
            $table->ulid('store_id');
            $table->ulid('city_id');
            // store | categories | products
            $table->string('scope', 10);
            $table->jsonb('category_ids')->default('[]');
            // "Snacks and biscuits", as it was called on that day
            $table->string('title', 200);
            // counting | to_review | finished | rejected | cancelled
            $table->string('status', 10);
            // The count whose lines are counted again here.
            $table->ulid('again_of_id')->nullable()->unique();
            $table->ulid('created_by_id');
            $table->string('created_by_name', 120);
            $table->timestampTz('last_counted_at')->nullable();
            $table->timestampTz('submitted_at')->nullable();
            // Who approved, rejected or cancelled it. Null when a count without differences finished by itself.
            $table->ulid('decided_by_id')->nullable();
            $table->string('decided_by_name', 120)->nullable();
            $table->timestampTz('decided_at')->nullable();
            $table->string('decision_note', 200)->nullable();
            $table->timestampsTz();
            $table->index(['store_id', 'status', 'created_at']);
        });
        Schema::table('inventory.stock_counts', fn (Blueprint $table) => $table->foreign('again_of_id')->references('id')->on('inventory.stock_counts'));
        DB::statement('ALTER SEQUENCE inventory.stock_count_number OWNED BY inventory.stock_counts.number');
        DB::statement("ALTER TABLE inventory.stock_counts ADD CONSTRAINT stock_counts_status_check CHECK (CASE status
            WHEN 'counting' THEN num_nonnulls(submitted_at, decided_at) = 0
            WHEN 'to_review' THEN submitted_at IS NOT NULL AND decided_at IS NULL
            WHEN 'finished' THEN submitted_at IS NOT NULL
            WHEN 'rejected' THEN decided_at IS NOT NULL AND decision_note IS NOT NULL
            WHEN 'cancelled' THEN decided_at IS NOT NULL
            ELSE false END)");

        Schema::create('inventory.stock_count_lines', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->foreignUlid('count_id')->constrained('inventory.stock_counts')->cascadeOnDelete();
            $table->ulid('store_id');
            // The place in the list, products A to Z; added ones at the end.
            $table->unsignedInteger('position');
            // A pack size may have no stock item yet: the first count of a new store.
            $table->ulid('pack_size_id');
            $table->ulid('product_id');
            // Null = not counted. 0 is a count.
            $table->unsignedInteger('counted')->nullable();
            // On hand at the moment it was counted. Never shown while the count is running.
            $table->unsignedInteger('expected')->nullable();
            $table->ulid('counted_by_id')->nullable();
            $table->string('counted_by_name', 120)->nullable();
            $table->timestampTz('counted_at')->nullable();
            // Buying cost of a piece, else MRP, when the count was sent to the review.
            $table->unsignedBigInteger('piece_value_paise')->nullable();
            // Left out of the approval and counted again in a new count.
            $table->boolean('recount')->default(false);
            // While the count is running or waits for the review.
            $table->boolean('open')->default(true);
            $table->unique(['count_id', 'pack_size_id']);
            $table->index(['count_id', 'position']);
        });
        DB::statement('ALTER TABLE inventory.stock_count_lines ADD CONSTRAINT stock_count_lines_counted_check CHECK (num_nonnulls(counted, expected, counted_by_id, counted_at) IN (0, 4))');
        // A product is in one open count of a store only.
        DB::statement('CREATE UNIQUE INDEX stock_count_lines_one_open ON inventory.stock_count_lines (store_id, pack_size_id) WHERE open');
    }

    public function down(): void
    {
        foreach (['stock_count_lines', 'stock_counts', 'stock_adjustments', 'stock_movements', 'stock_items'] as $table) {
            Schema::dropIfExists("inventory.{$table}");
        }
        DB::statement('DROP FUNCTION IF EXISTS inventory.stock_movements_is_append_only()');
    }
};
