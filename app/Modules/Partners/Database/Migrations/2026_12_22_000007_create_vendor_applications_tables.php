<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/*
 * Vendor applications (KAN-314). Rules: docs/vendor-applications.md
 *   vendor_applications            one row per try of a business to become a vendor
 *   vendor_application_documents   its KYC files (metadata; the files are in the private bucket, KAN-316)
 *   vendor_application_events      history: every change of status, append-only
 * Most fields are nullable because a draft is saved step by step (KAN-316). city_id has no foreign key:
 * another module's table.
 */
return new class extends Migration
{
    public function up(): void
    {
        // VA-000131. Given on the first submit; numbers are never reused, gaps are fine.
        DB::statement('CREATE SEQUENCE partners.vendor_application_number');

        Schema::create('partners.vendor_applications', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->unsignedInteger('number')->nullable()->unique();
            $table->string('status', 20)->default('draft');
            $table->unsignedSmallInteger('submit_count')->default(0);
            // The rejected application this one was started from (KAN-316).
            $table->ulid('previous_application_id')->nullable();

            $table->string('shop_name', 60)->nullable();
            $table->string('legal_name', 120)->nullable();
            $table->string('business_type', 20)->nullable();
            $table->ulid('city_id')->nullable();
            $table->string('building_street', 160)->nullable();
            $table->string('area', 60)->nullable();
            $table->char('pincode', 6)->nullable();
            $table->jsonb('sells')->default('[]');
            $table->string('delivery_mode', 20)->nullable();

            // PII. The mobile is confirmed by OTP and becomes the owner's login.
            $table->string('owner_name', 120)->nullable();
            $table->string('owner_phone', 16)->index();
            $table->string('owner_email', 191)->nullable();

            // Encrypted by the model; the hashes only answer "does another vendor use this number?".
            $table->text('gstin')->nullable();
            $table->char('gstin_hash', 64)->nullable()->index();
            $table->text('pan')->nullable();
            $table->char('pan_hash', 64)->nullable()->index();
            $table->text('fssai_number')->nullable();
            $table->date('fssai_valid_until')->nullable();
            $table->text('drug_licence_number')->nullable();
            $table->date('drug_licence_valid_until')->nullable();
            $table->text('bank_account_name')->nullable();
            $table->text('bank_account_number')->nullable();
            $table->text('bank_ifsc')->nullable();

            // The last time the vendor sent it.
            $table->timestampTz('submitted_at')->nullable();
            $table->timestampsTz();
            $table->index(['status', 'submitted_at']);
            $table->index(['city_id', 'status']);
        });

        // Belongs to the column, so it goes away with the table (migrate:fresh drops tables, not lone sequences).
        DB::statement('ALTER SEQUENCE partners.vendor_application_number OWNED BY partners.vendor_applications.number');

        Schema::table('partners.vendor_applications', function (Blueprint $table): void {
            $table->foreign('previous_application_id')->references('id')->on('partners.vendor_applications')->nullOnDelete();
        });

        Schema::create('partners.vendor_application_documents', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->foreignUlid('application_id')->constrained('partners.vendor_applications')->cascadeOnDelete();
            $table->string('type', 20);
            $table->string('file_name', 191);
            $table->string('mime_type', 60);
            $table->unsignedInteger('size_bytes');
            // Key in the private bucket. Never leaves the backend.
            $table->string('storage_key', 255);
            $table->timestampTz('uploaded_at');
            // Set when the vendor sent a newer file. The old one stays for the history.
            $table->timestampTz('replaced_at')->nullable();
            $table->string('mark', 20)->default('to_check');
            $table->ulid('marked_by_id')->nullable();
            $table->string('marked_by_name', 120)->nullable();
            $table->timestampTz('marked_at')->nullable();
            $table->timestampsTz();
        });

        DB::statement('CREATE UNIQUE INDEX vendor_application_documents_one_current ON partners.vendor_application_documents (application_id, type) WHERE replaced_at IS NULL');

        Schema::create('partners.vendor_application_events', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->foreignUlid('application_id')->constrained('partners.vendor_applications')->cascadeOnDelete();
            $table->string('from_status', 20);
            $table->string('to_status', 20);
            $table->unsignedSmallInteger('submit_count');
            // changes_requested: [{item, reason, message}], shown to the vendor word for word.
            $table->jsonb('requested_changes')->nullable();
            // rejected: the vendor sees the reason, the note is for staff only.
            $table->string('reject_reason', 30)->nullable();
            $table->string('note', 300)->nullable();
            // Empty when the vendor did it.
            $table->ulid('staff_id')->nullable();
            $table->string('by_name', 120)->nullable();
            $table->timestampTz('happened_at');
            $table->index(['application_id', 'id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('partners.vendor_application_events');
        Schema::dropIfExists('partners.vendor_application_documents');
        Schema::dropIfExists('partners.vendor_applications');
    }
};
