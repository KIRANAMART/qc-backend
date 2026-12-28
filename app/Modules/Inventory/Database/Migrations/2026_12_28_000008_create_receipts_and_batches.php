<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/*
 * Goods receipts and batches (KAN-501, KAN-532, KAN-533). The pieces of all batches of a stock item are always its on_hand.
 */
return new class extends Migration
{
    public function up(): void
    {
        // GR-000037
        DB::statement('CREATE SEQUENCE inventory.goods_receipt_number');
        Schema::create('inventory.goods_receipts', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->unsignedInteger('number')->unique()->default(DB::raw("nextval('inventory.goods_receipt_number')"));
            $table->foreignUlid('order_id')->constrained('inventory.purchase_orders')->restrictOnDelete();
            $table->foreignUlid('supplier_id')->constrained('inventory.suppliers')->restrictOnDelete();
            $table->ulid('store_id');
            $table->ulid('city_id');
            // counting | finished | thrown_away
            $table->string('status', 12)->default('counting');
            $table->string('invoice_number', 40)->nullable();
            $table->date('invoice_date')->nullable();
            // What the supplier wants for this delivery, with GST. Only compared, nobody pays from here.
            $table->unsignedBigInteger('invoice_total_paise')->nullable();
            // What we took in, at the prices of the order with GST.
            $table->unsignedBigInteger('value_paise')->nullable();
            // Pieces that did not come: true = they come later, false = the order is closed. Null = all came.
            $table->boolean('rest_comes_later')->nullable();
            $table->ulid('started_by_id');
            $table->string('started_by_name', 120);
            $table->string('ended_by_name', 120)->nullable();
            $table->timestampTz('ended_at')->nullable();
            $table->timestampsTz();
            $table->index(['store_id', 'status', 'ended_at']);
            $table->index(['supplier_id', 'ended_at']);
        });
        DB::statement('ALTER SEQUENCE inventory.goods_receipt_number OWNED BY inventory.goods_receipts.number');
        DB::statement("ALTER TABLE inventory.goods_receipts ADD CONSTRAINT goods_receipts_status_check CHECK (CASE status
            WHEN 'counting' THEN ended_at IS NULL
            WHEN 'finished' THEN ended_at IS NOT NULL AND num_nulls(invoice_number, invoice_date, value_paise) = 0
            WHEN 'thrown_away' THEN ended_at IS NOT NULL
            ELSE false END)");
        // An order is counted by one receipt at a time, and an invoice comes in once.
        DB::statement("CREATE UNIQUE INDEX goods_receipts_one_open ON inventory.goods_receipts (order_id) WHERE status = 'counting'");
        DB::statement("CREATE UNIQUE INDEX goods_receipts_invoice_unique ON inventory.goods_receipts (supplier_id, lower(invoice_number)) WHERE status <> 'thrown_away'");

        Schema::create('inventory.goods_receipt_lines', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->foreignUlid('receipt_id')->constrained('inventory.goods_receipts')->cascadeOnDelete();
            $table->foreignUlid('order_line_id')->constrained('inventory.purchase_order_lines')->restrictOnDelete();
            $table->unsignedSmallInteger('position');
            $table->ulid('pack_size_id');
            $table->ulid('product_id');
            // Pieces that were still to come when the receipt was started.
            $table->unsignedInteger('expected');
            // Null = not counted yet. 0 is a count.
            $table->unsignedInteger('came')->nullable();
            // Of these, given back to the driver.
            $table->unsignedInteger('refused')->default(0);
            $table->string('refuse_reason', 20)->nullable();
            // The others: [{pieces, batch_number, expires_on, mrp_paise}]
            $table->jsonb('batches')->default('[]');
            $table->string('counted_by_name', 120)->nullable();
            $table->timestampTz('counted_at')->nullable();
            $table->unique(['receipt_id', 'order_line_id']);
        });
        DB::statement('ALTER TABLE inventory.goods_receipt_lines ADD CONSTRAINT goods_receipt_lines_refused_check CHECK (refused <= coalesce(came, 0) AND (refused = 0) = (refuse_reason IS NULL))');

        Schema::create('inventory.stock_batches', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            // The order batches were made in, the last thing that decides which one is sold first.
            $table->bigInteger('seq')->generatedAs()->always()->unique();
            $table->foreignUlid('stock_item_id')->constrained('inventory.stock_items')->restrictOnDelete();
            $table->ulid('store_id');
            $table->ulid('city_id');
            $table->ulid('pack_size_id');
            $table->ulid('product_id');
            // Null = nobody knows: pieces that were found or counted, or were here before batches existed.
            $table->string('batch_number', 40)->nullable();
            // Best before or use by.
            $table->date('expires_on')->nullable();
            // The last day customers may get it. Worked out by Domain\SellUntil, saved for the lists.
            $table->date('sell_until')->nullable();
            // On the pack.
            $table->unsignedBigInteger('mrp_paise')->nullable();
            // What one piece cost, with GST.
            $table->unsignedBigInteger('cost_paise')->nullable();
            $table->date('received_on');
            $table->foreignUlid('receipt_id')->nullable()->constrained('inventory.goods_receipts')->restrictOnDelete();
            $table->string('supplier_name', 80)->nullable();
            // Only Application\Stock\ChangeStock and Application\Batches\CorrectBatch write the two numbers.
            $table->integer('pieces')->default(0);
            // Of these, past the last day to sell: reserved, until somebody takes them off the shelf.
            $table->integer('blocked')->default(0);
            // Of number and date only.
            $table->unsignedInteger('version')->default(1);
            $table->timestampsTz();
            $table->index(['stock_item_id', 'sell_until']);
        });
        DB::statement('ALTER TABLE inventory.stock_batches ADD CONSTRAINT stock_batches_pieces_check CHECK (pieces >= 0 AND blocked BETWEEN 0 AND pieces)');
        DB::statement('ALTER TABLE inventory.stock_batches ADD CONSTRAINT stock_batches_date_check CHECK ((expires_on IS NULL) = (sell_until IS NULL))');
        DB::statement('CREATE INDEX stock_batches_expiry_index ON inventory.stock_batches (store_id, sell_until) WHERE pieces > 0');
        // Pieces nobody knows more about are in one batch per stock item.
        DB::statement('CREATE UNIQUE INDEX stock_batches_one_unknown ON inventory.stock_batches (stock_item_id) WHERE batch_number IS NULL AND expires_on IS NULL');

        // Stock that was here before.
        DB::statement("INSERT INTO inventory.stock_batches (id, stock_item_id, store_id, city_id, pack_size_id, product_id, received_on, pieces, created_at, updated_at)
            SELECT id, id, store_id, city_id, pack_size_id, product_id, (now() AT TIME ZONE 'Asia/Kolkata')::date, on_hand, now(), now() FROM inventory.stock_items WHERE on_hand > 0");

        // A movement is about one batch. Older ones have none.
        Schema::table('inventory.stock_movements', function (Blueprint $table): void {
            $table->ulid('batch_id')->nullable();
            $table->string('batch_number', 40)->nullable();
        });
        // Null = the batch that is sold first.
        Schema::table('inventory.stock_adjustments', fn (Blueprint $table) => $table->foreignUlid('batch_id')->nullable()->constrained('inventory.stock_batches')->restrictOnDelete());
    }

    public function down(): void
    {
        Schema::table('inventory.stock_adjustments', fn (Blueprint $table) => $table->dropColumn('batch_id'));
        Schema::table('inventory.stock_movements', fn (Blueprint $table) => $table->dropColumn(['batch_id', 'batch_number']));
        foreach (['stock_batches', 'goods_receipt_lines', 'goods_receipts'] as $table) {
            Schema::dropIfExists("inventory.{$table}");
        }
    }
};
