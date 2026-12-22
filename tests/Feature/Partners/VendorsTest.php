<?php

declare(strict_types=1);

use App\Modules\Identity\Domain\Enums\VendorUserStatus;
use App\Modules\Identity\Domain\Models\AuditEntry;
use App\Modules\Identity\Domain\Models\VendorPasswordReset;
use App\Modules\Identity\Domain\Models\VendorUser;
use App\Modules\Notifications\Contracts\SmsSender;
use App\Modules\Partners\Application\Vendors\VendorException;
use App\Modules\Partners\Contracts\CountsOpenVendorOrders;
use App\Modules\Partners\Domain\Enums\DeliveryMode;
use App\Modules\Partners\Domain\Enums\ProductGroup;
use App\Modules\Partners\Domain\Enums\VendorStatus;
use App\Modules\Partners\Domain\Models\Vendor;
use App\Modules\Partners\Domain\Models\VendorEvent;
use App\Modules\Partners\Domain\Models\VendorLocation;
use App\Modules\Partners\Infrastructure\Notifications\VendorNoticeMail;
use App\Modules\Stores\Domain\Models\City;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;
use Tests\Fakes\FakeSmsSender;

require_once __DIR__.'/../../Support/partners.php';

uses(RefreshDatabase::class);

beforeEach(function (): void {
    Notification::fake();
    $this->sms = new FakeSmsSender;
    $this->app->instance(SmsSender::class, $this->sms);
});

/** Orders module stand-in. */
function vendorHasOpenOrders(int $count): void
{
    app()->instance(CountsOpenVendorOrders::class, new class($count) implements CountsOpenVendorOrders
    {
        public function __construct(private int $count) {}

        public function forVendor(string $vendorId): int
        {
            return $this->count;
        }
    });
}

// ---------- list

it('lists vendors A to Z with city, location counts and what needs attention', function (): void {
    $city = City::factory()->create(['name' => 'Pune']);
    $fine = Vendor::factory()->create(['shop_name' => 'annapurna', 'city_id' => $city->id]);
    VendorLocation::factory()->open()->create(['vendor_id' => $fine->id]);
    $some = Vendor::factory()->create(['shop_name' => 'City Greens']);
    VendorLocation::factory()->open()->create(['vendor_id' => $some->id]);
    VendorLocation::factory()->closed()->create(['vendor_id' => $some->id]);
    // Switched on once, but without a radius it is in Setup.
    $none = Vendor::factory()->create(['shop_name' => 'Quick Basket']);
    VendorLocation::factory()->create(['vendor_id' => $none->id, 'switched_on' => true]);
    Vendor::factory()->create(['shop_name' => 'Sri Lakshmi']);
    $stock = Vendor::factory()->create(['shop_name' => 'Zed', 'delivery_mode' => DeliveryMode::DarkStoreStock]);
    VendorLocation::factory()->create(['vendor_id' => $stock->id]);

    storeStaff('admin')->getJson('/admin/v1/partners/vendors')->assertOk()
        ->assertJsonPath('data.*.shop_name', ['annapurna', 'City Greens', 'Quick Basket', 'Sri Lakshmi', 'Zed'])
        ->assertJsonPath('data.*.attention', [null, 'some_locations_not_open', 'no_location_open', 'no_location', null])
        ->assertJsonPath('data.*.locations', [['total' => 1, 'open' => 1], ['total' => 2, 'open' => 1], ['total' => 1, 'open' => 0], ['total' => 0, 'open' => 0], ['total' => 1, 'open' => 0]])
        ->assertJsonPath('data.0.number', $fine->displayNumber())
        ->assertJsonPath('data.0.city', ['id' => $city->id, 'name' => 'Pune'])
        ->assertJsonPath('data.0.suspension', null)
        ->assertJsonPath('meta.total', 5);
});

it('puts a suspension and a licence before the locations', function (): void {
    $today = now('Asia/Kolkata');
    Vendor::factory()->create(['shop_name' => 'A ended', 'fssai_valid_until' => $today->copy()->subDay()->toDateString()]);
    Vendor::factory()->create(['shop_name' => 'B last day', 'fssai_valid_until' => $today->toDateString()]);
    Vendor::factory()->create(['shop_name' => 'C 30 days', 'fssai_valid_until' => $today->copy()->addDays(30)->toDateString()]);
    Vendor::factory()->create(['shop_name' => 'D 31 days', 'fssai_valid_until' => $today->copy()->addDays(31)->toDateString()]);
    // The drug licence counts only for a vendor that sells medicines, the FSSAI licence only for food.
    Vendor::factory()->create(['shop_name' => 'E medicines', 'sells' => [ProductGroup::BasicMedicines],
        'fssai_valid_until' => $today->copy()->subDay()->toDateString(), 'drug_licence_valid_until' => $today->copy()->addDays(5)->toDateString()]);
    $suspended = Vendor::factory()->create(['shop_name' => 'F suspended', 'fssai_valid_until' => $today->copy()->subDay()->toDateString()]);
    storeStaff('admin')->postJson(vendorPath($suspended, 'suspend'), ['reason' => 'licence_expired'])->assertOk();

    storeStaff('admin')->getJson('/admin/v1/partners/vendors')->assertOk()
        ->assertJsonPath('data.*.attention', ['licence_ended', 'licence_ending', 'licence_ending', 'no_location', 'licence_ending', 'suspended'])
        ->assertJsonPath('data.4.licence_ends_on', $today->copy()->addDays(5)->toDateString())
        ->assertJsonPath('data.5.suspension.reason', 'licence_expired')
        ->assertJsonPath('data.5.suspension.by_name', 'Ravi Kumar');
});

it('searches, filters and sorts', function (): void {
    $a = Vendor::factory()->create(['shop_name' => 'Jayanagar Fresh', 'legal_name' => 'Shetty LLP', 'approved_at' => now()->subDays(9)]);
    $b = Vendor::factory()->create(['shop_name' => 'Mehta Medicals', 'legal_name' => 'Mehta and Sons', 'delivery_mode' => DeliveryMode::CompanyDelivery,
        'status' => VendorStatus::Suspended, 'approved_at' => now()->subDays(2)]);
    VendorLocation::factory()->count(2)->create(['vendor_id' => $b->id]);
    VendorUser::factory()->owner()->forVendor($b->id)->create(['phone' => '+919800000210']);
    VendorUser::factory()->forVendor($a->id)->create(['phone' => '+919800000211']);
    $ids = fn (string $query): array => storeStaff('admin')->getJson('/admin/v1/partners/vendors?'.$query)->assertOk()->json('data.*.id');

    expect($ids('search=FRESH'))->toBe([$a->id])
        ->and($ids('search=and sons'))->toBe([$b->id])
        ->and($ids('search='.$b->displayNumber()))->toBe([$b->id])
        ->and($ids('search=98000 00210'))->toBe([$b->id])
        // Part of a mobile, or the mobile of someone who is not the owner, finds nothing.
        ->and($ids('search=9800000'))->toBe([])
        ->and($ids('search=9800000211'))->toBe([])
        ->and($ids('search=%25'))->toBe([])
        ->and($ids('city_id='.strtoupper($a->city_id)))->toBe([$a->id])
        ->and($ids('delivery_mode=company_delivery'))->toBe([$b->id])
        ->and($ids('status=active'))->toBe([$a->id])
        ->and($ids('direction=desc'))->toBe([$b->id, $a->id])
        ->and($ids('sort=locations'))->toBe([$a->id, $b->id])
        ->and($ids('sort=joined&direction=desc'))->toBe([$b->id, $a->id]);

    storeErrors(storeStaff('admin')->getJson('/admin/v1/partners/vendors?status=deleted'));
});

// ---------- scope and permissions

it('shows a city head only the vendors of their own city, on every endpoint', function (): void {
    $mine = Vendor::factory()->create();
    $other = Vendor::factory()->create(['shop_name' => 'Other city']);
    VendorUser::factory()->owner()->forVendor($other->id)->create(['phone' => '+919800000210']);
    $head = storeStaff('city_head', 'city', [$mine->city_id]);

    $head->getJson('/admin/v1/partners/vendors')->assertOk()->assertJsonPath('data.*.id', [$mine->id]);
    $head->getJson('/admin/v1/partners/vendors?search=9800000210')->assertOk()->assertJsonPath('data', []);
    $head->getJson('/admin/v1/partners/vendors?city_id='.$other->city_id)->assertOk()->assertJsonPath('data', []);
    $head->getJson(vendorPath($mine))->assertOk();

    foreach (['', 'staff', 'locations'] as $page) {
        $head->getJson(vendorPath($other, $page))->assertNotFound();
    }
    $head->patchJson(vendorPath($other), vendorForm($other, ['shop_name' => 'Taken over']))->assertNotFound();
    $head->postJson(vendorPath($other, 'suspend'), ['reason' => 'food_safety'])->assertNotFound();
    $head->postJson(vendorPath($other, 'reactivate'))->assertNotFound();
    $head->postJson(vendorPath($other, 'resend-owner-invite'))->assertNotFound();
    expect($other->refresh()->status)->toBe(VendorStatus::Active)->and($other->shop_name)->toBe('Other city');
});

it('needs the permission of each action', function (): void {
    $vendor = Vendor::factory()->create();
    $this->getJson('/admin/v1/partners/vendors')->assertUnauthorized();

    $viewer = storeStaff(['partners.vendors.view']);
    $viewer->getJson(vendorPath($vendor))->assertOk();
    $viewer->getJson(vendorPath($vendor, 'staff'))->assertOk();
    $viewer->getJson(vendorPath($vendor, 'locations'))->assertForbidden();
    $viewer->patchJson(vendorPath($vendor), vendorForm($vendor))->assertForbidden();
    foreach (['suspend', 'reactivate', 'resend-owner-invite', 'reveal-bank-account'] as $action) {
        $viewer->postJson(vendorPath($vendor, $action), ['reason' => 'food_safety'])->assertForbidden();
    }

    // Edit does not include suspend.
    storeStaff(['partners.vendors.view', 'partners.vendors.edit'])->postJson(vendorPath($vendor, 'suspend'), ['reason' => 'food_safety'])->assertForbidden();
    storeStaff('admin')->getJson('/admin/v1/partners/vendors/'.strtolower((string) Str::ulid()))->assertNotFound();
});

// ---------- vendor page

it('shows everything about a vendor to people who check applications, and logs it', function (): void {
    $vendor = Vendor::factory()->create(['gstin' => '29PQRSX5678K1Z2', 'pan' => 'PQRSX5678K']);
    VendorLocation::factory()->closed()->create(['vendor_id' => $vendor->id]);
    VendorUser::factory()->owner()->forVendor($vendor->id)->create(['name' => 'Kavya Shetty', 'phone' => '+919800000210', 'email' => 'kavya@example.com', 'last_login_at' => null]);
    vendorHasOpenOrders(2);

    storeStaff('admin')->getJson(vendorPath($vendor))->assertOk()
        ->assertJsonPath('data.number', $vendor->displayNumber())
        ->assertJsonPath('data.private_masked', false)
        ->assertJsonPath('data.business.gstin', '29PQRSX5678K1Z2')
        ->assertJsonPath('data.owner.phone', '+919800000210')
        ->assertJsonPath('data.owner.status', 'active')
        ->assertJsonPath('data.contact', ['phone' => '+918000000012', 'email' => 'hello@example.com'])
        ->assertJsonPath('data.bank_account.account_number', '••••••••7788')
        ->assertJsonPath('data.setup', ['owner_signed_in' => false, 'location_ready' => true])
        ->assertJsonPath('data.locations', ['total' => 1, 'open' => 0])
        ->assertJsonPath('data.application.number', $vendor->application->displayNumber())
        ->assertJsonPath('data.open_orders', 2)
        ->assertJsonPath('data.history', [])
        ->assertJsonPath('data.version', 1);

    expect(AuditEntry::query()->where('action', 'vendor.viewed')->sole()->city_id)->toBe($vendor->city_id);
});

it('masks private details for a city head', function (): void {
    $vendor = Vendor::factory()->create(['gstin' => '29PQRSX5678K1Z2', 'pan' => 'PQRSX5678K']);
    VendorUser::factory()->owner()->forVendor($vendor->id)->create(['phone' => '+919800000210', 'email' => 'kavya@example.com']);
    $head = storeStaff('city_head', 'city', [$vendor->city_id]);

    $response = $head->getJson(vendorPath($vendor))->assertOk()
        ->assertJsonPath('data.private_masked', true)
        ->assertJsonPath('data.business.gstin', '•••••••••••K1Z2')
        ->assertJsonPath('data.owner.phone', '+91 98••• ••210')
        ->assertJsonPath('data.owner.email', 'k••••@example.com')
        ->assertJsonPath('data.bank_account.ifsc', '•••••••0000');
    foreach (['29PQRSX5678K1Z2', 'PQRSX5678K', '11225999000456', '000012347788', '9800000210', 'Shetty Fresh Foods LLP","account'] as $private) {
        expect($response->getContent())->not->toContain($private);
    }

    $head->postJson(vendorPath($vendor, 'reveal-bank-account'))->assertForbidden();
    expect(AuditEntry::query()->where('action', 'vendor.viewed')->exists())->toBeFalse();
});

it('shows the full account number on request and logs it without the number', function (): void {
    $vendor = Vendor::factory()->create();

    storeStaff('admin')->postJson(vendorPath($vendor, 'reveal-bank-account'))->assertOk()->assertJsonPath('data.account_number', '000012347788');
    expect(json_encode(AuditEntry::query()->where('action', 'vendor.bank_account_shown')->sole()->getAttributes()))->not->toContain('000012347788');
});

// ---------- edit

it('changes the fields of the form, with history and audit', function (): void {
    $vendor = Vendor::factory()->create(['shop_name' => 'Jayanagar Fresh', 'fssai_number' => '11225999000456']);

    storeStaff('city_head', 'city', [$vendor->city_id])->patchJson(vendorPath($vendor), vendorForm($vendor, [
        'shop_name' => '  Jayanagar   Fresh Mart ', 'contact_phone' => '080 4000 0099', 'contact_email' => 'Shop@Example.com',
        'sells' => ['frozen', 'grocery'],
        // Not part of the form: ignored.
        'legal_name' => 'Someone Else', 'gstin' => '29AAAAA0000A1Z5', 'status' => 'suspended', 'city_id' => (string) Str::ulid(),
    ]))->assertOk()
        ->assertJsonPath('data.business.shop_name', 'Jayanagar Fresh Mart')
        ->assertJsonPath('data.business.sells', ['grocery', 'frozen'])
        ->assertJsonPath('data.business.legal_name', 'Shetty Fresh Foods LLP')
        ->assertJsonPath('data.contact', ['phone' => '+918040000099', 'email' => 'shop@example.com'])
        ->assertJsonPath('data.status', 'active')
        ->assertJsonPath('data.version', 2)
        ->assertJsonPath('data.history.0.type', 'edited')
        ->assertJsonPath('data.history.0.by_name', 'Ravi Kumar')
        ->assertJsonPath('data.history.0.changed_fields', ['shop_name', 'sells', 'contact_phone', 'contact_email']);

    $changes = AuditEntry::query()->where('action', 'vendor.updated')->sole()->changes;
    expect($changes['shop_name'])->toEqual(['from' => 'Jayanagar Fresh', 'to' => 'Jayanagar Fresh Mart'])
        ->and($changes)->not->toHaveKey('delivery_mode')
        ->and($vendor->refresh()->gstin)->not->toBe('29AAAAA0000A1Z5')
        ->and($this->sms->sent)->toBe([]);
});

it('saves nothing when nothing changed', function (): void {
    $vendor = Vendor::factory()->create();

    storeStaff('admin')->patchJson(vendorPath($vendor), vendorForm($vendor, ['sells' => ['dairy', 'grocery']]))->assertOk()->assertJsonPath('data.version', 1);
    expect(VendorEvent::query()->count())->toBe(0)->and(AuditEntry::query()->where('action', 'vendor.updated')->exists())->toBeFalse();
});

it('checks every field', function (): void {
    $vendor = Vendor::factory()->create();
    $admin = storeStaff('admin');

    expect(storeErrors($admin->patchJson(vendorPath($vendor), [
        'shop_name' => 'J', 'sells' => [], 'contact_phone' => '80000', 'contact_email' => 'hello@', 'delivery_mode' => 'drone', 'version' => 1,
    ])))->toMatchArray([
        'shop_name' => 'Enter 2 to 60 letters.', 'sells' => 'Pick at least one.', 'contact_phone' => 'Enter a 10 digit number.',
        'contact_email' => 'Enter a full email address.', 'delivery_mode' => 'Pick how the orders are delivered.',
    ]);
    expect(array_keys(storeErrors($admin->patchJson(vendorPath($vendor), []))))
        ->toEqualCanonicalizing(['shop_name', 'sells', 'contact_phone', 'contact_email', 'delivery_mode', 'version']);
    storeErrors($admin->patchJson(vendorPath($vendor), vendorForm($vendor, ['sells' => ['grocery', 'grocery']])));
    storeErrors($admin->patchJson(vendorPath($vendor), vendorForm($vendor, ['sells' => [['grocery']]])));
});

it('keeps a shop name unique in its city, ignoring case', function (): void {
    $city = City::factory()->create();
    Vendor::factory()->create(['shop_name' => 'Daily Needs Corner', 'city_id' => $city->id]);
    $same = Vendor::factory()->create(['shop_name' => 'daily needs corner', 'city_id' => $city->id]);
    $vendor = Vendor::factory()->create(['city_id' => $city->id]);
    $elsewhere = Vendor::factory()->create();
    $admin = storeStaff('admin');

    expect(storeErrors($admin->patchJson(vendorPath($vendor), vendorForm($vendor, ['shop_name' => 'DAILY needs corner']))))
        ->toBe(['shop_name' => 'This city already has a vendor with this name.']);
    $admin->patchJson(vendorPath($elsewhere), vendorForm($elsewhere, ['shop_name' => 'Daily Needs Corner']))->assertOk();
    // Approved with a name that was taken already: it can still change its other fields.
    $admin->patchJson(vendorPath($same), vendorForm($same, ['contact_email' => 'new@example.com']))->assertOk();
});

it('lets a vendor sell medicines or food only with a valid licence on file', function (): void {
    $food = Vendor::factory()->create();
    $medicines = Vendor::factory()->create(['sells' => [ProductGroup::BasicMedicines], 'fssai_number' => null, 'fssai_valid_until' => null,
        'drug_licence_number' => 'KA-TEST-000123', 'drug_licence_valid_until' => now()->subDay()->subDay()->toDateString()]);
    $admin = storeStaff('admin');
    $withMedicines = ['sells' => ['grocery', 'dairy', 'basic_medicines']];

    expect(storeErrors($admin->patchJson(vendorPath($food), vendorForm($food, $withMedicines))))
        ->toBe(['sells' => 'Basic medicines need a valid drug licence. This vendor has none on file.']);
    expect(storeErrors($admin->patchJson(vendorPath($medicines), vendorForm($medicines, ['sells' => ['basic_medicines', 'dairy']]))))
        ->toBe(['sells' => 'Food needs a valid FSSAI licence. This vendor has none on file.']);
    // Sold already: the ended licence does not block other changes.
    $admin->patchJson(vendorPath($medicines), vendorForm($medicines, ['shop_name' => 'Mehta Medicals']))->assertOk();

    $food->update(['drug_licence_number' => 'KA-TEST-000999', 'drug_licence_valid_until' => now()->subDays(2)->toDateString()]);
    storeErrors($admin->patchJson(vendorPath($food), vendorForm($food, $withMedicines)));
    $food->update(['drug_licence_valid_until' => now()->addYear()->toDateString()]);
    $admin->patchJson(vendorPath($food), vendorForm($food, $withMedicines))->assertOk();
});

it('changes the delivery mode only without open orders, and tells the owner', function (): void {
    $vendor = Vendor::factory()->create(['shop_name' => 'Jayanagar Fresh']);
    VendorUser::factory()->owner()->forVendor($vendor->id)->create(['phone' => '+919800000210', 'email' => 'kavya@example.com']);
    $admin = storeStaff('admin');
    vendorHasOpenOrders(2);

    $admin->patchJson(vendorPath($vendor), vendorForm($vendor, ['delivery_mode' => 'company_delivery']))->assertStatus(409)
        ->assertJsonPath('code', 'VENDOR_HAS_OPEN_ORDERS')
        ->assertJsonPath('detail', "Delivery can't change yet: 2 orders are still open. Try again when they are finished.");
    // Other fields may change while orders are open.
    $admin->patchJson(vendorPath($vendor), vendorForm($vendor, ['contact_email' => 'new@example.com']))->assertOk();
    expect($this->sms->sent)->toBe([]);

    vendorHasOpenOrders(0);
    $admin->patchJson(vendorPath($vendor), vendorForm($vendor, ['delivery_mode' => 'company_delivery']))->assertOk()
        ->assertJsonPath('data.business.delivery_mode', 'company_delivery');
    expect($this->sms->sent)->toBe([['phone' => '+919800000210',
        'message' => 'KiranaMart: delivery for your store Jayanagar Fresh changed to: Company delivery. It starts with your next order.']]);
    Notification::assertSentOnDemandTimes(VendorNoticeMail::class, 1);
});

it('answers 409 when someone else saved first', function (): void {
    $vendor = Vendor::factory()->create();
    $form = vendorForm($vendor, ['shop_name' => 'Second']);
    $admin = storeStaff('admin');
    $admin->patchJson(vendorPath($vendor), vendorForm($vendor, ['shop_name' => 'First']))->assertOk();

    $admin->patchJson(vendorPath($vendor), $form)->assertStatus(409)->assertJsonPath('code', 'VENDOR_VERSION_CONFLICT');
    expect($vendor->refresh()->shop_name)->toBe('First');
});

// ---------- staff and owner invite

it('lists the people of a vendor, owner first, with masked mobiles', function (): void {
    $vendor = Vendor::factory()->create();
    VendorUser::factory()->inactive()->forVendor($vendor->id)->create(['name' => 'Suresh B']);
    VendorUser::factory()->packer()->forVendor($vendor->id)->create(['name' => 'Deepa N', 'phone' => '+919000000318']);
    VendorUser::factory()->owner()->forVendor($vendor->id)->create(['name' => 'Kavya Shetty', 'status' => VendorUserStatus::Invited]);
    VendorUser::factory()->create(['name' => 'Other vendor']);

    $response = storeStaff('admin')->getJson(vendorPath($vendor, 'staff'))->assertOk()
        ->assertJsonPath('data.*.name', ['Kavya Shetty', 'Deepa N', 'Suresh B'])
        ->assertJsonPath('data.*.role', ['owner', 'packer', 'manager'])
        ->assertJsonPath('data.*.status', ['invited', 'active', 'inactive'])
        ->assertJsonPath('data.*.invite_expired', [true, false, false])
        ->assertJsonPath('data.1.phone', '+91 90••• ••318');
    expect($response->getContent())->not->toContain('9000000318');
});

it('sends a new link to an owner who never signed in', function (): void {
    $vendor = Vendor::factory()->create();
    $owner = VendorUser::factory()->owner()->forVendor($vendor->id)->create(['phone' => '+919800000101', 'status' => VendorUserStatus::Invited]);
    $old = VendorPasswordReset::query()->create(['vendor_user_id' => $owner->id, 'token_hash' => hash('sha256', 'old'), 'expires_at' => now()->subHour()]);
    $admin = storeStaff('admin');
    $admin->getJson(vendorPath($vendor))->assertJsonPath('data.owner.invite_expired', true);

    $admin->postJson(vendorPath($vendor, 'resend-owner-invite'))->assertOk()
        ->assertJsonPath('data.owner.status', 'invited')->assertJsonPath('data.owner.invite_expired', false);
    expect($this->sms->sent)->toHaveCount(1)
        ->and($this->sms->sent[0]['phone'])->toBe('+919800000101')
        ->and($this->sms->sent[0]['message'])->toContain('Set your password')
        ->and($old->fresh())->toBeNull()
        ->and(AuditEntry::query()->where('action', 'vendor.owner_invite_resent')->count())->toBe(1);

    // The new link works.
    preg_match('/token=(\w+)/', $this->sms->sent[0]['message'], $match);
    $this->postJson('/vendor/v1/auth/password/reset', ['token' => $match[1], 'password' => 'Fresh-Start-2026', 'password_confirmation' => 'Fresh-Start-2026'])->assertNoContent();

    $admin->postJson(vendorPath($vendor, 'resend-owner-invite'))->assertStatus(409)->assertJsonPath('code', 'VENDOR_OWNER_NOT_INVITED');
    expect($this->sms->sent)->toHaveCount(1);
});

it('sends no link when the vendor is suspended or has no owner', function (): void {
    $vendor = Vendor::factory()->create(['status' => VendorStatus::Suspended]);
    VendorUser::factory()->owner()->forVendor($vendor->id)->create(['status' => VendorUserStatus::Invited]);
    $admin = storeStaff('admin');

    $admin->postJson(vendorPath($vendor, 'resend-owner-invite'))->assertStatus(409)->assertJsonPath('code', 'VENDOR_SUSPENDED');
    $admin->postJson(vendorPath(Vendor::factory()->create(), 'resend-owner-invite'))->assertStatus(409)->assertJsonPath('code', 'VENDOR_OWNER_NOT_INVITED');
    expect($this->sms->sent)->toBe([])->and(VendorException::inviteWhileSuspended()->getStatusCode())->toBe(409);
});
