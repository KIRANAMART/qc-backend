<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/* "Notify me when you deliver here" from the not-serviceable page (KAN-262). Personal data, kept 12 months. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('stores.service_requests', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->string('phone', 16);
            $table->char('pincode', 6);
            // Place text of the pin, as shown to the customer.
            $table->string('area', 150);
            $table->string('city', 80)->nullable();
            $table->geography('location', subtype: 'point', srid: 4326);
            // The nearest city we know, null when none is within 50 km.
            $table->foreignUlid('city_id')->nullable()->constrained('stores.cities')->restrictOnDelete();
            // The words the customer agreed to, needed as proof before an SMS is sent.
            $table->string('consent_text', 300);
            $table->timestampTz('requested_at');
            $table->timestampsTz();

            $table->unique(['phone', 'pincode']);
            // Finds everyone inside a new service area.
            $table->spatialIndex('location');
            $table->index('requested_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stores.service_requests');
    }
};
