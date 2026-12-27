<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Database\Migrations;

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/*
 * Coupons, where they count, who used them, and every change of them (KAN-443, KAN-476).
 * Money is always whole paise with GST. Ids of other modules have no foreign key: their tables are not ours.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pricing.coupons', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            // Capitals and numbers. Codes of finished coupons stay taken.
            $table->string('code', 15)->unique();
            // flat | percent
            $table->string('type', 10);
            $table->unsignedInteger('amount_paise')->nullable();
            $table->unsignedSmallInteger('percent')->nullable();
            // Largest discount of a percentage for one order.
            $table->unsignedInteger('max_discount_paise')->nullable();
            // Item total with GST, before the coupon and without fees.
            $table->unsignedInteger('min_order_paise');
            $table->timestampTz('starts_at');
            // The last second it works.
            $table->timestampTz('ends_at');
            // Orders of all customers together, and of each customer. Null = no limit.
            $table->unsignedInteger('total_limit')->nullable();
            $table->unsignedSmallInteger('per_customer_limit')->nullable();
            // Orders that hold a use now. Kept in the same transaction as coupon_redemptions.
            $table->unsignedInteger('used_count')->default(0);
            // From here on the code and the discount are locked, also when every use was given back.
            $table->timestampTz('first_used_at')->nullable();
            // all | city | store, with the places in coupon_places
            $table->string('scope_type', 10);
            // False = only for people who know the code.
            $table->boolean('is_listed');
            $table->string('staff_note', 200)->nullable();
            $table->timestampTz('switched_off_at')->nullable();
            $table->unsignedInteger('version')->default(1);
            $table->ulid('created_by_id')->nullable();
            $table->string('created_by_name', 120)->nullable();
            $table->ulid('updated_by_id')->nullable();
            $table->string('updated_by_name', 120)->nullable();
            $table->timestampsTz();
            $table->index('ends_at');
        });
        DB::statement("ALTER TABLE pricing.coupons ADD CONSTRAINT coupons_code_check CHECK (code ~ '^[A-Z0-9]{4,15}$')");
        DB::statement("ALTER TABLE pricing.coupons ADD CONSTRAINT coupons_discount_check CHECK (CASE type
            WHEN 'flat' THEN amount_paise IS NOT NULL AND amount_paise > 0 AND amount_paise < min_order_paise AND num_nonnulls(percent, max_discount_paise) = 0
            WHEN 'percent' THEN amount_paise IS NULL AND percent IS NOT NULL AND percent BETWEEN 1 AND 90 AND max_discount_paise IS NOT NULL AND max_discount_paise > 0
            ELSE false END)");
        DB::statement('ALTER TABLE pricing.coupons ADD CONSTRAINT coupons_dates_check CHECK (ends_at > starts_at)');
        // The last guard, behind the row lock: the database itself never lets a coupon pass its limit.
        DB::statement('ALTER TABLE pricing.coupons ADD CONSTRAINT coupons_limit_check CHECK (used_count >= 0 AND (total_limit IS NULL OR used_count <= total_limit))');

        Schema::create('pricing.coupon_places', function (Blueprint $table): void {
            $table->foreignUlid('coupon_id')->constrained('pricing.coupons')->cascadeOnDelete();
            // A city or a store, see scope_type of the coupon.
            $table->ulid('place_id');
            // The city itself, or the city of the store.
            $table->ulid('city_id');
            $table->primary(['coupon_id', 'place_id']);
            $table->index('place_id');
        });

        Schema::create('pricing.coupon_redemptions', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->foreignUlid('coupon_id')->constrained('pricing.coupons')->restrictOnDelete();
            // One coupon for each order, and the same order never counts twice.
            $table->ulid('order_id')->unique();
            $table->string('order_number', 40);
            $table->ulid('customer_id');
            // Null = only vendors deliver there.
            $table->ulid('store_id')->nullable();
            $table->ulid('city_id');
            // As on the bill, so the report never asks the Orders module.
            $table->unsignedInteger('item_total_paise');
            $table->unsignedInteger('discount_paise');
            // counted | given_back
            $table->string('status', 10);
            $table->timestampTz('placed_at');
            $table->timestampTz('given_back_at')->nullable();
            $table->index(['coupon_id', 'customer_id']);
            $table->index(['coupon_id', 'placed_at']);
            $table->index('placed_at');
        });
        DB::statement("ALTER TABLE pricing.coupon_redemptions ADD CONSTRAINT coupon_redemptions_status_check CHECK ((status = 'counted' AND given_back_at IS NULL) OR (status = 'given_back' AND given_back_at IS NOT NULL))");
        DB::statement('ALTER TABLE pricing.coupon_redemptions ADD CONSTRAINT coupon_redemptions_discount_check CHECK (discount_paise > 0 AND discount_paise <= item_total_paise)');

        Schema::create('pricing.coupon_history', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            // No foreign key: the lines stay when a coupon that nobody used is deleted.
            $table->ulid('coupon_id');
            // added | changed | switched_off | switched_on | deleted
            $table->string('action', 15);
            // All values, with the names of the places at that time.
            $table->jsonb('before')->nullable();
            $table->jsonb('after')->nullable();
            // Null = the system.
            $table->ulid('actor_id')->nullable();
            $table->string('actor_name', 120)->nullable();
            $table->string('note', 200)->nullable();
            $table->timestampTz('changed_at');
            $table->index(['coupon_id', 'changed_at', 'id']);
        });
        DB::unprepared(<<<'SQL'
            CREATE OR REPLACE FUNCTION pricing.coupon_history_is_append_only() RETURNS trigger LANGUAGE plpgsql AS $$
            BEGIN
                RAISE EXCEPTION 'pricing.coupon_history is append-only';
            END $$;
            CREATE TRIGGER coupon_history_append_only BEFORE UPDATE OR DELETE ON pricing.coupon_history
                FOR EACH ROW EXECUTE FUNCTION pricing.coupon_history_is_append_only();
            SQL);
    }

    public function down(): void
    {
        foreach (['coupon_history', 'coupon_redemptions', 'coupon_places', 'coupons'] as $table) {
            Schema::dropIfExists("pricing.{$table}");
        }
        DB::statement('DROP FUNCTION IF EXISTS pricing.coupon_history_is_append_only()');
    }
};
