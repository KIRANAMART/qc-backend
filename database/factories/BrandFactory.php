<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Modules\Catalog\Domain\Models\Brand;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Brand>
 */
final class BrandFactory extends Factory
{
    protected $model = Brand::class;

    public function definition(): array
    {
        return [
            'name' => 'Brand '.fake()->unique()->numerify('######'),
            'price_rule' => 'up_to_mrp',
            'max_discount_percent' => null,
            'status' => 'active',
        ];
    }
}
