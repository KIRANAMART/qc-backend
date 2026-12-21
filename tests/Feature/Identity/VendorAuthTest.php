<?php

declare(strict_types=1);

use App\Modules\Identity\Application\VendorAuth\ChecksVendorStatus;
use App\Modules\Identity\Domain\Enums\VendorUserStatus;
use App\Modules\Identity\Domain\Models\AuditEntry;
use App\Modules\Identity\Domain\Models\VendorSession;
use App\Modules\Identity\Domain\Models\VendorUser;
use App\Modules\Notifications\Contracts\SmsSender;
use Database\Factories\VendorUserFactory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Fakes\FakeSmsSender;

/*
 * KAN-163 (IAM-B6.1): vendor login, refresh, logout, me, forgot/reset password under /vendor/v1/auth.
 */

uses(RefreshDatabase::class);

beforeEach(function (): void {
    $this->sms = new FakeSmsSender;
    $this->app->instance(SmsSender::class, $this->sms);
});

/** Plain token of the last SMS link to this number. */
function vendorLinkToken(FakeSmsSender $sms, string $phone): string
{
    foreach (array_reverse($sms->sent) as $message) {
        if ($message['phone'] === $phone && preg_match('/token=([A-Za-z0-9]+)/', $message['message'], $match) === 1) {
            return $match[1];
        }
    }

    throw new RuntimeException("No link sent to {$phone}.");
}

it('signs in with the mobile number and returns tokens, role and permissions', function (): void {
    $owner = VendorUser::factory()->owner()->create(['phone' => '+918765432109']);

    $response = $this->postJson('/vendor/v1/auth/login', ['identifier' => '87654 32109', 'password' => VendorUserFactory::PASSWORD])
        ->assertOk()
        ->assertJsonPath('data.token_type', 'Bearer')
        ->assertJsonPath('data.user.id', $owner->id)
        ->assertJsonPath('data.user.role', 'owner')
        ->assertJsonPath('data.user.vendor.id', $owner->vendor_id)
        ->assertJsonMissingPath('data.user.password');

    expect($response->json('data.access_token'))->toStartWith('qcva_')
        ->and($response->json('data.refresh_token'))->toStartWith('qcvr_')
        ->and($response->json('data.user.permissions'))->toContain('staff.manage')
        ->and(AuditEntry::query()->where('action', 'vendor_auth.login')->count())->toBe(1);
});

it('signs in with the email when the account has one', function (): void {
    VendorUser::factory()->create(['email' => 'manager@store.test']);

    $this->postJson('/vendor/v1/auth/login', ['identifier' => 'Manager@Store.test', 'password' => VendorUserFactory::PASSWORD])
        ->assertOk()
        ->assertJsonPath('data.user.role', 'manager');
});

it('answers the same 401 for an unknown login and a wrong password', function (): void {
    VendorUser::factory()->create(['phone' => '+918765432109']);

    $this->postJson('/vendor/v1/auth/login', ['identifier' => '9999999999', 'password' => 'x'])
        ->assertStatus(401)->assertJsonPath('code', 'INVALID_CREDENTIALS');
    $this->postJson('/vendor/v1/auth/login', ['identifier' => '8765432109', 'password' => 'wrong'])
        ->assertStatus(401)->assertJsonPath('code', 'INVALID_CREDENTIALS');
});

it('locks the account for 15 minutes after 5 wrong passwords', function (): void {
    $user = VendorUser::factory()->create(['phone' => '+918765432109', 'failed_login_attempts' => 4]);

    $this->postJson('/vendor/v1/auth/login', ['identifier' => '8765432109', 'password' => 'wrong'])
        ->assertStatus(423)
        ->assertJsonPath('code', 'ACCOUNT_LOCKED')
        ->assertHeader('Retry-After', '900');

    $this->postJson('/vendor/v1/auth/login', ['identifier' => '8765432109', 'password' => VendorUserFactory::PASSWORD])
        ->assertStatus(423);
    expect($user->fresh()?->locked_until)->not->toBeNull();
});

it('blocks deactivated and invited users', function (): void {
    VendorUser::factory()->inactive()->create(['phone' => '+918765432109']);
    VendorUser::factory()->create(['phone' => '+918765432108', 'status' => VendorUserStatus::Invited]);

    $this->postJson('/vendor/v1/auth/login', ['identifier' => '8765432109', 'password' => VendorUserFactory::PASSWORD])
        ->assertStatus(403)->assertJsonPath('code', 'ACCOUNT_DISABLED');
    $this->postJson('/vendor/v1/auth/login', ['identifier' => '8765432108', 'password' => VendorUserFactory::PASSWORD])
        ->assertStatus(403)->assertJsonPath('code', 'ACCOUNT_DISABLED');
});

it('blocks every user of a suspended vendor, also with a token they already have', function (): void {
    $user = VendorUser::factory()->create(['phone' => '+918765432109']);
    $token = $this->postJson('/vendor/v1/auth/login', ['identifier' => '8765432109', 'password' => VendorUserFactory::PASSWORD])
        ->json('data.access_token');

    $this->app->instance(ChecksVendorStatus::class, new class($user->vendor_id) implements ChecksVendorStatus
    {
        public function __construct(private string $suspended) {}

        public function isActive(string $vendorId): bool
        {
            return $vendorId !== $this->suspended;
        }
    });
    app('auth')->forgetGuards();

    $this->postJson('/vendor/v1/auth/login', ['identifier' => '8765432109', 'password' => VendorUserFactory::PASSWORD])
        ->assertStatus(403)->assertJsonPath('code', 'VENDOR_SUSPENDED');
    $this->withToken($token)->getJson('/vendor/v1/auth/me')->assertStatus(401);
});

it('returns the profile on me and rejects staff and customer tokens', function (): void {
    $user = VendorUser::factory()->packer()->create(['phone' => '+918765432109']);
    $token = $this->postJson('/vendor/v1/auth/login', ['identifier' => '8765432109', 'password' => VendorUserFactory::PASSWORD])
        ->json('data.access_token');

    $this->withToken($token)->getJson('/vendor/v1/auth/me')
        ->assertOk()
        ->assertJsonPath('data.id', $user->id)
        ->assertJsonPath('data.role', 'packer')
        ->assertJsonPath('data.permissions', ['orders.view', 'orders.pack']);

    app('auth')->forgetGuards();
    $this->withToken('qcsa_not-a-vendor-token')->getJson('/vendor/v1/auth/me')->assertStatus(401);
    app('auth')->forgetGuards();
    $this->withToken($token)->getJson('/admin/v1/auth/me')->assertStatus(401);
});

it('rotates refresh tokens and revokes the session when one is reused', function (): void {
    VendorUser::factory()->create(['phone' => '+918765432109']);
    $first = $this->postJson('/vendor/v1/auth/login', ['identifier' => '8765432109', 'password' => VendorUserFactory::PASSWORD])->json('data');

    $second = $this->postJson('/vendor/v1/auth/refresh', ['refresh_token' => $first['refresh_token']])
        ->assertOk()->json('data');
    expect($second['refresh_token'])->not->toBe($first['refresh_token']);

    $this->postJson('/vendor/v1/auth/refresh', ['refresh_token' => $first['refresh_token']])
        ->assertStatus(401)->assertJsonPath('code', 'REFRESH_TOKEN_REUSED');
    $this->postJson('/vendor/v1/auth/refresh', ['refresh_token' => $second['refresh_token']])
        ->assertStatus(401)->assertJsonPath('code', 'INVALID_REFRESH_TOKEN');
});

it('logs out this device only', function (): void {
    VendorUser::factory()->create(['phone' => '+918765432109']);
    $login = fn () => $this->postJson('/vendor/v1/auth/login', ['identifier' => '8765432109', 'password' => VendorUserFactory::PASSWORD])->json('data.access_token');
    $phone = $login();
    $laptop = $login();

    $this->withToken($phone)->postJson('/vendor/v1/auth/logout')->assertNoContent();
    app('auth')->forgetGuards();

    $this->withToken($phone)->getJson('/vendor/v1/auth/me')->assertStatus(401);
    app('auth')->forgetGuards();
    $this->withToken($laptop)->getJson('/vendor/v1/auth/me')->assertOk();
    expect(VendorSession::query()->whereNotNull('revoked_at')->count())->toBe(1);
});

it('sends a reset link by SMS, sets a new password once and signs out every session', function (): void {
    VendorUser::factory()->create(['phone' => '+918765432109', 'failed_login_attempts' => 3]);
    $token = $this->postJson('/vendor/v1/auth/login', ['identifier' => '8765432109', 'password' => VendorUserFactory::PASSWORD])->json('data.access_token');

    $this->postJson('/vendor/v1/auth/password/forgot', ['identifier' => '8765432109'])->assertStatus(202);
    $this->postJson('/vendor/v1/auth/password/forgot', ['identifier' => '9999999999'])->assertStatus(202);
    expect($this->sms->sent)->toHaveCount(1)
        ->and($this->sms->sent[0]['message'])->toContain('http://localhost:3300/reset-password?token=');

    $link = vendorLinkToken($this->sms, '+918765432109');

    $this->postJson('/vendor/v1/auth/password/reset', ['token' => $link, 'password' => VendorUserFactory::PASSWORD, 'password_confirmation' => VendorUserFactory::PASSWORD])
        ->assertStatus(400)->assertJsonPath('code', 'VALIDATION_FAILED');
    $this->postJson('/vendor/v1/auth/password/reset', ['token' => $link, 'password' => 'Brand-New-Pass-7', 'password_confirmation' => 'Brand-New-Pass-7'])
        ->assertNoContent();
    $this->postJson('/vendor/v1/auth/password/reset', ['token' => $link, 'password' => 'Other-New-Pass-8', 'password_confirmation' => 'Other-New-Pass-8'])
        ->assertStatus(400)->assertJsonPath('code', 'RESET_TOKEN_INVALID');

    $this->withToken($token)->getJson('/vendor/v1/auth/me')->assertStatus(401);
    $this->postJson('/vendor/v1/auth/login', ['identifier' => '8765432109', 'password' => 'Brand-New-Pass-7'])->assertOk();
});

it('describes the vendor endpoints in openapi/vendor-v1.json', function (): void {
    $paths = array_keys(json_decode((string) file_get_contents(base_path('openapi/vendor-v1.json')), true)['paths']);

    expect($paths)->toContain('/auth/login', '/auth/refresh', '/auth/logout', '/auth/me', '/auth/password/forgot',
        '/auth/password/reset', '/access/staff', '/access/staff/{vendorUser}', '/access/staff/{vendorUser}/deactivate',
        '/access/staff/{vendorUser}/reactivate');
});
