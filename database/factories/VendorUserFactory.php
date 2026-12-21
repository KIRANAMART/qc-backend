<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Modules\Identity\Domain\Enums\VendorRole;
use App\Modules\Identity\Domain\Enums\VendorUserStatus;
use App\Modules\Identity\Domain\Models\VendorUser;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<VendorUser>
 */
final class VendorUserFactory extends Factory
{
    protected $model = VendorUser::class;

    public const PASSWORD = 'Vendor-Secret-1';

    public function definition(): array
    {
        return [
            'vendor_id' => (string) Str::ulid(),
            'name' => fake()->name(),
            'phone' => '+91'.fake()->unique()->numerify('8#########'),
            'email' => null,
            'role' => VendorRole::Manager,
            'password' => self::PASSWORD,
            'status' => VendorUserStatus::Active,
        ];
    }

    public function owner(): self
    {
        return $this->state(['role' => VendorRole::Owner]);
    }

    public function packer(): self
    {
        return $this->state(['role' => VendorRole::Packer]);
    }

    public function forVendor(string $vendorId): self
    {
        return $this->state(['vendor_id' => $vendorId]);
    }

    public function inactive(): self
    {
        return $this->state(['status' => VendorUserStatus::Inactive]);
    }
}
