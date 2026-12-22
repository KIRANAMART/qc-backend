<?php

declare(strict_types=1);

use App\Modules\Identity\Application\CustomerAuth\CustomerTokenIssuer;
use App\Modules\Identity\Domain\Models\Customer;
use App\Modules\Stores\Domain\Models\City;
use App\Modules\Stores\Domain\Models\DarkStore;
use App\Modules\Stores\Domain\Models\ServiceRequest;
use App\Support\Geo\GeoPoint;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;

/*
 * KAN-262: "Notify me" on the not-serviceable page. The SMS itself is not part of it.
 */

require_once __DIR__.'/../../Support/stores.php';

uses(RefreshDatabase::class);

function notifyMe(array $changes = [], ?Customer $as = null): TestResponse
{
    app('auth')->forgetGuards();
    test()->flushHeaders();
    $headers = $as === null ? [] : ['Authorization' => 'Bearer '.app(CustomerTokenIssuer::class)->startSession($as, null, null)->accessToken];

    return test()->postJson('/customer/v1/stores/service-requests', [...[
        'phone' => '98765 43210',
        'latitude' => 13.247, 'longitude' => 77.712,
        'area' => 'Nandi Hills Road, Devanahalli', 'city' => 'Bengaluru Rural', 'pincode' => '562110',
        'consent_text' => 'One SMS when we start here, nothing else.',
    ], ...$changes], $headers);
}

beforeEach(fn () => config(['api.rate_limits.service_requests_per_ip_per_hour' => 100]));

it('saves the number for a place without a login', function (): void {
    $city = City::factory()->live()->create();

    notifyMe()->assertOk()->assertExactJson(['data' => ['already_requested' => false]]);

    $saved = ServiceRequest::query()->sole();
    expect($saved->phone)->toBe('+919876543210')
        ->and($saved->location)->toEqual(new GeoPoint(13.247, 77.712))
        ->and($saved->city_id)->toBe($city->id)
        ->and($saved->area)->toBe('Nandi Hills Road, Devanahalli')
        ->and($saved->consent_text)->toBe('One SMS when we start here, nothing else.');
});

it('saves a number once per pincode and renews the consent', function (): void {
    notifyMe();
    $this->travel(30)->days();
    notifyMe(['consent_text' => 'New words of the consent.', 'area' => 'Elsewhere'])->assertOk();
    notifyMe(['pincode' => '562111', 'city' => null])->assertOk();

    $first = ServiceRequest::query()->where('pincode', '562110')->sole();
    expect(ServiceRequest::query()->count())->toBe(2)
        ->and($first->consent_text)->toBe('New words of the consent.')
        ->and($first->area)->toBe('Nandi Hills Road, Devanahalli')
        ->and($first->requested_at->isToday())->toBeTrue();
});

it('tells only the owner of a verified number that it is on the list', function (): void {
    $owner = Customer::factory()->create(['phone' => '+919876543210']);
    $unverified = Customer::factory()->create(['phone' => '+919876500000', 'phone_verified_at' => null]);

    notifyMe(as: $owner)->assertJsonPath('data.already_requested', false);
    notifyMe(as: $owner)->assertJsonPath('data.already_requested', true);
    // Guests and other customers can't test whether a number is known.
    notifyMe()->assertOk()->assertJsonPath('data.already_requested', false);
    notifyMe(as: Customer::factory()->create())->assertJsonPath('data.already_requested', false);

    notifyMe(['phone' => '9876500000'], $unverified);
    notifyMe(['phone' => '9876500000'], $unverified)->assertJsonPath('data.already_requested', false);
});

it('refuses a place that a store delivers to, also when it is closed now', function (): void {
    $store = DarkStore::factory()->for(City::factory()->live())->closed()->servingWithin(2)->openDaily()->create();

    notifyMe(['latitude' => $store->location->latitude, 'longitude' => $store->location->longitude])
        ->assertStatus(409)->assertJsonPath('code', 'PLACE_ALREADY_SERVED');
    expect(ServiceRequest::query()->count())->toBe(0);
});

it('checks every field', function (): void {
    expect(storeErrors(notifyMe(['phone' => '98765', 'latitude' => 51.5, 'longitude' => null, 'area' => ' ', 'pincode' => '5621', 'consent_text' => ''])))
        ->toEqual([
            'phone' => 'Enter a 10-digit mobile number.',
            'latitude' => 'Pick a place in India.',
            'longitude' => 'Pick a place in India.',
            'area' => 'Pick a place on the map.',
            'pincode' => 'We need a 6-digit pincode. Pick a place nearby.',
            'consent_text' => 'Send the text the customer agreed to, 10 to 300 characters.',
        ]);
});

it('allows 5 requests per hour from one IP address', function (): void {
    config(['api.rate_limits.service_requests_per_ip_per_hour' => 5]);

    foreach (range(1, 5) as $i) {
        notifyMe(['phone' => "987654321{$i}"])->assertOk();
    }
    notifyMe(['phone' => '9876543216'])->assertStatus(429)->assertJsonPath('code', 'RATE_LIMITED')->assertHeader('Retry-After');

    $this->travel(61)->minutes();
    notifyMe(['phone' => '9876543216'])->assertOk();
});

it('deletes numbers after 12 months, every night', function (): void {
    notifyMe();
    $this->travel(11)->months();
    notifyMe(['pincode' => '562111']);
    $this->travel(32)->days();

    $this->artisan('model:prune', ['--model' => [ServiceRequest::class]])->assertSuccessful();

    expect(ServiceRequest::query()->pluck('pincode')->all())->toBe(['562111'])
        ->and(collect(app(Schedule::class)->events())->contains(fn ($event): bool => str_contains((string) $event->command, 'ServiceRequest')))->toBeTrue();
});
