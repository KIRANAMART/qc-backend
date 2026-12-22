<?php

declare(strict_types=1);

use App\Modules\Identity\Application\CustomerAuth\CustomerTokenIssuer;
use App\Modules\Identity\Domain\Models\Customer;
use App\Modules\Partners\Domain\Enums\DeliveryMode;
use App\Modules\Partners\Domain\Enums\VendorStatus;
use App\Modules\Partners\Domain\Models\Vendor;
use App\Modules\Partners\Domain\Models\VendorLocation;
use App\Modules\Partners\Domain\Models\VendorLocationClosure;
use App\Modules\Stores\Domain\Models\City;
use App\Modules\Stores\Domain\Models\DarkStore;
use App\Support\Geo\GeoPoint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Testing\TestResponse;

require_once __DIR__.'/../../Support/partners.php';

uses(RefreshDatabase::class);

beforeEach(function (): void {
    $this->travelTo(Carbon::parse('2026-12-22 10:00', 'Asia/Kolkata'));
    $this->city = City::factory()->live()->create(['name' => 'Bengaluru']);
    $this->vendor = Vendor::factory()->create(['city_id' => $this->city->id, 'shop_name' => 'Shetty Fresh']);
});

/** The customer asks at this place. The factory pin is 12.9279, 77.5838; 0.001 of latitude is about 111 m. */
function whoDelivers(float $latitude = 12.9279, float $longitude = 77.5838): TestResponse
{
    return test()->postJson('/customer/v1/stores/serviceability/check', ['latitude' => $latitude, 'longitude' => $longitude])->assertOk();
}

it('returns vendor locations whose radius covers the point, also without a dark store', function (): void {
    $location = VendorLocation::factory()->open()->create(['vendor_id' => $this->vendor->id, 'radius_km' => 2]);

    // 1.99 km and 2.01 km to the north.
    whoDelivers(12.9279 + 1.99 / 110.63)->assertJsonPath('data.vendor_locations', [[
        'id' => $location->id,
        'vendor_id' => $this->vendor->id,
        'shop_name' => 'Shetty Fresh',
        'open_now' => true,
        'eta_minutes' => 45,
        'next_opening_at' => null,
        'closure_name' => null,
    ]])->assertJsonPath('data.serviceable', false)->assertJsonPath('data.reason', 'outside');
    whoDelivers(12.9279 + 2.01 / 110.63)->assertJsonPath('data.vendor_locations', []);
});

it('returns vendors next to our own store', function (): void {
    VendorLocation::factory()->open()->create(['vendor_id' => $this->vendor->id]);
    $store = DarkStore::factory()->for($this->city)->open()->servingWithin(2)->openDaily()->create(['location' => new GeoPoint(12.9279, 77.5838)]);

    whoDelivers()->assertJsonPath('data.serviceable', true)->assertJsonPath('data.store.id', $store->id)->assertJsonCount(1, 'data.vendor_locations');
});

it('leaves out locations that do not take orders', function (Closure $change): void {
    $location = VendorLocation::factory()->open()->create(['vendor_id' => $this->vendor->id]);
    whoDelivers()->assertJsonCount(1, 'data.vendor_locations');

    $change($location, $this->vendor);

    whoDelivers()->assertJsonPath('data.vendor_locations', []);
})->with([
    'switched off' => [fn (VendorLocation $location) => $location->update(['switched_on' => false])],
    'no hours' => [fn (VendorLocation $location) => $location->update(['opening_hours' => null])],
    'suspended vendor' => [fn ($location, Vendor $vendor) => $vendor->update(['status' => VendorStatus::Suspended])],
    'stock in our dark stores' => [fn ($location, Vendor $vendor) => $vendor->update(['delivery_mode' => DeliveryMode::DarkStoreStock])],
    'city not live yet' => [fn ($location, Vendor $vendor) => $vendor->update(['city_id' => City::factory()->create()->id])],
]);

it('says when a location opens again', function (): void {
    $location = VendorLocation::factory()->open()->create(['vendor_id' => $this->vendor->id]);

    $this->travelTo(Carbon::parse('2026-12-22 22:00', 'Asia/Kolkata'));
    whoDelivers()->assertJsonPath('data.vendor_locations.0.open_now', false)
        ->assertJsonPath('data.vendor_locations.0.next_opening_at', '2026-12-23T07:00:00+05:30');

    VendorLocationClosure::query()->create(['location_id' => $location->id, 'name' => 'Stock check', 'starts_on' => '2026-12-22', 'ends_on' => '2026-12-23']);
    whoDelivers()->assertJsonPath('data.vendor_locations.0.next_opening_at', '2026-12-24T07:00:00+05:30')
        ->assertJsonPath('data.vendor_locations.0.closure_name', 'Stock check');
});

it('puts open locations first, then the nearest', function (): void {
    $at = fn (string $shop, float $latitude, array $more = []): VendorLocation => VendorLocation::factory()->open()->create([
        'vendor_id' => Vendor::factory()->create(['city_id' => $this->city->id, 'shop_name' => $shop])->id, 'location' => new GeoPoint($latitude, 77.5838), ...$more]);
    $at('Far', 12.9450);
    $nearClosed = $at('Near but closed', 12.9280);
    VendorLocationClosure::query()->create(['location_id' => $nearClosed->id, 'name' => 'Holiday', 'starts_on' => '2026-12-22', 'ends_on' => '2026-12-22']);
    $at('Near', 12.9300, ['delivery_minutes' => 90]);

    whoDelivers()->assertJsonPath('data.vendor_locations.*.shop_name', ['Near', 'Far', 'Near but closed']);
});

it('adds the vendor locations to a saved address', function (): void {
    VendorLocation::factory()->open()->create(['vendor_id' => $this->vendor->id]);
    $token = app(CustomerTokenIssuer::class)->startSession(Customer::factory()->create(), '127.0.0.1', 'Pest')->accessToken;
    app('auth')->forgetGuards();

    test()->withToken($token)->postJson('/customer/v1/addresses', [
        'label' => 'home', 'custom_label' => null, 'house' => '12', 'building_street' => 'Lakeview', 'landmark' => null,
        'area' => 'Jayanagar', 'city' => 'Bengaluru', 'pincode' => '560011', 'latitude' => 12.9279, 'longitude' => 77.5838,
        'receiver_name' => 'Neha Gupta', 'receiver_phone' => '98765 43210',
    ])->assertCreated()->assertJsonPath('data.delivery.vendor_locations.0.shop_name', 'Shetty Fresh');
});
