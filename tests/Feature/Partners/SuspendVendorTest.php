<?php

declare(strict_types=1);

use App\Modules\Identity\Domain\Models\AuditEntry;
use App\Modules\Identity\Domain\Models\VendorSession;
use App\Modules\Identity\Domain\Models\VendorUser;
use App\Modules\Notifications\Contracts\SmsSender;
use App\Modules\Partners\Domain\Enums\VendorStatus;
use App\Modules\Partners\Domain\Models\Vendor;
use App\Modules\Partners\Domain\Models\VendorEvent;
use App\Modules\Partners\Domain\Models\VendorLocation;
use App\Modules\Partners\Infrastructure\Notifications\VendorNoticeMail;
use App\Support\Outbox\OutboxMessage;
use Database\Factories\VendorUserFactory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Testing\TestResponse;
use Tests\Fakes\FakeSmsSender;

require_once __DIR__.'/../../Support/partners.php';

uses(RefreshDatabase::class);

beforeEach(function (): void {
    Notification::fake();
    $this->sms = new FakeSmsSender;
    $this->app->instance(SmsSender::class, $this->sms);

    $this->vendor = Vendor::factory()->create(['shop_name' => 'Jayanagar Fresh']);
    VendorUser::factory()->owner()->forVendor($this->vendor->id)->create(['phone' => '+919800000210', 'email' => 'kavya@example.com']);
    VendorUser::factory()->packer()->forVendor($this->vendor->id)->create(['phone' => '+919000000318']);
});

function vendorLogin(string $mobile): TestResponse
{
    app('auth')->forgetGuards();

    return test()->withoutToken()->postJson('/vendor/v1/auth/login', ['identifier' => $mobile, 'password' => VendorUserFactory::PASSWORD]);
}

function vendorMe(string $token): TestResponse
{
    app('auth')->forgetGuards();

    return test()->withToken($token)->getJson('/vendor/v1/auth/me');
}

it('blocks every login of the vendor at once, and reactivate brings them back', function (): void {
    $owner = vendorLogin('9800000210')->assertOk()->json('data');
    $packer = vendorLogin('9000000318')->assertOk()->json('data');
    $other = Vendor::factory()->create();
    VendorUser::factory()->owner()->forVendor($other->id)->create(['phone' => '+919800000999']);
    $otherToken = vendorLogin('9800000999')->assertOk()->json('data.access_token');
    vendorMe($packer['access_token'])->assertOk();

    storeStaff('admin')->postJson(vendorPath($this->vendor, 'suspend'), ['reason' => 'food_safety'])->assertOk()
        ->assertJsonPath('data.status', 'suspended')
        ->assertJsonPath('data.attention', 'suspended');

    vendorMe($owner['access_token'])->assertUnauthorized();
    vendorMe($packer['access_token'])->assertUnauthorized();
    vendorLogin('9800000210')->assertForbidden()->assertJsonPath('code', 'VENDOR_SUSPENDED');
    vendorLogin('9000000318')->assertForbidden()->assertJsonPath('code', 'VENDOR_SUSPENDED');
    $this->postJson('/vendor/v1/auth/refresh', ['refresh_token' => $owner['refresh_token']])->assertUnauthorized();
    vendorMe($otherToken)->assertOk();
    expect(VendorSession::query()->whereNull('revoked_at')->count())->toBe(1);

    app('auth')->forgetGuards();
    storeStaff('admin')->postJson(vendorPath($this->vendor, 'reactivate'))->assertOk()
        ->assertJsonPath('data.status', 'active')->assertJsonPath('data.suspension', null);

    // Same password, but a new sign-in: the old sessions stay ended.
    vendorMe($owner['access_token'])->assertUnauthorized();
    vendorMe(vendorLogin('9800000210')->assertOk()->json('data.access_token'))->assertOk();
    vendorLogin('9000000318')->assertOk();
});

it('emits vendor suspended and reactivated events once', function (): void {
    $admin = storeStaff('admin');
    $admin->postJson(vendorPath($this->vendor, 'suspend'), ['reason' => 'payment_concern', 'note' => 'Checking invoices'])->assertOk();
    $admin->postJson(vendorPath($this->vendor, 'reactivate'))->assertOk();

    $suspended = OutboxMessage::query()->where('type', 'partners.vendor_suspended.v1')->sole()->payload;
    expect($suspended)->toMatchArray(['vendor_id' => $this->vendor->id, 'city_id' => $this->vendor->city_id, 'reason' => 'payment_concern'])
        ->and(array_keys($suspended))->toEqualCanonicalizing(['vendor_id', 'city_id', 'reason', 'suspended_at']);
    expect(OutboxMessage::query()->where('type', 'partners.vendor_reactivated.v1')->sole()->payload['vendor_id'])->toBe($this->vendor->id);
});

it('tells the owner the reason but never the note, and keeps who, when and why', function (): void {
    $this->travelTo('2026-12-22 06:10:00');
    storeStaff('city_head', 'city', [$this->vendor->city_id])->postJson(vendorPath($this->vendor, 'suspend'), ['reason' => 'food_safety', 'note' => ' Customer   report 21 Dec '])
        ->assertOk()
        ->assertJsonPath('data.suspension.type', 'suspended')
        ->assertJsonPath('data.suspension.reason', 'food_safety')
        ->assertJsonPath('data.suspension.note', 'Customer report 21 Dec')
        ->assertJsonPath('data.suspension.by_name', 'Ravi Kumar')
        ->assertJsonPath('data.suspension.happened_at', '2026-12-22T06:10:00+00:00');

    expect($this->sms->sent)->toBe([['phone' => '+919800000210',
        'message' => 'KiranaMart: your store Jayanagar Fresh is paused. Reason: Food safety. Please contact KiranaMart support.']]);
    Notification::assertSentOnDemand(VendorNoticeMail::class, fn (VendorNoticeMail $mail, array $channels, object $to): bool => $to->routes['mail'] === 'kavya@example.com'
        && str_contains(implode(' ', $mail->lines), 'Food safety') && ! str_contains(implode(' ', $mail->lines), 'Customer report'));

    $entry = AuditEntry::query()->where('action', 'vendor.suspended')->sole();
    expect($entry->reason)->toBe('Food safety')
        ->and($entry->city_id)->toBe($this->vendor->city_id)
        ->and($entry->changes['status'])->toEqual(['from' => 'active', 'to' => 'suspended']);
});

it('answers 409 when someone was first', function (): void {
    $admin = storeStaff('admin');
    $admin->postJson(vendorPath($this->vendor, 'reactivate'))->assertStatus(409)
        ->assertJsonPath('code', 'VENDOR_NOT_SUSPENDED')->assertJsonPath('detail', 'This vendor is not suspended.');

    $admin->postJson(vendorPath($this->vendor, 'suspend'), ['reason' => 'food_safety'])->assertOk();
    storeStaff('admin', name: 'Sana Qureshi')->postJson(vendorPath($this->vendor, 'suspend'), ['reason' => 'other', 'note' => 'x'])->assertStatus(409)
        ->assertJsonPath('code', 'VENDOR_ALREADY_SUSPENDED')->assertJsonPath('detail', 'Ravi Kumar already suspended this vendor.');

    // storeStaff signs in the whole test, so this is Sana now.
    $admin->postJson(vendorPath($this->vendor, 'reactivate'), ['note' => 'Solved'])->assertOk()
        ->assertJsonPath('data.history.*.type', ['reactivated', 'suspended'])
        ->assertJsonPath('data.history.0.note', 'Solved');
    $admin->postJson(vendorPath($this->vendor, 'reactivate'))->assertStatus(409)->assertJsonPath('detail', 'Sana Qureshi already reactivated this vendor.');

    expect(VendorEvent::query()->count())->toBe(2)->and($this->sms->sent)->toHaveCount(2);
});

it('needs a reason, and a note for Other', function (): void {
    $admin = storeStaff('admin');

    expect(storeErrors($admin->postJson(vendorPath($this->vendor, 'suspend'), [])))->toBe(['reason' => 'Pick a reason.'])
        ->and(storeErrors($admin->postJson(vendorPath($this->vendor, 'suspend'), ['reason' => 'bored'])))->toBe(['reason' => 'Pick a reason.'])
        ->and(storeErrors($admin->postJson(vendorPath($this->vendor, 'suspend'), ['reason' => 'other', 'note' => '  '])))->toBe(['note' => 'Write a note when the reason is Other.'])
        ->and(storeErrors($admin->postJson(vendorPath($this->vendor, 'suspend'), ['reason' => 'food_safety', 'note' => str_repeat('a', 301)])))->toBe(['note' => 'Use up to 300 letters.'])
        ->and($this->vendor->refresh()->status)->toBe(VendorStatus::Active);
});

it('leaves locations and an open edit form as they were', function (): void {
    $location = VendorLocation::factory()->open()->create(['vendor_id' => $this->vendor->id]);
    $form = vendorForm($this->vendor, ['contact_email' => 'new@example.com']);
    $admin = storeStaff('admin');

    $admin->postJson(vendorPath($this->vendor, 'suspend'), ['reason' => 'vendor_asked'])->assertOk();
    $admin->patchJson(vendorPath($this->vendor), $form)->assertOk()->assertJsonPath('data.status', 'suspended');
    $admin->postJson(vendorPath($this->vendor, 'reactivate'))->assertOk()->assertJsonPath('data.locations', ['total' => 1, 'open' => 1]);
    expect($location->refresh()->switched_on)->toBeTrue();
});

it('works for a vendor without an owner login', function (): void {
    $vendor = Vendor::factory()->create();

    storeStaff('admin')->postJson(vendorPath($vendor, 'suspend'), ['reason' => 'food_safety'])->assertOk()->assertJsonPath('data.owner', null);
    expect($this->sms->sent)->toBe([]);
});
