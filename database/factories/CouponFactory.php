<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Modules\Pricing\Domain\Models\Coupon;
use App\Modules\Stores\Domain\Models\City;
use App\Modules\Stores\Domain\Models\DarkStore;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * ₹50 off from ₹299 for everybody, live since yesterday for 30 days, without limits.
 *
 * @extends Factory<Coupon>
 */
final class CouponFactory extends Factory
{
    protected $model = Coupon::class;

    public function definition(): array
    {
        return [
            'code' => strtoupper(fake()->unique()->bothify('????####')),
            'type' => 'flat',
            'amount_paise' => 5000,
            'min_order_paise' => 29900,
            'starts_at' => now()->subDay()->startOfMinute(),
            'ends_at' => now()->addDays(30)->endOfMinute()->startOfSecond(),
            'scope_type' => 'all',
            'is_listed' => true,
        ];
    }

    public function percent(int $percent, int $maxPaise, int $minOrderPaise = 0): self
    {
        return $this->state(['type' => 'percent', 'amount_paise' => null, 'percent' => $percent, 'max_discount_paise' => $maxPaise, 'min_order_paise' => $minOrderPaise]);
    }

    public function in(City ...$cities): self
    {
        return $this->state(['scope_type' => 'city'])->afterCreating(function (Coupon $coupon) use ($cities): void {
            foreach ($cities as $city) {
                $coupon->places()->create(['place_id' => $city->id, 'city_id' => $city->id]);
            }
        });
    }

    public function at(DarkStore ...$stores): self
    {
        return $this->state(['scope_type' => 'store'])->afterCreating(function (Coupon $coupon) use ($stores): void {
            foreach ($stores as $store) {
                $coupon->places()->create(['place_id' => $store->id, 'city_id' => $store->city_id]);
            }
        });
    }
}
