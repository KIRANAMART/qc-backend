<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Modules\Pricing\Domain\Models\Coupon;
use App\Modules\Pricing\Domain\Models\CouponRedemption;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * A counted use of ₹50 on ₹400, placed now. It does not raise used_count of the coupon.
 *
 * @extends Factory<CouponRedemption>
 */
final class CouponRedemptionFactory extends Factory
{
    protected $model = CouponRedemption::class;

    public function definition(): array
    {
        $id = fn (): string => strtolower((string) Str::ulid());

        return [
            'coupon_id' => Coupon::factory(),
            'order_id' => $id(),
            'order_number' => fake()->unique()->numerify('KM-2612-######'),
            'customer_id' => $id(),
            'city_id' => $id(),
            'item_total_paise' => 40000,
            'discount_paise' => 5000,
            'status' => 'counted',
            'placed_at' => now(),
        ];
    }

    public function givenBack(): self
    {
        return $this->state(['status' => 'given_back', 'given_back_at' => now()]);
    }
}
