<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Modules\Identity\Domain\Enums\AddressLabel;
use App\Modules\Identity\Domain\Models\Customer;
use App\Modules\Identity\Domain\Models\CustomerAddress;
use App\Support\Geo\GeoPoint;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * An address next to the store of DarkStoreFactory (Indiranagar, Bengaluru).
 *
 * @extends Factory<CustomerAddress>
 */
final class CustomerAddressFactory extends Factory
{
    protected $model = CustomerAddress::class;

    public function definition(): array
    {
        return [
            'customer_id' => Customer::factory(),
            'label' => AddressLabel::Home,
            'house' => '12, 2nd floor',
            'building_street' => 'Lakeview Apartments',
            'area' => '100 Feet Road, Indiranagar',
            'city' => 'Bengaluru',
            'pincode' => '560038',
            'location' => new GeoPoint(12.975, 77.645),
            'receiver_name' => 'Neha Gupta',
            'receiver_phone' => '+919876543210',
            'serviceability_checked_at' => now(),
        ];
    }

    public function asDefault(): self
    {
        return $this->state(['is_default' => true]);
    }
}
