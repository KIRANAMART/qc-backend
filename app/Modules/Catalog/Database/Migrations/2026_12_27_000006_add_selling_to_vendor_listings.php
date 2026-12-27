<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/*
 * The vendor's side of the catalog (KAN-371): listings that go on and off sale, product requests sent and taken back,
 * and photos that wait until the request is sent.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('catalog.vendor_listings', function (Blueprint $table): void {
            // The vendor's own switch; null = on. It says nothing about price, stock or the catalog.
            $table->timestampTz('paused_at')->nullable();
            $table->ulid('paused_by_id')->nullable();
            $table->string('paused_by_name', 120)->nullable();
            // First time the Pricing and Inventory modules had a price and a stock count (Contracts\Listings\MarksListingsReady).
            $table->timestampTz('price_set_at')->nullable();
            $table->timestampTz('stock_set_at')->nullable();
            $table->ulid('added_by_id')->nullable();
            $table->string('added_by_name', 120)->nullable();
        });

        Schema::table('catalog.product_requests', function (Blueprint $table): void {
            $table->ulid('withdrawn_by_id')->nullable();
            $table->string('withdrawn_by_name', 120)->nullable();
            $table->timestampTz('withdrawn_at')->nullable();
            $table->index(['vendor_id', 'sent_at']);
            $table->dropIndex(['vendor_id']);
        });

        Schema::create('catalog.request_photo_uploads', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->ulid('vendor_id')->index();
            $table->string('file_name', 150);
            // Where the browser sends it. Null once checked.
            $table->string('incoming_key', 200)->nullable();
            $table->timestampTz('expires_at');
            // Set when it was checked; then the rest is filled too.
            $table->timestampTz('checked_at')->nullable();
            $table->string('storage_key', 200)->nullable();
            $table->string('mime_type', 20)->nullable();
            $table->unsignedInteger('width')->nullable();
            $table->unsignedInteger('height')->nullable();
            $table->unsignedInteger('size_bytes')->nullable();
            $table->char('checksum', 64)->nullable();
            $table->timestampsTz();
        });
        DB::statement('ALTER TABLE catalog.request_photo_uploads ADD CONSTRAINT request_photo_uploads_checked_check CHECK ((checked_at IS NULL) = (storage_key IS NULL))');
    }

    public function down(): void
    {
        Schema::dropIfExists('catalog.request_photo_uploads');
        Schema::table('catalog.product_requests', function (Blueprint $table): void {
            $table->index(['vendor_id']);
            $table->dropIndex(['vendor_id', 'sent_at']);
            $table->dropColumn(['withdrawn_by_id', 'withdrawn_by_name', 'withdrawn_at']);
        });
        Schema::table('catalog.vendor_listings', fn (Blueprint $table) => $table->dropColumn(
            ['paused_at', 'paused_by_id', 'paused_by_name', 'price_set_at', 'stock_set_at', 'added_by_id', 'added_by_name']));
    }
};
