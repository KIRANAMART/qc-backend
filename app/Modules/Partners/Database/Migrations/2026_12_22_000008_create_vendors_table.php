<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/*
 * Vendors (KAN-314): made by approving an application, never by hand. The unique indexes are the last
 * guard for "exactly one vendor per application" and "one vendor per GSTIN and PAN".
 * List, edit and suspend come in KAN-315, locations in KAN-317.
 */
return new class extends Migration
{
    public function up(): void
    {
        // VN-000012.
        DB::statement('CREATE SEQUENCE partners.vendor_number');

        Schema::create('partners.vendors', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->unsignedInteger('number')->unique();
            $table->foreignUlid('application_id')->unique()->constrained('partners.vendor_applications')->restrictOnDelete();
            $table->string('status', 20)->default('active');

            $table->string('shop_name', 60);
            $table->string('legal_name', 120);
            $table->string('business_type', 20);
            $table->ulid('city_id')->index();
            $table->string('building_street', 160);
            $table->string('area', 60);
            $table->char('pincode', 6);
            $table->jsonb('sells');
            $table->string('delivery_mode', 20);

            $table->string('contact_name', 120);
            $table->string('contact_phone', 16);
            $table->string('contact_email', 191)->nullable();

            // Encrypted by the model, see vendor_applications.
            $table->text('gstin')->nullable();
            $table->char('gstin_hash', 64)->nullable()->unique();
            $table->text('pan')->nullable();
            $table->char('pan_hash', 64)->nullable()->unique();
            $table->text('fssai_number')->nullable();
            $table->date('fssai_valid_until')->nullable();
            $table->text('drug_licence_number')->nullable();
            $table->date('drug_licence_valid_until')->nullable();
            $table->text('bank_account_name');
            $table->text('bank_account_number');
            $table->text('bank_ifsc');

            $table->ulid('approved_by_id')->nullable();
            $table->string('approved_by_name', 120)->nullable();
            $table->timestampTz('approved_at');
            $table->timestampsTz();
        });

        // Belongs to the column, so it goes away with the table (migrate:fresh drops tables, not lone sequences).
        DB::statement('ALTER SEQUENCE partners.vendor_number OWNED BY partners.vendors.number');
    }

    public function down(): void
    {
        Schema::dropIfExists('partners.vendors');
    }
};
