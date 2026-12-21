<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/*
 * Cities (KAN-259). Staff scopes (identity.staff_users.scope_city_ids) and audit entries hold these
 * ids without a foreign key: another module's table.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('stores.cities', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->string('name', 60);
            $table->string('state', 60);
            $table->char('code', 3)->unique();
            $table->string('status', 20)->default('coming_soon');
            $table->date('expected_launch_on')->nullable();
            $table->decimal('latitude', 8, 6);
            $table->decimal('longitude', 9, 6);
            // Goes up by one on every change; an edit sends the version it started from.
            $table->unsignedInteger('version')->default(1);
            $table->timestampsTz();
        });

        // A city name is unique inside its state, ignoring case.
        DB::statement('CREATE UNIQUE INDEX cities_state_name_unique ON stores.cities (state, lower(name))');
        DB::statement("ALTER TABLE stores.cities ADD CONSTRAINT cities_status_check CHECK (status IN ('coming_soon', 'live'))");
    }

    public function down(): void
    {
        Schema::dropIfExists('stores.cities');
    }
};
