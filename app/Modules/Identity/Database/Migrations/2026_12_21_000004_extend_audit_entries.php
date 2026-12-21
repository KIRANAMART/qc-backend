<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * KAN-161 (IAM-B4): the audit table from KAN-159 becomes the shared audit log of every module.
 *   module          which module wrote it (identity, catalog, orders...)
 *   user_agent      browser / app of the actor
 *   city_id/store_id where the record lives; decides who may read the entry (none = platform staff only)
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('identity.audit_entries', function (Blueprint $table): void {
            $table->string('module', 30)->default('identity');
            $table->string('user_agent', 255)->nullable();
            $table->string('city_id', 26)->nullable();
            $table->string('store_id', 26)->nullable();
            $table->index(['module', 'created_at']);
            $table->index(['city_id', 'created_at']);
            $table->index(['store_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::table('identity.audit_entries', function (Blueprint $table): void {
            $table->dropIndex(['module', 'created_at']);
            $table->dropIndex(['city_id', 'created_at']);
            $table->dropIndex(['store_id', 'created_at']);
            $table->dropColumn(['module', 'user_agent', 'city_id', 'store_id']);
        });
    }
};
