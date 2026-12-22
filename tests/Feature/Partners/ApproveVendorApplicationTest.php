<?php

declare(strict_types=1);

use App\Modules\Identity\Domain\Models\AuditEntry;
use App\Modules\Identity\Domain\Models\VendorUser;
use App\Modules\Identity\Infrastructure\Notifications\VendorPasswordLinkNotification;
use App\Modules\Notifications\Contracts\SmsSender;
use App\Modules\Partners\Application\Applications\ApplicationException;
use App\Modules\Partners\Application\Applications\ApproveApplication;
use App\Modules\Partners\Domain\Enums\DocumentMark;
use App\Modules\Partners\Domain\Enums\VendorApplicationStatus;
use App\Modules\Partners\Domain\Models\Vendor;
use App\Modules\Partners\Domain\Models\VendorApplication;
use App\Support\Outbox\OutboxMessage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Tests\Fakes\FakeSmsSender;

/*
 * Approve = vendor + owner login + event, exactly once (KAN-337).
 */
require_once __DIR__.'/../../Support/partners.php';

uses(RefreshDatabase::class);

beforeEach(function (): void {
    Notification::fake();
    $this->sms = new FakeSmsSender;
    $this->app->instance(SmsSender::class, $this->sms);
});

/** Nothing of an approve may be left behind. */
function expectNothingCreated(VendorApplication $application): void
{
    expect($application->refresh()->status)->toBe(VendorApplicationStatus::Submitted)
        ->and(Vendor::query()->where('application_id', $application->id)->count())->toBe(0)
        ->and(OutboxMessage::query()->where('type', 'partners.vendor_approved.v1')->count())->toBe(0)
        ->and(AuditEntry::query()->where('action', 'vendor_application.approved')->count())->toBe(0)
        ->and(test()->sms->sent)->toBe([]);
}

it('creates the vendor and the owner login, and invites the owner', function (): void {
    $application = VendorApplication::factory()->submitted(DocumentMark::Ok)->create(['shop_name' => 'Sri Lakshmi Stores', 'owner_email' => 'lr@example.com']);

    $response = storeStaff('admin')->postJson(applicationPath($application, 'approve'), ['submit_count' => 1])->assertOk()
        ->assertJsonPath('data.status', 'approved')->assertJsonPath('data.can_approve', false)
        // Its own vendor is not "another vendor".
        ->assertJsonPath('data.checks.tax_ids_unused', true);

    $vendor = Vendor::query()->sole();
    $response->assertJsonPath('data.vendor', ['id' => $vendor->id, 'number' => $vendor->displayNumber()]);
    expect($vendor->displayNumber())->toMatch('/\AVN-\d{6}\z/')
        ->and($vendor->shop_name)->toBe('Sri Lakshmi Stores')
        ->and($vendor->status->value)->toBe('active')
        ->and($vendor->sells)->toBe($application->sells)
        ->and($vendor->gstin)->toBe($application->gstin)
        ->and($vendor->bank_account_number)->toBe('000012344321')
        ->and($vendor->approved_by_name)->toBe('Ravi Kumar');

    $owner = VendorUser::query()->sole();
    expect($owner->vendor_id)->toBe($vendor->id)
        ->and($owner->isOwner())->toBeTrue()
        ->and($owner->phone)->toBe($application->owner_phone)
        ->and($owner->email)->toBe('lr@example.com')
        ->and($owner->status->value)->toBe('invited');

    // One SMS and one email: approved + set your password.
    expect($this->sms->sent)->toHaveCount(1)
        ->and($this->sms->sent[0]['phone'])->toBe($application->owner_phone)
        ->and($this->sms->sent[0]['message'])->toContain('your shop is approved')->toContain('/set-password?token=');
    Notification::assertSentToTimes($owner, VendorPasswordLinkNotification::class, 1);
    Notification::assertSentTo($owner, VendorPasswordLinkNotification::class,
        fn (VendorPasswordLinkNotification $mail): bool => $mail->toMail($owner)->subject === 'You are approved to sell on KiranaMart');

    $event = OutboxMessage::query()->where('type', 'partners.vendor_approved.v1')->sole();
    expect($event->payload)->toMatchArray(['vendor_id' => $vendor->id, 'application_id' => $application->id,
        'owner_user_id' => $owner->id, 'city_id' => $application->city_id, 'delivery_mode' => 'own_delivery'])
        ->and(json_encode($event->payload))->not->toContain($application->owner_phone);
    expect(AuditEntry::query()->whereIn('action', ['vendor_application.approved', 'vendor.created'])->where('city_id', $application->city_id)->count())->toBe(2);
});

it('lets the new owner set a password and sign in', function (): void {
    $application = VendorApplication::factory()->submitted(DocumentMark::Ok)->create();
    storeStaff('admin')->postJson(applicationPath($application, 'approve'), ['submit_count' => 1])->assertOk();

    preg_match('/token=(\w+)/', $this->sms->sent[0]['message'], $link);
    $this->withToken('')->postJson('/vendor/v1/auth/password/reset', ['token' => $link[1], 'password' => 'Vendor-Secret-1', 'password_confirmation' => 'Vendor-Secret-1'])->assertNoContent();
    $this->postJson('/vendor/v1/auth/login', ['identifier' => substr($application->owner_phone, 3), 'password' => 'Vendor-Secret-1'])->assertOk()
        ->assertJsonPath('data.user.vendor.id', Vendor::query()->sole()->id);
});

it('approves exactly once', function (): void {
    $application = VendorApplication::factory()->submitted(DocumentMark::Ok)->create();
    // Loaded before the first approve, like the second of two people who click at the same time.
    $stale = VendorApplication::query()->findOrFail($application->id);
    $admin = storeStaff('admin');

    $admin->postJson(applicationPath($application, 'approve'), ['submit_count' => 1])->assertOk();
    $admin->postJson(applicationPath($application, 'approve'), ['submit_count' => 1])
        ->assertStatus(409)->assertJsonPath('code', 'VENDOR_APPLICATION_ALREADY_DECIDED')
        ->assertJsonPath('detail', 'Ravi Kumar already approved this application.');
    expect(fn () => app(ApproveApplication::class)($stale, 1))->toThrow(ApplicationException::class);

    expect(Vendor::query()->count())->toBe(1)
        ->and(VendorUser::query()->count())->toBe(1)
        ->and(OutboxMessage::query()->where('type', 'partners.vendor_approved.v1')->count())->toBe(1)
        ->and($this->sms->sent)->toHaveCount(1)
        ->and($application->events()->where('to_status', 'approved')->count())->toBe(1);
});

it('waits until every file is OK', function (): void {
    $application = VendorApplication::factory()->submitted(DocumentMark::Ok)->create();
    $application->documents()->firstOrFail()->markAs(DocumentMark::ToCheck, null, null);

    storeStaff('admin')->postJson(applicationPath($application, 'approve'), ['submit_count' => 1])->assertStatus(409)
        ->assertJsonPath('code', 'VENDOR_APPLICATION_DOCUMENTS_NOT_OK')
        ->assertJsonPath('detail', 'Only 4 of 5 files are marked OK. Check every file before you approve.');
    expectNothingCreated($application);
});

it('counts a file that was never sent as not OK', function (): void {
    $application = VendorApplication::factory()->submitted(DocumentMark::Ok)->create();
    $application->documents()->where('type', 'gst_certificate')->delete();

    storeStaff('admin')->postJson(applicationPath($application, 'approve'), ['submit_count' => 1])
        ->assertStatus(409)->assertJsonPath('code', 'VENDOR_APPLICATION_DOCUMENTS_NOT_OK');
});

it('blocks a GSTIN or PAN that another vendor uses', function (array $same): void {
    $numbers = ['gstin' => '29ABCDE1234F1Z5', 'pan' => 'ABCDE1234F'];
    $first = VendorApplication::factory()->submitted(DocumentMark::Ok)->create($numbers);
    $second = VendorApplication::factory()->submitted(DocumentMark::Ok)->create(array_intersect_key($numbers, array_flip($same)));
    $admin = storeStaff('admin');
    $admin->postJson(applicationPath($first, 'approve'), ['submit_count' => 1])->assertOk();

    $admin->getJson(applicationPath($second))->assertJsonPath('data.checks.tax_ids_unused', false)->assertJsonPath('data.can_approve', false);
    $admin->postJson(applicationPath($second, 'approve'), ['submit_count' => 1])->assertStatus(409)->assertJsonPath('code', 'VENDOR_TAX_ID_IN_USE');
    expect(Vendor::query()->count())->toBe(1)->and($second->refresh()->status)->toBe(VendorApplicationStatus::Submitted);
})->with([[['gstin']], [['pan']]]);

it('creates nothing when the owner has another vendor login', function (string $field, string $code): void {
    $application = VendorApplication::factory()->submitted(DocumentMark::Ok)->create(['owner_phone' => '+919800000101', 'owner_email' => 'lr@example.com']);
    VendorUser::factory()->create([$field => $field === 'phone' ? '+919800000101' : 'lr@example.com']);

    storeStaff('admin')->postJson(applicationPath($application, 'approve'), ['submit_count' => 1])->assertStatus(409)->assertJsonPath('code', $code);
    expectNothingCreated($application);
    expect(VendorUser::query()->count())->toBe(1);
})->with([['phone', 'VENDOR_LOGIN_PHONE_TAKEN'], ['email', 'VENDOR_LOGIN_EMAIL_TAKEN']]);

it('ties each number sequence to its table, so migrate:fresh can run again', function (string $table, string $sequence): void {
    expect(DB::scalar('select pg_get_serial_sequence(?, ?)', [$table, 'number']))->toBe($sequence);
})->with([
    ['partners.vendor_applications', 'partners.vendor_application_number'],
    ['partners.vendors', 'partners.vendor_number'],
]);
