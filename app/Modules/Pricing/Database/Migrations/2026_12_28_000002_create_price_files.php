<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Database\Migrations;

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/* Many prices at once with a CSV file (KAN-472). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pricing.price_files', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->bigInteger('number')->generatedAs()->always()->unique();
            $table->string('status', 10);
            $table->string('file_name', 150);
            $table->jsonb('columns')->default('[]');
            $table->unsignedInteger('rows')->default(0);
            $table->jsonb('counts')->nullable();
            $table->string('problem', 300)->nullable();
            $table->boolean('has_file')->default(false);
            $table->boolean('has_error_file')->default(false);
            $table->ulid('created_by_id')->index();
            $table->string('created_by_name', 120);
            $table->timestampTz('checked_at')->nullable();
            $table->timestampTz('started_at')->nullable();
            $table->timestampTz('finished_at')->nullable();
            // Sign of life of the worker.
            $table->timestampTz('worked_at')->nullable();
            $table->timestampTz('cleaned_at')->nullable();
            $table->timestampsTz();
            $table->index(['status', 'created_at']);
        });

        // One line of the file for one store. A line with a city code gives one row per store of that city.
        Schema::create('pricing.price_file_rows', function (Blueprint $table): void {
            $table->id();
            $table->foreignUlid('price_file_id')->constrained('pricing.price_files')->cascadeOnDelete();
            $table->unsignedInteger('line');
            // As it was sent, for the error file.
            $table->jsonb('cells');
            // left_out | unchanged | checked | saved
            $table->string('status', 10);
            // Name of the column with the problem; empty = the whole line.
            $table->string('problem_column', 20)->nullable();
            $table->string('problem', 300)->nullable();
            $table->ulid('store_id')->nullable();
            $table->ulid('pack_size_id')->nullable();
            // What the check showed. The row is left out when the price changed after it.
            $table->unsignedInteger('version')->default(0);
            $table->unsignedBigInteger('old_price_paise')->nullable();
            $table->unsignedBigInteger('new_price_paise')->nullable();
            $table->boolean('to_rule')->default(false);
            $table->unsignedBigInteger('cost_paise')->nullable();
            $table->string('note', 200)->nullable();
            // below_cost | unusual
            $table->string('look_again', 10)->nullable();
            $table->index(['price_file_id', 'status', 'line']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pricing.price_file_rows');
        Schema::dropIfExists('pricing.price_files');
    }
};
