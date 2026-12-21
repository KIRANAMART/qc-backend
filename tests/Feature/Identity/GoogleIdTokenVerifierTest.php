<?php

declare(strict_types=1);

use App\Modules\Identity\Application\CustomerAuth\CustomerAuthException;
use App\Modules\Identity\Application\CustomerAuth\Google\VerifiesGoogleIdToken;
use App\Modules\Identity\Infrastructure\Google\GoogleIdTokenVerifier;
use Illuminate\Support\Facades\Cache;
use Tests\Fakes\FakeGoogleKeys;

/*
 * KAN-174 (IAM-I5.4): the real Google ID token check, against a fake Google (own RSA keys, Http::fake).
 */

beforeEach(function (): void {
    config([
        'identity.customer.google_driver' => 'google',
        'identity.customer.google_client_ids' => ['other-app.apps.googleusercontent.com', FakeGoogleKeys::CLIENT_ID],
        'cache.default' => 'array',
    ]);
    Cache::flush();
    $this->keys = (new FakeGoogleKeys)->serve();
    $this->verifier = app(VerifiesGoogleIdToken::class);
});

/** @return array{0: int, 1: string} status + code of the CustomerAuthException */
function googleFailure(callable $run): array
{
    try {
        $run();
    } catch (CustomerAuthException $e) {
        return [$e->getStatusCode(), $e->problemCode()];
    }

    return [200, 'OK'];
}

it('is the real verifier when the driver is google', function (): void {
    expect($this->verifier)->toBeInstanceOf(GoogleIdTokenVerifier::class);
});

it('accepts a Google ID token for one of our client ids and reads who it is', function (): void {
    $identity = $this->verifier->verify($this->keys->token());

    expect($identity->subject)->toBe('110000000000000000001')
        ->and($identity->email)->toBe('shopper@gmail.com')
        ->and($identity->emailVerified)->toBeTrue()
        ->and($identity->name)->toBe('Google Shopper');

    // Old-style issuer and "true" as a string are Google too.
    $identity = $this->verifier->verify($this->keys->token(['iss' => 'accounts.google.com', 'email_verified' => 'true']));
    expect($identity->emailVerified)->toBeTrue();
});

it('caches Google keys instead of fetching them for every sign-in', function (): void {
    $this->verifier->verify($this->keys->token());
    $this->verifier->verify($this->keys->token());

    expect($this->keys->certsRequests)->toBe(1);
});

it('fetches the keys again once after Google rotates them', function (): void {
    $this->verifier->verify($this->keys->token());
    $this->keys->rotate('test-key-2');

    $this->verifier->verify($this->keys->token());
    expect($this->keys->certsRequests)->toBe(2);
});

it('rejects tokens that are not for us or not from Google', function (array $claims): void {
    expect(googleFailure(fn () => $this->verifier->verify($this->keys->token($claims))))
        ->toBe([401, 'GOOGLE_TOKEN_INVALID']);
})->with([
    'another app (audience)' => [['aud' => 'someone-else.apps.googleusercontent.com', 'azp' => 'someone-else']],
    'another issuer' => [['iss' => 'https://evil.example.com']],
    'expired' => [['iat' => time() - 7200, 'exp' => time() - 3600]],
    'no subject' => [['sub' => '']],
]);

it('rejects a token signed with a key that is not Google’s', function (): void {
    $forged = $this->keys->token([], FakeGoogleKeys::newKey());

    expect(googleFailure(fn () => $this->verifier->verify($forged)))->toBe([401, 'GOOGLE_TOKEN_INVALID'])
        ->and(googleFailure(fn () => $this->verifier->verify('not-a-jwt')))->toBe([401, 'GOOGLE_TOKEN_INVALID']);
});

it('says unavailable (503) when Google keys cannot be fetched or no client id is set', function (): void {
    $this->keys->down = true;
    $token = $this->keys->token();
    expect(googleFailure(fn () => app(VerifiesGoogleIdToken::class)->verify($token)))->toBe([503, 'GOOGLE_SIGN_IN_UNAVAILABLE']);

    config(['identity.customer.google_client_ids' => []]);
    expect(googleFailure(fn () => app(VerifiesGoogleIdToken::class)->verify($token)))->toBe([503, 'GOOGLE_SIGN_IN_UNAVAILABLE']);
});
