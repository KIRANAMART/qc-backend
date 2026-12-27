<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/*
 * Product files (KAN-407): imports and exports as CSV. The files are on the disk of the media library. The rows of an
 * import are kept here for 30 days, the jobs for 90 (catalog:clean-up-files).
 */
return new class extends Migration
{
    public function up(): void
    {
        // IM-000031, EX-000032
        DB::statement('CREATE SEQUENCE catalog.file_job_number');

        Schema::create('catalog.file_jobs', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->unsignedInteger('number')->unique()->default(DB::raw("nextval('catalog.file_job_number')"));
            $table->string('kind', 10);
            $table->string('status', 10);
            $table->string('file_name', 150);
            // Import: may it change products that exist? Export: filters and columns.
            $table->jsonb('options')->default('{}');
            // Import: the columns of the file as written, and the ones nobody knows.
            $table->jsonb('columns')->default('[]');
            $table->jsonb('ignored_columns')->default('[]');
            $table->unsignedInteger('rows')->default(0);
            // The end result. While it runs, it is counted.
            $table->jsonb('counts')->nullable();
            $table->string('problem', 300)->nullable();
            $table->boolean('has_file')->default(false);
            $table->boolean('has_error_file')->default(false);
            $table->ulid('created_by_id');
            $table->string('created_by_name', 120);
            $table->timestampTz('checked_at')->nullable();
            $table->timestampTz('started_at')->nullable();
            $table->timestampTz('finished_at')->nullable();
            // Sign of life of the worker; null = waits in the queue.
            $table->timestampTz('worked_at')->nullable();
            $table->timestampTz('cleaned_at')->nullable();
            $table->timestampsTz();
            $table->index('created_at');
        });
        // Belongs to the column, so it goes away with the table (migrate:fresh drops tables, not lone sequences).
        DB::statement('ALTER SEQUENCE catalog.file_job_number OWNED BY catalog.file_jobs.number');

        // One product of the file, with all its lines.
        Schema::create('catalog.import_products', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->foreignUlid('file_job_id')->constrained('catalog.file_jobs')->cascadeOnDelete();
            $table->unsignedSmallInteger('position');
            // [{"line": 2, "cells": {"name": "Toned milk"}}]
            $table->jsonb('rows');
            $table->unsignedSmallInteger('row_count');
            $table->unsignedInteger('first_line');
            $table->string('name', 200);
            $table->string('status', 10)->default('waiting');
            // Null until it is checked.
            $table->string('action', 10)->nullable();
            // Active in the file, but something is missing: it comes in as a draft.
            $table->boolean('draft')->default(false);
            $table->jsonb('missing')->default('[]');
            $table->jsonb('changed_columns')->default('[]');
            $table->unsignedSmallInteger('lower_mrps')->default(0);
            // No foreign key: drafts can be deleted.
            $table->ulid('product_id')->nullable()->index();
            $table->unsignedInteger('product_version')->nullable();
            $table->unique(['file_job_id', 'position']);
            $table->index(['file_job_id', 'status']);
        });

        // An import looks for the name of every product.
        DB::statement('CREATE INDEX products_lower_name_index ON catalog.products (lower(name)) WHERE deleted_at IS NULL');

        Schema::create('catalog.import_problems', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->foreignUlid('import_product_id')->constrained('catalog.import_products')->cascadeOnDelete();
            $table->foreignUlid('file_job_id')->constrained('catalog.file_jobs')->cascadeOnDelete();
            // file = seen when it was read; check = by the check; import = during the import.
            $table->string('stage', 10);
            $table->unsignedInteger('line');
            $table->string('column', 80);
            $table->string('value', 200);
            $table->string('message', 300);
            $table->index(['file_job_id', 'line']);
            $table->index('import_product_id');
        });
    }

    public function down(): void
    {
        DB::statement('DROP INDEX IF EXISTS catalog.products_lower_name_index');
        Schema::dropIfExists('catalog.import_problems');
        Schema::dropIfExists('catalog.import_products');
        Schema::dropIfExists('catalog.file_jobs');
    }
};
