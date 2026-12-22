<?php

declare(strict_types=1);

use App\Modules\Partners\Domain\Enums\DeliveryMode;
use App\Modules\Partners\Domain\Models\Vendor;
use App\Modules\Partners\Domain\Models\VendorLocation;
use App\Modules\Partners\Domain\Models\VendorLocationClosure;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;

require_once __DIR__.'/../../Support/partners.php';

uses(RefreshDatabase::class);

beforeEach(fn () => $this->travelTo(Carbon::parse('2026-12-22 10:00', 'Asia/Kolkata')));

it('lists locations with status, hours and delivery area', function (): void {
    $vendor = Vendor::factory()->create();
    $open = VendorLocation::factory()->open()->create(['vendor_id' => $vendor->id, 'name' => 'Jayanagar', 'radius_km' => 2.5]);
    VendorLocation::factory()->closed()->create(['vendor_id' => $vendor->id, 'name' => 'JP Nagar']);
    VendorLocation::factory()->create(['vendor_id' => $vendor->id, 'name' => 'banashankari', 'switched_on' => true, 'radius_km' => 3]);
    VendorLocation::factory()->create(['name' => 'Other vendor']);
    VendorLocationClosure::query()->create(['location_id' => $open->id, 'name' => 'Republic Day', 'starts_on' => '2027-01-26', 'ends_on' => '2027-01-26']);
    VendorLocationClosure::query()->create(['location_id' => $open->id, 'name' => 'Past', 'starts_on' => '2026-12-20', 'ends_on' => '2026-12-21']);

    $response = storeStaff('city_head', 'city', [$vendor->city_id])->getJson(vendorPath($vendor, 'locations'))->assertOk()
        ->assertJsonPath('data.*.name', ['banashankari', 'Jayanagar', 'JP Nagar'])
        ->assertJsonPath('data.*.status', ['setup', 'open', 'closed'])
        ->assertJsonPath('data.0.hours', null)
        ->assertJsonPath('data.0.now', null)
        ->assertJsonPath('data.0.delivery_minutes', null)
        ->assertJsonPath('data.1.radius_km', 2.5)
        ->assertJsonPath('data.1.delivery_minutes', 45)
        ->assertJsonPath('data.1.latitude', 12.9279)
        ->assertJsonPath('data.1.longitude', 77.5838)
        ->assertJsonPath('data.1.hours.0', ['weekday' => 1, 'mode' => 'hours', 'opens_at' => '07:00', 'closes_at' => '22:00'])
        ->assertJsonPath('data.1.closures', [['name' => 'Republic Day', 'starts_on' => '2027-01-26', 'ends_on' => '2027-01-26']])
        ->assertJsonPath('data.1.now', ['within_hours' => true, 'opens_at' => null, 'closure_name' => null])
        ->assertJsonPath('data.1.contact', ['name' => 'Imran Khan', 'phone' => '+91 97••• ••554']);
    expect($response->getContent())->not->toContain('9700000554');
});

it('says when an open location takes orders again', function (): void {
    $vendor = Vendor::factory()->create();
    $location = VendorLocation::factory()->open()->create(['vendor_id' => $vendor->id]);
    $this->travelTo(Carbon::parse('2026-12-22 23:00', 'Asia/Kolkata'));
    $now = fn (): array => storeStaff('admin')->getJson(vendorPath($vendor, 'locations'))->assertOk()->json('data.0.now');

    expect($now())->toBe(['within_hours' => false, 'opens_at' => '2026-12-23T07:00:00+05:30', 'closure_name' => null]);

    VendorLocationClosure::query()->create(['location_id' => $location->id, 'name' => 'Stock check', 'starts_on' => '2026-12-22', 'ends_on' => '2026-12-23']);
    expect($now())->toBe(['within_hours' => false, 'opens_at' => '2026-12-24T07:00:00+05:30', 'closure_name' => 'Stock check']);
});

it('shows only addresses for a vendor with stock in our dark stores', function (): void {
    $vendor = Vendor::factory()->create(['delivery_mode' => DeliveryMode::DarkStoreStock]);
    // The radius stays in the table when the mode changes, but it is not used.
    VendorLocation::factory()->open()->create(['vendor_id' => $vendor->id]);

    $admin = storeStaff('admin');
    $admin->getJson(vendorPath($vendor, 'locations'))->assertOk()
        ->assertJsonPath('data.0.area', 'Jayanagar 4th Block')
        ->assertJsonPath('data.0.status', null)
        ->assertJsonPath('data.0.radius_km', null)
        ->assertJsonPath('data.0.hours', null)
        ->assertJsonPath('data.0.now', null);
    $admin->getJson(vendorPath($vendor))->assertJsonPath('data.setup.location_ready', true)->assertJsonPath('data.locations.open', 0);
});

it('returns an empty list and is read only', function (): void {
    $vendor = Vendor::factory()->create();
    $admin = storeStaff('super_admin');

    $admin->getJson(vendorPath($vendor, 'locations'))->assertOk()->assertJsonPath('data', []);
    $admin->postJson(vendorPath($vendor, 'locations'), ['name' => 'New'])->assertStatus(405);
});
