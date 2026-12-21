<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * Customer login (KAN-162). Tables in the "identity" schema, owned by the Identity module.
 *   customers                  one account per verified mobile; email and Google are linked to it
 *   customer_otps              one row per mobile: current OTP (HMAC only), resend window, wrong-code lockout
 *   customer_sessions          one row per signed-in device (30-day rolling session)
 *   customer_session_tokens    access (15 min) and refresh (single use) tokens, SHA-256 hashes only
 *   customer_auth_tickets      single-use links/tickets: email verification, password reset, Google link
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('identity.customers', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->string('name', 120)->nullable();
            $table->string('phone', 16)->nullable()->unique();
            $table->timestampTz('phone_verified_at')->nullable();
            $table->string('email', 191)->nullable()->unique();
            $table->timestampTz('email_verified_at')->nullable();
            $table->string('password')->nullable();
            $table->string('google_sub', 64)->nullable()->unique();
            $table->string('status', 20)->default('active');
            $table->unsignedSmallInteger('failed_login_attempts')->default(0);
            $table->timestampTz('locked_until')->nullable();
            $table->timestampTz('last_login_at')->nullable();
            $table->timestampTz('profile_completed_at')->nullable();
            $table->timestampsTz();
        });

        Schema::create('identity.customer_otps', function (Blueprint $table): void {
            $table->id();
            $table->string('phone', 16)->unique();
            $table->char('code_hash', 64)->nullable();
            $table->timestampTz('expires_at')->nullable();
            $table->unsignedSmallInteger('failed_attempts')->default(0);
            $table->unsignedSmallInteger('send_count')->default(0);
            $table->timestampTz('window_started_at')->nullable();
            $table->timestampTz('last_sent_at')->nullable();
            $table->timestampTz('locked_until')->nullable();
            $table->timestampsTz();
        });

        Schema::create('identity.customer_sessions', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->foreignUlid('customer_id')->constrained('identity.customers')->cascadeOnDelete();
            $table->string('ip_address', 45)->nullable();
            $table->string('user_agent', 255)->nullable();
            $table->timestampTz('last_used_at');
            $table->timestampTz('expires_at');
            $table->timestampTz('revoked_at')->nullable();
            $table->string('revoke_reason', 30)->nullable();
            $table->timestampsTz();
            $table->index(['customer_id', 'revoked_at']);
        });

        Schema::create('identity.customer_session_tokens', function (Blueprint $table): void {
            $table->id();
            $table->foreignUlid('customer_session_id')->constrained('identity.customer_sessions')->cascadeOnDelete();
            $table->string('type', 10);
            $table->char('token_hash', 64)->unique();
            $table->timestampTz('expires_at');
            $table->timestampTz('used_at')->nullable();
            $table->timestampTz('created_at');
        });

        Schema::create('identity.customer_auth_tickets', function (Blueprint $table): void {
            $table->id();
            $table->string('type', 20);
            $table->foreignUlid('customer_id')->nullable()->constrained('identity.customers')->cascadeOnDelete();
            $table->char('token_hash', 64)->unique();
            $table->jsonb('payload')->nullable();
            $table->timestampTz('expires_at');
            $table->timestampTz('used_at')->nullable();
            $table->timestampTz('created_at');
            $table->index(['customer_id', 'type']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('identity.customer_auth_tickets');
        Schema::dropIfExists('identity.customer_session_tokens');
        Schema::dropIfExists('identity.customer_sessions');
        Schema::dropIfExists('identity.customer_otps');
        Schema::dropIfExists('identity.customers');
    }
};
