<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Modules\Pricing\Domain\Models\PriceRule;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * 10% off MRP for everything in all stores, to the paisa.
 *
 * @extends Factory<PriceRule>
 */
final class PriceRuleFactory extends Factory
{
    protected $model = PriceRule::class;

    public function definition(): array
    {
        return ['name' => 'Everything', 'applies_to' => 'all', 'scope_type' => 'all', 'method' => 'off_mrp', 'percent_bps' => 1000, 'rounding' => 'none'];
    }
}
