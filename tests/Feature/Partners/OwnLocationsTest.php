<?php

declare(strict_types=1);

use App\Modules\Identity\Domain\Models\AuditEntry;
use App\Modules\Partners\Domain\Enums\DeliveryMode;
use App\Modules\Partners\Domain\Models\Vendor;
use App\Modules\Partners\Domain\Models\VendorEvent;
use App\Modules\Partners\Domain\Models\VendorLocation;
use App\Modules\Partners\Domain\Models\VendorLocationClosure;
use App\Modules\Stores\Domain\Models\City;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;

require_once __DIR__.'/../../Support/partners.php';

uses(RefreshDatabase::class);

beforeEach(function (): void {
    $this->travelTo(Carbon::parse('2026-12-22 10:00', 'Asia/Kolkata'));
    $this->city = City::factory()->create(['name' => 'Bengaluru']);
    $this->vendor = Vendor::factory()->create(['city_id' => $this->city->id]);
});

function closedDays(string $from, ?string $to = null, string $name = 'Diwali'): array
{
    return ['name' => $name, 'starts_on' => $from, 'ends_on' => $to ?? $from];
}

// ---------- add

it('adds a location with address and pin only, in setup', function (): void {
    vendorPortal($this->vendor)->postJson(locationPath(), locationForm(['name' => '  Jayanagar  ', 'vendor_id' => Vendor::factory()->create()->id]))
        ->assertCreated()
        ->assertJsonPath('data.name', 'Jayanagar')
        ->assertJsonPath('data.status', 'setup')
        ->assertJsonPath('data.contact_phone', '+919700000554')
        ->assertJsonPath('data.latitude', 12.9279)
        ->assertJsonPath('data.hours', null)
        ->assertJsonPath('data.now', null)
        ->assertJsonPath('data.closures', [])
        ->assertJsonPath('data.switched', null)
        ->assertJsonPath('data.open_orders', 0)
        ->assertJsonPath('data.version', 1);

    $location = VendorLocation::query()->sole();
    expect($location->vendor_id)->toBe($this->vendor->id)
        ->and($location->created_by_name)->toBe('Kavya Shetty')
        ->and(VendorEvent::query()->sole()->only(['location_name', 'by_name']))->toBe(['location_name' => 'Jayanagar', 'by_name' => 'Kavya Shetty'])
        ->and(AuditEntry::query()->where('action', 'vendor_location.created')->sole()->subject_id)->toBe($location->id);
});

it('adds a complete location, closed until someone switches it on', function (): void {
    vendorPortal($this->vendor)->postJson(locationPath(), locationForm([...locationDelivery(), 'closures' => [closedDays('2027-01-26', name: 'Republic Day'), closedDays('2026-12-25', '2026-12-26', 'Year end')]]))
        ->assertCreated()
        ->assertJsonPath('data.status', 'closed')
        ->assertJsonPath('data.radius_km', 2.5)
        ->assertJsonPath('data.delivery_minutes', 45)
        ->assertJsonPath('data.hours.6', ['weekday' => 7, 'mode' => 'hours', 'opens_at' => '07:00', 'closes_at' => '22:00'])
        ->assertJsonPath('data.closures.*.name', ['Year end', 'Republic Day'])
        ->assertJsonPath('data.now', ['within_hours' => true, 'closes_at' => '2026-12-22T22:00:00+05:30', 'opens_at' => null, 'closure_name' => null]);
});

it('says which fields are wrong', function (array $changes, array $fields): void {
    $response = vendorPortal($this->vendor)->postJson(locationPath(), locationForm($changes));

    expect(array_keys(storeErrors($response)))->toEqualCanonicalizing($fields)->and(VendorLocation::query()->count())->toBe(0);
})->with([
    'texts' => [['name' => 'x', 'building_street' => '', 'area' => null, 'pincode' => '056001', 'contact_name' => ' ', 'contact_phone' => '0801234567'],
        ['name', 'building_street', 'area', 'pincode', 'contact_name', 'contact_phone']],
    'pin outside India' => [['latitude' => 51.5, 'longitude' => -0.1], ['latitude', 'longitude']],
    'pin in another city' => [['latitude' => 19.07, 'longitude' => 72.87], ['latitude']],
    'radius without time' => [['radius_km' => 3], ['delivery_minutes']],
    'time without radius' => [['delivery_minutes' => 45], ['radius_km']],
    'radius too small' => [['radius_km' => 0.4, 'delivery_minutes' => 45], ['radius_km']],
    'radius too big' => [['radius_km' => 10.1, 'delivery_minutes' => 45], ['radius_km']],
    'radius steps' => [['radius_km' => 2.55, 'delivery_minutes' => 45], ['radius_km']],
    'time steps' => [['radius_km' => 3, 'delivery_minutes' => 47], ['delivery_minutes']],
    'six days' => [['hours' => array_slice(locationWeek(), 0, 6)], ['hours']],
    'closes before it opens' => [['hours' => [...array_slice(locationWeek(), 0, 6), ['weekday' => 7, 'mode' => 'hours', 'opens_at' => '22:00', 'closes_at' => '07:00']]], ['hours.6.closes_at']],
    'closed days in the past' => [['closures' => [closedDays('2026-12-21', '2026-12-23')]], ['closures.0.starts_on']],
    'closed days over' => [['closures' => [closedDays('2026-12-20', '2026-12-21')]], ['closures.0.ends_on']],
    'closed days too long' => [['closures' => [closedDays('2027-01-01', '2027-01-31')]], ['closures.0.ends_on']],
    'closed days overlap' => [['closures' => [closedDays('2027-01-01', '2027-01-05'), closedDays('2027-01-05')]], ['closures.1.starts_on']],
    'not lists' => [['hours' => 'all', 'closures' => 'none'], ['hours', 'closures']],
]);

it('asks for every field, so an old app can not empty one by mistake', function (): void {
    expect(array_keys(storeErrors(vendorPortal($this->vendor)->postJson(locationPath(), []))))
        ->toContain('name', 'latitude', 'radius_km', 'delivery_minutes', 'hours', 'closures', 'landmark');
});

it('keeps names unique within the vendor and allows 20 locations', function (): void {
    VendorLocation::factory()->create(['name' => 'Jayanagar']);
    VendorLocation::factory()->create(['vendor_id' => $this->vendor->id, 'name' => 'Koramangala']);
    $owner = vendorPortal($this->vendor);

    // Another vendor may use the same name.
    $owner->postJson(locationPath(), locationForm())->assertCreated();
    expect(storeErrors($owner->postJson(locationPath(), locationForm(['name' => 'KORAMANGALA']))))
        ->toBe(['name' => 'You already have a location with this name.']);

    VendorLocation::factory()->count(18)->create(['vendor_id' => $this->vendor->id]);
    $owner->postJson(locationPath(), locationForm(['name' => 'Number 21']))->assertStatus(409)->assertJsonPath('code', 'LOCATION_LIMIT_REACHED');
    $owner->getJson(locationPath())->assertOk()->assertJsonCount(20, 'data')->assertJsonPath('meta.limit', 20);
});

// ---------- who may do what

it('hides the locations of another vendor on every route', function (): void {
    $theirs = VendorLocation::factory()->open()->create(['name' => 'Theirs']);
    $before = $theirs->fresh()->getAttributes();
    $owner = vendorPortal($this->vendor);

    $owner->getJson(locationPath())->assertOk()->assertJsonPath('data', []);
    $owner->getJson(locationPath($theirs))->assertNotFound();
    $owner->patchJson(locationPath($theirs), locationForm(['version' => 1]))->assertNotFound();
    $owner->postJson(locationPath($theirs, 'switch-on'))->assertNotFound();
    $owner->postJson(locationPath($theirs, 'switch-off'))->assertNotFound();
    $owner->deleteJson(locationPath($theirs))->assertNotFound();
    $owner->getJson(locationPath('not-an-id'))->assertNotFound();

    expect($theirs->fresh()->getAttributes())->toBe($before)->and(AuditEntry::query()->where('action', 'like', 'vendor_location.%')->count())->toBe(0);
});

it('lets a manager see and switch, and a packer nothing', function (): void {
    $location = VendorLocation::factory()->closed()->create(['vendor_id' => $this->vendor->id]);

    $manager = vendorPortal($this->vendor, 'manager', 'Imran Khan');
    $manager->getJson(locationPath())->assertOk()->assertJsonPath('data.0.contact_phone', '+919700000554');
    $manager->getJson(locationPath($location))->assertOk();
    $manager->postJson(locationPath($location, 'switch-on'))->assertOk();
    $manager->postJson(locationPath(), locationForm())->assertForbidden();
    $manager->patchJson(locationPath($location), locationForm(['version' => 1]))->assertForbidden();
    $manager->deleteJson(locationPath($location))->assertForbidden();

    $packer = vendorPortal($this->vendor, 'packer');
    $packer->getJson(locationPath())->assertForbidden();
    $packer->postJson(locationPath($location, 'switch-off'))->assertForbidden();
    app('auth')->forgetGuards();
    $packer->withoutToken()->getJson(locationPath())->assertUnauthorized();
});

// ---------- change

it('changes everything in one save, with history and audit', function (): void {
    $location = VendorLocation::factory()->open()->create(['vendor_id' => $this->vendor->id, 'name' => 'Old']);

    vendorPortal($this->vendor)->patchJson(locationPath($location), locationForm([
        'name' => 'New', 'latitude' => 12.93, 'radius_km' => 3, 'delivery_minutes' => 60, 'hours' => locationWeek('08:00'),
        'closures' => [closedDays('2027-01-26')], 'version' => 1,
    ]))->assertOk()
        ->assertJsonPath('data.name', 'New')
        ->assertJsonPath('data.latitude', 12.93)
        ->assertJsonPath('data.delivery_minutes', 60)
        ->assertJsonPath('data.hours.0.opens_at', '08:00')
        ->assertJsonPath('data.closures.0.name', 'Diwali')
        // The switch is not part of the form.
        ->assertJsonPath('data.status', 'open')
        ->assertJsonPath('data.version', 2);

    $event = VendorEvent::query()->sole();
    expect($event->location_name)->toBe('New')
        ->and($event->changed_fields)->toBe(['name', 'latitude', 'delivery_minutes', 'hours', 'closures']);
    $audit = AuditEntry::query()->where('action', 'vendor_location.updated')->sole();
    expect($audit->city_id)->toBe($this->city->id);
    storeStaff('admin')->getJson(vendorPath($this->vendor))->assertJsonPath('data.history.0.type', 'location_edited')
        ->assertJsonPath('data.history.0.location_name', 'New')->assertJsonPath('data.history.0.by_vendor', true);
});

it('refuses an old version and does nothing when nothing changed', function (): void {
    $location = VendorLocation::factory()->create(['vendor_id' => $this->vendor->id, 'name' => 'Jayanagar']);
    $owner = vendorPortal($this->vendor);

    $owner->patchJson(locationPath($location), locationForm(['version' => 1]))->assertOk()->assertJsonPath('data.version', 1);
    expect(VendorEvent::query()->count())->toBe(0);
    $owner->patchJson(locationPath($location), locationForm(['landmark' => 'Park', 'version' => 1]))->assertOk()->assertJsonPath('data.version', 2);
    $owner->patchJson(locationPath($location), locationForm(['version' => 1]))->assertStatus(409)->assertJsonPath('code', 'LOCATION_VERSION_CONFLICT');
    expect(array_keys(storeErrors($owner->patchJson(locationPath($location), locationForm()))))->toBe(['version']);
});

it('keeps hours and area while the location is switched on', function (): void {
    $location = VendorLocation::factory()->open()->create(['vendor_id' => $this->vendor->id]);
    $owner = vendorPortal($this->vendor);

    expect(array_keys(storeErrors($owner->patchJson(locationPath($location), locationForm(['version' => 1])))))->toEqualCanonicalizing(['radius_km', 'hours']);

    $owner->postJson(locationPath($location, 'switch-off'))->assertOk();
    $owner->patchJson(locationPath($location), locationForm(['version' => 1]))->assertOk()->assertJsonPath('data.status', 'setup')->assertJsonPath('data.radius_km', null);
});

it('accepts a saved pin after the city centre moved, but not a new one', function (): void {
    $location = VendorLocation::factory()->create(['vendor_id' => $this->vendor->id]);
    $this->city->update(['latitude' => 19.07, 'longitude' => 72.87]);
    $owner = vendorPortal($this->vendor);

    $owner->patchJson(locationPath($location), locationForm(['landmark' => 'Park', 'version' => 1]))->assertOk();
    expect(storeErrors($owner->patchJson(locationPath($location), locationForm(['latitude' => 12.93, 'version' => 2]))))
        ->toBe(['latitude' => 'This pin is not in Bengaluru. All your locations must be in the city you registered.']);
});

it('makes the closed days equal to the list and leaves past ones', function (): void {
    $location = VendorLocation::factory()->closed()->create(['vendor_id' => $this->vendor->id]);
    $add = fn (string $from, string $to, string $name) => VendorLocationClosure::query()->create(['location_id' => $location->id, 'name' => $name, 'starts_on' => $from, 'ends_on' => $to]);
    $past = $add('2026-12-01', '2026-12-02', 'Past');
    $running = $add('2026-12-20', '2026-12-24', 'Stock check');
    $gone = $add('2027-01-26', '2027-01-26', 'Republic Day');
    $form = fn (array $closures, int $version): array => locationForm([...locationDelivery(), 'closures' => $closures, 'version' => $version]);
    $owner = vendorPortal($this->vendor);

    $owner->patchJson(locationPath($location), $form([closedDays('2026-12-20', '2026-12-22', 'Stock check'), closedDays('2027-03-01')], 1))->assertOk()
        ->assertJsonPath('data.closures.*.starts_on', ['2026-12-20', '2027-03-01'])
        ->assertJsonPath('data.now.closure_name', 'Stock check')
        ->assertJsonPath('data.now.within_hours', false);

    expect($running->fresh()->ends_on->toDateString())->toBe('2026-12-22')
        ->and($gone->fresh())->toBeNull()
        ->and($past->fresh())->not->toBeNull();

    // A running one can't start on another day of the past.
    expect(array_keys(storeErrors($owner->patchJson(locationPath($location), $form([closedDays('2026-12-19', '2026-12-22')], 2)))))->toBe(['closures.0.starts_on']);
});

// ---------- switch

it('switches a location on and off, twice without an error', function (): void {
    $location = VendorLocation::factory()->closed()->create(['vendor_id' => $this->vendor->id]);
    $owner = vendorPortal($this->vendor);

    $owner->postJson(locationPath($location, 'switch-on'))->assertOk()->assertJsonPath('data.status', 'open')
        ->assertJsonPath('data.switched', ['at' => '2026-12-22T04:30:00+00:00', 'by_name' => 'Kavya Shetty', 'by_me' => true])
        ->assertJsonPath('data.version', 1);
    $owner->postJson(locationPath($location, 'switch-on'))->assertOk();
    vendorPortal($this->vendor, 'manager', 'Imran Khan')->getJson(locationPath($location))->assertJsonPath('data.switched.by_me', false);
    test()->postJson(locationPath($location, 'switch-off'))->assertOk()->assertJsonPath('data.status', 'closed')->assertJsonPath('data.switched.by_name', 'Imran Khan');

    expect(AuditEntry::query()->where('action', 'like', 'vendor_location.%')->orderBy('id')->pluck('action')->all())
        ->toBe(['vendor_location.switched_on', 'vendor_location.switched_off']);
});

it('switches on only after setup', function (): void {
    $location = VendorLocation::factory()->closed()->create(['vendor_id' => $this->vendor->id, 'opening_hours' => null]);

    vendorPortal($this->vendor)->postJson(locationPath($location, 'switch-on'))->assertStatus(409)->assertJsonPath('code', 'LOCATION_NOT_READY');
    expect($location->fresh()->switched_on)->toBeFalse();
});

// ---------- remove

it('removes a location that is switched off and has no open orders', function (): void {
    $location = VendorLocation::factory()->open()->create(['vendor_id' => $this->vendor->id, 'name' => 'Jayanagar']);
    VendorLocationClosure::query()->create(['location_id' => $location->id, ...closedDays('2027-01-26')]);
    vendorHasOpenOrders(3, [$location->id => 3]);
    $owner = vendorPortal($this->vendor);

    $owner->getJson(locationPath())->assertJsonPath('data.0.open_orders', 3);
    $owner->deleteJson(locationPath($location))->assertStatus(409)->assertJsonPath('code', 'LOCATION_SWITCHED_ON');
    $owner->postJson(locationPath($location, 'switch-off'))->assertOk();
    $owner->deleteJson(locationPath($location))->assertStatus(409)->assertJsonPath('code', 'LOCATION_HAS_OPEN_ORDERS')->assertJsonPath('open_orders', 3);

    vendorHasOpenOrders(0);
    $owner->deleteJson(locationPath($location))->assertNoContent();
    $owner->deleteJson(locationPath($location))->assertNotFound();
    expect(VendorLocationClosure::query()->count())->toBe(0)
        ->and(VendorEvent::query()->sole()->location_name)->toBe('Jayanagar')
        ->and(AuditEntry::query()->where('action', 'vendor_location.removed')->count())->toBe(1);
});

// ---------- stock in our dark stores

it('takes only address, contact and pin when the stock is in our dark stores', function (): void {
    $this->vendor->update(['delivery_mode' => DeliveryMode::DarkStoreStock]);
    // Saved before the mode changed: not shown, not lost.
    $location = VendorLocation::factory()->closed()->create(['vendor_id' => $this->vendor->id, 'switched_on' => true, 'name' => 'Jayanagar']);
    $owner = vendorPortal($this->vendor);

    $owner->getJson(locationPath($location))->assertJsonPath('data.status', null)->assertJsonPath('data.radius_km', null)->assertJsonPath('data.hours', null);
    $owner->patchJson(locationPath($location), locationForm(['landmark' => 'Park', 'version' => 1]))->assertOk()->assertJsonPath('data.landmark', 'Park');
    expect($location->fresh()->radius_km)->toBe(3.0)
        ->and(array_keys(storeErrors($owner->postJson(locationPath(), locationForm(['name' => 'Two', ...locationDelivery()])))))->toBe(['radius_km']);
    $owner->postJson(locationPath($location, 'switch-off'))->assertStatus(409)->assertJsonPath('code', 'LOCATION_TAKES_NO_ORDERS');
    $owner->deleteJson(locationPath($location))->assertNoContent();
});

it('switches all locations off when our staff move the stock to our dark stores', function (): void {
    $location = VendorLocation::factory()->open()->create(['vendor_id' => $this->vendor->id]);
    $staff = storeStaff('admin');
    $staff->patchJson(vendorPath($this->vendor), vendorForm($this->vendor, ['delivery_mode' => 'dark_store_stock']))->assertOk();
    $staff->patchJson(vendorPath($this->vendor), vendorForm($this->vendor, ['delivery_mode' => 'own_delivery']))->assertOk();

    vendorPortal($this->vendor)->getJson(locationPath($location))->assertJsonPath('data.status', 'closed')
        ->assertJsonPath('data.switched.by_name', null)->assertJsonPath('data.radius_km', 3);
});
