<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Database\Migrations;

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/*
 * Fees of customers, commission of vendors and cash on delivery, with every change of them (KAN-442, KAN-473).
 * Money is always whole paise with GST. Ids of other modules have no foreign key: their tables are not ours.
 */
return new class extends Migration
{
    /** First values, NOT confirmed yet. Staff change them on the screen, so a later change needs no migration. */
    private const DELIVERY = ['slabs' => [['from_paise' => 0, 'fee_paise' => 2500], ['from_paise' => 9900, 'fee_paise' => 1500]], 'free_from_paise' => 19900];

    private const CHARGES = ['small_cart_on' => true, 'small_cart_below_paise' => 9900, 'small_cart_fee_paise' => 2000, 'handling_on' => true, 'handling_fee_paise' => 500];

    private const COMMISSION = ['rate_bps' => 1200];

    private const COD = ['enabled' => true, 'max_order_paise' => 200000];

    public function up(): void
    {
        Schema::create('pricing.fee_configs', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            // delivery | charges (small cart and handling)
            $table->string('kind', 10);
            // all | city | store, with the id of the city or store
            $table->string('scope_type', 10);
            $table->ulid('scope_id')->nullable();
            // delivery: [{from_paise, fee_paise}], the first from 0
            $table->jsonb('slabs')->nullable();
            // Null = never free.
            $table->unsignedInteger('free_from_paise')->nullable();
            // charges: amounts stay when a fee is off.
            $table->boolean('small_cart_on')->nullable();
            $table->unsignedInteger('small_cart_below_paise')->nullable();
            $table->unsignedInteger('small_cart_fee_paise')->nullable();
            $table->boolean('handling_on')->nullable();
            $table->unsignedInteger('handling_fee_paise')->nullable();
            $this->changedBy($table);
        });
        DB::statement("ALTER TABLE pricing.fee_configs ADD CONSTRAINT fee_configs_scope_check CHECK ((scope_type = 'all') = (scope_id IS NULL))");
        DB::statement("ALTER TABLE pricing.fee_configs ADD CONSTRAINT fee_configs_kind_check CHECK (CASE kind
            WHEN 'delivery' THEN slabs IS NOT NULL AND jsonb_array_length(slabs) BETWEEN 1 AND 5 AND num_nonnulls(small_cart_on, small_cart_below_paise, small_cart_fee_paise, handling_on, handling_fee_paise) = 0
            WHEN 'charges' THEN slabs IS NULL AND free_from_paise IS NULL AND num_nulls(small_cart_on, small_cart_below_paise, small_cart_fee_paise, handling_on, handling_fee_paise) = 0
            ELSE false END)");
        DB::statement("CREATE UNIQUE INDEX fee_configs_place_unique ON pricing.fee_configs (kind, scope_type, coalesce(scope_id, ''))");

        Schema::create('pricing.commission_rates', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            // Null = the default for every vendor without its own rate.
            $table->ulid('vendor_id')->nullable()->unique();
            // Hundredths of a percent: 1450 = 14.5%
            $table->unsignedInteger('rate_bps');
            $this->changedBy($table);
        });
        DB::statement('ALTER TABLE pricing.commission_rates ADD CONSTRAINT commission_rates_rate_check CHECK (rate_bps BETWEEN 0 AND 5000)');
        DB::statement('CREATE UNIQUE INDEX commission_rates_one_default ON pricing.commission_rates ((vendor_id IS NULL)) WHERE vendor_id IS NULL');

        Schema::create('pricing.cod_settings', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            // Null = the default for every city without its own setting.
            $table->ulid('city_id')->nullable()->unique();
            $table->boolean('enabled');
            $table->unsignedInteger('max_order_paise');
            $this->changedBy($table);
        });
        DB::statement('ALTER TABLE pricing.cod_settings ADD CONSTRAINT cod_settings_limit_check CHECK (max_order_paise BETWEEN 10000 AND 5000000)');
        DB::statement('CREATE UNIQUE INDEX cod_settings_one_default ON pricing.cod_settings ((city_id IS NULL)) WHERE city_id IS NULL');

        Schema::create('pricing.setting_history', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            // delivery | charges | commission | cod
            $table->string('subject', 12);
            // added | changed | removed
            $table->string('action', 10);
            // all | city | store | vendor
            $table->string('scope_type', 10);
            $table->ulid('scope_id')->nullable();
            // The city, or the city of the store: who may read the line.
            $table->ulid('city_id')->nullable();
            // What counted there until then and from now on, own or not.
            $table->jsonb('before')->nullable();
            $table->jsonb('after');
            // Null = the system.
            $table->ulid('actor_id')->nullable();
            $table->string('actor_name', 120)->nullable();
            $table->string('note', 200)->nullable();
            $table->timestampTz('changed_at');
            $table->index(['subject', 'changed_at', 'id']);
            $table->index(['subject', 'scope_id']);
        });
        DB::statement("ALTER TABLE pricing.setting_history ADD CONSTRAINT setting_history_scope_check CHECK ((scope_type = 'all') = (scope_id IS NULL))");
        DB::unprepared(<<<'SQL'
            CREATE OR REPLACE FUNCTION pricing.setting_history_is_append_only() RETURNS trigger LANGUAGE plpgsql AS $$
            BEGIN
                RAISE EXCEPTION 'pricing.setting_history is append-only';
            END $$;
            CREATE TRIGGER setting_history_append_only BEFORE UPDATE OR DELETE ON pricing.setting_history
                FOR EACH ROW EXECUTE FUNCTION pricing.setting_history_is_append_only();
            SQL);

        $this->seedDefaults();
    }

    public function down(): void
    {
        foreach (['setting_history', 'cod_settings', 'commission_rates', 'fee_configs'] as $table) {
            Schema::dropIfExists("pricing.{$table}");
        }
        DB::statement('DROP FUNCTION IF EXISTS pricing.setting_history_is_append_only()');
    }

    private function changedBy(Blueprint $table): void
    {
        $table->unsignedInteger('version')->default(1);
        $table->ulid('updated_by_id')->nullable();
        $table->string('updated_by_name', 120)->nullable();
        $table->timestampsTz();
    }

    /** Here and not in a seeder: every environment needs them, and only once. */
    private function seedDefaults(): void
    {
        $row = fn (): array => ['id' => strtolower((string) Str::ulid()), 'created_at' => now(), 'updated_at' => now()];
        DB::table('pricing.fee_configs')->insert([...$row(), 'kind' => 'delivery', 'scope_type' => 'all', ...self::DELIVERY, 'slabs' => json_encode(self::DELIVERY['slabs'])]);
        DB::table('pricing.fee_configs')->insert([...$row(), 'kind' => 'charges', 'scope_type' => 'all', ...self::CHARGES]);
        DB::table('pricing.commission_rates')->insert([...$row(), ...self::COMMISSION]);
        DB::table('pricing.cod_settings')->insert([...$row(), ...self::COD]);

        foreach (['delivery' => self::DELIVERY, 'charges' => self::CHARGES, 'commission' => self::COMMISSION, 'cod' => self::COD] as $subject => $values) {
            DB::table('pricing.setting_history')->insert([
                'id' => strtolower((string) Str::ulid()), 'subject' => $subject, 'action' => 'added', 'scope_type' => 'all', 'after' => json_encode($values), 'changed_at' => now(),
            ]);
        }
    }
};
