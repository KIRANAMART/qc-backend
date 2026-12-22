<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/*
 * Vendor registration (KAN-316). Rules: docs/vendor-registration.md
 *   vendor_applicant_sessions     opened with an SMS code, only for the own application
 *   vendor_application_uploads    upload links whose file is not checked yet
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('partners.vendor_applications', function (Blueprint $table): void {
            $table->string('address_proof_type', 20)->nullable();
            // What the vendor changed since staff asked for changes; empty again after "Send again".
            $table->jsonb('fixed_items')->default('[]');
            $table->timestampTz('terms_accepted_at')->nullable();
        });

        // One open application per mobile number.
        DB::statement("CREATE UNIQUE INDEX vendor_applications_one_open ON partners.vendor_applications (owner_phone) WHERE status IN ('draft', 'submitted', 'changes_requested')");

        Schema::create('partners.vendor_applicant_sessions', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->string('owner_phone', 16);
            $table->char('token_hash', 64)->unique();
            $table->string('ip_address', 45)->nullable();
            $table->string('user_agent', 255)->nullable();
            $table->timestampTz('last_used_at')->index();
            $table->timestampTz('expires_at');
            $table->timestampsTz();
        });

        Schema::create('partners.vendor_application_uploads', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->foreignUlid('application_id')->constrained('partners.vendor_applications')->cascadeOnDelete();
            $table->string('type', 20);
            $table->string('file_name', 191);
            $table->string('storage_key', 255);
            $table->timestampTz('expires_at')->index();
            $table->timestampsTz();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('partners.vendor_application_uploads');
        Schema::dropIfExists('partners.vendor_applicant_sessions');
        DB::statement('DROP INDEX IF EXISTS partners.vendor_applications_one_open');
        Schema::table('partners.vendor_applications', function (Blueprint $table): void {
            $table->dropColumn(['address_proof_type', 'fixed_items', 'terms_accepted_at']);
        });
    }
};
