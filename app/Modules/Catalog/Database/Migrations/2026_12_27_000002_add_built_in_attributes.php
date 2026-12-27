<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/*
 * The five built in attributes (CAT-W1). Code depends on their "code" and on the codes of their values, so they are
 * part of the schema, not sample data. Staff can only look at them.
 */
return new class extends Migration
{
    private const COUNTRIES = [
        'in' => 'India', 'af' => 'Afghanistan', 'ar' => 'Argentina', 'au' => 'Australia', 'at' => 'Austria', 'bd' => 'Bangladesh',
        'be' => 'Belgium', 'bt' => 'Bhutan', 'br' => 'Brazil', 'ca' => 'Canada', 'cl' => 'Chile', 'cn' => 'China', 'co' => 'Colombia',
        'dk' => 'Denmark', 'eg' => 'Egypt', 'et' => 'Ethiopia', 'fi' => 'Finland', 'fr' => 'France', 'de' => 'Germany', 'gh' => 'Ghana',
        'gr' => 'Greece', 'hk' => 'Hong Kong', 'id' => 'Indonesia', 'ir' => 'Iran', 'iq' => 'Iraq', 'ie' => 'Ireland', 'il' => 'Israel',
        'it' => 'Italy', 'ci' => 'Ivory Coast', 'jp' => 'Japan', 'jo' => 'Jordan', 'ke' => 'Kenya', 'kw' => 'Kuwait', 'my' => 'Malaysia',
        'mx' => 'Mexico', 'mm' => 'Myanmar', 'np' => 'Nepal', 'nl' => 'Netherlands', 'nz' => 'New Zealand', 'ng' => 'Nigeria',
        'no' => 'Norway', 'om' => 'Oman', 'pe' => 'Peru', 'ph' => 'Philippines', 'pl' => 'Poland', 'pt' => 'Portugal', 'qa' => 'Qatar',
        'sa' => 'Saudi Arabia', 'sg' => 'Singapore', 'za' => 'South Africa', 'kr' => 'South Korea', 'es' => 'Spain', 'lk' => 'Sri Lanka',
        'se' => 'Sweden', 'ch' => 'Switzerland', 'tw' => 'Taiwan', 'tz' => 'Tanzania', 'th' => 'Thailand', 'tr' => 'Turkey',
        'ua' => 'Ukraine', 'ae' => 'United Arab Emirates', 'gb' => 'United Kingdom', 'us' => 'United States', 'vn' => 'Vietnam',
    ];

    public function up(): void
    {
        $this->add('pack_size', 'Pack size', 'measure', 'pack_size', 'all_categories', true,
            ['g' => 'g', 'kg' => 'kg', 'ml' => 'ml', 'l' => 'l', 'piece' => 'piece', 'pack' => 'pack']);
        $this->add('food_type', 'Food type', 'choice', 'product', 'food_only', true, ['veg' => 'Veg', 'non_veg' => 'Non-veg']);
        $this->add('storage', 'Storage', 'choice', 'product', 'all_categories', true,
            ['room_temperature' => 'Room temperature', 'chilled' => 'Chilled', 'frozen' => 'Frozen']);
        $this->add('shelf_life', 'Shelf life', 'number', 'product', 'food_only', false, [], ['unit' => 'days', 'min_value' => 1, 'max_value' => 1825]);
        $this->add('country_of_origin', 'Country of origin', 'choice', 'product', 'all_categories', true, self::COUNTRIES);
    }

    public function down(): void
    {
        $ids = DB::table('catalog.attributes')->where('built_in', true)->pluck('id');
        DB::table('catalog.attribute_values')->whereIn('attribute_id', $ids)->delete();
        DB::table('catalog.attributes')->whereIn('id', $ids)->delete();
    }

    /**
     * @param  array<string, string>  $values  code => label
     * @param  array<string, int|string>  $number
     */
    private function add(string $code, string $name, string $type, string $belongsTo, string $usedIn, bool $required, array $values, array $number = []): void
    {
        $id = strtolower((string) Str::ulid());
        DB::table('catalog.attributes')->insert([
            'id' => $id, 'code' => $code, 'name' => $name, 'type' => $type, 'belongs_to' => $belongsTo, 'used_in' => $usedIn,
            'built_in' => true, 'required' => $required, 'created_at' => now(), 'updated_at' => now(), ...$number,
        ]);

        $position = 0;
        foreach ($values as $key => $label) {
            DB::table('catalog.attribute_values')->insert([
                'id' => strtolower((string) Str::ulid()), 'attribute_id' => $id, 'code' => $key, 'label' => $label, 'position' => ++$position,
            ]);
        }
    }
};
