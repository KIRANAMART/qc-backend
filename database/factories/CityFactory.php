<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Modules\Stores\Domain\Enums\CityStatus;
use App\Modules\Stores\Domain\Enums\IndianState;
use App\Modules\Stores\Domain\Models\City;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<City>
 */
final class CityFactory extends Factory
{
    protected $model = City::class;

    public function definition(): array
    {
        $code = fake()->unique()->lexify('???');

        return [
            'name' => 'City '.$code,
            'state' => IndianState::Karnataka,
            'code' => strtoupper($code),
            'status' => CityStatus::ComingSoon,
            'latitude' => 12.9716,
            'longitude' => 77.5946,
        ];
    }

    public function live(): self
    {
        return $this->state(['status' => CityStatus::Live]);
    }
}
