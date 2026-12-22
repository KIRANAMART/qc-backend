<?php

declare(strict_types=1);

use App\Modules\Stores\Contracts\Serviceability\ChecksServiceability;
use App\Modules\Stores\Contracts\Serviceability\ServiceabilityReason;
use App\Modules\Stores\Domain\Models\City;
use App\Modules\Stores\Domain\Models\DarkStore;
use App\Modules\Stores\Domain\Models\StoreClosure;
use App\Support\Geo\GeoPoint;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Testing\TestResponse;

/*
 * KAN-289: do we deliver here, now? "Now" is Monday 21 Dec 2026, 12:00 in India.
 */

require_once __DIR__.'/../../Support/stores.php';

uses(RefreshDatabase::class);

const CHECK = '/customer/v1/stores/serviceability/check';

beforeEach(function (): void {
    $this->travelTo(CarbonImmutable::parse('2026-12-21 12:00', 'Asia/Kolkata'));
});

function check(float $latitude = 12.975, float $longitude = 77.645): TestResponse
{
    return test()->postJson(CHECK, ['latitude' => $latitude, 'longitude' => $longitude]);
}

function liveCity(): City
{
    return City::factory()->live()->create(['name' => 'Bengaluru']);
}

it('finds the store whose area has the point, without a login', function (): void {
    $city = liveCity();
    $store = DarkStore::factory()->for($city)->open()->servingWithin(2)->openDaily()->create(['name' => 'Indiranagar']);
    $south = DarkStore::factory()->for($city)->open()->servingWithin(2)->openDaily()->create(['location' => new GeoPoint(12.9116, 77.6389)]);

    check()->assertOk()->assertExactJson(['data' => [
        'serviceable' => true,
        'reason' => null,
        'store' => ['id' => $store->id, 'name' => 'Indiranagar', 'open_now' => true],
        'city' => ['id' => $city->id, 'name' => 'Bengaluru', 'expected_launch_month' => null],
        'eta_minutes' => 15,
        'next_opening_at' => null,
        'closure_name' => null,
        'vendor_locations' => [],
    ]]);
    check(12.9116, 77.65)->assertJsonPath('data.store.id', $south->id);
});

it('answers outside when no area has the point', function (): void {
    DarkStore::factory()->for(liveCity())->open()->servingWithin(2)->openDaily()->create();

    // Between the areas of a live city, and far from every city.
    check(13.05, 77.60)->assertOk()->assertJsonPath('data.serviceable', false)->assertJsonPath('data.reason', 'outside')
        ->assertJsonPath('data.store', null)->assertJsonPath('data.city.name', 'Bengaluru')->assertJsonPath('data.eta_minutes', null);
    check(51.5, -0.12)->assertOk()->assertJsonPath('data.reason', 'outside')->assertJsonPath('data.city', null);
});

it('answers closed with the next opening time outside the hours', function (): void {
    $store = DarkStore::factory()->for(liveCity())->open()->servingWithin(2)->openDaily('06:00', '23:00')->create();

    $this->travelTo(CarbonImmutable::parse('2026-12-21 23:30', 'Asia/Kolkata'));
    check()->assertOk()->assertJsonPath('data.serviceable', false)->assertJsonPath('data.reason', 'closed')
        ->assertJsonPath('data.store', ['id' => $store->id, 'name' => $store->name, 'open_now' => false])
        ->assertJsonPath('data.next_opening_at', '2026-12-22T06:00:00+05:30')
        ->assertJsonPath('data.eta_minutes', null)->assertJsonPath('data.closure_name', null);

    $this->travelTo(CarbonImmutable::parse('2026-12-22 06:00', 'Asia/Kolkata'));
    check()->assertJsonPath('data.serviceable', true);
});

it('answers closed with name and next opening time on a holiday', function (): void {
    $store = DarkStore::factory()->for(liveCity())->open()->servingWithin(2)->openDaily()->create();
    StoreClosure::query()->create(['store_id' => $store->id, 'name' => 'Republic Day', 'starts_on' => '2027-01-26', 'ends_on' => '2027-01-26']);

    $this->travelTo(CarbonImmutable::parse('2027-01-26 10:00', 'Asia/Kolkata'));
    check()->assertJsonPath('data.reason', 'closed')->assertJsonPath('data.closure_name', 'Republic Day')
        ->assertJsonPath('data.next_opening_at', '2027-01-27T06:00:00+05:30');
});

it('promises no opening time when staff switched the store off', function (): void {
    DarkStore::factory()->for(liveCity())->closed()->servingWithin(2)->openDaily()->create();

    check()->assertJsonPath('data.reason', 'closed')->assertJsonPath('data.next_opening_at', null);
});

it('treats a store that never opened as not there yet', function (): void {
    DarkStore::factory()->for(liveCity())->servingWithin(2)->openDaily()->create();

    check()->assertJsonPath('data.reason', 'outside')->assertJsonPath('data.store', null);
});

it('answers coming soon in and around a city that is not live, with the planned month', function (?string $launch, ?string $month): void {
    $pune = City::factory()->create(['name' => 'Pune', 'latitude' => 18.5204, 'longitude' => 73.8567, 'expected_launch_on' => $launch]);
    DarkStore::factory()->for($pune)->open()->servingWithin(2)->openDaily()->create(['location' => new GeoPoint(18.559, 73.7868)]);

    foreach ([[18.559, 73.7868], [18.60, 73.95]] as [$latitude, $longitude]) {
        check($latitude, $longitude)->assertJsonPath('data.serviceable', false)->assertJsonPath('data.reason', 'coming_soon')
            ->assertJsonPath('data.city', ['id' => $pune->id, 'name' => 'Pune', 'expected_launch_month' => $month])
            ->assertJsonPath('data.store', null);
    }
    check(19.4, 73.86)->assertJsonPath('data.reason', 'outside');
})->with([
    'planned' => ['2027-01-15', '2027-01'],
    'today' => ['2026-12-21', '2026-12'],
    'date is past' => ['2026-12-20', null],
    'no date' => [null, null],
]);

it('looks at the nearest city when two are close', function (): void {
    City::factory()->live()->create(['name' => 'Mumbai', 'latitude' => 19.076, 'longitude' => 72.8777]);
    City::factory()->create(['name' => 'Thane', 'latitude' => 19.2183, 'longitude' => 72.9781]);

    check(19.21, 72.97)->assertJsonPath('data.reason', 'coming_soon')->assertJsonPath('data.city.name', 'Thane');
    check(19.08, 72.88)->assertJsonPath('data.reason', 'outside')->assertJsonPath('data.city.name', 'Mumbai');
});

it('gives the shared border to the open store', function (): void {
    $city = liveCity();
    $border = 77.65;
    $make = function (float $west, float $east, float $pin, bool $open) use ($city): DarkStore {
        $store = DarkStore::factory()->for($city)->openDaily();
        $store = ($open ? $store->open() : $store->closed())->create(['location' => new GeoPoint(12.97, $pin)]);
        storeStaff('admin')->putJson("/admin/v1/stores/{$store->id}/service-area", ['mode' => 'shape', 'version' => null, 'points' => [
            ['latitude' => 12.96, 'longitude' => $west], ['latitude' => 12.96, 'longitude' => $east],
            ['latitude' => 12.98, 'longitude' => $east], ['latitude' => 12.98, 'longitude' => $west],
        ]])->assertOk();

        return $store;
    };
    $make(77.63, $border, 77.649, false);
    $open = $make($border, 77.67, 77.66, true);

    check(12.97, $border)->assertJsonPath('data.serviceable', true)->assertJsonPath('data.store.id', $open->id);
});

it('validates the position', function (): void {
    expect(storeErrors(test()->postJson(CHECK, ['latitude' => 91])))
        ->toBe(['longitude' => 'Enter a longitude from -180 to 180.', 'latitude' => 'Enter a latitude from -90 to 90.']);
    test()->getJson(CHECK.'?latitude=12.97&longitude=77.64')->assertStatus(405);
});

it('opens a store with a real area and hours, and then lets the city go live', function (): void {
    $city = City::factory()->create();
    $store = DarkStore::factory()->for($city)->create();
    $admin = storeStaff('admin');
    $path = "/admin/v1/stores/{$store->id}";
    $live = ['name' => $city->name, 'state' => $city->state->value, 'code' => $city->code, 'expected_launch_on' => null,
        'latitude' => $city->latitude, 'longitude' => $city->longitude, 'status' => 'live', 'version' => 1];
    $week = array_map(fn (int $day): array => ['weekday' => $day, 'mode' => 'hours', 'opens_at' => '06:00', 'closes_at' => '00:00'], range(1, 7));

    $admin->postJson("{$path}/open")->assertConflict()->assertJsonPath('detail', 'Add a service area and timings first.');
    $admin->putJson("{$path}/service-area", ['mode' => 'radius', 'radius_km' => 3, 'version' => null])->assertOk();
    $admin->postJson("{$path}/open")->assertConflict()->assertJsonPath('detail', 'Add timings first.');
    $admin->putJson("{$path}/timings", ['days' => $week, 'version' => null])->assertOk();

    $admin->patchJson("/admin/v1/stores/cities/{$city->id}", $live)->assertConflict()->assertJsonPath('code', 'CITY_NOT_READY');
    $admin->postJson("{$path}/open")->assertOk()->assertJsonPath('data.status', 'open');
    check()->assertJsonPath('data.reason', 'coming_soon');
    $admin->patchJson("/admin/v1/stores/cities/{$city->id}", $live)->assertOk()->assertJsonPath('data.status', 'live');
    check()->assertJsonPath('data.serviceable', true)->assertJsonPath('data.store.id', $store->id);
});

it('answers in under 50 ms with 500 stores in 10 cities', function (): void {
    // 50 stores per city, 0.05 degrees (about 5 km) apart, so the areas do not overlap.
    foreach (range(0, 9) as $row) {
        $city = City::factory()->live()->create(['latitude' => 10 + $row, 'longitude' => 77.6]);
        $stores = [];
        foreach (range(0, 49) as $i) {
            $stores[] = ['location' => new GeoPoint(10 + $row + 0.05 * intdiv($i, 10), 77.4 + 0.05 * ($i % 10))];
        }
        DarkStore::factory()->for($city)->open()->servingWithin(2.4)->openDaily()->count(50)->sequence(...$stores)->create();
    }
    DB::statement('analyze stores.service_areas, stores.dark_stores');
    $serviceability = app(ChecksServiceability::class);

    // Inside an area, between areas, and far away.
    $points = [[12.1, 77.5, null], [12.125, 77.525, ServiceabilityReason::Outside], [30.0, 80.0, ServiceabilityReason::Outside]];
    foreach ($points as [$latitude, $longitude, $reason]) {
        $times = [];
        for ($i = 0; $i < 21; $i++) {
            $start = hrtime(true);
            $answer = $serviceability->at($latitude, $longitude);
            $times[] = (hrtime(true) - $start) / 1e6;
            expect($answer->reason)->toBe($reason);
        }
        sort($times);
        // The median, so one hiccup of a busy CI machine does not fail the build.
        expect($times[10])->toBeLessThan(50.0);
    }
});
