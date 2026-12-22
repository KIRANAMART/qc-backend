<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Modules\Partners\Domain\Enums\BusinessType;
use App\Modules\Partners\Domain\Enums\DeliveryMode;
use App\Modules\Partners\Domain\Enums\ProductGroup;
use App\Modules\Partners\Domain\Models\Vendor;
use App\Modules\Partners\Domain\Models\VendorApplication;
use App\Modules\Stores\Domain\Models\City;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\DB;

/**
 * An active vendor without logins and locations. All numbers are made up. Real vendors come from ApproveApplication.
 *
 * @extends Factory<Vendor>
 */
final class VendorFactory extends Factory
{
    protected $model = Vendor::class;

    public function definition(): array
    {
        $pan = strtoupper(fake()->unique()->bothify('?????####?'));

        return [
            'number' => fn (): int => (int) DB::scalar("select nextval('partners.vendor_number')"),
            'application_id' => fn (array $attributes) => VendorApplication::factory()->submitted()->create(['city_id' => $attributes['city_id']])->id,
            'shop_name' => 'Shop '.fake()->unique()->lexify('??????'),
            'legal_name' => 'Shetty Fresh Foods LLP',
            'business_type' => BusinessType::Llp,
            'city_id' => City::factory(),
            'building_street' => '18, 11th Main Road',
            'area' => 'Jayanagar',
            'pincode' => '560011',
            'sells' => [ProductGroup::Grocery, ProductGroup::Dairy],
            'delivery_mode' => DeliveryMode::OwnDelivery,
            'contact_name' => 'Kavya Shetty',
            'contact_phone' => '+918000000012',
            'contact_email' => 'hello@example.com',
            'gstin' => "29{$pan}1Z2",
            'pan' => $pan,
            'fssai_number' => '11225999000456',
            'fssai_valid_until' => now()->addYear()->toDateString(),
            'bank_account_name' => 'Shetty Fresh Foods LLP',
            'bank_account_number' => '000012347788',
            'bank_ifsc' => 'TEST0000000',
            'approved_by_name' => 'Ravi Kumar',
            'approved_at' => now()->subMonth(),
        ];
    }
}
