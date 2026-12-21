<?php

declare(strict_types=1);

use App\Modules\Identity\Application\CustomerAuth\Google\GoogleIdentity;
use App\Modules\Identity\Application\CustomerAuth\Google\VerifiesGoogleIdToken;
use App\Modules\Identity\Domain\Models\Customer;
use App\Modules\Identity\Infrastructure\Notifications\CustomerPasswordResetNotification;
use App\Modules\Notifications\Contracts\SmsSender;
use Database\Factories\CustomerFactory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\Fakes\FakeGoogleIdTokenVerifier;
use Tests\Fakes\FakeSmsSender;

/*
 * KAN-162 (IAM-B5.4 + AC "one account"): refresh, logout, me, complete profile, add mobile,
 * and the same person via OTP, email and Google ending in one customer account.
 */

uses(RefreshDatabase::class);

beforeEach(function (): void {
    Notification::fake();
    $this->sms = new FakeSmsSender;
    $this->app->instance(SmsSender::class, $this->sms);
    $this->google = new FakeGoogleIdTokenVerifier;
    $this->app->instance(VerifiesGoogleIdToken::class, $this->google);
});

function otpSignIn(object $test, string $phone): array
{
    $test->postJson('/customer/v1/auth/otp/request', ['phone' => $phone])->assertStatus(202);

    return $test->postJson('/customer/v1/auth/otp/verify', ['phone' => $phone, 'code' => $test->sms->lastCode($phone)])
        ->assertOk()->json('data');
}

it('ends in ONE account when the same person uses OTP, email and Google', function (): void {
    // 1. OTP sign-in creates the account, then the profile adds an email.
    $first = otpSignIn($this, '+919811112222');
    $id = $first['user']['id'];

    $this->withToken($first['access_token'])
        ->patchJson('/customer/v1/auth/me', ['name' => 'Asha Rao', 'email' => 'asha@example.com'])
        ->assertOk()
        ->assertJsonPath('data.profile_completed', true)
        ->assertJsonPath('data.email_verified', false);
    app('auth')->forgetGuards();

    // 2. Google with that (Google-verified) email signs in to the same account.
    $this->google->accept('tok', new GoogleIdentity('g-asha', 'asha@example.com', true, 'Asha'));
    $this->withoutToken()->postJson('/customer/v1/auth/google', ['id_token' => 'tok'])
        ->assertOk()->assertJsonPath('data.user.id', $id)->assertJsonPath('data.user.google_linked', true);

    // 3. Email: "forgot password" on that email adds a password; email login opens the same account.
    $this->postJson('/customer/v1/auth/password/forgot', ['email' => 'asha@example.com'])->assertStatus(202);
    $customer = Customer::query()->findOrFail($id);
    $token = null;
    Notification::assertSentTo($customer, CustomerPasswordResetNotification::class, function ($n) use (&$token): bool {
        $token = $n->token;

        return true;
    });
    $this->postJson('/customer/v1/auth/password/reset', ['token' => $token, 'password' => 'shop1234'])->assertNoContent();
    $this->postJson('/customer/v1/auth/login', ['email' => 'asha@example.com', 'password' => 'shop1234'])
        ->assertOk()->assertJsonPath('data.user.id', $id);

    // 4. Registering that email again is refused, and OTP on the mobile is still the same account.
    $this->postJson('/customer/v1/auth/register', ['email' => 'asha@example.com', 'password' => 'shop1234'])->assertStatus(409);
    $this->travel(31)->seconds();
    expect(otpSignIn($this, '+919811112222')['user']['id'])->toBe($id)
        ->and(Customer::query()->count())->toBe(1);
});

it('refreshes with rotation, rolls the session 30 days and detects reuse', function (): void {
    $tokens = otpSignIn($this, '+919811113333');

    $this->travel(20)->days();
    $next = $this->postJson('/customer/v1/auth/refresh', ['refresh_token' => $tokens['refresh_token']])->assertOk()->json('data');
    expect(now()->diffInDays($next['refresh_token_expires_at']))->toEqualWithDelta(30, 0.01);

    $this->postJson('/customer/v1/auth/refresh', ['refresh_token' => $tokens['refresh_token']])
        ->assertStatus(401)->assertJsonPath('code', 'REFRESH_TOKEN_REUSED');
    // Reuse ended the whole session.
    $this->postJson('/customer/v1/auth/refresh', ['refresh_token' => $next['refresh_token']])
        ->assertStatus(401)->assertJsonPath('code', 'INVALID_REFRESH_TOKEN');
});

it('ends the session after 30 days without use', function (): void {
    $tokens = otpSignIn($this, '+919811114444');

    $this->travel(31)->days();
    $this->postJson('/customer/v1/auth/refresh', ['refresh_token' => $tokens['refresh_token']])->assertStatus(401);
});

it('returns me, signs out only this device, and rejects staff tokens', function (): void {
    $phone = '+919811115555';
    $a = otpSignIn($this, $phone);
    $this->travel(31)->seconds();
    $b = otpSignIn($this, $phone);

    $this->withToken($a['access_token'])->getJson('/customer/v1/auth/me')
        ->assertOk()->assertJsonPath('data.phone', $phone)->assertJsonMissingPath('data.password');
    app('auth')->forgetGuards();

    $this->withToken($a['access_token'])->postJson('/customer/v1/auth/logout')->assertNoContent();
    app('auth')->forgetGuards();

    $this->withToken($a['access_token'])->getJson('/customer/v1/auth/me')->assertUnauthorized();
    app('auth')->forgetGuards();
    $this->withToken($b['access_token'])->getJson('/customer/v1/auth/me')->assertOk();
    app('auth')->forgetGuards();

    // A customer token is not a staff token and the other way round.
    $this->withToken($b['access_token'])->getJson('/admin/v1/auth/me')->assertUnauthorized();
});

it('validates the profile: name required, email unique', function (): void {
    Customer::factory()->withEmail('used@example.com')->create();
    $tokens = otpSignIn($this, '+919811116666');

    $this->withToken($tokens['access_token'])->patchJson('/customer/v1/auth/me', ['email' => 'x@example.com'])
        ->assertStatus(400)->assertJsonPath('errors.0.field', 'name');
    $this->withToken($tokens['access_token'])->patchJson('/customer/v1/auth/me', ['name' => 'Ravi', 'email' => 'USED@example.com'])
        ->assertStatus(400)->assertJsonPath('errors.0.field', 'email');
});

it('adds a verified mobile to an email account, but never a mobile that has its own account', function (): void {
    Customer::factory()->create(['phone' => '+919811117777']);
    $customer = Customer::factory()->withEmail('nomobile@example.com')->create(['phone' => null, 'phone_verified_at' => null]);
    $access = $this->postJson('/customer/v1/auth/login', ['email' => 'nomobile@example.com', 'password' => CustomerFactory::PASSWORD])->json('data.access_token');

    $this->postJson('/customer/v1/auth/otp/request', ['phone' => '+919811117777'])->assertStatus(202);
    $this->withToken($access)->postJson('/customer/v1/auth/me/phone', ['phone' => '+919811117777', 'code' => $this->sms->lastCode('+919811117777')])
        ->assertStatus(409)->assertJsonPath('code', 'PHONE_TAKEN');

    $this->postJson('/customer/v1/auth/otp/request', ['phone' => '9811118888'])->assertStatus(202);
    $this->withToken($access)->postJson('/customer/v1/auth/me/phone', ['phone' => '9811118888', 'code' => $this->sms->lastCode('+919811118888')])
        ->assertOk()->assertJsonPath('data.phone', '+919811118888')->assertJsonPath('data.id', $customer->id);
});
