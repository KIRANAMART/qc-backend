<?php

declare(strict_types=1);

use App\Modules\Identity\Domain\Models\Customer;
use App\Modules\Identity\Infrastructure\Notifications\CustomerPasswordResetNotification;
use App\Modules\Identity\Infrastructure\Notifications\CustomerVerifyEmailNotification;
use Database\Factories\CustomerFactory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;

/*
 * KAN-162 (IAM-B5.2): customer email register, confirm, login, lockout, forgot + reset password.
 */

uses(RefreshDatabase::class);

beforeEach(function (): void {
    Notification::fake();
    config(['api.rate_limits.login_per_identifier_per_minute' => 100]);
});

function sentToken(Customer $customer, string $notification): string
{
    $token = null;
    Notification::assertSentTo($customer, $notification, function ($sent) use (&$token): bool {
        $token = $sent->token;

        return true;
    });

    return (string) $token;
}

it('registers, confirms the email and then signs in', function (): void {
    $this->postJson('/customer/v1/auth/register', ['email' => 'Asha@Example.com', 'password' => 'shop1234', 'name' => 'Asha'])
        ->assertCreated();

    $customer = Customer::query()->sole();
    expect($customer->email)->toBe('asha@example.com')->and($customer->phone)->toBeNull();

    // Not confirmed yet.
    $this->postJson('/customer/v1/auth/login', ['email' => 'asha@example.com', 'password' => 'shop1234'])
        ->assertStatus(403)->assertJsonPath('code', 'EMAIL_NOT_VERIFIED');

    $token = sentToken($customer, CustomerVerifyEmailNotification::class);
    $this->postJson('/customer/v1/auth/email/verify', ['token' => $token])->assertNoContent();
    $this->postJson('/customer/v1/auth/email/verify', ['token' => $token])->assertStatus(400)->assertJsonPath('code', 'LINK_INVALID');

    $this->postJson('/customer/v1/auth/login', ['email' => 'ASHA@example.com', 'password' => 'shop1234'])
        ->assertOk()
        ->assertJsonPath('data.user.id', $customer->id)
        ->assertJsonPath('data.user.email_verified', true)
        ->assertJsonPath('data.user.has_password', true);
});

it('expires the confirm link after 24 hours and can send a new one', function (): void {
    $this->postJson('/customer/v1/auth/register', ['email' => 'late@example.com', 'password' => 'shop1234'])->assertCreated();
    $customer = Customer::query()->sole();
    $old = sentToken($customer, CustomerVerifyEmailNotification::class);

    $this->travel(25)->hours();
    $this->postJson('/customer/v1/auth/email/verify', ['token' => $old])->assertStatus(400);

    $this->postJson('/customer/v1/auth/email/verification', ['email' => 'late@example.com'])->assertStatus(202);
    $this->postJson('/customer/v1/auth/email/verification', ['email' => 'nobody@example.com'])->assertStatus(202);
    Notification::assertSentToTimes($customer, CustomerVerifyEmailNotification::class, 2);
});

it('refuses an email that already has an account and a weak password', function (): void {
    Customer::factory()->withEmail('taken@example.com')->create();

    $this->postJson('/customer/v1/auth/register', ['email' => 'TAKEN@example.com', 'password' => 'shop1234'])
        ->assertStatus(409)->assertJsonPath('code', 'EMAIL_TAKEN');

    $this->postJson('/customer/v1/auth/register', ['email' => 'new@example.com', 'password' => 'abcdefgh'])
        ->assertStatus(400)->assertJsonPath('errors.0.field', 'password');
});

it('locks the account for 15 minutes after 5 wrong passwords', function (): void {
    $customer = Customer::factory()->withEmail('ravi@example.com')->create();

    foreach (range(1, 4) as $try) {
        $this->postJson('/customer/v1/auth/login', ['email' => 'ravi@example.com', 'password' => 'wrong1234'])
            ->assertStatus(401)->assertJsonPath('code', 'INVALID_CREDENTIALS');
    }
    $this->postJson('/customer/v1/auth/login', ['email' => 'ravi@example.com', 'password' => 'wrong1234'])
        ->assertStatus(423)->assertJsonPath('code', 'ACCOUNT_LOCKED')->assertHeader('Retry-After', '900');

    $this->postJson('/customer/v1/auth/login', ['email' => 'ravi@example.com', 'password' => CustomerFactory::PASSWORD])->assertStatus(423);

    $this->travel(16)->minutes();
    $this->postJson('/customer/v1/auth/login', ['email' => 'ravi@example.com', 'password' => CustomerFactory::PASSWORD])
        ->assertOk()->assertJsonPath('data.user.id', $customer->id);

    // Unknown email: same answer as a wrong password.
    $this->postJson('/customer/v1/auth/login', ['email' => 'nobody@example.com', 'password' => 'wrong1234'])
        ->assertStatus(401)->assertJsonPath('code', 'INVALID_CREDENTIALS');
});

it('resets the password with a single-use 30-minute link and signs out other devices', function (): void {
    $customer = Customer::factory()->withEmail('meera@example.com')->create();
    $old = $this->postJson('/customer/v1/auth/login', ['email' => 'meera@example.com', 'password' => CustomerFactory::PASSWORD])->json('data.access_token');

    $this->postJson('/customer/v1/auth/password/forgot', ['email' => 'meera@example.com'])->assertStatus(202);
    $this->postJson('/customer/v1/auth/password/forgot', ['email' => 'nobody@example.com'])->assertStatus(202);
    $token = sentToken($customer, CustomerPasswordResetNotification::class);

    $this->postJson('/customer/v1/auth/password/reset', ['token' => $token, 'password' => 'newpass99'])->assertNoContent();
    $this->postJson('/customer/v1/auth/password/reset', ['token' => $token, 'password' => 'newpass98'])
        ->assertStatus(400)->assertJsonPath('code', 'LINK_INVALID');

    $this->withToken($old)->getJson('/customer/v1/auth/me')->assertUnauthorized();
    app('auth')->forgetGuards();

    $this->withoutToken()->postJson('/customer/v1/auth/login', ['email' => 'meera@example.com', 'password' => 'newpass99'])->assertOk();
});

it('expires the reset link after 30 minutes', function (): void {
    $customer = Customer::factory()->withEmail('kiran@example.com')->create();
    $this->postJson('/customer/v1/auth/password/forgot', ['email' => 'kiran@example.com'])->assertStatus(202);
    $token = sentToken($customer, CustomerPasswordResetNotification::class);

    $this->travel(31)->minutes();
    $this->postJson('/customer/v1/auth/password/reset', ['token' => $token, 'password' => 'newpass99'])->assertStatus(400);
});
