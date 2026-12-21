<?php

declare(strict_types=1);

use App\Modules\Identity\Domain\Enums\VendorRole;
use App\Modules\Identity\Domain\Enums\VendorUserStatus;
use App\Modules\Identity\Domain\Models\AuditEntry;
use App\Modules\Identity\Domain\Models\VendorUser;
use App\Modules\Notifications\Contracts\SmsSender;
use Database\Factories\VendorUserFactory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use Tests\Fakes\FakeSmsSender;
use Tests\TestCase;

/*
 * KAN-163 (IAM-B6.2, B6.3): vendor staff under /vendor/v1/access/staff. Only the owner adds, changes or
 * deactivates staff; managers can view; packers have no access. Another vendor's staff is 404 (IDOR).
 */

uses(RefreshDatabase::class);

beforeEach(function (): void {
    $this->sms = new FakeSmsSender;
    $this->app->instance(SmsSender::class, $this->sms);
    $this->vendorA = (string) Str::ulid();
    $this->vendorB = (string) Str::ulid();
    $this->ownerA = VendorUser::factory()->owner()->forVendor($this->vendorA)->create(['name' => 'Owner A']);
    $this->ownerB = VendorUser::factory()->owner()->forVendor($this->vendorB)->create(['name' => 'Owner B']);
});

/** Bearer token of a vendor user (fresh guard per call, as in a real request). */
function vendorToken(VendorUser $user): string
{
    app('auth')->forgetGuards();

    return test()->postJson('/vendor/v1/auth/login', ['identifier' => $user->phone, 'password' => VendorUserFactory::PASSWORD])
        ->assertOk()
        ->json('data.access_token');
}

function asVendor(VendorUser $user): TestCase
{
    $token = vendorToken($user);
    app('auth')->forgetGuards();

    return test()->withToken($token);
}

/** @return list<string> */
function vendorErrorFields(TestResponse $response): array
{
    return array_values(array_unique(array_column($response->json('errors') ?? [], 'field')));
}

it('lets the owner add a manager who gets an SMS invite and can then set a password and sign in', function (): void {
    $response = asVendor($this->ownerA)->postJson('/vendor/v1/access/staff', [
        'name' => 'Sunil Packer',
        'phone' => '98123 45678',
        'role' => 'packer',
        // Ignored: the vendor always comes from the token.
        'vendor_id' => $this->vendorB,
    ])->assertCreated()
        ->assertJsonPath('data.status', 'invited')
        ->assertJsonPath('data.phone', '+919812345678')
        ->assertJsonPath('data.role', 'packer');

    $created = VendorUser::query()->findOrFail($response->json('data.id'));
    expect($created->vendor_id)->toBe($this->vendorA)
        ->and($created->invited_by)->toBe($this->ownerA->id)
        ->and($this->sms->sent[0]['message'])->toContain('http://localhost:3300/set-password?token=')
        ->and(AuditEntry::query()->where('action', 'vendor_user.created')->where('subject_id', $created->id)->exists())->toBeTrue();

    $link = vendorLinkToken($this->sms, '+919812345678');
    $this->postJson('/vendor/v1/auth/password/reset', ['token' => $link, 'password' => 'Packer-Pass-123', 'password_confirmation' => 'Packer-Pass-123'])
        ->assertNoContent();
    expect($created->fresh()?->status)->toBe(VendorUserStatus::Active);
    $this->postJson('/vendor/v1/auth/login', ['identifier' => '9812345678', 'password' => 'Packer-Pass-123'])->assertOk();
});

it('validates the form: mobile unique across vendors, role manager or packer only', function (): void {
    VendorUser::factory()->forVendor($this->vendorB)->create(['phone' => '+919812345678']);

    $response = asVendor($this->ownerA)->postJson('/vendor/v1/access/staff', ['name' => 'X', 'phone' => '9812345678', 'role' => 'owner', 'email' => 'not-an-email'])
        ->assertStatus(400)
        ->assertJsonPath('code', 'VALIDATION_FAILED');

    expect(vendorErrorFields($response))->toEqualCanonicalizing(['name', 'phone', 'role', 'email']);
});

it('allows only the owner to add, change, deactivate or reactivate staff', function (string $role): void {
    $actor = VendorUser::factory()->forVendor($this->vendorA)->create(['role' => $role]);
    $other = VendorUser::factory()->packer()->forVendor($this->vendorA)->create();
    $client = asVendor($actor);

    $client->postJson('/vendor/v1/access/staff', ['name' => 'New One', 'phone' => '9812345678', 'role' => 'packer'])
        ->assertStatus(403)->assertJsonPath('code', 'FORBIDDEN');
    $client->patchJson("/vendor/v1/access/staff/{$other->id}", ['name' => 'Renamed', 'phone' => $other->phone, 'role' => 'manager'])
        ->assertStatus(403);
    $client->postJson("/vendor/v1/access/staff/{$other->id}/deactivate", ['reason' => 'Left the job'])
        ->assertStatus(403);
    $client->postJson("/vendor/v1/access/staff/{$other->id}/reactivate")
        ->assertStatus(403);

    expect($other->fresh()?->status)->toBe(VendorUserStatus::Active)
        ->and(VendorUser::query()->where('phone', '+919812345678')->exists())->toBeFalse();
})->with(['manager', 'packer']);

it('lets managers view the staff list but not packers', function (): void {
    $manager = VendorUser::factory()->forVendor($this->vendorA)->create();
    $packer = VendorUser::factory()->packer()->forVendor($this->vendorA)->create();

    asVendor($manager)->getJson('/vendor/v1/access/staff')->assertOk()->assertJsonCount(3, 'data');
    asVendor($packer)->getJson('/vendor/v1/access/staff')->assertStatus(403);
});

it('lists only the own vendor staff, owner first, with search and filters', function (): void {
    VendorUser::factory()->forVendor($this->vendorA)->create(['name' => 'Ravi Kumar', 'created_at' => now()->subDay()]);
    VendorUser::factory()->packer()->forVendor($this->vendorA)->inactive()->create(['name' => 'Meena Shah']);
    VendorUser::factory()->count(2)->forVendor($this->vendorB)->create();

    $client = asVendor($this->ownerA);
    $client->getJson('/vendor/v1/access/staff')
        ->assertOk()
        ->assertJsonCount(3, 'data')
        ->assertJsonPath('data.0.role', 'owner')
        ->assertJsonPath('meta.total', 3);
    $client->getJson('/vendor/v1/access/staff?search=ravi')->assertJsonCount(1, 'data')->assertJsonPath('data.0.name', 'Ravi Kumar');
    $client->getJson('/vendor/v1/access/staff?status=inactive')->assertJsonCount(1, 'data')->assertJsonPath('data.0.name', 'Meena Shah');
    $client->getJson('/vendor/v1/access/staff?role=packer')->assertJsonCount(1, 'data');
});

it("never lets vendor A's user read or change vendor B's staff (IDOR)", function (): void {
    $staffOfB = VendorUser::factory()->forVendor($this->vendorB)->create(['name' => 'B Manager']);
    $client = asVendor($this->ownerA);

    $client->getJson("/vendor/v1/access/staff/{$staffOfB->id}")->assertNotFound()->assertJsonPath('code', 'NOT_FOUND');
    $client->patchJson("/vendor/v1/access/staff/{$staffOfB->id}", ['name' => 'Hacked', 'phone' => $staffOfB->phone, 'role' => 'packer'])->assertNotFound();
    $client->postJson("/vendor/v1/access/staff/{$staffOfB->id}/deactivate", ['reason' => 'Hacked'])->assertNotFound();
    $client->postJson("/vendor/v1/access/staff/{$this->ownerB->id}/deactivate", ['reason' => 'Hacked'])->assertNotFound();
    $client->postJson("/vendor/v1/access/staff/{$staffOfB->id}/reactivate")->assertNotFound();

    $staffOfB->refresh();
    expect($staffOfB->name)->toBe('B Manager')
        ->and($staffOfB->status)->toBe(VendorUserStatus::Active)
        ->and($staffOfB->role)->toBe(VendorRole::Manager);
});

it('updates name, mobile, email and role of a staff member', function (): void {
    $staff = VendorUser::factory()->packer()->forVendor($this->vendorA)->create();

    asVendor($this->ownerA)->patchJson("/vendor/v1/access/staff/{$staff->id}", [
        'name' => 'Promoted Person', 'phone' => '9812345678', 'email' => 'Promoted@Store.test', 'role' => 'manager',
    ])->assertOk()
        ->assertJsonPath('data.role', 'manager')
        ->assertJsonPath('data.email', 'promoted@store.test')
        ->assertJsonPath('data.phone', '+919812345678');
});

it('protects the owner account from changes and deactivation', function (): void {
    $client = asVendor($this->ownerA);

    $client->patchJson("/vendor/v1/access/staff/{$this->ownerA->id}", ['name' => 'X Y', 'phone' => $this->ownerA->phone, 'role' => 'manager'])
        ->assertStatus(409)->assertJsonPath('code', 'VENDOR_OWNER_PROTECTED');
    $client->postJson("/vendor/v1/access/staff/{$this->ownerA->id}/deactivate", ['reason' => 'Testing'])
        ->assertStatus(409)->assertJsonPath('code', 'VENDOR_OWNER_PROTECTED');
});

it('deactivates with a reason, signs the user out, and reactivates', function (): void {
    $staff = VendorUser::factory()->forVendor($this->vendorA)->create(['password_changed_at' => now()]);
    $staffToken = vendorToken($staff);
    $client = asVendor($this->ownerA);

    $client->postJson("/vendor/v1/access/staff/{$staff->id}/deactivate", [])->assertStatus(400);
    $client->postJson("/vendor/v1/access/staff/{$staff->id}/deactivate", ['reason' => 'Left the job'])
        ->assertOk()
        ->assertJsonPath('data.status', 'inactive')
        ->assertJsonPath('data.deactivation_reason', 'Left the job');
    $client->postJson("/vendor/v1/access/staff/{$staff->id}/deactivate", ['reason' => 'Again'])
        ->assertStatus(409)->assertJsonPath('code', 'VENDOR_STAFF_ALREADY_INACTIVE');

    app('auth')->forgetGuards();
    $this->withToken($staffToken)->getJson('/vendor/v1/auth/me')->assertStatus(401);

    $client = asVendor($this->ownerA);
    $client->postJson("/vendor/v1/access/staff/{$staff->id}/reactivate")->assertOk()->assertJsonPath('data.status', 'active');
    $client->postJson("/vendor/v1/access/staff/{$staff->id}/reactivate")
        ->assertStatus(409)->assertJsonPath('code', 'VENDOR_STAFF_NOT_INACTIVE');
});

it('stops at 20 invited or active staff per vendor', function (): void {
    config(['identity.vendor.max_active_staff' => 3]);
    VendorUser::factory()->count(2)->forVendor($this->vendorA)->create();
    VendorUser::factory()->forVendor($this->vendorA)->inactive()->create();

    asVendor($this->ownerA)->postJson('/vendor/v1/access/staff', ['name' => 'One Too Many', 'phone' => '9812345678', 'role' => 'packer'])
        ->assertStatus(409)->assertJsonPath('code', 'VENDOR_STAFF_LIMIT_REACHED');
});

it('creates the owner from the command line once per vendor', function (): void {
    $vendor = (string) Str::ulid();

    $this->artisan('identity:create-vendor-owner', ['vendor_id' => $vendor, 'name' => 'New Owner', 'phone' => '9811111111'])->assertSuccessful();
    $this->artisan('identity:create-vendor-owner', ['vendor_id' => $vendor, 'name' => 'Second Owner', 'phone' => '9811111112'])->assertFailed();

    $owner = VendorUser::query()->where('phone', '+919811111111')->firstOrFail();
    expect($owner->role)->toBe(VendorRole::Owner)
        ->and($owner->status)->toBe(VendorUserStatus::Invited)
        ->and($this->sms->sent)->toHaveCount(1);
});
