<?php

declare(strict_types=1);

use App\Modules\Identity\Domain\Models\Customer;
use App\Modules\Notifications\Contracts\SmsSender;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Fakes\FakeSmsSender;

/*
 * KAN-162 (IAM-B5.1): customer OTP request + verify. 6 digits, 5 min expiry, resend after 30 s,
 * max 3 resends / 15 min, 5 wrong codes = 15 min lock, 5 sends per number per hour.
 */

uses(RefreshDatabase::class);

const OTP_PHONE = '+919876543210';

beforeEach(function (): void {
    $this->sms = new FakeSmsSender;
    $this->app->instance(SmsSender::class, $this->sms);
});

it('sends a 6-digit code and signs in, creating the account on first use', function (): void {
    $this->postJson('/customer/v1/auth/otp/request', ['phone' => '98765 43210'])
        ->assertStatus(202)
        ->assertJsonPath('data.phone', OTP_PHONE)
        ->assertJsonPath('data.resends_left', 3);

    $code = $this->sms->lastCode(OTP_PHONE);
    expect($code)->toMatch('/\A\d{6}\z/')
        ->and($this->sms->sent[0]['message'])->toContain('expires in 5 minutes');

    $response = $this->postJson('/customer/v1/auth/otp/verify', ['phone' => OTP_PHONE, 'code' => $code])
        ->assertOk()
        ->assertJsonPath('data.is_new_customer', true)
        ->assertJsonPath('data.user.phone', OTP_PHONE)
        ->assertJsonPath('data.user.profile_completed', false);

    expect($response->json('data.access_token'))->toStartWith('qcca_')
        ->and($response->json('data.refresh_token'))->toStartWith('qccr_')
        ->and(now()->diffInDays($response->json('data.refresh_token_expires_at')))->toEqualWithDelta(30, 0.01)
        ->and(Customer::query()->count())->toBe(1);

    // Second sign-in: same account, not new; the used code does not work again.
    $this->postJson('/customer/v1/auth/otp/verify', ['phone' => OTP_PHONE, 'code' => $code])
        ->assertStatus(400)->assertJsonPath('code', 'OTP_EXPIRED');

    $this->travel(31)->seconds();
    $this->postJson('/customer/v1/auth/otp/request', ['phone' => OTP_PHONE])->assertStatus(202);
    $this->postJson('/customer/v1/auth/otp/verify', ['phone' => OTP_PHONE, 'code' => $this->sms->lastCode(OTP_PHONE)])
        ->assertOk()
        ->assertJsonPath('data.is_new_customer', false);

    expect(Customer::query()->count())->toBe(1);
});

it('rejects a code after 5 minutes', function (): void {
    $this->postJson('/customer/v1/auth/otp/request', ['phone' => OTP_PHONE])->assertStatus(202);
    $code = $this->sms->lastCode(OTP_PHONE);

    $this->travel(5)->minutes();
    $this->travel(1)->seconds();

    $this->postJson('/customer/v1/auth/otp/verify', ['phone' => OTP_PHONE, 'code' => $code])
        ->assertStatus(400)->assertJsonPath('code', 'OTP_EXPIRED');
});

it('waits 30 seconds between codes and allows 3 resends per 15 minutes', function (): void {
    // The hourly route limit (5 per number) is tested on its own.
    config(['api.rate_limits.otp_per_phone_per_hour' => 100]);

    $this->postJson('/customer/v1/auth/otp/request', ['phone' => OTP_PHONE])->assertStatus(202);

    $this->postJson('/customer/v1/auth/otp/request', ['phone' => OTP_PHONE])
        ->assertStatus(429)
        ->assertJsonPath('code', 'OTP_RESEND_TOO_SOON')
        ->assertHeader('Retry-After', '30');

    foreach ([2, 1, 0] as $left) {
        $this->travel(31)->seconds();
        $this->postJson('/customer/v1/auth/otp/request', ['phone' => OTP_PHONE])
            ->assertStatus(202)->assertJsonPath('data.resends_left', $left);
    }

    $this->travel(31)->seconds();
    $this->postJson('/customer/v1/auth/otp/request', ['phone' => OTP_PHONE])
        ->assertStatus(429)->assertJsonPath('code', 'OTP_RESEND_LIMIT');

    // A new 15-minute window allows codes again.
    $this->travel(15)->minutes();
    $this->postJson('/customer/v1/auth/otp/request', ['phone' => OTP_PHONE])->assertStatus(202);

    expect($this->sms->sent)->toHaveCount(5);
});

it('locks the number for 15 minutes after 5 wrong codes', function (): void {
    $this->postJson('/customer/v1/auth/otp/request', ['phone' => OTP_PHONE])->assertStatus(202);
    $code = $this->sms->lastCode(OTP_PHONE);
    $wrong = $code === '000000' ? '111111' : '000000';

    foreach ([4, 3, 2, 1] as $left) {
        $this->postJson('/customer/v1/auth/otp/verify', ['phone' => OTP_PHONE, 'code' => $wrong])
            ->assertStatus(400)
            ->assertJsonPath('code', 'OTP_INVALID')
            ->assertJsonPath('detail', "The code is incorrect. {$left} attempts left.");
    }

    $this->postJson('/customer/v1/auth/otp/verify', ['phone' => OTP_PHONE, 'code' => $wrong])
        ->assertStatus(423)->assertJsonPath('code', 'OTP_LOCKED')->assertHeader('Retry-After', '900');

    // Even the right code and a new code are refused while locked.
    $this->postJson('/customer/v1/auth/otp/verify', ['phone' => OTP_PHONE, 'code' => $code])->assertStatus(423);
    $this->travel(1)->minutes();
    $this->postJson('/customer/v1/auth/otp/request', ['phone' => OTP_PHONE])->assertStatus(423);

    $this->travel(15)->minutes();
    $this->postJson('/customer/v1/auth/otp/request', ['phone' => OTP_PHONE])->assertStatus(202);
    $this->postJson('/customer/v1/auth/otp/verify', ['phone' => OTP_PHONE, 'code' => $this->sms->lastCode(OTP_PHONE)])->assertOk();
});

it('limits codes to 5 per number per hour, however the number is typed', function (): void {
    // Lift the 15-minute resend cap so only the hourly route limit is tested.
    config(['identity.customer.otp_max_resends' => 100]);

    foreach (['9876543210', '+91 98765 43210', '919876543210', '+919876543210', '98765-43210'] as $typed) {
        $this->postJson('/customer/v1/auth/otp/request', ['phone' => $typed])->assertStatus(202);
        $this->travel(31)->seconds();
    }

    $this->postJson('/customer/v1/auth/otp/request', ['phone' => OTP_PHONE])
        ->assertStatus(429)->assertJsonPath('code', 'RATE_LIMITED');

    // Other numbers still work.
    $this->postJson('/customer/v1/auth/otp/request', ['phone' => '9876500000'])->assertStatus(202);
});

it('validates the mobile number and the code', function (): void {
    $this->postJson('/customer/v1/auth/otp/request', ['phone' => '12345'])
        ->assertStatus(400)
        ->assertJsonPath('code', 'VALIDATION_FAILED')
        ->assertJsonPath('errors.0.field', 'phone');

    $this->postJson('/customer/v1/auth/otp/verify', ['phone' => OTP_PHONE, 'code' => '12ab'])
        ->assertStatus(400)
        ->assertJsonPath('errors.0.field', 'code');
});

it('refuses a blocked customer', function (): void {
    Customer::factory()->blocked()->create(['phone' => OTP_PHONE]);

    $this->postJson('/customer/v1/auth/otp/request', ['phone' => OTP_PHONE])->assertStatus(202);
    $this->postJson('/customer/v1/auth/otp/verify', ['phone' => OTP_PHONE, 'code' => $this->sms->lastCode(OTP_PHONE)])
        ->assertStatus(403)->assertJsonPath('code', 'ACCOUNT_DISABLED');
});

it('never stores the code in plain text', function (): void {
    $this->postJson('/customer/v1/auth/otp/request', ['phone' => OTP_PHONE])->assertStatus(202);
    $code = $this->sms->lastCode(OTP_PHONE);

    $row = (array) DB::table('identity.customer_otps')->where('phone', OTP_PHONE)->first();

    expect(json_encode($row))->not->toContain($code);
});
