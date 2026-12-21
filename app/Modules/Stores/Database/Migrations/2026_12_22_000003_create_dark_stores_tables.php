<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/*
 * Dark stores (KAN-260). Staff scopes (identity.staff_users.scope_store_ids) and audit entries hold the
 * store ids without a foreign key: another module's table. Service area and timings come in KAN-261.
 */
return new class extends Migration
{
    public function up(): void
    {
        // Already there in the PostGIS images (local, CI, dev); needed on a plain PostgreSQL.
        DB::statement('CREATE EXTENSION IF NOT EXISTS postgis');

        Schema::create('stores.dark_stores', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->foreignUlid('city_id')->constrained('stores.cities')->restrictOnDelete();
            // Running number in the city; code = city code + number (BLR-07). Never changes, never reused.
            $table->unsignedInteger('number');
            $table->string('code', 12)->unique();
            $table->string('name', 60);
            $table->string('type', 20);
            // Plain name until partner accounts exist (R2).
            $table->string('franchise_partner', 120)->nullable();
            $table->string('building_street', 160);
            $table->string('area', 60);
            $table->char('pincode', 6);
            $table->string('landmark', 80)->nullable();
            // Rider pickup door, WGS 84. Distances on geography are in metres.
            $table->geography('location', subtype: 'point', srid: 4326);
            // PII: staff and riders only, never shown to customers.
            $table->string('contact_name', 120);
            $table->string('contact_phone', 13);
            $table->string('contact_email', 191)->nullable();
            $table->string('status', 20)->default('setup');
            $table->ulid('created_by_id')->nullable();
            $table->string('created_by_name', 120)->nullable();
            // Goes up by one on every edit; an edit sends the version it started from.
            $table->unsignedInteger('version')->default(1);
            $table->timestampsTz();

            $table->unique(['city_id', 'number']);
            $table->index(['city_id', 'status']);
            $table->spatialIndex('location');
        });

        // A store name is unique inside its city, ignoring case.
        DB::statement('CREATE UNIQUE INDEX dark_stores_city_name_unique ON stores.dark_stores (city_id, lower(name))');
        DB::statement("ALTER TABLE stores.dark_stores ADD CONSTRAINT dark_stores_status_check CHECK (status IN ('setup', 'open', 'closed'))");
        DB::statement("ALTER TABLE stores.dark_stores ADD CONSTRAINT dark_stores_type_check CHECK (type IN ('company', 'franchise'))");
        DB::statement("ALTER TABLE stores.dark_stores ADD CONSTRAINT dark_stores_partner_check CHECK ((type = 'franchise') = (franchise_partner IS NOT NULL))");

        // Append-only: every time the switch is used. The newest row says why a closed store is closed.
        Schema::create('stores.store_status_changes', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->foreignUlid('store_id')->constrained('stores.dark_stores')->restrictOnDelete();
            $table->string('from_status', 20);
            $table->string('to_status', 20);
            $table->string('reason', 40)->nullable();
            $table->string('note', 200)->nullable();
            $table->ulid('changed_by_id')->nullable();
            // Copied from the staff user: another module's table.
            $table->string('changed_by_name', 120)->nullable();
            $table->timestampTz('changed_at');

            $table->index(['store_id', 'id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stores.store_status_changes');
        Schema::dropIfExists('stores.dark_stores');
    }
};
