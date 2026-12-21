<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Modules\Identity\Domain\Enums\StaffStatus;
use App\Modules\Identity\Domain\Models\StaffUser;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<StaffUser>
 */
final class StaffUserFactory extends Factory
{
    protected $model = StaffUser::class;

    public const PASSWORD = 'Kirana-Secret-1';

    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'phone' => '+91'.fake()->unique()->numerify('9#########'),
            'password' => self::PASSWORD,
            'status' => StaffStatus::Active,
        ];
    }

    public function inactive(): self
    {
        return $this->state(['status' => StaffStatus::Inactive]);
    }
}
