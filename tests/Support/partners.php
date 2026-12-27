<?php

declare(strict_types=1);

use App\Modules\Identity\Domain\Models\VendorUser;
use App\Modules\Partners\Contracts\CountsOpenVendorOrders;
use App\Modules\Partners\Domain\Models\Vendor;
use App\Modules\Partners\Domain\Models\VendorApplication;
use App\Modules\Partners\Domain\Models\VendorLocation;
use Database\Factories\VendorUserFactory;
use Tests\TestCase;

/*
 * Helpers of the Partners feature tests. Each test file loads them itself, so it also runs alone.
 */
require_once __DIR__.'/stores.php';

function applicationPath(VendorApplication $application, string $action = ''): string
{
    return "/admin/v1/partners/applications/{$application->id}".($action === '' ? '' : "/{$action}");
}

function vendorPath(Vendor $vendor, string $action = ''): string
{
    return "/admin/v1/partners/vendors/{$vendor->id}".($action === '' ? '' : "/{$action}");
}

/**
 * The edit form of this vendor as loaded, with some fields changed.
 *
 * @param  array<string, mixed>  $changes
 * @return array<string, mixed>
 */
function vendorForm(Vendor $vendor, array $changes = []): array
{
    return [...$vendor->refresh()->only(['shop_name', 'contact_phone', 'contact_email', 'version']),
        'sells' => array_column($vendor->sells, 'value'), 'delivery_mode' => $vendor->delivery_mode->value, ...$changes];
}

/**
 * Orders module stand-in.
 *
 * @param  array<string, int>  $byLocation  location id => open orders
 */
function vendorHasOpenOrders(int $count, array $byLocation = []): void
{
    app()->instance(CountsOpenVendorOrders::class, new class($count, $byLocation) implements CountsOpenVendorOrders
    {
        /** @param  array<string, int>  $byLocation */
        public function __construct(private int $count, private array $byLocation) {}

        public function forVendor(string $vendorId): int
        {
            return $this->count;
        }

        public function byLocation(string $vendorId): array
        {
            return $this->byLocation;
        }
    });
}

/** Signs in a new user of this vendor (or its one owner) in the vendor portal. The last one signed in acts for all calls. */
function vendorPortal(Vendor $vendor, string $role = 'owner', string $name = 'Kavya Shetty'): TestCase
{
    $owner = $role === 'owner' ? VendorUser::query()->where('vendor_id', $vendor->id)->where('role', 'owner')->first() : null;
    $owner?->update(['name' => $name]);
    $user = $owner ?? VendorUser::factory()->forVendor($vendor->id)->create(['role' => $role, 'name' => $name]);
    app('auth')->forgetGuards();
    $token = test()->postJson('/vendor/v1/auth/login', ['identifier' => $user->phone, 'password' => VendorUserFactory::PASSWORD])
        ->assertOk()->json('data.access_token');
    app('auth')->forgetGuards();

    return test()->withToken($token);
}

function locationPath(VendorLocation|string|null $location = null, string $action = ''): string
{
    $id = $location instanceof VendorLocation ? $location->id : $location;

    return '/vendor/v1/partners/locations'.($id === null ? '' : "/{$id}").($action === '' ? '' : "/{$action}");
}

/**
 * The location form as the vendor web sends it: address and pin near the centre of the city.
 *
 * @param  array<string, mixed>  $changes
 * @return array<string, mixed>
 */
function locationForm(array $changes = []): array
{
    return [...[
        'name' => 'Jayanagar',
        'building_street' => '18, 11th Main Road',
        'area' => 'Jayanagar 4th Block',
        'pincode' => '560011',
        'landmark' => null,
        'latitude' => 12.9279,
        'longitude' => 77.5838,
        'contact_name' => 'Imran Khan',
        'contact_phone' => '97000 00554',
        'radius_km' => null,
        'delivery_minutes' => null,
        'hours' => null,
        'closures' => [],
    ], ...$changes];
}

/** @return list<array<string, mixed>> the same hours on all seven days */
function locationWeek(string $from = '07:00', string $to = '22:00'): array
{
    return array_map(fn (int $day): array => ['weekday' => $day, 'mode' => 'hours', 'opens_at' => $from, 'closes_at' => $to], range(1, 7));
}

/** @return array<string, mixed> the parts that make a location complete */
function locationDelivery(): array
{
    return ['radius_km' => 2.5, 'delivery_minutes' => 45, 'hours' => locationWeek()];
}
