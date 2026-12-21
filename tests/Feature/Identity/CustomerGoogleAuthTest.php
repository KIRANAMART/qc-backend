<?php

declare(strict_types=1);

use App\Modules\Identity\Application\CustomerAuth\Google\GoogleIdentity;
use App\Modules\Identity\Application\CustomerAuth\Google\VerifiesGoogleIdToken;
use App\Modules\Identity\Domain\Models\Customer;
use App\Modules\Identity\Infrastructure\Google\DisabledGoogleIdTokenVerifier;
use App\Modules\Notifications\Contracts\SmsSender;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Fakes\FakeGoogleIdTokenVerifier;
use Tests\Fakes\FakeSmsSender;

/*
 * KAN-162 (IAM-B5.3): Google sign-in behind VerifiesGoogleIdToken (fake here; real verifier in IAM-I5).
 */

uses(RefreshDatabase::class);

beforeEach(function (): void {
    $this->google = new FakeGoogleIdTokenVerifier;
    $this->app->instance(VerifiesGoogleIdToken::class, $this->google);
    $this->sms = new FakeSmsSender;
    $this->app->instance(SmsSender::class, $this->sms);
});

it('is switched off until the real verifier is configured', function (): void {
    $this->app->forgetInstance(VerifiesGoogleIdToken::class);
    expect(app(VerifiesGoogleIdToken::class))->toBeInstanceOf(DisabledGoogleIdTokenVerifier::class);

    $this->postJson('/customer/v1/auth/google', ['id_token' => 'anything'])
        ->assertStatus(503)->assertJsonPath('code', 'GOOGLE_SIGN_IN_UNAVAILABLE');
});

it('rejects a token Google does not accept', function (): void {
    $this->postJson('/customer/v1/auth/google', ['id_token' => 'forged'])
        ->assertStatus(401)->assertJsonPath('code', 'GOOGLE_TOKEN_INVALID');
});

it('links to the account with the same verified email and signs in', function (): void {
    $customer = Customer::factory()->create(['email' => 'priya@example.com']);
    $this->google->accept('tok', new GoogleIdentity('g-123', 'Priya@Example.com', true, 'Priya'));

    $this->postJson('/customer/v1/auth/google', ['id_token' => 'tok'])
        ->assertOk()
        ->assertJsonPath('data.user.id', $customer->id)
        ->assertJsonPath('data.user.google_linked', true)
        ->assertJsonPath('data.user.email_verified', true);

    // Next time Google is found by its id, even if the Google email changed.
    $this->google->accept('tok2', new GoogleIdentity('g-123', 'priya.new@example.com', true, 'Priya'));
    $this->postJson('/customer/v1/auth/google', ['id_token' => 'tok2'])->assertOk()->assertJsonPath('data.user.id', $customer->id);
});

it('does not link by an email Google has not verified', function (): void {
    Customer::factory()->create(['email' => 'priya@example.com']);
    $this->google->accept('tok', new GoogleIdentity('g-9', 'priya@example.com', false, null));

    $this->postJson('/customer/v1/auth/google', ['id_token' => 'tok'])
        ->assertStatus(202)->assertJsonPath('data.status', 'phone_required');
});

it('asks a new Google user for a mobile, then links Google to that mobile account', function (): void {
    $this->google->accept('tok', new GoogleIdentity('g-new', 'new@example.com', true, 'New Shopper'));

    $link = $this->postJson('/customer/v1/auth/google', ['id_token' => 'tok'])
        ->assertStatus(202)
        ->assertJsonPath('data.status', 'phone_required')
        ->assertJsonPath('data.email', 'new@example.com')
        ->json('data.google_link_token');

    $this->postJson('/customer/v1/auth/otp/request', ['phone' => '9000000001'])->assertStatus(202);
    $this->postJson('/customer/v1/auth/otp/verify', [
        'phone' => '9000000001', 'code' => $this->sms->lastCode('+919000000001'), 'google_link_token' => $link,
    ])
        ->assertOk()
        ->assertJsonPath('data.is_new_customer', true)
        ->assertJsonPath('data.user.phone', '+919000000001')
        ->assertJsonPath('data.user.email', 'new@example.com')
        ->assertJsonPath('data.user.name', 'New Shopper')
        ->assertJsonPath('data.user.google_linked', true);

    // The link token works once.
    $this->travel(31)->seconds();
    $this->postJson('/customer/v1/auth/otp/request', ['phone' => '9000000001'])->assertStatus(202);
    $this->postJson('/customer/v1/auth/otp/verify', [
        'phone' => '9000000001', 'code' => $this->sms->lastCode('+919000000001'), 'google_link_token' => $link,
    ])->assertStatus(400)->assertJsonPath('code', 'LINK_INVALID');
});
