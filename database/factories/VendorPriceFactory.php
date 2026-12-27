<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Modules\Pricing\Domain\Models\VendorPrice;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/** @extends Factory<VendorPrice> */
final class VendorPriceFactory extends Factory
{
    protected $model = VendorPrice::class;

    public function definition(): array
    {
        return ['listing_id' => (string) Str::ulid(), 'vendor_id' => (string) Str::ulid(), 'pack_size_id' => (string) Str::ulid(), 'product_id' => (string) Str::ulid(), 'price_paise' => 4000, 'mrp_paise' => 5000, 'started_at' => now()];
    }
}
