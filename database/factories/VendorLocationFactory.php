<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Modules\Partners\Domain\Models\Vendor;
use App\Modules\Partners\Domain\Models\VendorLocation;
use App\Support\Geo\GeoPoint;
use App\Support\OpeningHours\DayHours;
use App\Support\OpeningHours\WeeklyHours;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * A location in Setup: address and pin only.
 *
 * @extends Factory<VendorLocation>
 */
final class VendorLocationFactory extends Factory
{
    protected $model = VendorLocation::class;

    public function definition(): array
    {
        return [
            'vendor_id' => Vendor::factory(),
            'name' => 'Location '.fake()->unique()->lexify('??????'),
            'building_street' => '18, 11th Main Road',
            'area' => 'Jayanagar 4th Block',
            'pincode' => '560011',
            'location' => new GeoPoint(12.9279, 77.5838),
            'contact_name' => 'Imran Khan',
            'contact_phone' => '+919700000554',
            'created_by_name' => 'Kavya Shetty',
        ];
    }

    /** With hours (07:00 to 22:00 every day), radius and delivery time, but switched off. */
    public function closed(): self
    {
        return $this->state([
            'radius_km' => 3,
            'delivery_minutes' => 45,
            'opening_hours' => WeeklyHours::everyDay(new DayHours(DayHours::minutes('07:00'), DayHours::minutes('22:00'))),
        ]);
    }

    public function open(): self
    {
        return $this->closed()->state(['switched_on' => true]);
    }
}
