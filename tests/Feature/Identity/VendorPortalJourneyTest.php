<?php

declare(strict_types=1);

use App\Modules\Identity\Domain\Enums\VendorUserStatus;
use App\Modules\Identity\Domain\Models\VendorSession;
use App\Modules\Identity\Domain\Models\VendorUser;
use App\Modules\Identity\Infrastructure\Notifications\VendorPasswordLinkNotification;
use App\Modules\Notifications\Contracts\SmsSender;
use App\Providers\AppServiceProvider;
use Database\Factories\VendorUserFactory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Middleware\TrustProxies;
use Illuminate\Log\Events\MessageLogged;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use Tests\Fakes\FakeSmsSender;

/*
 * KAN-175 (IAM-I6): the journey the vendor web runs against the API on dev. Two stores, made with the
 * artisan command as on dev; the owner adds a packer; the packer has no access to staff; store A never
 * sees store B; reset link by email too; the browser's IP and device reach the session.
 */

uses(RefreshDatabase::class);

beforeEach(function (): void {
    $this->sms = new FakeSmsSender;
    $this->app->instance(SmsSender::class, $this->sms);
});

afterEach(fn () => TrustProxies::flushState());

/** Token of the newest link sent to this mobile by SMS. */
function portalLink(FakeSmsSender $sms, string $phone, string $page): string
{
    foreach (array_reverse($sms->sent) as $message) {
        if ($message['phone'] === '+91'.$phone && preg_match("#/{$page}\\?token=([A-Za-z0-9]+)#", $message['message'], $match) === 1) {
            return $match[1];
        }
    }

    throw new RuntimeException("No {$page} link sent to {$phone}.");
}

function portalSetPassword(object $test, string $token, string $password): TestResponse
{
    return $test->postJson('/vendor/v1/auth/password/reset', ['token' => $token, 'password' => $password, 'password_confirmation' => $password]);
}

function portalSignIn(object $test, string $phone, string $password): string
{
    return $test->postJson('/vendor/v1/auth/login', ['identifier' => $phone, 'password' => $password])
        ->assertOk()
        ->json('data.access_token');
}

/** @param  array<string, mixed>  $body */
function portalCall(object $test, string $token, string $method, string $path, array $body = []): TestResponse
{
    app('auth')->forgetGuards();

    return $test->json($method, "/vendor/v1/{$path}", $body, ['Authorization' => "Bearer {$token}"]);
}

function portalOwner(object $test, string $name, string $phone): string
{
    $test->artisan('identity:create-vendor-owner', ['vendor_id' => (string) Str::ulid(), 'name' => $name, 'phone' => $phone])->assertSuccessful();
    portalSetPassword($test, portalLink($test->sms, $phone, 'set-password'), 'Owner-Pass-123')->assertNoContent();

    return portalSignIn($test, $phone, 'Owner-Pass-123');
}

it('owner adds a packer, the packer cannot reach staff, and two stores never see each other', function (): void {
    $ownerA = portalOwner($this, 'Asha Stores', '8000000001');
    $ownerB = portalOwner($this, 'Bala Stores', '8000000002');

    $packerId = portalCall($this, $ownerA, 'POST', 'access/staff', ['name' => 'Pavan Packer', 'phone' => '8000000003', 'role' => 'packer'])
        ->assertCreated()
        ->json('data.id');
    portalSetPassword($this, portalLink($this->sms, '8000000003', 'set-password'), 'Packer-Pass-123')->assertNoContent();
    $packer = portalSignIn($this, '8000000003', 'Packer-Pass-123');

    // The packer: own profile yes, every staff endpoint 403.
    portalCall($this, $packer, 'GET', 'auth/me')->assertOk()->assertJsonPath('data.role', 'packer');
    portalCall($this, $packer, 'GET', 'access/staff')->assertForbidden();
    portalCall($this, $packer, 'GET', "access/staff/{$packerId}")->assertForbidden();
    portalCall($this, $packer, 'POST', 'access/staff', ['name' => 'Friend', 'phone' => '8000000004', 'role' => 'packer'])->assertForbidden();

    // Store B: sees only itself, and store A's packer does not exist for it.
    expect(portalCall($this, $ownerA, 'GET', 'access/staff')->assertOk()->json('data.*.name'))->toBe(['Asha Stores', 'Pavan Packer'])
        ->and(portalCall($this, $ownerB, 'GET', 'access/staff')->assertOk()->json('data.*.name'))->toBe(['Bala Stores'])
        ->and(portalCall($this, $ownerB, 'GET', 'access/staff?search=Pavan')->assertOk()->json('data'))->toBe([]);
    portalCall($this, $ownerB, 'GET', "access/staff/{$packerId}")->assertNotFound();
    portalCall($this, $ownerB, 'PATCH', "access/staff/{$packerId}", ['name' => 'Taken', 'phone' => '8000000003', 'role' => 'manager'])->assertNotFound();
    portalCall($this, $ownerB, 'POST', "access/staff/{$packerId}/deactivate", ['reason' => 'Not mine'])->assertNotFound();
    expect(VendorUser::query()->findOrFail($packerId)->status)->toBe(VendorUserStatus::Active);

    // Deactivated: signed out at once.
    portalCall($this, $ownerA, 'POST', "access/staff/{$packerId}/deactivate", ['reason' => 'Left the store'])->assertOk();
    portalCall($this, $packer, 'GET', 'auth/me')->assertUnauthorized();
});

it('sends the reset link by email too when the vendor user has one', function (): void {
    Notification::fake();
    $user = VendorUser::factory()->owner()->create(['phone' => '+918000000001', 'email' => 'owner@store.test']);
    $noEmail = VendorUser::factory()->create(['phone' => '+918000000002']);

    $this->postJson('/vendor/v1/auth/password/forgot', ['identifier' => 'owner@store.test'])->assertStatus(202);
    $this->postJson('/vendor/v1/auth/password/forgot', ['identifier' => '8000000002'])->assertStatus(202);

    $token = portalLink($this->sms, '8000000001', 'reset-password');
    Notification::assertSentTo($user, VendorPasswordLinkNotification::class, fn ($mail): bool => $mail->kind === 'reset' && str_ends_with($mail->url, "/reset-password?token={$token}"));
    Notification::assertNotSentTo($noEmail, VendorPasswordLinkNotification::class);
});

it('writes the reset email to the log with the log mailer, link readable in one piece', function (): void {
    config(['mail.default' => 'log']);
    $user = VendorUser::factory()->create(['email' => 'owner@store.test']);
    $logged = [];
    Event::listen(MessageLogged::class, function (MessageLogged $event) use (&$logged): void {
        $logged[] = $event->message;
    });

    $user->notifyNow(new VendorPasswordLinkNotification('reset', 'https://vendor.example.test/reset-password?token=tok123'));

    // The vendor web e2e test reads this from the worker log on dev.
    expect(implode("\n", $logged))->toContain('https://vendor.example.test/reset-password?token=tok123')
        ->toContain('Reset your KiranaMart vendor portal password');
});

it('gives someone with an unfinished invite a new invite link from "forgot password"', function (): void {
    $user = VendorUser::factory()->packer()->create(['phone' => '+918000000003', 'status' => VendorUserStatus::Invited]);
    VendorUser::factory()->inactive()->create(['phone' => '+918000000004']);

    $this->postJson('/vendor/v1/auth/password/forgot', ['identifier' => '8000000003'])->assertStatus(202);
    $this->postJson('/vendor/v1/auth/password/forgot', ['identifier' => '8000000004'])->assertStatus(202);

    expect($this->sms->sent)->toHaveCount(1);
    portalSetPassword($this, portalLink($this->sms, '8000000003', 'set-password'), 'Packer-Pass-123')->assertNoContent();
    expect($user->fresh()?->status)->toBe(VendorUserStatus::Active);
});

it('moves an open invite to the new mobile when the owner corrects it', function (): void {
    $ownerA = portalOwner($this, 'Asha Stores', '8000000001');
    $id = portalCall($this, $ownerA, 'POST', 'access/staff', ['name' => 'Pavan Packer', 'phone' => '8000000003', 'role' => 'packer'])->json('data.id');
    $oldLink = portalLink($this->sms, '8000000003', 'set-password');

    // Name only: no new SMS. New mobile: invite to the new number, old link is dead.
    $sent = count($this->sms->sent);
    portalCall($this, $ownerA, 'PATCH', "access/staff/{$id}", ['name' => 'Pavan P', 'phone' => '8000000003', 'role' => 'packer'])->assertOk();
    expect($this->sms->sent)->toHaveCount($sent);
    portalCall($this, $ownerA, 'PATCH', "access/staff/{$id}", ['name' => 'Pavan P', 'phone' => '8000000005', 'role' => 'packer'])->assertOk();

    portalSetPassword($this, $oldLink, 'Packer-Pass-123')->assertStatus(400)->assertJsonPath('code', 'RESET_TOKEN_INVALID');
    portalSetPassword($this, portalLink($this->sms, '8000000005', 'set-password'), 'Packer-Pass-123')->assertNoContent();

    // Active now: a new mobile is just the new login id, no link.
    $sent = count($this->sms->sent);
    portalCall($this, $ownerA, 'PATCH', "access/staff/{$id}", ['name' => 'Pavan P', 'phone' => '8000000006', 'role' => 'packer'])->assertOk();
    expect($this->sms->sent)->toHaveCount($sent);
    portalSignIn($this, '8000000006', 'Packer-Pass-123');
});

it('records the IP and device of the browser behind the vendor web and Kong', function (): void {
    config(['api.trusted_proxies' => ['10.42.0.0/16']]);
    (new AppServiceProvider(app()))->configureTrustedProxies();
    VendorUser::factory()->create(['phone' => '+918000000001']);

    $this->withServerVariables(['REMOTE_ADDR' => '10.42.0.12'])
        ->postJson('/vendor/v1/auth/login', ['identifier' => '8000000001', 'password' => VendorUserFactory::PASSWORD], [
            'X-Forwarded-For' => '203.0.113.7, 10.42.0.9',
            'User-Agent' => 'Firefox/133',
        ])->assertOk();

    $session = VendorSession::query()->sole();
    expect($session->ip_address)->toBe('203.0.113.7')
        ->and($session->user_agent)->toBe('Firefox/133');
});
