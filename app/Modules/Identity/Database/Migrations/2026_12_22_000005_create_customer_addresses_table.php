<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/* Address book of a customer (KAN-262). Personal data: name, mobile, address and position. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('identity.customer_addresses', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->foreignUlid('customer_id')->constrained('identity.customers')->cascadeOnDelete();
            $table->string('label', 10);
            // Only for label other: "Mum's house".
            $table->string('custom_label', 20)->nullable();
            $table->string('house', 60);
            $table->string('building_street', 100);
            $table->string('landmark', 100)->nullable();
            // Area, city and pincode come from the pin on the map, the customer does not type them.
            $table->string('area', 150);
            $table->string('city', 80)->nullable();
            $table->char('pincode', 6);
            $table->geography('location', subtype: 'point', srid: 4326);
            $table->string('receiver_name', 60);
            $table->string('receiver_phone', 16);
            $table->boolean('is_default')->default(false);
            $table->timestampTz('last_used_at')->nullable();
            // Result of the delivery check when the address was saved. For reports only: areas and hours
            // change, so the API checks again on every read. Ids of the stores schema, so no foreign keys.
            $table->ulid('city_id')->nullable();
            $table->ulid('store_id')->nullable();
            $table->string('not_serviceable_reason', 20)->nullable();
            $table->timestampTz('serviceability_checked_at');
            $table->timestampsTz();

            $table->index('customer_id');
            $table->spatialIndex('location');
        });
        DB::statement("ALTER TABLE identity.customer_addresses ADD CONSTRAINT customer_addresses_label_check CHECK (label IN ('home', 'work', 'other') AND (label = 'other') = (custom_label IS NOT NULL))");
        // At most one default per customer, also when two requests come at once.
        DB::statement('CREATE UNIQUE INDEX customer_addresses_one_default ON identity.customer_addresses (customer_id) WHERE is_default');
    }

    public function down(): void
    {
        Schema::dropIfExists('identity.customer_addresses');
    }
};
