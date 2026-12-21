<?php

declare(strict_types=1);

use App\Modules\Identity\Domain\Models\Customer;
use App\Modules\Identity\Infrastructure\Notifications\CustomerPasswordResetNotification;
use App\Modules\Identity\Infrastructure\Notifications\CustomerVerifyEmailNotification;
use App\Modules\Notifications\Contracts\SmsSender;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Notification;
use Tests\Fakes\FakeGoogleKeys;
use Tests\Fakes\FakeSmsSender;

/*
 * KAN-174 (IAM-I5, AC3): signing in by OTP, email and Google with the same person ends in ONE account.
 * Real Google verifier (driver "google") against a fake Google; SMS through the fake sender.
 */

uses(RefreshDatabase::class);

beforeEach(function (): void {
    Notification::fake();
    config([
        'identity.customer.google_driver' => 'google',
        'identity.customer.google_client_ids' => [FakeGoogleKeys::CLIENT_ID],
        'cache.default' => 'array',
    ]);
    Cache::flush();
    $this->google = (new FakeGoogleKeys)->serve();
    $this->sms = new FakeSmsSender;
    $this->app->instance(SmsSender::class, $this->sms);
});

function journeyLinkToken(Customer $customer, string $notification): string
{
    $token = null;
    Notification::assertSentTo($customer, $notification, function ($sent) use (&$token): bool {
        $token = $sent->token;

        return true;
    });

    return (string) $token;
}

/** @return array<string, mixed> tokens resource */
function journeyOtpSignIn(object $test, string $phone, ?string $googleLinkToken = null): array
{
    $test->travel(31)->seconds(); // a new code for the same number only after 30 s
    $test->postJson('/customer/v1/auth/otp/request', ['phone' => $phone])->assertStatus(202);

    return $test->postJson('/customer/v1/auth/otp/verify', array_filter([
        'phone' => $phone,
        'code' => $test->sms->lastCode('+91'.substr((string) preg_replace('/\D/', '', $phone), -10)),
        'google_link_token' => $googleLinkToken,
    ]))->assertOk()->json('data');
}

it('mobile first: OTP, then email + password, then Google all open the same account', function (): void {
    // 1. OTP on a new mobile creates the account.
    $otp = journeyOtpSignIn($this, '9811100001');
    expect($otp['is_new_customer'])->toBeTrue();
    $id = $otp['user']['id'];

    // 2. Complete profile with an email, confirm it, set a password with "forgot password".
    $this->withToken($otp['access_token'])
        ->patchJson('/customer/v1/auth/me', ['name' => 'Kavya Iyer', 'email' => 'kavya@gmail.com'])->assertOk();
    $customer = Customer::query()->findOrFail($id);
    $this->postJson('/customer/v1/auth/email/verify', ['token' => journeyLinkToken($customer, CustomerVerifyEmailNotification::class)])
        ->assertNoContent();
    $this->postJson('/customer/v1/auth/password/forgot', ['email' => 'kavya@gmail.com'])->assertStatus(202);
    $this->postJson('/customer/v1/auth/password/reset', [
        'token' => journeyLinkToken($customer, CustomerPasswordResetNotification::class), 'password' => 'kavya2026',
    ])->assertNoContent();

    // 3. Email + password login: same account.
    $this->postJson('/customer/v1/auth/login', ['email' => 'kavya@gmail.com', 'password' => 'kavya2026'])
        ->assertOk()->assertJsonPath('data.user.id', $id)->assertJsonPath('data.user.phone', '+919811100001');

    // 4. Google with the same (Google-verified) email: linked to the same account, then found by Google id.
    $this->postJson('/customer/v1/auth/google', ['id_token' => $this->google->token(['sub' => 'g-kavya', 'email' => 'kavya@gmail.com'])])
        ->assertOk()->assertJsonPath('data.user.id', $id)->assertJsonPath('data.user.google_linked', true);
    $this->postJson('/customer/v1/auth/google', ['id_token' => $this->google->token(['sub' => 'g-kavya', 'email' => 'kavya.new@gmail.com'])])
        ->assertOk()->assertJsonPath('data.user.id', $id);

    // 5. OTP again: still the same, now complete, account.
    $again = journeyOtpSignIn($this, '98111 00001');
    expect($again['user']['id'])->toBe($id)
        ->and($again['is_new_customer'])->toBeFalse()
        ->and($again['user'])->toMatchArray(['email_verified' => true, 'has_password' => true, 'google_linked' => true]);

    expect(Customer::query()->count())->toBe(1);
});

it('Google first: a new Google account verifies a mobile and later OTP and email land in the same account', function (): void {
    $link = $this->postJson('/customer/v1/auth/google', ['id_token' => $this->google->token(['sub' => 'g-arjun', 'email' => 'arjun@gmail.com', 'name' => 'Arjun Das'])])
        ->assertStatus(202)->assertJsonPath('data.status', 'phone_required')->json('data.google_link_token');

    $first = journeyOtpSignIn($this, '9811100002', $link);
    $id = $first['user']['id'];
    expect($first['user'])->toMatchArray(['phone' => '+919811100002', 'email' => 'arjun@gmail.com', 'google_linked' => true]);

    // Google again: signed straight in.
    $this->postJson('/customer/v1/auth/google', ['id_token' => $this->google->token(['sub' => 'g-arjun', 'email' => 'arjun@gmail.com'])])
        ->assertOk()->assertJsonPath('data.user.id', $id);

    // OTP on the same mobile: same account.
    expect(journeyOtpSignIn($this, '9811100002')['user']['id'])->toBe($id);

    // Email: the Google-verified email takes a password through "forgot password", then logs in.
    $this->postJson('/customer/v1/auth/password/forgot', ['email' => 'arjun@gmail.com'])->assertStatus(202);
    $this->postJson('/customer/v1/auth/password/reset', [
        'token' => journeyLinkToken(Customer::query()->findOrFail($id), CustomerPasswordResetNotification::class), 'password' => 'arjun2026',
    ])->assertNoContent();
    $this->postJson('/customer/v1/auth/login', ['email' => 'arjun@gmail.com', 'password' => 'arjun2026'])
        ->assertOk()->assertJsonPath('data.user.id', $id);

    expect(Customer::query()->count())->toBe(1);
});

it('never merges two accounts: a different email account cannot take a mobile that already has one', function (): void {
    $owner = journeyOtpSignIn($this, '9811100003');

    $this->postJson('/customer/v1/auth/register', ['email' => 'other@example.com', 'password' => 'other2026', 'name' => 'Other'])->assertCreated();
    $other = Customer::query()->where('email', 'other@example.com')->sole();
    $this->postJson('/customer/v1/auth/email/verify', ['token' => journeyLinkToken($other, CustomerVerifyEmailNotification::class)])->assertNoContent();
    $access = $this->postJson('/customer/v1/auth/login', ['email' => 'other@example.com', 'password' => 'other2026'])->json('data.access_token');

    $this->travel(31)->seconds();
    $this->postJson('/customer/v1/auth/otp/request', ['phone' => '9811100003'])->assertStatus(202);
    $this->withToken($access)->postJson('/customer/v1/auth/me/phone', ['phone' => '9811100003', 'code' => $this->sms->lastCode('+919811100003')])
        ->assertStatus(409)->assertJsonPath('code', 'PHONE_TAKEN');

    expect(journeyOtpSignIn($this, '9811100003')['user']['id'])->toBe($owner['user']['id']);
});
