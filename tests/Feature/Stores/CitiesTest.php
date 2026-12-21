<?php

declare(strict_types=1);

use App\Modules\Identity\Domain\Models\AuditEntry;
use App\Modules\Identity\Domain\Models\Role;
use App\Modules\Identity\Domain\Models\StaffUser;
use App\Modules\Stores\Application\Cities\CityData;
use App\Modules\Stores\Application\Cities\CityStoreCounts;
use App\Modules\Stores\Application\Cities\CountsCityStores;
use App\Modules\Stores\Application\Cities\UniqueCity;
use App\Modules\Stores\Domain\Enums\CityStatus;
use App\Modules\Stores\Domain\Enums\IndianState;
use App\Modules\Stores\Domain\Models\City;
use Database\Factories\StaffUserFactory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Testing\TestResponse;
use Illuminate\Validation\ValidationException;
use Tests\Fakes\FakeCityStores;
use Tests\TestCase;

/*
 * KAN-259 (STR-B1): cities API under /admin/v1/stores/cities, with the real roles and scopes.
 */

uses(RefreshDatabase::class);

const CITIES = '/admin/v1/stores/cities';

/** Signs in a new staff user with this system role and scope. */
function cityStaff(string $role, string $level = 'platform', array $cities = [], array $stores = [], array $attributes = []): TestCase
{
    $user = StaffUser::factory()->create([
        'scope_level' => $level, 'scope_city_ids' => $cities, 'scope_store_ids' => $stores, ...$attributes,
    ]);
    $user->roles()->attach(Role::query()->where('code', $role)->firstOrFail()->id);

    $token = test()->postJson('/admin/v1/auth/login', ['identifier' => $user->email, 'password' => StaffUserFactory::PASSWORD])
        ->assertOk()->json('data.access_token');
    app('auth')->forgetGuards();

    return test()->withToken($token);
}

function cityBody(array $overrides = []): array
{
    return [
        'name' => 'Kolkata', 'state' => 'West Bengal', 'code' => 'CCU', 'expected_launch_on' => null,
        'latitude' => 22.5726, 'longitude' => 88.3639, ...$overrides,
    ];
}

/** The edit form of a saved city: every field as loaded, plus the changes. */
function cityEdit(City $city, array $overrides = []): array
{
    return cityBody([
        'name' => $city->name, 'state' => $city->state->value, 'code' => $city->code, 'status' => $city->status->value,
        'expected_launch_on' => $city->expected_launch_on?->toDateString(),
        'latitude' => $city->latitude, 'longitude' => $city->longitude, 'version' => $city->version, ...$overrides,
    ]);
}

function cityStores(City $city, int $total, int $open, int $ready): void
{
    $fake = new FakeCityStores;
    $fake->counts = [$city->id => new CityStoreCounts($total, $open, $ready)];
    app()->instance(CountsCityStores::class, $fake);
}

/** @return array<string, string> field => first message */
function cityErrors(TestResponse $response): array
{
    $response->assertStatus(400)->assertJsonPath('code', 'VALIDATION_FAILED');

    return array_column(array_reverse($response->json('errors')), 'message', 'field');
}

// ---- List and show (KAN-282) -------------------------------------------------------------------

it('lists cities A to Z with store numbers and city heads', function (): void {
    $pune = City::factory()->create(['name' => 'Pune', 'state' => IndianState::Maharashtra, 'code' => 'PNQ']);
    City::factory()->live()->create(['name' => 'bengaluru', 'code' => 'BLR']);
    cityStores($pune, total: 2, open: 1, ready: 0);

    $head = ['scope_level' => 'city', 'scope_city_ids' => [$pune->id]];
    $cityHead = Role::query()->where('code', 'city_head')->firstOrFail();
    $cityHead->users()->attach([
        StaffUser::factory()->create(['name' => 'Neha Gupta', ...$head])->id,
        StaffUser::factory()->create(['name' => 'Arun Das', ...$head])->id,
        StaffUser::factory()->inactive()->create(['name' => 'Left Already', ...$head])->id,
    ]);
    StaffUser::factory()->create(['name' => 'No Role', ...$head]);

    $response = cityStaff('admin')->getJson(CITIES)->assertOk()->assertJsonPath('meta.total', 2);

    expect($response->json('data.*.name'))->toBe(['bengaluru', 'Pune'])
        ->and($response->json('data.0.stores'))->toBe(['open' => 0, 'total' => 0])
        ->and($response->json('data.0.city_heads'))->toBe([])
        ->and($response->json('data.1'))->toMatchArray([
            'id' => $pune->id, 'state' => 'Maharashtra', 'code' => 'PNQ', 'status' => 'coming_soon',
            'stores' => ['open' => 1, 'total' => 2], 'can_go_live' => false, 'code_locked' => true, 'version' => 1,
        ])
        ->and($response->json('data.1.city_heads.*.name'))->toBe(['Arun Das', 'Neha Gupta']);
});

it('searches name, state and code, filters by status, sorts and paginates', function (): void {
    City::factory()->live()->create(['name' => 'Mumbai', 'state' => IndianState::Maharashtra, 'code' => 'BOM', 'updated_at' => now()->subDays(3)]);
    City::factory()->create(['name' => 'Pune', 'state' => IndianState::Maharashtra, 'code' => 'PNQ', 'updated_at' => now()->subDay()]);
    City::factory()->live()->create(['name' => 'Chennai', 'state' => IndianState::TamilNadu, 'code' => 'MAA', 'updated_at' => now()->subDays(2)]);
    $admin = cityStaff('admin');
    $names = fn (string $query): array => $admin->getJson(CITIES.'?'.$query)->assertOk()->json('data.*.name');

    expect($names('search=maharash'))->toBe(['Mumbai', 'Pune'])
        ->and($names('search=maa'))->toBe(['Chennai'])
        ->and($names('search=pUN'))->toBe(['Pune'])
        ->and($names('search=%25'))->toBe([])
        ->and($names('search='))->toHaveCount(3)
        ->and($names('status=live'))->toBe(['Chennai', 'Mumbai'])
        ->and($names('sort=name&direction=desc'))->toBe(['Pune', 'Mumbai', 'Chennai'])
        ->and($names('sort=status'))->toBe(['Pune', 'Chennai', 'Mumbai'])
        ->and($names('sort=updated_at&direction=desc'))->toBe(['Pune', 'Chennai', 'Mumbai'])
        ->and($names('per_page=2&page=2'))->toBe(['Pune']);

    expect(array_keys(cityErrors($admin->getJson(CITIES.'?status=closed&sort=id&per_page=500'))))
        ->toEqualCanonicalizing(['status', 'sort', 'per_page']);
});

it('shows one city and answers 404 for an unknown one', function (): void {
    $city = City::factory()->create(['name' => 'Pune', 'expected_launch_on' => '2027-01-15']);
    $admin = cityStaff('admin');

    $admin->getJson(CITIES."/{$city->id}")->assertOk()
        ->assertJsonPath('data.name', 'Pune')
        ->assertJsonPath('data.expected_launch_on', '2027-01-15')
        ->assertJsonPath('data.latitude', 12.9716);
    $admin->getJson(CITIES.'/01KCXNKN0WN000000000000000')->assertNotFound()->assertJsonPath('code', 'NOT_FOUND');
    $admin->getJson(CITIES.'/pune')->assertNotFound();
});

// ---- Permissions and scope ---------------------------------------------------------------------

it('needs a signed-in staff member and the permission on every endpoint', function (string $method, bool $withId): void {
    $city = City::factory()->create();
    $path = CITIES.($withId ? "/{$city->id}" : '');

    $this->json($method, $path)->assertUnauthorized();
    cityStaff('support')->json($method, $path, cityBody())->assertForbidden()->assertJsonPath('code', 'FORBIDDEN');
    expect(City::query()->count())->toBe(1);
})->with([
    'list' => ['GET', false],
    'show' => ['GET', true],
    'create' => ['POST', false],
    'update' => ['PATCH', true],
]);

it('lets a city head see and edit only their own city and not add one', function (): void {
    $own = City::factory()->create(['name' => 'Pune', 'code' => 'PNQ']);
    $other = City::factory()->create(['name' => 'Delhi', 'code' => 'DEL']);
    $head = cityStaff('city_head', 'city', [$own->id]);

    expect($head->getJson(CITIES)->assertOk()->json('data.*.id'))->toBe([$own->id]);
    $head->getJson(CITIES."/{$own->id}")->assertOk();
    $head->patchJson(CITIES."/{$own->id}", cityEdit($own, ['name' => 'Pune City']))->assertOk()->assertJsonPath('data.name', 'Pune City');

    // Outside the scope: 404, so ids can't be probed.
    $head->getJson(CITIES."/{$other->id}")->assertNotFound();
    $head->patchJson(CITIES."/{$other->id}", cityEdit($other, ['name' => 'Taken over']))->assertNotFound();
    expect($other->refresh()->name)->toBe('Delhi');

    // The role holds stores.cities.create; the scope blocks it, before the fields are checked.
    $head->postJson(CITIES, cityBody())->assertForbidden()
        ->assertJsonPath('code', 'FORBIDDEN')
        ->assertJsonPath('detail', 'Only staff with access to all cities can add a city.');
    $head->postJson(CITIES, [])->assertForbidden();
    expect(City::query()->count())->toBe(2);
});

it('shows no city to staff limited to single stores', function (): void {
    $city = City::factory()->create();
    $staff = cityStaff('city_head', 'stores', [$city->id], ['S1']);

    $staff->getJson(CITIES)->assertOk()->assertJsonCount(0, 'data');
    $staff->getJson(CITIES."/{$city->id}")->assertNotFound();
});

// ---- Create (KAN-283) --------------------------------------------------------------------------

it('creates a city as coming soon, tidies the input and writes an audit entry', function (): void {
    $launch = now('Asia/Kolkata')->toDateString();
    $response = cityStaff('admin')->postJson(CITIES, cityBody([
        'name' => '  New   Delhi ', 'state' => 'Delhi', 'code' => 'del', 'expected_launch_on' => $launch,
        'latitude' => '28.61390049', 'status' => 'coming_soon',
    ]))->assertCreated();

    expect($response->json('data'))->toMatchArray([
        'name' => 'New Delhi', 'state' => 'Delhi', 'code' => 'DEL', 'status' => 'coming_soon',
        'expected_launch_on' => $launch, 'latitude' => 28.6139, 'longitude' => 88.3639, 'version' => 1,
        'can_go_live' => false, 'code_locked' => false, 'city_heads' => [],
    ]);

    $entry = AuditEntry::query()->where('action', 'city.created')->sole();
    expect($entry->module)->toBe('stores')
        ->and($entry->subject_type)->toBe('city')
        ->and($entry->subject_id)->toBe($response->json('data.id'))
        ->and($entry->city_id)->toBe($response->json('data.id'))
        ->and($entry->actor_id)->not->toBeNull()
        ->and($entry->changes['code'])->toEqual(['from' => null, 'to' => 'DEL']);
});

it('checks every field on create', function (array $overrides, string $field, string $message): void {
    $response = cityStaff('admin')->postJson(CITIES, cityBody($overrides));

    expect(cityErrors($response))->toBe([$field => $message])
        ->and(City::query()->count())->toBe(0);
})->with([
    'short name' => [['name' => 'B'], 'name', 'Enter 2 to 60 letters.'],
    'digits in name' => [['name' => 'Sector 17'], 'name', 'Enter 2 to 60 letters.'],
    'long name' => [['name' => str_repeat('a', 61)], 'name', 'Enter 2 to 60 letters.'],
    'unknown state' => [['state' => 'Texas'], 'state', 'Pick a state.'],
    'short code' => [['code' => 'B1'], 'code', 'Use exactly 3 letters.'],
    'past launch' => [['expected_launch_on' => '2020-01-01'], 'expected_launch_on', 'Pick today or a later date.'],
    'impossible date' => [['expected_launch_on' => '2027-02-30'], 'expected_launch_on', 'Pick today or a later date.'],
    'outside India' => [['latitude' => 51.5], 'latitude', 'Enter a point inside India (latitude 6 to 38).'],
    'no longitude' => [['longitude' => null], 'longitude', 'Enter a point inside India (longitude 68 to 98).'],
    'live at once' => [['status' => 'live'], 'status', 'A new city starts as Coming soon.'],
]);

it('takes a launch date by the Indian calendar day', function (): void {
    // 23:00 UTC on the 10th is already the 11th in India.
    $this->travelTo('2027-03-10 23:00:00');
    $admin = cityStaff('admin');

    expect(cityErrors($admin->postJson(CITIES, cityBody(['expected_launch_on' => '2027-03-10']))))->toHaveKey('expected_launch_on');
    $admin->postJson(CITIES, cityBody(['expected_launch_on' => '2027-03-11']))->assertCreated();
});

it('refuses a name already used in the state and a code already used anywhere', function (): void {
    City::factory()->create(['name' => 'Pune', 'state' => IndianState::Maharashtra, 'code' => 'PNQ']);
    $admin = cityStaff('admin');

    expect(cityErrors($admin->postJson(CITIES, cityBody(['name' => 'PUNE', 'state' => 'Maharashtra', 'code' => 'pnq']))))
        ->toBe(['code' => 'Code PNQ is used by Pune.', 'name' => 'Pune, Maharashtra already exists.']);

    // The same name in another state is a different city.
    $admin->postJson(CITIES, cityBody(['name' => 'Pune', 'state' => 'Bihar', 'code' => 'PUB']))->assertCreated();
});

it('gives the same message when someone else saves the same city a moment earlier', function (): void {
    $data = new CityData('Kolkata', IndianState::WestBengal, 'CCU', null, 22.5726, 88.3639);

    // The other person's city lands after our check and before our insert: only the unique index sees it.
    app(UniqueCity::class)->guard($data, null, function () use ($data): City {
        City::factory()->create(['name' => 'kolkata', 'state' => IndianState::WestBengal, 'code' => 'KOL']);

        return DB::transaction(function () use ($data): City {
            $city = new City($data->toArray());
            $city->save();

            return $city;
        });
    });
})->throws(ValidationException::class, 'kolkata, West Bengal already exists.');

// ---- Update (KAN-283) --------------------------------------------------------------------------

it('updates a city and audits only the changed fields', function (): void {
    $city = City::factory()->create(['name' => 'Puna', 'code' => 'PNQ']);
    $admin = cityStaff('admin');

    $admin->patchJson(CITIES."/{$city->id}", cityEdit($city, ['name' => 'Pune', 'code' => 'PUN', 'latitude' => 18.5204]))
        ->assertOk()
        ->assertJsonPath('data.name', 'Pune')
        ->assertJsonPath('data.code', 'PUN')
        ->assertJsonPath('data.version', 2);

    $entry = AuditEntry::query()->where('action', 'city.updated')->sole();
    expect($entry->changes)->toEqual([
        'name' => ['from' => 'Puna', 'to' => 'Pune'],
        'code' => ['from' => 'PNQ', 'to' => 'PUN'],
        'latitude' => ['from' => 12.9716, 'to' => 18.5204],
    ])->and($entry->city_id)->toBe($city->id);
});

it('writes nothing when nothing changed', function (): void {
    $city = City::factory()->create(['expected_launch_on' => '2020-01-01']);

    // An old launch date that was not touched does not block the form.
    cityStaff('admin')->patchJson(CITIES."/{$city->id}", cityEdit($city))->assertOk()->assertJsonPath('data.version', 1);

    expect(AuditEntry::query()->where('module', 'stores')->count())->toBe(0);
});

it('needs every field of the form, so nothing is cleared by accident', function (): void {
    $city = City::factory()->create();

    expect(array_keys(cityErrors(cityStaff('admin')->patchJson(CITIES."/{$city->id}", ['name' => 'Pune']))))
        ->toEqualCanonicalizing(['state', 'code', 'expected_launch_on', 'latitude', 'longitude', 'status', 'version']);
});

it('refuses a name or code of another city on update', function (): void {
    City::factory()->create(['name' => 'Mysuru', 'code' => 'MYQ']);
    $city = City::factory()->create(['name' => 'Hubballi', 'code' => 'HBX']);

    expect(cityErrors(cityStaff('admin')->patchJson(CITIES."/{$city->id}", cityEdit($city, ['name' => 'mysuru', 'code' => 'MYQ']))))
        ->toBe(['code' => 'Code MYQ is used by Mysuru.', 'name' => 'Mysuru, Karnataka already exists.']);
});

it('stops the second of two people editing the same city', function (): void {
    $city = City::factory()->create();
    $admin = cityStaff('admin');

    $admin->patchJson(CITIES."/{$city->id}", cityEdit($city, ['name' => 'First Edit']))->assertOk();
    $admin->patchJson(CITIES."/{$city->id}", cityEdit($city, ['name' => 'Second Edit']))
        ->assertConflict()->assertJsonPath('code', 'CITY_VERSION_CONFLICT');

    expect($city->refresh()->name)->toBe('First Edit');
});

it('goes live only with a ready store and can always be switched back', function (): void {
    $city = City::factory()->create(['name' => 'Pune']);
    $admin = cityStaff('admin');
    $path = CITIES."/{$city->id}";

    // No stores at all (the default until KAN-260), then a store that is open but not ready.
    $admin->patchJson($path, cityEdit($city, ['status' => 'live']))->assertConflict()->assertJsonPath('code', 'CITY_NOT_READY');
    cityStores($city, total: 1, open: 1, ready: 0);
    $admin->patchJson($path, cityEdit($city, ['status' => 'live']))->assertConflict();
    expect($city->refresh()->status)->toBe(CityStatus::ComingSoon);

    cityStores($city, total: 1, open: 1, ready: 1);
    $admin->getJson($path)->assertJsonPath('data.can_go_live', true);
    $admin->patchJson($path, cityEdit($city, ['status' => 'live']))->assertOk()->assertJsonPath('data.status', 'live');

    // A live city stays editable and can be switched off when no store is ready any more.
    cityStores($city, total: 1, open: 0, ready: 0);
    $city->refresh();
    $admin->patchJson($path, cityEdit($city, ['name' => 'Pune City']))->assertOk();
    $city->refresh();
    $admin->patchJson($path, cityEdit($city, ['status' => 'coming_soon']))->assertOk()->assertJsonPath('data.status', 'coming_soon');

    expect(AuditEntry::query()->where('action', 'city.updated')->orderBy('id')->get()
        ->map(fn (AuditEntry $entry): mixed => $entry->changes['status']['to'] ?? null)->all())
        ->toEqualCanonicalizing(['live', null, 'coming_soon']);
});

it('locks the code once the city has a store', function (): void {
    $city = City::factory()->create(['code' => 'PNQ']);
    cityStores($city, total: 1, open: 0, ready: 0);
    $admin = cityStaff('admin');

    $admin->patchJson(CITIES."/{$city->id}", cityEdit($city, ['code' => 'PUN']))
        ->assertConflict()->assertJsonPath('code', 'CITY_CODE_LOCKED');
    $admin->patchJson(CITIES."/{$city->id}", cityEdit($city, ['name' => 'Pune']))->assertOk();
});

it('lets a city head read the change history of their own city only', function (): void {
    $own = City::factory()->create();
    $other = City::factory()->create();
    $admin = cityStaff('admin');
    $admin->patchJson(CITIES."/{$own->id}", cityEdit($own, ['name' => 'Own City']))->assertOk();
    $admin->patchJson(CITIES."/{$other->id}", cityEdit($other, ['name' => 'Other City']))->assertOk();

    $entries = cityStaff('city_head', 'city', [$own->id])->getJson('/admin/v1/access/audit-log?module=stores')->assertOk();

    expect($entries->json('data.*.subject_id'))->toBe([$own->id]);
});
