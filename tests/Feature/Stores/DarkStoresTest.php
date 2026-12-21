<?php

declare(strict_types=1);

use App\Modules\Identity\Domain\Models\AuditEntry;
use App\Modules\Identity\Domain\Models\Role;
use App\Modules\Identity\Domain\Models\StaffUser;
use App\Modules\Stores\Application\Stores\FindsStoreSetup;
use App\Modules\Stores\Application\Stores\StoreSetup;
use App\Modules\Stores\Contracts\Events\StoreStatusChanged;
use App\Modules\Stores\Domain\Enums\StoreCloseReason;
use App\Modules\Stores\Domain\Enums\StoreStatus;
use App\Modules\Stores\Domain\Enums\StoreType;
use App\Modules\Stores\Domain\GeoPoint;
use App\Modules\Stores\Domain\Models\City;
use App\Modules\Stores\Domain\Models\DarkStore;
use App\Modules\Stores\Domain\Models\StoreStatusChange;
use App\Support\Outbox\OutboxMessage;
use Database\Factories\StaffUserFactory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Testing\TestResponse;
use Tests\Fakes\FakeStoreSetup;
use Tests\TestCase;

/*
 * KAN-260 (STR-B2): dark stores API under /admin/v1/stores, with the real roles and scopes.
 */

uses(RefreshDatabase::class);

const STORES = '/admin/v1/stores';

/** Signs in a new staff user with this system role (or a new role with these permissions) and scope. */
function storeStaff(string|array $role, string $level = 'platform', array $cities = [], array $stores = [], string $name = 'Ravi Kumar'): TestCase
{
    $user = StaffUser::factory()->create([
        'name' => $name, 'scope_level' => $level, 'scope_city_ids' => $cities, 'scope_store_ids' => $stores,
    ]);

    if (is_array($role)) {
        $custom = new Role;
        $custom->forceFill(['name' => 'Role '.uniqid(), 'code' => uniqid('r'), 'is_system' => false, 'scope_level' => $level])->save();
        $custom->syncPermissions($role);
        $user->roles()->attach($custom->id);
    } else {
        $user->roles()->attach(Role::query()->where('code', $role)->firstOrFail()->id);
    }

    $token = test()->postJson('/admin/v1/auth/login', ['identifier' => $user->email, 'password' => StaffUserFactory::PASSWORD])
        ->assertOk()->json('data.access_token');
    app('auth')->forgetGuards();

    return test()->withToken($token);
}

function bengaluru(array $overrides = []): City
{
    return City::factory()->create(['name' => 'Bengaluru', 'code' => 'BLR', ...$overrides]);
}

function storeBody(array $overrides = []): array
{
    return [
        'name' => 'Whitefield', 'type' => 'company', 'franchise_partner' => null,
        'building_street' => 'No. 14, ITPL Main Road', 'area' => 'Whitefield', 'pincode' => '560066',
        'landmark' => 'Opposite Forum mall', 'latitude' => 12.9698, 'longitude' => 77.75,
        'contact_name' => 'Asha Menon', 'contact_phone' => '98000 00007', 'contact_email' => null, ...$overrides,
    ];
}

/** The edit form of a saved store: every field as loaded, plus the changes. */
function storeEdit(DarkStore $store, array $overrides = []): array
{
    return storeBody([
        'name' => $store->name, 'type' => $store->type->value, 'franchise_partner' => $store->franchise_partner,
        'building_street' => $store->building_street, 'area' => $store->area, 'pincode' => $store->pincode,
        'landmark' => $store->landmark, 'latitude' => $store->location->latitude, 'longitude' => $store->location->longitude,
        'contact_name' => $store->contact_name, 'contact_phone' => $store->contact_phone, 'contact_email' => $store->contact_email,
        'version' => $store->version, ...$overrides,
    ]);
}

/** These stores have this setup (default: service area and timings). */
function storesReady(array $stores, bool $serviceArea = true, bool $timings = true): void
{
    $fake = new FakeStoreSetup;
    foreach ($stores as $store) {
        $fake->setups[$store->id] = new StoreSetup($serviceArea, $timings);
    }
    app()->instance(FindsStoreSetup::class, $fake);
}

/** @return array<string, string> field => first message */
function storeErrors(TestResponse $response): array
{
    $response->assertStatus(400)->assertJsonPath('code', 'VALIDATION_FAILED');

    return array_column(array_reverse($response->json('errors')), 'message', 'field');
}

// ---- List (KAN-284) ----------------------------------------------------------------------------

it('lists stores A to Z with city, setup, masked phone and why a store is closed', function (): void {
    $city = bengaluru();
    $open = DarkStore::factory()->for($city)->open()->create(['name' => 'indiranagar']);
    DarkStore::factory()->for($city)->closed(StoreCloseReason::PowerOrEquipment)->create(['name' => 'HSR Layout']);
    DarkStore::factory()->for($city)->create(['name' => 'Koramangala']);
    storesReady([$open]);

    $response = storeStaff('admin')->getJson(STORES)->assertOk()->assertJsonPath('meta.total', 3);

    expect($response->json('data.*.name'))->toBe(['HSR Layout', 'indiranagar', 'Koramangala'])
        ->and($response->json('data.*.code'))->toBe(['BLR-02', 'BLR-01', 'BLR-03'])
        ->and($response->json('data.0.closed'))->toMatchArray(['reason' => 'power_or_equipment', 'changed_by' => 'Ravi Kumar'])
        ->and($response->json('data.1'))->toMatchArray([
            'city' => ['id' => $city->id, 'name' => 'Bengaluru'], 'type' => 'company', 'status' => 'open',
            'setup' => ['service_area' => true, 'timings' => true], 'closed' => null, 'contact_phone' => '+91 98••• ••001',
        ])
        ->and($response->json('data.2.setup'))->toBe(['service_area' => false, 'timings' => false])
        ->and($response->json('meta.status_counts'))->toBe(['setup' => 1, 'open' => 1, 'closed' => 1]);
});

it('shows the newest reason of a store that was closed more than once', function (): void {
    $store = DarkStore::factory()->closed(StoreCloseReason::BadWeather)->create();
    StoreStatusChange::query()->create(['store_id' => $store->id, 'from_status' => 'open', 'to_status' => 'closed',
        'reason' => 'stock_problem', 'changed_by_name' => 'Rahul Nair', 'changed_at' => now()]);

    storeStaff('admin')->getJson(STORES)->assertOk()
        ->assertJsonPath('data.0.closed.reason', 'stock_problem')
        ->assertJsonPath('data.0.closed.changed_by', 'Rahul Nair');
});

it('searches, filters, sorts and paginates', function (): void {
    $blr = bengaluru();
    $del = City::factory()->create(['name' => 'Delhi', 'code' => 'DEL']);
    DarkStore::factory()->for($blr)->open()->create(['name' => 'Indiranagar', 'pincode' => '560038']);
    DarkStore::factory()->for($blr)->create(['name' => 'Whitefield', 'pincode' => '560066', 'type' => StoreType::Franchise, 'franchise_partner' => 'Sharma Retail LLP']);
    DarkStore::factory()->for($del)->closed()->create(['name' => 'Saket', 'pincode' => '110017']);
    $admin = storeStaff('admin');
    $names = fn (string $query): array => $admin->getJson(STORES.'?'.$query)->assertOk()->json('data.*.name');

    expect($names('search=NAGAR'))->toBe(['Indiranagar'])
        ->and($names('search=blr-0'))->toBe(['Indiranagar', 'Whitefield'])
        ->and($names('search=5600'))->toBe(['Indiranagar', 'Whitefield'])
        ->and($names('search=0017'))->toBe([])
        ->and($names('search=%25'))->toBe([])
        ->and($names('search='))->toHaveCount(3)
        ->and($names("city_id={$del->id}"))->toBe(['Saket'])
        ->and($names('city_id='.strtoupper($del->id)))->toBe(['Saket'])
        ->and($names('type=franchise'))->toBe(['Whitefield'])
        ->and($names('status=open'))->toBe(['Indiranagar'])
        ->and($names('sort=name&direction=desc'))->toBe(['Whitefield', 'Saket', 'Indiranagar'])
        ->and($names('sort=city&direction=desc'))->toBe(['Saket', 'Indiranagar', 'Whitefield'])
        ->and($names('sort=status'))->toBe(['Saket', 'Indiranagar', 'Whitefield'])
        ->and($names('per_page=2&page=2'))->toBe(['Whitefield']);

    // The counts follow the filters, not the page.
    expect($admin->getJson(STORES."?city_id={$blr->id}&per_page=1")->json('meta.status_counts'))->toBe(['setup' => 1, 'open' => 1, 'closed' => 0])
        ->and(array_keys(storeErrors($admin->getJson(STORES.'?status=live&type=x&city_id=blr&sort=id&per_page=500'))))
        ->toEqualCanonicalizing(['status', 'type', 'city_id', 'sort', 'per_page']);
});

// ---- Permissions and scope (KAN-284) -----------------------------------------------------------

it('needs a signed-in staff member and the permission on every endpoint', function (string $method, string $suffix): void {
    $store = DarkStore::factory()->open()->create();
    $path = STORES.str_replace('{id}', $store->id, $suffix);

    $this->json($method, $path)->assertUnauthorized();
    storeStaff('support')->json($method, $path)->assertForbidden()->assertJsonPath('code', 'FORBIDDEN');
    expect($store->refresh()->status)->toBe(StoreStatus::Open)->and(DarkStore::query()->count())->toBe(1);
})->with([
    'list' => ['GET', ''],
    'show' => ['GET', '/{id}'],
    'create' => ['POST', ''],
    'update' => ['PATCH', '/{id}'],
    'open' => ['POST', '/{id}/open'],
    'close' => ['POST', '/{id}/close'],
]);

it('limits a city head to the stores of their city', function (): void {
    $own = bengaluru();
    $mine = DarkStore::factory()->for($own)->open()->create();
    $other = DarkStore::factory()->open()->create();
    $head = storeStaff('city_head', 'city', [$own->id]);

    expect($head->getJson(STORES)->assertOk()->json('data.*.id'))->toBe([$mine->id])
        ->and($head->getJson(STORES)->json('meta.status_counts.open'))->toBe(1)
        ->and($head->getJson(STORES."?city_id={$other->city_id}")->assertOk()->json('data'))->toBe([]);
    $head->getJson(STORES."/{$mine->id}")->assertOk();
    $head->patchJson(STORES."/{$mine->id}", storeEdit($mine, ['area' => 'HAL 2nd Stage']))->assertOk();

    // Outside the scope: 404 everywhere, so ids can't be probed.
    $head->getJson(STORES."/{$other->id}")->assertNotFound()->assertJsonPath('code', 'NOT_FOUND');
    $head->patchJson(STORES."/{$other->id}", storeEdit($other, ['name' => 'Taken']))->assertNotFound();
    $head->postJson(STORES."/{$other->id}/open")->assertNotFound();
    $head->postJson(STORES."/{$other->id}/close", ['reason' => 'bad_weather'])->assertNotFound();
    expect($other->refresh()->status)->toBe(StoreStatus::Open);

    // Can add in their own city; another city looks like one that does not exist.
    $head->postJson(STORES, storeBody(['city_id' => $own->id]))->assertCreated();
    expect(storeErrors($head->postJson(STORES, storeBody(['city_id' => $other->city_id]))))->toBe(['city_id' => 'Pick a city.']);
});

it('lets a store manager see and switch only their own stores, not edit or add', function (): void {
    $city = bengaluru();
    [$mine, $neighbour] = DarkStore::factory()->for($city)->open()->count(2)->create();
    $manager = storeStaff('store_manager', 'stores', [$city->id], [$mine->id]);

    expect($manager->getJson(STORES)->assertOk()->json('data.*.id'))->toBe([$mine->id]);
    $manager->getJson(STORES."/{$mine->id}")->assertOk()->assertJsonPath('data.contact_phone', '+919800000001');
    $manager->getJson(STORES."/{$neighbour->id}")->assertNotFound();
    $manager->postJson(STORES."/{$neighbour->id}/close", ['reason' => 'bad_weather'])->assertNotFound();
    $manager->postJson(STORES."/{$mine->id}/close", ['reason' => 'bad_weather'])->assertOk()->assertJsonPath('data.status', 'closed');
    $manager->patchJson(STORES."/{$mine->id}", storeEdit($mine))->assertForbidden();
    $manager->postJson(STORES, storeBody(['city_id' => $city->id]))->assertForbidden();
});

it('does not let staff limited to single stores add one, whatever their role holds', function (): void {
    $store = DarkStore::factory()->create();

    storeStaff(['stores.list.view', 'stores.list.create'], 'stores', [$store->city_id], [$store->id])
        ->postJson(STORES, storeBody(['city_id' => $store->city_id]))
        ->assertForbidden()->assertJsonPath('detail', 'Only staff with access to a whole city can add a store.');
});

// ---- Show (KAN-284) ----------------------------------------------------------------------------

it('shows one store with its last 3 switches and answers 404 for an unknown one', function (): void {
    $store = DarkStore::factory()->for(bengaluru())->open()->create(['name' => 'Indiranagar', 'created_by_name' => 'Ravi Kumar']);
    storesReady([$store]);
    $admin = storeStaff('admin');

    foreach (['bad_weather', 'stock_problem'] as $reason) {
        $admin->postJson(STORES."/{$store->id}/close", ['reason' => $reason])->assertOk();
        $admin->postJson(STORES."/{$store->id}/open")->assertOk();
    }

    $response = $admin->getJson(STORES."/{$store->id}")->assertOk();
    expect($response->json('data'))->toMatchArray([
        'code' => 'BLR-01', 'building_street' => '22, 100 Feet Road', 'pincode' => '560038',
        'latitude' => 12.9719, 'longitude' => 77.6412, 'contact_phone' => '+919800000001',
        'contact_email' => 'blr01@kiranamart.test', 'contact_masked' => false, 'created_by' => 'Ravi Kumar',
        'can_open' => false, 'last_open_in_live_city' => false, 'version' => 1,
    ])
        ->and($response->json('data.recent_status_changes.*.status'))->toBe(['open', 'closed', 'open'])
        ->and($response->json('data.recent_status_changes.1.reason'))->toBe('stock_problem');

    $admin->getJson(STORES.'/01KCXNKN0WN000000000000000')->assertNotFound()->assertJsonPath('code', 'NOT_FOUND');
    $admin->getJson(STORES.'/blr-01')->assertNotFound();
});

it('masks phone and email for staff who can only look', function (): void {
    $store = DarkStore::factory()->create();

    storeStaff(['stores.list.view'])->getJson(STORES."/{$store->id}")->assertOk()
        ->assertJsonPath('data.contact_phone', '+91 98••• ••001')
        ->assertJsonPath('data.contact_email', 'b••••@kiranamart.test')
        ->assertJsonPath('data.contact_masked', true);
});

it('warns when it is the last open store of a live city', function (): void {
    $city = bengaluru(['status' => 'live']);
    [$store, $second] = DarkStore::factory()->for($city)->open()->count(2)->create();
    $admin = storeStaff('admin');

    $admin->getJson(STORES."/{$store->id}")->assertJsonPath('data.last_open_in_live_city', false);
    $admin->postJson(STORES."/{$second->id}/close", ['reason' => 'bad_weather'])->assertOk()->assertJsonPath('data.last_open_in_live_city', false);
    $admin->getJson(STORES."/{$store->id}")->assertJsonPath('data.last_open_in_live_city', true);
});

// ---- Create (KAN-285) --------------------------------------------------------------------------

it('creates a store in setup with the next code of its city and an audit entry', function (): void {
    $city = bengaluru();
    DarkStore::factory()->for($city)->create();
    DarkStore::factory()->create();

    $response = storeStaff('admin')->postJson(STORES, storeBody([
        'city_id' => $city->id, 'name' => '  White   field ', 'type' => 'franchise', 'franchise_partner' => 'Sharma Retail LLP',
        'contact_email' => ' BLR07@KiranaMart.in ',
    ]))->assertCreated();

    expect($response->json('data'))->toMatchArray([
        'code' => 'BLR-02', 'name' => 'White field', 'city' => ['id' => $city->id, 'name' => 'Bengaluru', 'status' => 'coming_soon'],
        'type' => 'franchise', 'franchise_partner' => 'Sharma Retail LLP', 'status' => 'setup', 'can_open' => false,
        'contact_phone' => '+919800000007', 'contact_email' => 'blr07@kiranamart.in', 'created_by' => 'Ravi Kumar',
        'recent_status_changes' => [], 'version' => 1,
    ]);

    $entry = AuditEntry::query()->where('action', 'store.created')->sole();
    expect([$entry->module, $entry->subject_type, $entry->subject_id, $entry->city_id, $entry->store_id])
        ->toBe(['stores', 'store', $response->json('data.id'), $city->id, $response->json('data.id')])
        ->and($entry->changes['code'])->toEqual(['from' => null, 'to' => 'BLR-02']);
});

it('saves the location as a PostGIS point that distance searches can use', function (): void {
    $id = storeStaff('admin')->postJson(STORES, storeBody(['city_id' => bengaluru()->id, 'latitude' => '12.96980049', 'longitude' => 77.75]))
        ->assertCreated()->assertJsonPath('data.latitude', 12.9698)->json('data.id');

    $row = DB::selectOne('SELECT GeometryType(location::geometry) AS type, ST_SRID(location::geometry) AS srid,
        ST_X(location::geometry) AS lng, ST_Y(location::geometry) AS lat,
        ST_DWithin(location, ST_SetSRID(ST_MakePoint(77.7500, 12.9788), 4326)::geography, 1010) AS near,
        ST_DWithin(location, ST_SetSRID(ST_MakePoint(77.7500, 12.9788), 4326)::geography, 980) AS nearer
        FROM stores.dark_stores WHERE id = ?', [$id]);

    // Longitude is x and latitude is y; 0.009 degrees north is about 996 m.
    expect($row->type)->toBe('POINT')
        ->and($row->srid)->toBe(4326)
        ->and((float) $row->lng)->toBe(77.75)
        ->and((float) $row->lat)->toBe(12.9698)
        ->and($row->near)->toBeTrue()
        ->and($row->nearer)->toBeFalse()
        ->and(DarkStore::query()->findOrFail($id)->location)->toEqual(new GeoPoint(12.9698, 77.75));
});

it('checks every field on create', function (array $overrides, string $field, string $message): void {
    $response = storeStaff('admin')->postJson(STORES, storeBody(['city_id' => bengaluru()->id, ...$overrides]));

    expect(storeErrors($response))->toBe([$field => $message])
        ->and(DarkStore::query()->count())->toBe(0);
})->with([
    'no city' => [['city_id' => null], 'city_id', 'Pick a city.'],
    'unknown city' => [['city_id' => '01kcxnkn0wn000000000000000'], 'city_id', 'Pick a city.'],
    'short name' => [['name' => 'W'], 'name', 'Enter 2 to 60 letters.'],
    'only digits' => [['name' => '17'], 'name', 'Enter 2 to 60 letters.'],
    'markup in name' => [['name' => '<b>Hub</b>'], 'name', 'Enter 2 to 60 letters.'],
    'unknown type' => [['type' => 'vendor'], 'type', 'Pick Company or Franchise.'],
    'franchise without partner' => [['type' => 'franchise', 'franchise_partner' => ' '], 'franchise_partner', 'Enter the legal name of the partner.'],
    'short address' => [['building_street' => 'No 1'], 'building_street', 'Enter the building and street.'],
    'no area' => [['area' => ''], 'area', 'Enter the area.'],
    'short pincode' => [['pincode' => '5600'], 'pincode', 'Use 6 digits.'],
    'pincode starting with 0' => [['pincode' => '056006'], 'pincode', 'Use 6 digits.'],
    'long landmark' => [['landmark' => str_repeat('a', 81)], 'landmark', 'Use up to 80 letters.'],
    'outside India' => [['latitude' => 51.5], 'latitude', 'Enter a point inside India (latitude 6 to 38).'],
    'far from the city' => [['latitude' => 13.6288, 'longitude' => 79.4192], 'latitude', 'Pin is more than 50 km from the city centre.'],
    'no contact' => [['contact_name' => null], 'contact_name', 'Enter a name.'],
    'short phone' => [['contact_phone' => '12345'], 'contact_phone', 'Enter a 10 digit mobile.'],
    'bad email' => [['contact_email' => 'blr07'], 'contact_email', 'Enter a valid email address.'],
]);

it('accepts names with digits and drops a partner typed for a company store', function (): void {
    storeStaff('admin')->postJson(STORES, storeBody(['city_id' => bengaluru()->id, 'name' => 'HSR Sector 2', 'franchise_partner' => 'Left over']))
        ->assertCreated()->assertJsonPath('data.name', 'HSR Sector 2')->assertJsonPath('data.franchise_partner', null);
});

it('refuses a name already used in the city, ignoring case', function (): void {
    $city = bengaluru();
    DarkStore::factory()->for($city)->create(['name' => 'Indiranagar']);
    $admin = storeStaff('admin');

    expect(storeErrors($admin->postJson(STORES, storeBody(['city_id' => $city->id, 'name' => 'INDIRANAGAR']))))
        ->toBe(['name' => 'Bengaluru already has a store called Indiranagar (BLR-01).']);

    // The same name in another city is fine.
    $lucknow = City::factory()->create(['code' => 'LKO']);
    $admin->postJson(STORES, storeBody(['city_id' => $lucknow->id, 'name' => 'Indiranagar']))->assertCreated()->assertJsonPath('data.code', 'LKO-01');
});

// ---- Update (KAN-285) --------------------------------------------------------------------------

it('updates a store and audits only the changed fields', function (): void {
    $store = DarkStore::factory()->for(bengaluru())->open()->create(['name' => 'Indiranagar']);

    storeStaff('admin')->patchJson(STORES."/{$store->id}", storeEdit($store, [
        'city_id' => $store->city_id, 'building_street' => '80, 12th Main Road', 'latitude' => 12.9698, 'longitude' => 77.6446,
    ]))->assertOk()
        ->assertJsonPath('data.building_street', '80, 12th Main Road')
        ->assertJsonPath('data.longitude', 77.6446)
        ->assertJsonPath('data.status', 'open')
        ->assertJsonPath('data.version', 2);

    $entry = AuditEntry::query()->where('action', 'store.updated')->sole();
    expect($entry->changes)->toEqual([
        'building_street' => ['from' => '22, 100 Feet Road', 'to' => '80, 12th Main Road'],
        'latitude' => ['from' => 12.9719, 'to' => 12.9698],
        'longitude' => ['from' => 77.6412, 'to' => 77.6446],
    ])->and($entry->store_id)->toBe($store->id);
});

it('writes nothing when nothing changed, also when the city centre moved away since', function (): void {
    $city = bengaluru();
    $store = DarkStore::factory()->for($city)->create();
    $city->forceFill(['latitude' => 20])->save();
    $admin = storeStaff('admin');

    $admin->patchJson(STORES."/{$store->id}", storeEdit($store))->assertOk()->assertJsonPath('data.version', 1);
    expect(AuditEntry::query()->where('module', 'stores')->count())->toBe(0)
        ->and(storeErrors($admin->patchJson(STORES."/{$store->id}", storeEdit($store, ['latitude' => 12.98]))))->toHaveKey('latitude');
});

it('needs every field of the form and never moves a store to another city', function (): void {
    $store = DarkStore::factory()->create();
    $admin = storeStaff('admin');

    expect(array_keys(storeErrors($admin->patchJson(STORES."/{$store->id}", ['name' => 'Hub']))))->toEqualCanonicalizing([
        'type', 'franchise_partner', 'building_street', 'area', 'pincode', 'landmark', 'latitude', 'longitude',
        'contact_name', 'contact_phone', 'contact_email', 'version',
    ])->and(storeErrors($admin->patchJson(STORES."/{$store->id}", storeEdit($store, ['city_id' => City::factory()->create()->id]))))
        ->toBe(['city_id' => 'The city can not change, the store code uses it.']);
});

it('refuses the name of another store and stops the second of two editors', function (): void {
    $city = bengaluru();
    DarkStore::factory()->for($city)->create(['name' => 'Koramangala']);
    $store = DarkStore::factory()->for($city)->create(['name' => 'Indiranagar']);
    $admin = storeStaff('admin');
    $path = STORES."/{$store->id}";

    expect(storeErrors($admin->patchJson($path, storeEdit($store, ['name' => 'koramangala']))))
        ->toBe(['name' => 'Bengaluru already has a store called Koramangala (BLR-01).']);
    // Changing only the case of its own name is allowed.
    $admin->patchJson($path, storeEdit($store, ['name' => 'INDIRANAGAR']))->assertOk();
    $admin->patchJson($path, storeEdit($store, ['name' => 'Second Edit']))->assertConflict()->assertJsonPath('code', 'STORE_VERSION_CONFLICT');
    expect($store->refresh()->name)->toBe('INDIRANAGAR');
});

// ---- Open and close (KAN-286) ------------------------------------------------------------------

it('opens a store once its setup is complete, with history, audit and one event', function (): void {
    $store = DarkStore::factory()->for(bengaluru())->create();
    $admin = storeStaff('admin');
    $open = fn (): TestResponse => $admin->postJson(STORES."/{$store->id}/open");

    $open()->assertConflict()->assertJsonPath('code', 'STORE_NOT_READY')->assertJsonPath('detail', 'Add a service area and timings first.');
    storesReady([$store], timings: false);
    $open()->assertConflict()->assertJsonPath('detail', 'Add timings first.');
    storesReady([$store], serviceArea: false);
    $open()->assertConflict()->assertJsonPath('detail', 'Add a service area first.');
    expect(OutboxMessage::query()->count())->toBe(0)->and(StoreStatusChange::query()->count())->toBe(0);

    storesReady([$store]);
    $admin->getJson(STORES."/{$store->id}")->assertJsonPath('data.can_open', true);
    $open()->assertOk()->assertJsonPath('data.status', 'open')->assertJsonPath('data.can_open', false)
        ->assertJsonPath('data.recent_status_changes.0.changed_by', 'Ravi Kumar');

    $event = OutboxMessage::query()->sole();
    expect($event->type)->toBe(StoreStatusChanged::TYPE)
        ->and($event->payload)->toMatchArray(['store_id' => $store->id, 'city_id' => $store->city_id, 'code' => 'BLR-01', 'from' => 'setup', 'to' => 'open', 'reason' => null])
        ->and(AuditEntry::query()->where('action', 'store.opened')->sole()->changes)->toEqual(['status' => ['from' => 'setup', 'to' => 'open']]);

    storeStaff('admin', name: 'Late Click')->postJson(STORES."/{$store->id}/open")->assertConflict()
        ->assertJsonPath('code', 'STORE_ALREADY_OPEN')->assertJsonPath('detail', 'Ravi Kumar already opened this store.');
    expect(OutboxMessage::query()->count())->toBe(1);
});

it('closes a store with a reason, keeps the note out of the event and leaves an open edit form valid', function (): void {
    $store = DarkStore::factory()->open()->create();
    $admin = storeStaff('admin');
    $close = fn (array $body): TestResponse => $admin->postJson(STORES."/{$store->id}/close", $body);

    expect(storeErrors($close([])))->toBe(['reason' => 'Pick a reason.'])
        ->and(storeErrors($close(['reason' => 'holiday'])))->toBe(['reason' => 'Pick a reason.'])
        ->and(storeErrors($close(['reason' => 'other', 'note' => ' '])))->toBe(['note' => 'Write a short note when the reason is Other.'])
        ->and(storeErrors($close(['reason' => 'other', 'note' => str_repeat('a', 201)])))->toBe(['note' => 'Use up to 200 letters.'])
        ->and($store->refresh()->status)->toBe(StoreStatus::Open);

    $close(['reason' => 'power_or_equipment', 'note' => 'Transformer down, BESCOM informed'])->assertOk()
        ->assertJsonPath('data.status', 'closed')
        ->assertJsonPath('data.version', 1)
        ->assertJsonPath('data.recent_status_changes.0.note', 'Transformer down, BESCOM informed');

    expect(AuditEntry::query()->where('action', 'store.closed')->sole()->reason)->toBe('Power or equipment failure: Transformer down, BESCOM informed')
        ->and(OutboxMessage::query()->sole()->payload)->toMatchArray(['from' => 'open', 'to' => 'closed', 'reason' => 'power_or_equipment'])
        ->and(OutboxMessage::query()->sole()->payload)->not->toHaveKey('note');

    $close(['reason' => 'bad_weather'])->assertConflict()
        ->assertJsonPath('code', 'STORE_ALREADY_CLOSED')->assertJsonPath('detail', 'Ravi Kumar already closed this store.');
    $admin->patchJson(STORES."/{$store->id}", storeEdit($store, ['area' => 'HAL 2nd Stage']))->assertOk()->assertJsonPath('data.status', 'closed');
});

it('does not close a store that never opened', function (): void {
    $store = DarkStore::factory()->create();

    storeStaff('admin')->postJson(STORES."/{$store->id}/close", ['reason' => 'bad_weather'])
        ->assertConflict()->assertJsonPath('code', 'STORE_NOT_OPEN');
});

// ---- Cities now count real stores (KAN-259) ----------------------------------------------------

it('gives the cities page its store numbers, locks the code and lets the city go live', function (): void {
    $city = bengaluru();
    [$first] = DarkStore::factory()->for($city)->open()->count(2)->create();
    DarkStore::factory()->for($city)->create();
    $admin = storeStaff('admin');
    $path = "/admin/v1/stores/cities/{$city->id}";
    $body = [
        'name' => $city->name, 'state' => $city->state->value, 'code' => 'BLR', 'expected_launch_on' => null,
        'latitude' => $city->latitude, 'longitude' => $city->longitude, 'status' => 'live', 'version' => 1,
    ];

    $admin->getJson($path)->assertJsonPath('data.stores', ['open' => 2, 'total' => 3])
        ->assertJsonPath('data.code_locked', true)->assertJsonPath('data.can_go_live', false);
    $admin->patchJson($path, [...$body, 'status' => 'coming_soon', 'code' => 'BNG'])->assertConflict()->assertJsonPath('code', 'CITY_CODE_LOCKED');
    $admin->patchJson($path, $body)->assertConflict()->assertJsonPath('code', 'CITY_NOT_READY');

    storesReady([$first]);
    $admin->patchJson($path, $body)->assertOk()->assertJsonPath('data.status', 'live');
});
