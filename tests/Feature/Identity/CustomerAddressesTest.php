<?php

declare(strict_types=1);

use App\Modules\Identity\Application\CustomerAuth\CustomerTokenIssuer;
use App\Modules\Identity\Domain\Models\Customer;
use App\Modules\Identity\Domain\Models\CustomerAddress;
use App\Modules\Stores\Domain\Models\City;
use App\Modules\Stores\Domain\Models\DarkStore;
use App\Support\Geo\GeoPoint;
use Carbon\CarbonImmutable;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/*
 * KAN-290 (address book, default address) and KAN-291 (nobody reaches the address of someone else).
 * "Now" is Monday 21 Dec 2026, 12:00 in India.
 */

uses(RefreshDatabase::class);

const ADDRESSES = '/customer/v1/addresses';

beforeEach(function (): void {
    $this->travelTo(CarbonImmutable::parse('2026-12-21 12:00', 'Asia/Kolkata'));
    $this->neha = Customer::factory()->create();
});

function shopper(Customer $customer): TestCase
{
    $token = app(CustomerTokenIssuer::class)->startSession($customer, '127.0.0.1', 'Pest')->accessToken;
    app('auth')->forgetGuards();

    return test()->withToken($token);
}

/** @return array<string, mixed> the form as the web sends it */
function addressForm(array $changes = []): array
{
    return [...[
        'label' => 'home',
        'custom_label' => null,
        'house' => '12, 2nd floor',
        'building_street' => 'Lakeview Apartments',
        'landmark' => 'Opposite the park',
        'area' => '100 Feet Road, Indiranagar',
        'city' => 'Bengaluru',
        'pincode' => '560038',
        'latitude' => 12.975,
        'longitude' => 77.645,
        'receiver_name' => 'Neha Gupta',
        'receiver_phone' => '98765 43210',
    ], ...$changes];
}

function openStore(): DarkStore
{
    return DarkStore::factory()->for(City::factory()->live()->create(['name' => 'Bengaluru']))
        ->open()->servingWithin(2)->openDaily()->create(['name' => 'Indiranagar']);
}

it('saves an address with its delivery result, the first one as default', function (): void {
    $store = openStore();

    $response = shopper($this->neha)->postJson(ADDRESSES, addressForm(['house' => "  12,  2nd floor\t"]))->assertCreated();

    $address = CustomerAddress::query()->sole();
    $response->assertExactJson(['data' => [
        'id' => $address->id,
        'label' => 'home',
        'custom_label' => null,
        'house' => '12, 2nd floor',
        'building_street' => 'Lakeview Apartments',
        'landmark' => 'Opposite the park',
        'area' => '100 Feet Road, Indiranagar',
        'city' => 'Bengaluru',
        'pincode' => '560038',
        'latitude' => 12.975,
        'longitude' => 77.645,
        'receiver_name' => 'Neha Gupta',
        'receiver_phone' => '+919876543210',
        'is_default' => true,
        'last_used_at' => null,
        'delivery' => [
            'serviceable' => true,
            'reason' => null,
            'store' => ['id' => $store->id, 'name' => 'Indiranagar', 'open_now' => true],
            'city' => ['id' => $store->city_id, 'name' => 'Bengaluru', 'expected_launch_month' => null],
            'eta_minutes' => 15,
            'next_opening_at' => null,
            'closure_name' => null,
            'vendor_locations' => [],
        ],
    ]]);
    expect($address->customer_id)->toBe($this->neha->id)
        ->and($address->store_id)->toBe($store->id)
        ->and($address->city_id)->toBe($store->city_id)
        ->and($address->not_serviceable_reason)->toBeNull();
});

it('gives the delivery answer the same shape as the serviceability check', function (): void {
    openStore();
    $delivery = shopper($this->neha)->postJson(ADDRESSES, addressForm())->json('data.delivery');

    $this->postJson('/customer/v1/stores/serviceability/check', ['latitude' => 12.975, 'longitude' => 77.645])
        ->assertExactJson(['data' => $delivery]);
});

it('saves a place we do not deliver to, also without a city', function (): void {
    shopper($this->neha)->postJson(ADDRESSES, addressForm([
        'label' => 'other', 'custom_label' => "Mum's house", 'landmark' => '', 'city' => null, 'pincode' => '570001', 'latitude' => 12.2958, 'longitude' => 76.6394,
    ]))->assertCreated()
        ->assertJsonPath('data.custom_label', "Mum's house")->assertJsonPath('data.landmark', null)->assertJsonPath('data.city', null)
        ->assertJsonPath('data.delivery.serviceable', false)->assertJsonPath('data.delivery.reason', 'outside')
        ->assertJsonPath('data.delivery.store', null);

    expect(CustomerAddress::query()->sole())
        ->not_serviceable_reason->toBe('outside')->store_id->toBeNull()->city_id->toBeNull();
});

it('checks delivery again on every read, not from the saved result', function (): void {
    $me = shopper($this->neha);
    $id = $me->postJson(ADDRESSES, addressForm())->assertJsonPath('data.delivery.reason', 'outside')->json('data.id');

    $store = openStore();
    $me->getJson(ADDRESSES)->assertOk()->assertJsonPath('data.0.delivery.store.id', $store->id)->assertJsonPath('data.0.delivery.serviceable', true);

    $this->travelTo(CarbonImmutable::parse('2026-12-22 05:00', 'Asia/Kolkata'));
    shopper($this->neha)->getJson(ADDRESSES."/{$id}")->assertOk()->assertJsonPath('data.delivery.reason', 'closed')
        ->assertJsonPath('data.delivery.next_opening_at', '2026-12-22T06:00:00+05:30');
});

it('refuses wrong fields with a message per field', function (array $changes, string $field, string $message): void {
    $response = shopper($this->neha)->postJson(ADDRESSES, addressForm($changes))
        ->assertStatus(400)->assertJsonPath('code', 'VALIDATION_FAILED');

    expect(array_column($response->json('errors'), 'message', 'field'))->toBe([$field => $message])
        ->and(CustomerAddress::query()->count())->toBe(0);
})->with([
    'label' => [['label' => 'office'], 'label', 'Pick Home, Work or Other.'],
    'other without a name' => [['label' => 'other', 'custom_label' => ' '], 'custom_label', 'Give this address a name of 2 to 20 characters.'],
    'house' => [['house' => ''], 'house', 'Enter your flat, house or floor, up to 60 characters.'],
    'street' => [['building_street' => 'A'], 'building_street', 'Enter your building or street, 2 to 100 characters.'],
    'landmark' => [['landmark' => str_repeat('x', 101)], 'landmark', 'Use up to 100 characters.'],
    'pincode' => [['pincode' => '056003'], 'pincode', 'We need a 6-digit pincode. Move the pin.'],
    'pin outside India' => [['latitude' => 51.5], 'latitude', 'Put the pin on a place in India.'],
    'no pin' => [['longitude' => null], 'longitude', 'Put the pin on a place in India.'],
    'receiver' => [['receiver_name' => 'N'], 'receiver_name', 'Enter a name of 2 to 60 characters.'],
    'mobile' => [['receiver_phone' => '12345 67890'], 'receiver_phone', 'Enter a 10-digit mobile number.'],
]);

it('keeps at most 10 addresses', function (): void {
    CustomerAddress::factory()->for($this->neha, 'customer')->count(9)->create();
    CustomerAddress::factory()->create();
    $me = shopper($this->neha);

    $me->postJson(ADDRESSES, addressForm())->assertCreated();
    $me->postJson(ADDRESSES, addressForm())->assertStatus(409)->assertJsonPath('code', 'ADDRESS_LIMIT_REACHED')
        ->assertJsonPath('detail', 'You have 10 saved addresses, the most we can keep. Delete one to add another.');
    $me->getJson(ADDRESSES)->assertJsonCount(10, 'data')->assertJsonPath('meta.limit', 10);
});

it('lists the default first, then the last used, then the newest', function (): void {
    $make = fn (array $state): string => CustomerAddress::factory()->for($this->neha, 'customer')->create($state)->id;
    $old = $make([]);
    $usedBefore = $make(['last_used_at' => now()->subDay()]);
    $default = $make(['is_default' => true]);
    $usedNow = $make([]);
    $this->travel(1)->seconds();
    $new = $make([]);

    $me = shopper($this->neha);
    $me->postJson(ADDRESSES."/{$usedNow}/use")->assertOk()->assertJsonPath('data.last_used_at', '2026-12-21T06:30:01Z');

    expect($me->getJson(ADDRESSES)->json('data.*.id'))->toBe([$default, $usedNow, $usedBefore, $new, $old]);
});

it('has exactly one default', function (): void {
    $me = shopper($this->neha);
    $home = $me->postJson(ADDRESSES, addressForm(['is_default' => false]))->assertJsonPath('data.is_default', true)->json('data.id');
    $work = $me->postJson(ADDRESSES, addressForm(['label' => 'work']))->assertJsonPath('data.is_default', false)->json('data.id');
    $defaults = fn (): array => CustomerAddress::query()->where('customer_id', $this->neha->id)->where('is_default', true)->pluck('id')->all();

    $me->postJson(ADDRESSES."/{$work}/make-default")->assertOk()->assertJsonPath('data.is_default', true);
    expect($defaults())->toBe([$work]);

    // Again changes nothing; false does not take the default away.
    $me->postJson(ADDRESSES."/{$work}/make-default")->assertOk();
    $me->patchJson(ADDRESSES."/{$work}", addressForm(['label' => 'work', 'is_default' => false]))->assertJsonPath('data.is_default', true);
    expect($defaults())->toBe([$work]);

    $me->patchJson(ADDRESSES."/{$home}", addressForm(['is_default' => true]))->assertJsonPath('data.is_default', true);
    expect($defaults())->toBe([$home]);

    $new = $me->postJson(ADDRESSES, addressForm(['is_default' => true]))->assertJsonPath('data.is_default', true)->json('data.id');
    expect($defaults())->toBe([$new])
        ->and(fn () => CustomerAddress::factory()->for($this->neha, 'customer')->asDefault()->create())
        ->toThrow(UniqueConstraintViolationException::class);
});

it('changes an address and checks a moved pin', function (): void {
    $store = openStore();
    $address = CustomerAddress::factory()->for($this->neha, 'customer')->create(['label' => 'other', 'custom_label' => 'Gym', 'landmark' => 'Old']);

    shopper($this->neha)->patchJson(ADDRESSES."/{$address->id}", addressForm(['custom_label' => 'Gym', 'landmark' => null, 'latitude' => 13.3, 'longitude' => 77.6]))
        ->assertOk()->assertJsonPath('data.label', 'home')->assertJsonPath('data.custom_label', null)
        ->assertJsonPath('data.landmark', null)->assertJsonPath('data.delivery.reason', 'outside');

    $address->refresh();
    expect($address->location)->toEqual(new GeoPoint(13.3, 77.6))
        ->and($address->not_serviceable_reason)->toBe('outside')
        ->and($address->city_id)->toBe($store->city_id);
});

it('deletes an address, and the last used one takes over the default', function (): void {
    $default = CustomerAddress::factory()->for($this->neha, 'customer')->asDefault()->create();
    $used = CustomerAddress::factory()->for($this->neha, 'customer')->create(['last_used_at' => now()]);
    $other = CustomerAddress::factory()->for($this->neha, 'customer')->create();
    $me = shopper($this->neha);

    $me->deleteJson(ADDRESSES."/{$default->id}")->assertNoContent();
    expect($used->refresh()->is_default)->toBeTrue();

    $me->deleteJson(ADDRESSES."/{$other->id}")->assertNoContent();
    $me->deleteJson(ADDRESSES."/{$used->id}")->assertNoContent();
    $me->deleteJson(ADDRESSES."/{$used->id}")->assertNotFound();
    $me->getJson(ADDRESSES)->assertOk()->assertJsonPath('data', []);
});

/** @return array<string, array{string, string}> every route that takes an address id */
dataset('address routes', [
    'read' => ['GET', ''],
    'change' => ['PATCH', ''],
    'delete' => ['DELETE', ''],
    'make default' => ['POST', '/make-default'],
    'use' => ['POST', '/use'],
]);

it('answers 404 for the address of someone else and changes nothing', function (string $method, string $action): void {
    $ravi = Customer::factory()->create();
    $theirs = CustomerAddress::factory()->for($ravi, 'customer')->create(['house' => 'Secret 7']);
    $mine = CustomerAddress::factory()->for($this->neha, 'customer')->asDefault()->create();
    $before = [$theirs->refresh()->getAttributes(), $mine->refresh()->getAttributes()];

    $foreign = shopper($this->neha)->json($method, ADDRESSES."/{$theirs->id}{$action}", addressForm(['is_default' => true]))->assertNotFound();
    // The same answer as for an id that does not exist, so ids can't be tested.
    $unknown = shopper($this->neha)->json($method, ADDRESSES."/01jfzzzzzzzzzzzzzzzzzzzzzz{$action}", addressForm())->assertNotFound();

    expect($foreign->json('detail'))->toBe($unknown->json('detail'))
        ->and($foreign->getContent())->not->toContain('Secret 7')
        ->and([$theirs->refresh()->getAttributes(), $mine->refresh()->getAttributes()])->toBe($before);

    // The owner can.
    shopper($ravi)->json($method, ADDRESSES."/{$theirs->id}{$action}", addressForm())->assertSuccessful();
})->with('address routes');

it('lists only your own addresses and ignores an owner in the body', function (): void {
    $ravi = Customer::factory()->create();
    CustomerAddress::factory()->for($ravi, 'customer')->asDefault()->create();

    $id = shopper($this->neha)->postJson(ADDRESSES, addressForm(['customer_id' => $ravi->id, 'is_default' => true]))->assertCreated()->json('data.id');

    expect(CustomerAddress::query()->findOrFail($id)->customer_id)->toBe($this->neha->id)
        ->and(shopper($this->neha)->getJson(ADDRESSES.'?customer_id='.$ravi->id)->json('data.*.id'))->toBe([$id])
        ->and(CustomerAddress::query()->where('customer_id', $ravi->id)->sole()->is_default)->toBeTrue();
});

it('has a dataset with every route that takes an address id', function (): void {
    $routes = collect(app('router')->getRoutes()->getRoutes())->filter(fn ($route): bool => str_contains($route->uri(), '{address}'));

    expect($routes)->toHaveCount(5)
        ->and($routes->every(fn ($route): bool => in_array('auth:customer', $route->gatherMiddleware(), true)))->toBeTrue();
});

it('needs a signed-in customer', function (string $method, string $action): void {
    $address = CustomerAddress::factory()->for($this->neha, 'customer')->create();

    $this->json($method, ADDRESSES."/{$address->id}{$action}", addressForm())->assertUnauthorized();
    $this->getJson(ADDRESSES)->assertUnauthorized();
    $this->postJson(ADDRESSES, addressForm())->assertUnauthorized();

    $me = shopper($this->neha);
    $this->neha->forceFill(['status' => 'blocked'])->save();
    $me->json($method, ADDRESSES."/{$address->id}{$action}", addressForm())->assertUnauthorized();
})->with('address routes');
