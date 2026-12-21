<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Modules\Identity\Domain\Enums\CustomerStatus;
use App\Modules\Identity\Domain\Models\Customer;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Customer with a verified mobile (OTP account). States add a verified email + password or Google.
 *
 * @extends Factory<Customer>
 */
final class CustomerFactory extends Factory
{
    protected $model = Customer::class;

    public const PASSWORD = 'shop1234';

    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'phone' => '+91'.fake()->unique()->numerify('9#########'),
            'phone_verified_at' => now(),
        ];
    }

    public function withEmail(?string $email = null, bool $verified = true): self
    {
        return $this->state(fn (): array => [
            'email' => $email ?? fake()->unique()->safeEmail(),
            'email_verified_at' => $verified ? now() : null,
            'password' => self::PASSWORD,
        ]);
    }

    public function blocked(): self
    {
        return $this->afterCreating(fn (Customer $customer) => $customer->forceFill(['status' => CustomerStatus::Blocked])->save());
    }
}
