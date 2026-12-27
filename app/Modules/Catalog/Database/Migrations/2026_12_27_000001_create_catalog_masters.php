<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/*
 * Catalog masters (KAN-368): categories, brands, attributes and tax classes. All are soft deleted. The unique
 * indexes back up the checks in the code, which run one at a time (Application\Shared\CatalogTransaction).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('catalog.categories', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->ulid('parent_id')->nullable();
            $table->string('name', 60);
            // Also unique among deleted ones: an old link never opens something else.
            $table->string('slug', 80)->unique();
            $table->string('product_group', 30)->nullable();
            $table->string('status', 10)->default('active');
            $table->unsignedInteger('position');
            $this->recordColumns($table);
            $table->index(['parent_id', 'position']);
        });
        // After the table exists: it points to itself.
        Schema::table('catalog.categories', fn (Blueprint $table) => $table->foreign('parent_id')->references('id')->on('catalog.categories'));
        DB::statement("CREATE UNIQUE INDEX categories_parent_name_unique ON catalog.categories (coalesce(parent_id, ''), lower(name)) WHERE deleted_at IS NULL");
        DB::statement('ALTER TABLE catalog.categories ADD CONSTRAINT categories_group_check CHECK ((parent_id IS NULL) = (product_group IS NOT NULL))');
        DB::statement("ALTER TABLE catalog.categories ADD CONSTRAINT categories_status_check CHECK (status IN ('active', 'hidden'))");

        Schema::create('catalog.brands', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->string('name', 60);
            $table->string('price_rule', 20)->default('up_to_mrp');
            $table->unsignedSmallInteger('max_discount_percent')->nullable();
            $table->string('status', 10)->default('active');
            $table->timestampTz('registered_at')->nullable();
            $table->ulid('registered_by_id')->nullable();
            $table->string('registered_by_name', 120)->nullable();
            $this->recordColumns($table);
        });
        // "Brit annia" and "BRITANNIA." are the same brand.
        DB::statement("CREATE UNIQUE INDEX brands_name_unique ON catalog.brands (lower(regexp_replace(name, '[\\s.]', '', 'g'))) WHERE deleted_at IS NULL");
        DB::statement("ALTER TABLE catalog.brands ADD CONSTRAINT brands_status_check CHECK (status IN ('active', 'hidden'))");
        DB::statement("ALTER TABLE catalog.brands ADD CONSTRAINT brands_discount_check CHECK (
            (price_rule = 'max_discount' AND max_discount_percent IS NOT NULL AND max_discount_percent BETWEEN 1 AND 90)
            OR (price_rule IN ('up_to_mrp', 'mrp_only') AND max_discount_percent IS NULL))");

        Schema::create('catalog.attributes', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->string('code', 50)->unique();
            $table->string('name', 40);
            $table->string('type', 20);
            $table->string('belongs_to', 20);
            $table->string('used_in', 20);
            $table->boolean('built_in')->default(false);
            $table->boolean('required')->default(false);
            $table->string('status', 10)->default('active');
            $table->string('unit', 20)->nullable();
            $table->integer('min_value')->nullable();
            $table->integer('max_value')->nullable();
            $this->recordColumns($table);
        });
        DB::statement('CREATE UNIQUE INDEX attributes_name_unique ON catalog.attributes (lower(name)) WHERE deleted_at IS NULL');
        DB::statement("ALTER TABLE catalog.attributes ADD CONSTRAINT attributes_status_check CHECK (status IN ('active', 'hidden'))");

        Schema::create('catalog.attribute_values', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->foreignUlid('attribute_id')->constrained('catalog.attributes');
            $table->string('code', 40)->nullable();
            $table->string('label', 40);
            $table->unsignedInteger('position');
            $table->index(['attribute_id', 'position']);
        });

        Schema::create('catalog.attribute_categories', function (Blueprint $table): void {
            $table->foreignUlid('attribute_id')->constrained('catalog.attributes');
            $table->foreignUlid('category_id')->constrained('catalog.categories');
            $table->primary(['attribute_id', 'category_id']);
            $table->index('category_id');
        });

        Schema::create('catalog.tax_classes', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->string('name', 60);
            $table->string('hsn_code', 8);
            $table->decimal('gst_rate', 5, 2);
            $table->string('note', 120)->nullable();
            $this->recordColumns($table);
        });
        DB::statement('CREATE UNIQUE INDEX tax_classes_name_unique ON catalog.tax_classes (lower(name)) WHERE deleted_at IS NULL');
        DB::statement('CREATE UNIQUE INDEX tax_classes_code_rate_unique ON catalog.tax_classes (hsn_code, gst_rate) WHERE deleted_at IS NULL');
        DB::statement("ALTER TABLE catalog.tax_classes ADD CONSTRAINT tax_classes_hsn_check CHECK (hsn_code ~ '^([0-9]{4}|[0-9]{6}|[0-9]{8})$')");
    }

    public function down(): void
    {
        Schema::dropIfExists('catalog.tax_classes');
        Schema::dropIfExists('catalog.attribute_categories');
        Schema::dropIfExists('catalog.attribute_values');
        Schema::dropIfExists('catalog.attributes');
        Schema::dropIfExists('catalog.brands');
        Schema::dropIfExists('catalog.categories');
    }

    /** The columns of Domain\Models\CatalogRecord. */
    private function recordColumns(Blueprint $table): void
    {
        // Goes up by one on every change; an edit sends the version it started from.
        $table->unsignedInteger('version')->default(1);
        $table->ulid('updated_by_id')->nullable();
        $table->string('updated_by_name', 120)->nullable();
        $table->timestampsTz();
        $table->softDeletesTz();
    }
};
