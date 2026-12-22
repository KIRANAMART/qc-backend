<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/* Service area, opening hours and holiday closures per dark store (KAN-261). */
return new class extends Migration
{
    public function up(): void
    {
        // One area per store. Never removed: to stop orders, close the store.
        Schema::create('stores.service_areas', function (Blueprint $table): void {
            $table->foreignUlid('store_id')->primary()->constrained('stores.dark_stores')->restrictOnDelete();
            $table->string('mode', 10);
            // Only for mode radius; the circle itself is in "boundary" too, so lookups need one column.
            $table->decimal('radius_km', 3, 1)->nullable();
            // geometry, not geography: the GiST lookup and the overlap check use the same flat lines the map draws.
            $table->geometry('boundary', subtype: 'polygon', srid: 4326);
            // Store pin when the area was saved. The pin can move later, the area stays.
            $table->geography('centre', subtype: 'point', srid: 4326);
            $table->ulid('updated_by_id')->nullable();
            $table->string('updated_by_name', 120)->nullable();
            $table->unsignedInteger('version')->default(1);
            $table->timestampsTz();

            $table->spatialIndex('boundary');
        });
        DB::statement("ALTER TABLE stores.service_areas ADD CONSTRAINT service_areas_mode_check CHECK (mode IN ('radius', 'shape') AND (mode = 'radius') = (radius_km IS NOT NULL))");
        DB::statement('ALTER TABLE stores.service_areas ADD CONSTRAINT service_areas_boundary_check CHECK (ST_IsValid(boundary))');

        // The seven weekdays are always read and saved together, so they are one row.
        Schema::create('stores.store_timings', function (Blueprint $table): void {
            $table->foreignUlid('store_id')->primary()->constrained('stores.dark_stores')->restrictOnDelete();
            // {"1": [360, 1440], "7": null}: ISO weekday => [opens, closes] in minutes of the Indian day, null = closed.
            $table->jsonb('week');
            $table->ulid('updated_by_id')->nullable();
            $table->string('updated_by_name', 120)->nullable();
            $table->unsignedInteger('version')->default(1);
            $table->timestampsTz();
        });

        // Whole Indian days on which a store takes no orders.
        Schema::create('stores.store_closures', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->foreignUlid('store_id')->constrained('stores.dark_stores')->restrictOnDelete();
            // Shown to customers ("Closed for Diwali").
            $table->string('name', 40);
            $table->date('starts_on');
            $table->date('ends_on');
            $table->unsignedInteger('version')->default(1);
            $table->timestampsTz();

            $table->index(['store_id', 'ends_on']);
        });
        DB::statement('ALTER TABLE stores.store_closures ADD CONSTRAINT store_closures_days_check CHECK (ends_on >= starts_on)');
    }

    public function down(): void
    {
        Schema::dropIfExists('stores.store_closures');
        Schema::dropIfExists('stores.store_timings');
        Schema::dropIfExists('stores.service_areas');
    }
};
