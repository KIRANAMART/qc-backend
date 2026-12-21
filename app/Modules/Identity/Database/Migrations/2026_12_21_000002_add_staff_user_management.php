<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * Staff user management (KAN-159).
 *   staff_users: who invited the user, when and why they were deactivated
 *   audit_entries: append-only record of every admin write (list/export API comes in IAM-B4)
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('identity.staff_users', function (Blueprint $table): void {
            $table->ulid('invited_by')->nullable();
            $table->timestampTz('invited_at')->nullable();
            $table->timestampTz('deactivated_at')->nullable();
            $table->string('deactivation_reason', 255)->nullable();
            $table->index('status');
        });

        Schema::create('identity.audit_entries', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            // Null = "System" (jobs, webhooks).
            $table->ulid('actor_id')->nullable();
            $table->string('action', 60);
            $table->string('subject_type', 60);
            $table->string('subject_id', 64);
            // {"field": {"from": ..., "to": ...}}; secrets are never stored, only "changed".
            $table->jsonb('changes')->default('{}');
            $table->string('reason', 255)->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->string('request_id', 40)->nullable();
            $table->timestampTz('created_at');
            $table->index(['subject_type', 'subject_id']);
            $table->index(['actor_id', 'created_at']);
            $table->index('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('identity.audit_entries');

        Schema::table('identity.staff_users', function (Blueprint $table): void {
            $table->dropIndex(['status']);
            $table->dropColumn(['invited_by', 'invited_at', 'deactivated_at', 'deactivation_reason']);
        });
    }
};
