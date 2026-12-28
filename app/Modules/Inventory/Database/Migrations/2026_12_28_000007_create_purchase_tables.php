<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/*
 * Suppliers and purchase orders (KAN-501, KAN-531). Money is whole paise. Ids of other modules have no foreign key.
 */
return new class extends Migration
{
    public function up(): void
    {
        // SU-000001
        DB::statement('CREATE SEQUENCE inventory.supplier_number');
        Schema::create('inventory.suppliers', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->unsignedInteger('number')->unique()->default(DB::raw("nextval('inventory.supplier_number')"));
            $table->string('name', 80);
            // On the invoice, when it differs from the name.
            $table->string('legal_name', 120)->nullable();
            // Null = not registered for GST, then its orders have no GST.
            $table->char('gstin', 15)->nullable()->unique();
            // food | medicines | other
            $table->jsonb('sells');
            $table->char('fssai_number', 14)->nullable();
            $table->date('fssai_until')->nullable();
            $table->string('drug_licence_number', 60)->nullable();
            $table->date('drug_licence_until')->nullable();
            $table->string('contact_name', 80);
            $table->string('phone', 13);
            $table->string('email', 254)->nullable();
            $table->string('address', 200)->nullable();
            $table->string('city_name', 80)->nullable();
            $table->char('pincode', 6)->nullable();
            $table->unsignedSmallInteger('payment_days')->default(0);
            $table->unsignedSmallInteger('lead_days')->default(1);
            $table->unsignedBigInteger('min_order_paise')->nullable();
            $table->boolean('active')->default(true);
            $table->unsignedInteger('version')->default(1);
            $table->string('created_by_name', 120)->nullable();
            $table->string('updated_by_name', 120)->nullable();
            $table->timestampsTz();
        });
        DB::statement('ALTER SEQUENCE inventory.supplier_number OWNED BY inventory.suppliers.number');
        DB::statement('CREATE INDEX suppliers_name_index ON inventory.suppliers (lower(name))');

        // Where it delivers.
        Schema::create('inventory.supplier_cities', function (Blueprint $table): void {
            $table->foreignUlid('supplier_id')->constrained('inventory.suppliers')->cascadeOnDelete();
            $table->ulid('city_id');
            $table->primary(['supplier_id', 'city_id']);
            $table->index('city_id');
        });

        // PO-000046
        DB::statement('CREATE SEQUENCE inventory.purchase_order_number');
        Schema::create('inventory.purchase_orders', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->unsignedInteger('number')->unique()->default(DB::raw("nextval('inventory.purchase_order_number')"));
            $table->foreignUlid('supplier_id')->constrained('inventory.suppliers')->restrictOnDelete();
            $table->ulid('store_id');
            $table->ulid('city_id');
            // draft | sent | partly_received | closed | cancelled, see Domain\Enums\PurchaseOrderStatus
            $table->string('status', 20)->default('draft');
            $table->date('expected_on');
            // For the supplier, printed on the order.
            $table->string('note', 300)->nullable();
            // The sum of the lines.
            $table->unsignedBigInteger('goods_paise')->default(0);
            $table->unsignedBigInteger('gst_paise')->default(0);
            // A draft that waits for somebody who may approve.
            $table->timestampTz('approval_asked_at')->nullable();
            $table->string('approval_asked_by_name', 120)->nullable();
            // Why the approver sent the draft back. Gone when it is asked for again.
            $table->string('sent_back_reason', 200)->nullable();
            $table->string('approved_by_name', 120)->nullable();
            $table->timestampTz('sent_at')->nullable();
            $table->string('sent_by_name', 120)->nullable();
            // The address the order went to. Null = sent in another way.
            $table->string('sent_to_email', 254)->nullable();
            // Closed or cancelled.
            $table->timestampTz('ended_at')->nullable();
            $table->string('ended_by_name', 120)->nullable();
            $table->string('end_reason', 200)->nullable();
            $table->string('idempotency_key', 64);
            $table->ulid('created_by_id');
            $table->string('created_by_name', 120);
            $table->unsignedInteger('version')->default(1);
            $table->timestampsTz();
            $table->unique(['created_by_id', 'idempotency_key']);
            $table->index(['store_id', 'status', 'expected_on']);
            $table->index(['supplier_id', 'created_at']);
        });
        DB::statement('ALTER SEQUENCE inventory.purchase_order_number OWNED BY inventory.purchase_orders.number');
        DB::statement("ALTER TABLE inventory.purchase_orders ADD CONSTRAINT purchase_orders_status_check CHECK (CASE status
            WHEN 'draft' THEN num_nonnulls(sent_at, ended_at) = 0
            WHEN 'sent' THEN sent_at IS NOT NULL AND ended_at IS NULL AND approval_asked_at IS NULL
            WHEN 'partly_received' THEN sent_at IS NOT NULL AND ended_at IS NULL
            WHEN 'closed' THEN sent_at IS NOT NULL AND ended_at IS NOT NULL
            WHEN 'cancelled' THEN sent_at IS NOT NULL AND ended_at IS NOT NULL AND end_reason IS NOT NULL
            ELSE false END)");

        Schema::create('inventory.purchase_order_lines', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->foreignUlid('order_id')->constrained('inventory.purchase_orders')->cascadeOnDelete();
            $table->unsignedSmallInteger('position');
            $table->ulid('pack_size_id');
            $table->ulid('product_id');
            // As they were on the day of the order.
            $table->string('product_name', 300);
            $table->string('sku', 60);
            $table->string('hsn_code', 8)->nullable();
            $table->unsignedInteger('pieces');
            // Of one piece, without GST.
            $table->unsignedBigInteger('price_paise');
            // 1800 = 18%
            $table->unsignedInteger('gst_bps')->default(0);
            // Of all pieces.
            $table->unsignedBigInteger('goods_paise');
            $table->unsignedBigInteger('gst_paise');
            // Taken in with goods receipts, up to 10% more than ordered.
            $table->unsignedInteger('received_pieces')->default(0);
            $table->unique(['order_id', 'pack_size_id']);
            $table->index('pack_size_id');
        });
        DB::statement('ALTER TABLE inventory.purchase_order_lines ADD CONSTRAINT purchase_order_lines_amount_check CHECK (pieces > 0 AND price_paise > 0 AND goods_paise = pieces * price_paise)');

        // "What happened", for the page of the order.
        Schema::create('inventory.purchase_order_events', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->foreignUlid('order_id')->constrained('inventory.purchase_orders')->cascadeOnDelete();
            // See Domain\Enums\PurchaseOrderEventType.
            $table->string('type', 20);
            $table->string('note', 300)->nullable();
            $table->string('actor_name', 120)->nullable();
            $table->timestampTz('created_at');
            $table->index(['order_id', 'id']);
        });
    }

    public function down(): void
    {
        foreach (['purchase_order_events', 'purchase_order_lines', 'purchase_orders', 'supplier_cities', 'suppliers'] as $table) {
            Schema::dropIfExists("inventory.{$table}");
        }
    }
};
