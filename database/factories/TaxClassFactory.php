<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Modules\Catalog\Domain\Models\TaxClass;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Made-up codes for tests. Real HSN codes and rates come from a CA.
 *
 * @extends Factory<TaxClass>
 */
final class TaxClassFactory extends Factory
{
    protected $model = TaxClass::class;

    public function definition(): array
    {
        return [
            'name' => 'Tax class '.fake()->unique()->numerify('######'),
            'hsn_code' => fake()->unique()->numerify('9#######'),
            'gst_rate' => 5,
            'note' => null,
        ];
    }
}
