<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * Staff login and sessions (KAN-158). Tables live in the "identity" schema, owned by the Identity module.
 *   staff_users             company staff who sign in to the admin web
 *   staff_sessions          one row per signed-in device; revoking it ends every token of that device
 *   staff_session_tokens    access (15 min) and refresh (7 days, single use) tokens, SHA-256 hashes only
 *   staff_password_resets   single-use reset links (hash only)
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('identity.staff_users', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->string('name', 120);
            $table->string('email', 191)->unique();
            $table->string('phone', 16)->nullable()->unique();
            $table->string('password');
            $table->jsonb('password_history')->default('[]');
            $table->string('status', 20)->default('active');
            $table->unsignedSmallInteger('failed_login_attempts')->default(0);
            $table->timestampTz('locked_until')->nullable();
            $table->timestampTz('last_login_at')->nullable();
            $table->timestampTz('password_changed_at')->nullable();
            $table->timestampsTz();
        });

        Schema::create('identity.staff_sessions', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->foreignUlid('staff_user_id')->constrained('identity.staff_users')->cascadeOnDelete();
            $table->boolean('remember')->default(false);
            $table->string('ip_address', 45)->nullable();
            $table->string('user_agent', 255)->nullable();
            $table->timestampTz('last_used_at');
            $table->timestampTz('expires_at');
            $table->timestampTz('revoked_at')->nullable();
            $table->string('revoke_reason', 30)->nullable();
            $table->timestampsTz();
            $table->index(['staff_user_id', 'revoked_at']);
        });

        Schema::create('identity.staff_session_tokens', function (Blueprint $table): void {
            $table->id();
            $table->foreignUlid('staff_session_id')->constrained('identity.staff_sessions')->cascadeOnDelete();
            $table->string('type', 10);
            $table->char('token_hash', 64)->unique();
            $table->timestampTz('expires_at');
            $table->timestampTz('used_at')->nullable();
            $table->timestampTz('created_at');
        });

        Schema::create('identity.staff_password_resets', function (Blueprint $table): void {
            $table->id();
            $table->foreignUlid('staff_user_id')->constrained('identity.staff_users')->cascadeOnDelete();
            $table->char('token_hash', 64)->unique();
            $table->timestampTz('expires_at');
            $table->timestampTz('used_at')->nullable();
            $table->timestampTz('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('identity.staff_password_resets');
        Schema::dropIfExists('identity.staff_session_tokens');
        Schema::dropIfExists('identity.staff_sessions');
        Schema::dropIfExists('identity.staff_users');
    }
};
