<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Database\Migrations;

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/*
 * Selling prices of our own stores and of vendors, the rules that set them, and every change (KAN-441, KAN-469).
 * Money is always whole paise with GST. Ids of other modules have no foreign key: their tables are not ours.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pricing.price_rules', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->string('name', 80);
            // all | category | brand, with the id of the category or brand
            $table->string('applies_to', 10);
            $table->ulid('target_id')->nullable();
            // all | city | store, with the id of the city or store
            $table->string('scope_type', 10);
            $table->ulid('scope_id')->nullable();
            // markup = on top of the buying cost, off_mrp = below the MRP
            $table->string('method', 10);
            // Hundredths of a percent: 1250 = 12.5%
            $table->unsignedInteger('percent_bps');
            $table->string('rounding', 10);
            $table->boolean('active')->default(true);
            $table->unsignedInteger('version')->default(1);
            $table->ulid('created_by_id')->nullable();
            $table->string('created_by_name', 120)->nullable();
            $table->ulid('updated_by_id')->nullable();
            $table->string('updated_by_name', 120)->nullable();
            $table->timestampsTz();
        });
        DB::statement("ALTER TABLE pricing.price_rules ADD CONSTRAINT price_rules_target_check CHECK ((applies_to = 'all') = (target_id IS NULL) AND (scope_type = 'all') = (scope_id IS NULL))");
        DB::statement("ALTER TABLE pricing.price_rules ADD CONSTRAINT price_rules_percent_check CHECK (percent_bps <= CASE method WHEN 'markup' THEN 50000 ELSE 9000 END)");
        DB::statement("CREATE UNIQUE INDEX price_rules_place_unique ON pricing.price_rules (applies_to, coalesce(target_id, ''), scope_type, coalesce(scope_id, ''))");

        Schema::create('pricing.store_prices', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->ulid('store_id');
            $table->ulid('pack_size_id');
            $table->ulid('product_id');
            // Null = no price yet, so not on sale there; then the row only holds the buying cost.
            $table->unsignedBigInteger('price_paise')->nullable();
            // hand | rule | brand (sold at MRP only)
            $table->string('origin', 10)->nullable();
            $table->ulid('rule_id')->nullable();
            // Staff only. Typed in now, from stock inward later (KAN-84).
            $table->unsignedBigInteger('cost_paise')->nullable();
            // MRP of the catalog when this row was worked out.
            $table->unsignedBigInteger('mrp_paise')->nullable();
            // The MRP went up, but packs with this lower one are still on the shelf: nobody pays more than it.
            $table->unsignedBigInteger('old_mrp_paise')->nullable();
            $table->timestampTz('started_at')->nullable();
            $table->ulid('updated_by_id')->nullable();
            $table->string('updated_by_name', 120)->nullable();
            $table->unsignedInteger('version')->default(1);
            $table->timestampsTz();
            $table->unique(['store_id', 'pack_size_id']);
            $table->index('pack_size_id');
            $table->index('rule_id');
        });
        DB::statement('ALTER TABLE pricing.store_prices ADD CONSTRAINT store_prices_price_check CHECK (price_paise IS NULL OR (price_paise > 0 AND origin IS NOT NULL AND mrp_paise IS NOT NULL AND price_paise <= coalesce(old_mrp_paise, mrp_paise)))');
        DB::statement('ALTER TABLE pricing.store_prices ADD CONSTRAINT store_prices_cost_check CHECK (cost_paise IS NULL OR cost_paise > 0)');

        Schema::create('pricing.vendor_prices', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->ulid('listing_id')->unique();
            $table->ulid('vendor_id')->index();
            $table->ulid('location_id')->nullable();
            $table->ulid('pack_size_id')->index();
            $table->ulid('product_id');
            $table->unsignedBigInteger('price_paise');
            // MRP of the catalog when this price was set.
            $table->unsignedBigInteger('mrp_paise');
            $table->timestampTz('started_at');
            $table->ulid('updated_by_id')->nullable();
            $table->string('updated_by_name', 120)->nullable();
            $table->unsignedInteger('version')->default(1);
            $table->timestampsTz();
        });
        DB::statement('ALTER TABLE pricing.vendor_prices ADD CONSTRAINT vendor_prices_price_check CHECK (price_paise > 0 AND price_paise <= mrp_paise)');

        Schema::create('pricing.price_history', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            // Exactly one of the two: our own store, or a listing of a vendor.
            $table->ulid('store_id')->nullable();
            $table->ulid('listing_id')->nullable();
            $table->ulid('vendor_id')->nullable();
            $table->ulid('location_id')->nullable();
            $table->ulid('city_id')->nullable();
            $table->ulid('product_id');
            $table->ulid('pack_size_id');
            $table->unsignedBigInteger('old_price_paise')->nullable();
            $table->unsignedBigInteger('new_price_paise');
            $table->unsignedBigInteger('mrp_paise');
            // hand | rule | file | mrp | vendor
            $table->string('source', 10);
            // Null = the system.
            $table->ulid('actor_id')->nullable();
            $table->string('actor_name', 120)->nullable();
            // The name stays when the rule is gone.
            $table->ulid('rule_id')->nullable();
            $table->string('rule_name', 80)->nullable();
            $table->ulid('price_file_id')->nullable();
            $table->string('note', 200)->nullable();
            $table->timestampTz('changed_at');
            $table->index(['store_id', 'pack_size_id', 'changed_at']);
            $table->index(['listing_id', 'changed_at']);
            $table->index(['changed_at', 'id']);
            $table->index(['pack_size_id', 'changed_at']);
            $table->index('price_file_id');
        });
        DB::statement('ALTER TABLE pricing.price_history ADD CONSTRAINT price_history_owner_check CHECK ((store_id IS NULL) <> (listing_id IS NULL) AND (listing_id IS NULL) = (vendor_id IS NULL))');
        // Proof of what customers paid when: nobody corrects it afterwards, also not by hand in the database.
        DB::unprepared(<<<'SQL'
            CREATE OR REPLACE FUNCTION pricing.price_history_is_append_only() RETURNS trigger LANGUAGE plpgsql AS $$
            BEGIN
                RAISE EXCEPTION 'pricing.price_history is append-only';
            END $$;
            CREATE TRIGGER price_history_append_only BEFORE UPDATE OR DELETE ON pricing.price_history
                FOR EACH ROW EXECUTE FUNCTION pricing.price_history_is_append_only();
            SQL);

        Schema::create('pricing.price_limits', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            // Null = the default for every category without its own limit.
            $table->ulid('category_id')->nullable()->unique();
            $table->unsignedSmallInteger('max_discount_percent');
            $table->unsignedInteger('version')->default(1);
            $table->ulid('updated_by_id')->nullable();
            $table->string('updated_by_name', 120)->nullable();
            $table->timestampsTz();
        });
        DB::statement('ALTER TABLE pricing.price_limits ADD CONSTRAINT price_limits_percent_check CHECK (max_discount_percent BETWEEN 1 AND 90)');
        DB::statement('CREATE UNIQUE INDEX price_limits_one_default ON pricing.price_limits ((category_id IS NULL)) WHERE category_id IS NULL');
        // Against typing mistakes of vendors, like 28 instead of 280. Staff can change it.
        DB::table('pricing.price_limits')->insert(['id' => strtolower((string) Str::ulid()), 'category_id' => null, 'max_discount_percent' => 60, 'created_at' => now(), 'updated_at' => now()]);

        // Prices that are worked out again in the background, because a rule, brand, category or store changed.
        Schema::create('pricing.price_updates', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->ulid('rule_id')->nullable()->index();
            $table->string('reason', 120);
            $table->jsonb('store_ids');
            $table->jsonb('pack_size_ids');
            // How many of the pack sizes are done.
            $table->unsignedInteger('position')->default(0);
            $table->unsignedInteger('changed')->default(0);
            $table->ulid('actor_id')->nullable();
            $table->string('actor_name', 120)->nullable();
            $table->timestampTz('finished_at')->nullable();
            $table->timestampsTz();
        });
    }

    public function down(): void
    {
        foreach (['price_updates', 'price_limits', 'price_history', 'vendor_prices', 'store_prices', 'price_rules'] as $table) {
            Schema::dropIfExists("pricing.{$table}");
        }
        DB::statement('DROP FUNCTION IF EXISTS pricing.price_history_is_append_only()');
    }
};
