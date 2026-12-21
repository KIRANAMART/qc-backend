<?php

declare(strict_types=1);

use App\Modules\Identity\Domain\Models\StaffUser;
use App\Modules\Identity\Infrastructure\Notifications\StaffPasswordResetNotification;
use Database\Factories\StaffUserFactory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Log\Events\MessageLogged;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Notification;

/*
 * KAN-158 (IAM-B1.3): forgot and reset password.
 */

uses(RefreshDatabase::class);

const NEW_PASSWORD = 'Brand-New-Pass-42';

function requestResetToken(object $test, StaffUser $user): string
{
    Notification::fake();
    $test->postJson('/admin/v1/auth/password/forgot', ['identifier' => $user->email])->assertStatus(202);

    $token = null;
    Notification::assertSentTo($user, StaffPasswordResetNotification::class, function (StaffPasswordResetNotification $n) use (&$token): bool {
        $token = $n->token;

        return str_contains($n->resetUrl(), 'reset-password?token=');
    });

    return (string) $token;
}

it('emails a reset link and gives the same answer for unknown accounts', function (): void {
    Notification::fake();
    $user = StaffUser::factory()->create();

    $known = $this->postJson('/admin/v1/auth/password/forgot', ['identifier' => $user->email])->assertStatus(202);
    $unknown = $this->postJson('/admin/v1/auth/password/forgot', ['identifier' => 'nobody@kiranamart.test'])->assertStatus(202);

    expect($known->json())->toBe($unknown->json());
    Notification::assertSentToTimes($user, StaffPasswordResetNotification::class, 1);
});

it('resets the password, signs out every session and lifts a lockout', function (): void {
    $user = StaffUser::factory()->create();
    $access = $this->postJson('/admin/v1/auth/login', ['identifier' => $user->email, 'password' => StaffUserFactory::PASSWORD])
        ->json('data.access_token');
    $user->forceFill(['locked_until' => now()->addMinutes(10)])->save();

    $token = requestResetToken($this, $user);

    $this->postJson('/admin/v1/auth/password/reset', [
        'token' => $token, 'password' => NEW_PASSWORD, 'password_confirmation' => NEW_PASSWORD,
    ])->assertNoContent();

    $this->withToken($access)->getJson('/admin/v1/auth/me')->assertStatus(401);
    $this->postJson('/admin/v1/auth/login', ['identifier' => $user->email, 'password' => NEW_PASSWORD])->assertOk();
    $this->postJson('/admin/v1/auth/login', ['identifier' => $user->email, 'password' => StaffUserFactory::PASSWORD])->assertStatus(401);
});

it('accepts a reset link only once and only for 30 minutes', function (): void {
    $user = StaffUser::factory()->create();
    $body = fn (string $token): array => ['token' => $token, 'password' => NEW_PASSWORD, 'password_confirmation' => NEW_PASSWORD];

    $token = requestResetToken($this, $user);
    $this->postJson('/admin/v1/auth/password/reset', $body($token))->assertNoContent();
    $this->postJson('/admin/v1/auth/password/reset', $body($token))
        ->assertStatus(400)
        ->assertJsonPath('code', 'RESET_TOKEN_INVALID');

    $late = requestResetToken($this, $user);
    $this->travel(31)->minutes();
    $this->postJson('/admin/v1/auth/password/reset', [
        'token' => $late, 'password' => 'Another-Pass-77', 'password_confirmation' => 'Another-Pass-77',
    ])->assertStatus(400)->assertJsonPath('code', 'RESET_TOKEN_INVALID');
});

it('enforces the password policy and refuses the last 3 passwords', function (): void {
    $user = StaffUser::factory()->create();
    $token = requestResetToken($this, $user);

    $this->postJson('/admin/v1/auth/password/reset', ['token' => $token, 'password' => 'short', 'password_confirmation' => 'short'])
        ->assertStatus(400)
        ->assertJsonPath('errors.0.field', 'password');

    $this->postJson('/admin/v1/auth/password/reset', [
        'token' => $token, 'password' => StaffUserFactory::PASSWORD, 'password_confirmation' => StaffUserFactory::PASSWORD,
    ])->assertStatus(400)->assertJsonPath('errors.0.field', 'password');
});

it('limits forgot password to 3 requests per hour per account', function (): void {
    Notification::fake();
    $user = StaffUser::factory()->create();

    foreach (range(1, 3) as $try) {
        $this->postJson('/admin/v1/auth/password/forgot', ['identifier' => $user->email])->assertStatus(202);
    }

    $this->postJson('/admin/v1/auth/password/forgot', ['identifier' => $user->email])
        ->assertStatus(429)
        ->assertJsonPath('code', 'RATE_LIMITED');
});

it('never writes a password to the log', function (): void {
    $logged = [];
    Event::listen(MessageLogged::class, function (MessageLogged $event) use (&$logged): void {
        $logged[] = $event->message.json_encode($event->context);
    });
    $user = StaffUser::factory()->create();

    $this->postJson('/admin/v1/auth/login', ['identifier' => $user->email, 'password' => 'Typo-Password-9']);
    $this->postJson('/admin/v1/auth/login', ['identifier' => $user->email, 'password' => StaffUserFactory::PASSWORD]);
    $token = requestResetToken($this, $user);
    $this->postJson('/admin/v1/auth/password/reset', ['token' => $token, 'password' => NEW_PASSWORD, 'password_confirmation' => NEW_PASSWORD]);

    foreach ([StaffUserFactory::PASSWORD, 'Typo-Password-9', NEW_PASSWORD] as $secret) {
        expect(implode("\n", $logged))->not->toContain($secret);
    }
});
