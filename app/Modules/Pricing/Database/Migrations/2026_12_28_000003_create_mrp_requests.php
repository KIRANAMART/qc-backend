<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Database\Migrations;

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/* A vendor has packs with a higher printed MRP than our catalog. Staff look at the photo and decide. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pricing.mrp_requests', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->bigInteger('number')->generatedAs()->always()->unique();
            $table->ulid('vendor_id');
            $table->ulid('product_id');
            $table->ulid('pack_size_id');
            $table->unsignedBigInteger('old_mrp_paise');
            $table->unsignedBigInteger('mrp_paise');
            $table->string('photo_key', 200);
            // waiting | approved | rejected
            $table->string('status', 10);
            $table->string('reject_reason', 20)->nullable();
            $table->string('message', 300)->nullable();
            $table->ulid('sent_by_id')->nullable();
            $table->string('sent_by_name', 120)->nullable();
            $table->ulid('decided_by_id')->nullable();
            $table->string('decided_by_name', 120)->nullable();
            $table->timestampTz('decided_at')->nullable();
            $table->timestampsTz();
            $table->index(['status', 'created_at']);
            $table->index(['vendor_id', 'created_at']);
        });
        DB::statement("CREATE UNIQUE INDEX mrp_requests_one_open ON pricing.mrp_requests (vendor_id, pack_size_id) WHERE status = 'waiting'");
        DB::statement('ALTER TABLE pricing.mrp_requests ADD CONSTRAINT mrp_requests_higher_check CHECK (mrp_paise > old_mrp_paise)');
    }

    public function down(): void
    {
        Schema::dropIfExists('pricing.mrp_requests');
    }
};
