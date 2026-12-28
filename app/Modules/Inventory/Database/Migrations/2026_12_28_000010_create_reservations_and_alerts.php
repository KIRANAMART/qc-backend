<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Pieces kept for orders (KAN-536, KAN-537) and "Notify me" (KAN-538). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('inventory.stock_reservations', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            // An order reserves once.
            $table->ulid('order_id')->unique();
            $table->string('order_number', 40);
            $table->ulid('customer_id');
            // held | committed | packed | released | expired
            $table->string('status', 10);
            $table->timestampTz('reserved_at');
            // Only while the customer pays.
            $table->timestampTz('expires_at')->nullable();
            $table->timestampTz('committed_at')->nullable();
            $table->timestampTz('ended_at')->nullable();
        });
        DB::statement("ALTER TABLE inventory.stock_reservations ADD CONSTRAINT stock_reservations_status_check CHECK (CASE status
            WHEN 'held' THEN expires_at IS NOT NULL AND committed_at IS NULL AND ended_at IS NULL
            WHEN 'committed' THEN expires_at IS NULL AND committed_at IS NOT NULL AND ended_at IS NULL
            WHEN 'packed' THEN expires_at IS NULL AND committed_at IS NOT NULL AND ended_at IS NOT NULL
            WHEN 'released' THEN expires_at IS NULL AND ended_at IS NOT NULL
            WHEN 'expired' THEN expires_at IS NULL AND committed_at IS NULL AND ended_at IS NOT NULL
            ELSE false END)");
        // What the job of every minute looks for.
        DB::statement("CREATE INDEX stock_reservations_unpaid ON inventory.stock_reservations (expires_at) WHERE status = 'held'");

        Schema::create('inventory.stock_reservation_lines', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->foreignUlid('reservation_id')->constrained('inventory.stock_reservations')->cascadeOnDelete();
            $table->foreignUlid('stock_item_id')->constrained('inventory.stock_items')->restrictOnDelete();
            // As ordered. The stock item can lose its listing later.
            $table->ulid('pack_size_id');
            $table->ulid('listing_id')->nullable();
            $table->ulid('store_id')->nullable();
            $table->unsignedInteger('quantity');
            // Part of stock_items.reserved.
            $table->unsignedInteger('held');
            // Null = not packed yet.
            $table->unsignedInteger('packed')->nullable();
            $table->unique(['reservation_id', 'stock_item_id']);
        });
        DB::statement('ALTER TABLE inventory.stock_reservation_lines ADD CONSTRAINT stock_reservation_lines_pieces_check CHECK (quantity > 0 AND held IN (0, quantity) AND (packed IS NULL OR (packed BETWEEN 0 AND quantity AND held = 0)))');
        DB::statement('CREATE INDEX stock_reservation_lines_holding ON inventory.stock_reservation_lines (stock_item_id) WHERE held > 0');

        Schema::create('inventory.stock_alerts', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->ulid('customer_id');
            $table->ulid('pack_size_id');
            $table->ulid('product_id');
            // Our store that serves the address.
            $table->ulid('store_id');
            $table->ulid('city_id');
            $table->string('place_name', 40)->nullable();
            // Of the address: which vendors deliver there is asked again before a message goes out.
            $table->double('latitude');
            $table->double('longitude');
            // sms | email
            $table->string('channel', 5);
            $table->timestampTz('asked_at');
            $table->timestampTz('ends_at');
            $table->timestampTz('check_at')->nullable()->index();
            $table->timestampTz('sent_at')->nullable();
            $table->index('customer_id');
        });
        DB::statement('CREATE UNIQUE INDEX stock_alerts_open_unique ON inventory.stock_alerts (customer_id, pack_size_id, store_id) WHERE sent_at IS NULL');
        DB::statement('CREATE INDEX stock_alerts_open ON inventory.stock_alerts (pack_size_id) WHERE sent_at IS NULL');

        // How many people waited, after their alerts are deleted.
        Schema::create('inventory.stock_alert_totals', function (Blueprint $table): void {
            $table->ulid('store_id');
            $table->ulid('pack_size_id');
            $table->unsignedInteger('asked');
            $table->unsignedInteger('sent');
            $table->primary(['store_id', 'pack_size_id']);
        });
    }

    public function down(): void
    {
        foreach (['stock_alert_totals', 'stock_alerts', 'stock_reservation_lines', 'stock_reservations'] as $table) {
            Schema::dropIfExists("inventory.{$table}");
        }
    }
};
