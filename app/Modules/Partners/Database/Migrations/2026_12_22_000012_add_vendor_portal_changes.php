<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * The vendor changes its own profile and locations (KAN-317). Rules: docs/vendor-locations.md
 *   vendor_locations.switched_*    who switched orders on or off last, and when
 *   vendor_events.location_name    history lines about a location
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('partners.vendor_locations', function (Blueprint $table): void {
            $table->timestampTz('switched_at')->nullable();
            // Copied from the vendor user: another module's table.
            $table->ulid('switched_by_id')->nullable();
            $table->string('switched_by_name', 120)->nullable();
        });
        Schema::table('partners.vendor_events', function (Blueprint $table): void {
            $table->string('location_name', 60)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('partners.vendor_events', function (Blueprint $table): void {
            $table->dropColumn('location_name');
        });
        Schema::table('partners.vendor_locations', function (Blueprint $table): void {
            $table->dropColumn(['switched_at', 'switched_by_id', 'switched_by_name']);
        });
    }
};
