<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/*
 * Vendor management (KAN-315). Rules: docs/vendors.md
 *   vendors.version             an edit sends the version it started from
 *   vendor_events               history of a vendor: edited, suspended, reactivated; append-only
 *   vendor_locations            shops of a vendor with their delivery circle. Staff only read them;
 *   vendor_location_closures    the vendor adds and changes them in the vendor portal (KAN-317)
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('partners.vendors', function (Blueprint $table): void {
            $table->unsignedInteger('version')->default(1);
        });
        DB::statement("ALTER TABLE partners.vendors ADD CONSTRAINT vendors_status_check CHECK (status IN ('active', 'suspended'))");

        Schema::create('partners.vendor_events', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->foreignUlid('vendor_id')->constrained('partners.vendors')->cascadeOnDelete();
            $table->string('type', 20);
            // edited: names of the fields. The old and new values are in the audit log.
            $table->jsonb('changed_fields')->nullable();
            // suspended: the vendor sees the reason, the note is for staff only.
            $table->string('reason', 40)->nullable();
            $table->string('note', 300)->nullable();
            // Copied from the staff user: another module's table.
            $table->ulid('staff_id')->nullable();
            $table->string('by_name', 120)->nullable();
            $table->timestampTz('happened_at');
            $table->index(['vendor_id', 'type', 'id']);
        });

        Schema::create('partners.vendor_locations', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->foreignUlid('vendor_id')->constrained('partners.vendors')->cascadeOnDelete();
            $table->string('name', 60);
            // The city is the vendor's: all its locations are in one city in Release 1.
            $table->string('building_street', 160);
            $table->string('area', 60);
            $table->char('pincode', 6);
            $table->string('landmark', 80)->nullable();
            $table->geography('location', subtype: 'point', srid: 4326);
            // PII: staff and riders only, never shown to customers.
            $table->string('contact_name', 120);
            $table->string('contact_phone', 13);
            // The vendor's switch. Orders also need hours, radius and delivery time (all empty = Setup).
            $table->boolean('switched_on')->default(false);
            $table->decimal('radius_km', 3, 1)->nullable();
            $table->unsignedSmallInteger('delivery_minutes')->nullable();
            $table->jsonb('opening_hours')->nullable();
            // Copied from the vendor user.
            $table->string('created_by_name', 120)->nullable();
            $table->unsignedInteger('version')->default(1);
            $table->timestampsTz();
            $table->spatialIndex('location');
        });
        DB::statement('CREATE UNIQUE INDEX vendor_locations_name_unique ON partners.vendor_locations (vendor_id, lower(name))');
        DB::statement('ALTER TABLE partners.vendor_locations ADD CONSTRAINT vendor_locations_radius_check CHECK (radius_km BETWEEN 0.5 AND 10)');
        DB::statement('ALTER TABLE partners.vendor_locations ADD CONSTRAINT vendor_locations_minutes_check CHECK (delivery_minutes BETWEEN 15 AND 120)');

        // Whole days without orders, Indian days, last day included.
        Schema::create('partners.vendor_location_closures', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->foreignUlid('location_id')->constrained('partners.vendor_locations')->cascadeOnDelete();
            $table->string('name', 60);
            $table->date('starts_on');
            $table->date('ends_on');
            $table->timestampsTz();
            $table->index(['location_id', 'ends_on']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('partners.vendor_location_closures');
        Schema::dropIfExists('partners.vendor_locations');
        Schema::dropIfExists('partners.vendor_events');
        DB::statement('ALTER TABLE partners.vendors DROP CONSTRAINT IF EXISTS vendors_status_check');
        Schema::table('partners.vendors', function (Blueprint $table): void {
            $table->dropColumn('version');
        });
    }
};
