<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Modules\Pricing\Domain\Models\StorePrice;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * A price set by hand, saved without history. For the way prices are really made see WriteStorePrices.
 *
 * @extends Factory<StorePrice>
 */
final class StorePriceFactory extends Factory
{
    protected $model = StorePrice::class;

    public function definition(): array
    {
        return ['store_id' => (string) Str::ulid(), 'pack_size_id' => (string) Str::ulid(), 'product_id' => (string) Str::ulid(), 'price_paise' => 4000, 'origin' => 'hand', 'mrp_paise' => 5000, 'started_at' => now()];
    }
}
