<?php

declare(strict_types=1);

use App\Modules\Identity\Domain\Models\AuditEntry;
use App\Modules\Stores\Domain\Enums\StoreStatus;
use App\Modules\Stores\Domain\GeoPoint;
use App\Modules\Stores\Domain\Models\City;
use App\Modules\Stores\Domain\Models\DarkStore;
use App\Modules\Stores\Domain\Models\ServiceArea;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;

/*
 * KAN-287: service area per store. The store of the factory is at 12.9719, 77.6412.
 * At this latitude 0.01 degrees is about 1.1 km.
 */

require_once __DIR__.'/../../Support/stores.php';

uses(RefreshDatabase::class);

function areaPath(DarkStore $store): string
{
    return "/admin/v1/stores/{$store->id}/service-area";
}

function radiusBody(float $km, ?int $version = null): array
{
    return ['mode' => 'radius', 'radius_km' => $km, 'version' => $version];
}

/** @param  list<array{0: float, 1: float}>  $points  latitude, longitude */
function shapeBody(array $points, ?int $version = null): array
{
    return ['mode' => 'shape', 'version' => $version,
        'points' => array_map(fn (array $p): array => ['latitude' => $p[0], 'longitude' => $p[1]], $points)];
}

/** A rectangle around the factory store, from the west edge to the east edge. */
function box(float $west, float $east): array
{
    return [[12.96, $west], [12.96, $east], [12.98, $east], [12.98, $west]];
}

it('shows an empty page, then saves a circle and replaces it with a drawing', function (): void {
    $store = DarkStore::factory()->create();
    $admin = storeStaff('admin');

    $admin->getJson(areaPath($store))->assertOk()
        ->assertJsonPath('data.area', null)->assertJsonPath('data.neighbours', [])
        ->assertJsonPath('data.store.latitude', 12.9719);

    $circle = $admin->putJson(areaPath($store), radiusBody(3.2))->assertOk()
        ->assertJsonPath('data.area.mode', 'radius')->assertJsonPath('data.area.radius_km', 3.2)
        ->assertJsonPath('data.area.version', 1)->assertJsonPath('data.area.updated_by', 'Ravi Kumar')
        ->assertJsonPath('data.area.store_moved', false)
        ->assertJsonCount(64, 'data.area.points');
    expect($circle->json('data.area.area_km2'))->toEqualWithDelta(M_PI * 3.2 ** 2, 0.2);

    $admin->putJson(areaPath($store), shapeBody(box(77.63, 77.65), 1))->assertOk()
        ->assertJsonPath('data.area.mode', 'shape')->assertJsonPath('data.area.radius_km', null)
        ->assertJsonPath('data.area.version', 2)
        ->assertJsonPath('data.area.points.0', ['latitude' => 12.96, 'longitude' => 77.63])
        ->assertJsonCount(4, 'data.area.points');

    $admin->getJson("/admin/v1/stores/{$store->id}")->assertJsonPath('data.setup', ['service_area' => true, 'timings' => false]);
});

it('rejects a wrong radius or an incomplete body', function (array $body, array $errors): void {
    $store = DarkStore::factory()->create();

    expect(storeErrors(storeStaff('admin')->putJson(areaPath($store), $body)))->toBe($errors)
        ->and(ServiceArea::query()->count())->toBe(0);
})->with([
    'too small' => [radiusBody(0.4), ['radius_km' => 'Enter 0.5 to 10 km, in steps of 0.1.']],
    'too big' => [radiusBody(10.1), ['radius_km' => 'Enter 0.5 to 10 km, in steps of 0.1.']],
    'steps of 0.1' => [radiusBody(3.25), ['radius_km' => 'Enter 0.5 to 10 km, in steps of 0.1.']],
    'no radius' => [['mode' => 'radius', 'version' => null], ['radius_km' => 'Enter 0.5 to 10 km, in steps of 0.1.']],
    'no mode' => [['version' => null], ['mode' => 'Pick Radius or Draw shape.']],
    'two points' => [shapeBody([[12.9, 77.6], [13.0, 77.6]]), ['points' => 'Draw at least 3 points.']],
    '101 points' => [shapeBody(array_fill(0, 101, [12.9, 77.6])), ['points' => 'Use at most 100 points.']],
]);

it('rejects a shape that is not a valid area', function (array $points, string $message): void {
    $store = DarkStore::factory()->create();

    expect(storeErrors(storeStaff('admin')->putJson(areaPath($store), shapeBody($points))))->toBe(['points' => $message])
        ->and(ServiceArea::query()->count())->toBe(0);
})->with([
    'crossing lines' => [[[12.96, 77.63], [12.98, 77.65], [12.98, 77.63], [12.96, 77.65]], 'The lines cross each other. Move the points so that no lines cross.'],
    'all on one line' => [[[12.96, 77.63], [12.97, 77.64], [12.98, 77.65]], 'The lines cross each other. Move the points so that no lines cross.'],
    'store outside' => [box(77.65, 77.67), 'The store must be inside the area.'],
    'store on the border' => [box(77.6412, 77.66), 'The store must be inside the area.'],
    'too far' => [box(77.63, 77.74), 'Every point must be within 10 km of the store.'],
    'closed line of two points' => [[[12.96, 77.63], [12.98, 77.65], [12.96, 77.63]], 'Draw at least 3 points.'],
]);

it('rejects an overlap with any other store and names it', function (StoreStatus $status): void {
    $city = City::factory()->create();
    $koramangala = DarkStore::factory()->for($city)->servingWithin(3)
        ->create(['name' => 'Koramangala', 'status' => $status, 'location' => new GeoPoint(12.9352, 77.6245)]);
    $store = DarkStore::factory()->for($city)->create(['name' => 'Indiranagar']);
    $admin = storeStaff('admin');

    $admin->getJson(areaPath($store))->assertJsonPath('data.neighbours.0.code', $koramangala->code)
        ->assertJsonPath('data.neighbours.0.status', $status->value)->assertJsonCount(64, 'data.neighbours.0.points');

    $response = $admin->putJson(areaPath($store), radiusBody(4.6))->assertConflict()
        ->assertJsonPath('code', 'SERVICE_AREA_OVERLAP')
        ->assertJsonPath('detail', "Overlaps Koramangala ({$koramangala->code}). Make the area smaller, or cut off the overlap.")
        ->assertJsonPath('overlaps.0.store_id', $koramangala->id);
    expect($response->json('overlaps.0.area_km2'))->toBeGreaterThan(1.0)
        ->and(ServiceArea::query()->find($store->id))->toBeNull();

    $admin->putJson(areaPath($store), radiusBody(1))->assertOk();
})->with([StoreStatus::Setup, StoreStatus::Open, StoreStatus::Closed]);

it('also protects a store of another city across the border', function (): void {
    $other = DarkStore::factory()->servingWithin(2)->create(['location' => new GeoPoint(12.9719, 77.67)]);
    $store = DarkStore::factory()->create();
    $admin = storeStaff('admin');

    $admin->getJson(areaPath($store))->assertJsonPath('data.neighbours.0.store_id', $other->id);
    $admin->putJson(areaPath($store), radiusBody(3))->assertConflict()->assertJsonPath('code', 'SERVICE_AREA_OVERLAP');
});

it('allows touching borders, also when rounding makes them differ by a few centimetres', function (): void {
    $city = City::factory()->create();
    $left = DarkStore::factory()->for($city)->create();
    $right = DarkStore::factory()->for($city)->create(['location' => new GeoPoint(12.9719, 77.66)]);
    $admin = storeStaff('admin');
    $box = fn (float $border): array => shapeBody([[12.96, $border], [12.96, 77.67], [12.98, 77.67], [12.98, $border]]);

    $admin->putJson(areaPath($left), shapeBody(box(77.63, 77.65)))->assertOk();
    $admin->putJson(areaPath($right), $box(77.6499))->assertConflict();          // 11 m inside
    $admin->putJson(areaPath($right), $box(77.64998))->assertConflict();         // 2 m
    $admin->putJson(areaPath($right), $box(77.649999))->assertOk();              // 11 cm
    $admin->putJson(areaPath($right), $box(77.65) + ['version' => 1])->assertConflict()->assertJsonPath('code', 'SERVICE_AREA_VERSION_CONFLICT');
    $admin->putJson(areaPath($right), [...$box(77.65), 'version' => 1])->assertOk();
});

it('does not compare a store with its own saved area', function (): void {
    $store = DarkStore::factory()->servingWithin(3)->create();

    storeStaff('admin')->putJson(areaPath($store), radiusBody(3.5, 1))->assertOk()
        ->assertJsonPath('data.area.radius_km', 3.5)->assertJsonPath('data.neighbours', []);
});

it('refuses a save based on an old version and ignores a save without changes', function (): void {
    $store = DarkStore::factory()->servingWithin(3)->create();
    $admin = storeStaff('admin');

    foreach ([null, 2] as $version) {
        $admin->putJson(areaPath($store), radiusBody(4, $version))->assertConflict()
            ->assertJsonPath('code', 'SERVICE_AREA_VERSION_CONFLICT');
    }
    $admin->putJson(areaPath($store), radiusBody(3, 1))->assertOk()->assertJsonPath('data.area.version', 1);
    expect(AuditEntry::query()->where('action', 'store.service_area_saved')->count())->toBe(0);
});

it('writes the old and new area to the audit log', function (): void {
    $store = DarkStore::factory()->servingWithin(3)->create();
    storeStaff('admin')->putJson(areaPath($store), shapeBody(box(77.63, 77.65), 1))->assertOk();

    $entry = AuditEntry::query()->where('action', 'store.service_area_saved')->sole();
    expect($entry->store_id)->toBe($store->id)->and($entry->city_id)->toBe($store->city_id)
        ->and($entry->changes)->toEqual([
            'service_area_mode' => ['from' => 'radius', 'to' => 'shape'],
            'service_area_radius_km' => ['from' => 3, 'to' => null],
            'service_area_points' => ['from' => null, 'to' => ['12.96, 77.63', '12.96, 77.65', '12.98, 77.65', '12.98, 77.63']],
        ]);
});

it('keeps the area when the store pin moves, says so, and centres the next circle on the new pin', function (): void {
    $store = DarkStore::factory()->servingWithin(3)->create();
    $store->update(['location' => new GeoPoint(12.9752, 77.6412)]);
    $admin = storeStaff('admin');

    $admin->getJson(areaPath($store))->assertJsonPath('data.area.store_moved', true)->assertJsonPath('data.area.radius_km', 3);
    $admin->putJson(areaPath($store), radiusBody(3, 1))->assertOk()
        ->assertJsonPath('data.area.store_moved', false)->assertJsonPath('data.area.version', 2);
});

it('follows permissions and scope', function (): void {
    $store = DarkStore::factory()->servingWithin(3)->create();

    test()->getJson(areaPath($store))->assertUnauthorized();
    storeStaff('support')->getJson(areaPath($store))->assertForbidden();
    // The seeded store manager has no stores.area.*: the tab is hidden for them (STR-W3).
    storeStaff('store_manager', 'stores', [$store->city_id], [$store->id])->getJson(areaPath($store))->assertForbidden();
    storeStaff(['stores.area.view'])->putJson(areaPath($store), radiusBody(2, 1))->assertForbidden();
    storeStaff('city_head', 'city', ['01OTHERCITY'])->getJson(areaPath($store))->assertNotFound();
    storeStaff('city_head', 'city', ['01OTHERCITY'])->putJson(areaPath($store), radiusBody(2, 1))->assertNotFound();
    storeStaff('city_head', 'city', [$store->city_id])->putJson(areaPath($store), radiusBody(2, 1))->assertOk();
});

it('finds areas through the spatial index', function (): void {
    $indexes = DB::table('pg_indexes')->where('schemaname', 'stores')->where('tablename', 'service_areas')->pluck('indexdef')->implode("\n");

    expect($indexes)->toContain('USING gist (boundary)');
});
