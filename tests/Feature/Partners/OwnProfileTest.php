<?php

declare(strict_types=1);

use App\Modules\Identity\Domain\Models\AuditEntry;
use App\Modules\Partners\Domain\Enums\DeliveryMode;
use App\Modules\Partners\Domain\Enums\ProductGroup;
use App\Modules\Partners\Domain\Models\Vendor;
use App\Modules\Partners\Domain\Models\VendorEvent;
use App\Modules\Partners\Domain\Models\VendorLocation;
use App\Modules\Stores\Domain\Models\City;
use Illuminate\Foundation\Testing\RefreshDatabase;

require_once __DIR__.'/../../Support/partners.php';

uses(RefreshDatabase::class);

const PROFILE = '/vendor/v1/partners/profile';

/** @return array<string, mixed> */
function profileForm(array $changes = []): array
{
    return [...['shop_name' => 'Shetty Fresh', 'contact_phone' => '080 0000 0099', 'contact_email' => 'Shop@Example.com', 'version' => 1], ...$changes];
}

it('shows the owner the whole profile, with a masked bank account', function (): void {
    $city = City::factory()->create(['name' => 'Bengaluru']);
    $vendor = Vendor::factory()->create(['city_id' => $city->id, 'shop_name' => 'Shetty Fresh', 'fssai_valid_until' => now()->addDays(10)->toDateString()]);

    $response = vendorPortal($vendor)->getJson(PROFILE)->assertOk()
        ->assertJsonPath('data.id', $vendor->id)
        ->assertJsonPath('data.number', $vendor->displayNumber())
        ->assertJsonPath('data.shop', ['name' => 'Shetty Fresh', 'phone' => '+918000000012', 'email' => 'hello@example.com'])
        ->assertJsonPath('data.business.city.name', 'Bengaluru')
        ->assertJsonPath('data.business.gstin', $vendor->gstin)
        ->assertJsonPath('data.fssai_licence.number', '11225999000456')
        ->assertJsonPath('data.drug_licence', null)
        ->assertJsonPath('data.owner.name', 'Kavya Shetty')
        ->assertJsonPath('data.bank_account.ifsc', 'TEST0000000')
        ->assertJsonPath('data.setup', ['password_set' => true, 'location_ready' => false])
        ->assertJsonPath('data.version', 1);

    expect($response->json('data.fssai_licence.status'))->toBeString()
        ->and($response->json('data.bank_account.account_number'))->toEndWith('7788')
        ->and($response->getContent())->not->toContain('000012347788');
});

it('hides owner and bank details from a manager, and everything from a packer', function (): void {
    $vendor = Vendor::factory()->create();

    vendorPortal($vendor, 'manager')->getJson(PROFILE)->assertOk()
        ->assertJsonPath('data.owner', null)->assertJsonPath('data.bank_account', null)->assertJsonPath('data.shop.name', $vendor->shop_name);
    test()->patchJson(PROFILE, profileForm())->assertForbidden();
    vendorPortal($vendor, 'packer')->getJson(PROFILE)->assertForbidden();
    app('auth')->forgetGuards();
    test()->withoutToken()->getJson(PROFILE)->assertUnauthorized();
});

it('changes the shop details, with history and audit', function (): void {
    $vendor = Vendor::factory()->create(['shop_name' => 'Old name']);
    $other = Vendor::factory()->create(['city_id' => $vendor->city_id]);

    vendorPortal($vendor)->patchJson(PROFILE, profileForm(['shop_name' => '  Shetty   Fresh ']))->assertOk()
        ->assertJsonPath('data.shop', ['name' => 'Shetty Fresh', 'phone' => '+918000000099', 'email' => 'shop@example.com'])
        ->assertJsonPath('data.version', 2);

    $event = VendorEvent::query()->sole();
    $audit = AuditEntry::query()->where('action', 'vendor.updated')->sole();
    expect($event->by_name)->toBe('Kavya Shetty')
        ->and($event->staff_id)->toBeNull()
        ->and($event->changed_fields)->toBe(['shop_name', 'contact_phone', 'contact_email'])
        ->and($audit->subject_id)->toBe($vendor->id)
        ->and($other->refresh()->version)->toBe(1);

    storeStaff('admin')->getJson(vendorPath($vendor))->assertJsonPath('data.history.0.by_vendor', true)
        ->assertJsonPath('data.history.0.by_name', 'Kavya Shetty');
});

it('refuses an old version, a taken name and wrong values, and ignores fields of our staff', function (): void {
    $vendor = Vendor::factory()->create();
    Vendor::factory()->create(['city_id' => $vendor->city_id, 'shop_name' => 'City Greens']);
    $owner = vendorPortal($vendor);

    $owner->patchJson(PROFILE, profileForm(['version' => 9]))->assertStatus(409)->assertJsonPath('code', 'VENDOR_VERSION_CONFLICT');
    expect(storeErrors($owner->patchJson(PROFILE, profileForm(['shop_name' => 'city greens']))))
        ->toBe(['shop_name' => 'Another shop in your city already uses this name.'])
        ->and(array_keys(storeErrors($owner->patchJson(PROFILE, ['shop_name' => 'x', 'contact_phone' => '12', 'contact_email' => 'no']))))
        ->toEqualCanonicalizing(['shop_name', 'contact_phone', 'contact_email', 'version']);

    $owner->patchJson(PROFILE, profileForm(['pan' => 'AAAAA0000A', 'sells' => ['basic_medicines'], 'delivery_mode' => 'dark_store_stock']))->assertOk();
    $saved = $vendor->fresh();
    expect($saved->pan)->toBe($vendor->pan)->and($saved->sells)->toBe([ProductGroup::Grocery, ProductGroup::Dairy])
        ->and($saved->delivery_mode)->toBe(DeliveryMode::OwnDelivery);

    // Saving the same again changes nothing.
    $owner->patchJson(PROFILE, profileForm(['version' => 2]))->assertOk()->assertJsonPath('data.version', 2);
});

it('counts a location as ready once it has hours and an area', function (): void {
    $vendor = Vendor::factory()->create();
    VendorLocation::factory()->create(['vendor_id' => $vendor->id]);
    $owner = vendorPortal($vendor);
    $owner->getJson(PROFILE)->assertJsonPath('data.setup.location_ready', false);

    VendorLocation::factory()->closed()->create(['vendor_id' => $vendor->id]);
    $owner->getJson(PROFILE)->assertJsonPath('data.setup.location_ready', true);
});
