<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/*
 * Vendor login and vendor staff (KAN-163). Tables in the "identity" schema, owned by the Identity module.
 *   vendor_users             people who sign in to the vendor portal; each belongs to exactly one vendor
 *   vendor_sessions          one row per signed-in device
 *   vendor_session_tokens    access (15 min) and refresh (single use) tokens, SHA-256 hashes only
 *   vendor_password_resets   single-use set-password / reset links (hash only)
 * vendor_id points to the vendor of the VND module; no foreign key across modules (doc 04).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('identity.vendor_users', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->ulid('vendor_id')->index();
            $table->string('name', 120);
            // The mobile number is the login id: unique across all vendor users (one login = one vendor).
            $table->string('phone', 16)->unique();
            $table->string('email', 191)->nullable()->unique();
            $table->string('role', 20);
            $table->string('password');
            $table->jsonb('password_history')->default('[]');
            $table->string('status', 20)->default('invited');
            $table->unsignedSmallInteger('failed_login_attempts')->default(0);
            $table->timestampTz('locked_until')->nullable();
            $table->timestampTz('last_login_at')->nullable();
            $table->timestampTz('password_changed_at')->nullable();
            $table->ulid('invited_by')->nullable();
            $table->timestampTz('invited_at')->nullable();
            $table->timestampTz('deactivated_at')->nullable();
            $table->string('deactivation_reason', 500)->nullable();
            $table->timestampsTz();
            $table->index(['vendor_id', 'status']);
        });

        // Exactly one owner per vendor.
        DB::statement("CREATE UNIQUE INDEX vendor_users_one_owner ON identity.vendor_users (vendor_id) WHERE role = 'owner'");

        Schema::create('identity.vendor_sessions', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->foreignUlid('vendor_user_id')->constrained('identity.vendor_users')->cascadeOnDelete();
            $table->boolean('remember')->default(false);
            $table->string('ip_address', 45)->nullable();
            $table->string('user_agent', 255)->nullable();
            $table->timestampTz('last_used_at');
            $table->timestampTz('expires_at');
            $table->timestampTz('revoked_at')->nullable();
            $table->string('revoke_reason', 30)->nullable();
            $table->timestampsTz();
            $table->index(['vendor_user_id', 'revoked_at']);
        });

        Schema::create('identity.vendor_session_tokens', function (Blueprint $table): void {
            $table->id();
            $table->foreignUlid('vendor_session_id')->constrained('identity.vendor_sessions')->cascadeOnDelete();
            $table->string('type', 10);
            $table->char('token_hash', 64)->unique();
            $table->timestampTz('expires_at');
            $table->timestampTz('used_at')->nullable();
            $table->timestampTz('created_at');
        });

        Schema::create('identity.vendor_password_resets', function (Blueprint $table): void {
            $table->id();
            $table->foreignUlid('vendor_user_id')->constrained('identity.vendor_users')->cascadeOnDelete();
            $table->char('token_hash', 64)->unique();
            $table->timestampTz('expires_at');
            $table->timestampTz('used_at')->nullable();
            $table->timestampTz('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('identity.vendor_password_resets');
        Schema::dropIfExists('identity.vendor_session_tokens');
        Schema::dropIfExists('identity.vendor_sessions');
        Schema::dropIfExists('identity.vendor_users');
    }
};
