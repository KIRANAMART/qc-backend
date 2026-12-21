<?php

declare(strict_types=1);

namespace App\Modules\Identity\Infrastructure\Google;

use App\Modules\Identity\Application\CustomerAuth\CustomerAuthException;
use App\Modules\Identity\Application\CustomerAuth\Google\GoogleIdentity;
use App\Modules\Identity\Application\CustomerAuth\Google\VerifiesGoogleIdToken;
use Firebase\JWT\JWK;
use Firebase\JWT\JWT;
use Illuminate\Contracts\Cache\Repository as Cache;
use Illuminate\Http\Client\Factory as Http;
use Throwable;

/**
 * Google driver "google" (KAN-174, IAM-I5): checks a Google ID token from Google Identity Services.
 *
 * - Signature: RS256 with one of Google's public keys (JWKS from GOOGLE_CERTS_URL, cached as long as Google's
 *   Cache-Control says; fetched again once when a token names a key we do not have, i.e. after a key rotation).
 * - Claims: iss is Google, aud is one of our OAuth client ids, exp/iat/nbf valid (60 s clock leeway), sub set.
 * Google being unreachable is 503 GOOGLE_SIGN_IN_UNAVAILABLE (the customer can use OTP); a bad token is 401.
 */
final class GoogleIdTokenVerifier implements VerifiesGoogleIdToken
{
    public const CERTS_URL = 'https://www.googleapis.com/oauth2/v3/certs';

    private const ISSUERS = ['accounts.google.com', 'https://accounts.google.com'];

    private const CACHE_KEY = 'identity:google:jwks';

    private const LEEWAY_SECONDS = 60;

    /** @param  list<string>  $clientIds */
    public function __construct(
        private readonly array $clientIds,
        private readonly Cache $cache,
        private readonly Http $http,
        private readonly string $certsUrl = self::CERTS_URL,
    ) {}

    public function verify(string $idToken): GoogleIdentity
    {
        if ($this->clientIds === []) {
            throw CustomerAuthException::googleUnavailable();
        }

        $claims = $this->decode($idToken, $this->keys(refresh: false))
            ?? $this->decode($idToken, $this->keys(refresh: true), final: true);

        $issuer = $claims['iss'] ?? null;
        $audience = $claims['aud'] ?? null;
        $subject = $claims['sub'] ?? null;
        if (! in_array($issuer, self::ISSUERS, true)
            || ! is_string($audience) || ! in_array($audience, $this->clientIds, true)
            || ! is_string($subject) || $subject === '') {
            throw CustomerAuthException::invalidGoogleToken();
        }

        $email = $claims['email'] ?? null;

        return new GoogleIdentity(
            subject: $subject,
            email: is_string($email) && $email !== '' ? $email : null,
            // Older tokens send "true" as a string.
            emailVerified: ($claims['email_verified'] ?? false) === true || ($claims['email_verified'] ?? null) === 'true',
            name: isset($claims['name']) && is_string($claims['name']) ? $claims['name'] : null,
        );
    }

    /**
     * @param  array{keys: list<array<string, mixed>>}  $jwks
     * @return array<string, mixed>|null null = signed with a key we do not know (retry with fresh keys)
     */
    private function decode(string $idToken, array $jwks, bool $final = false): ?array
    {
        $leeway = JWT::$leeway;
        JWT::$leeway = self::LEEWAY_SECONDS;
        try {
            $payload = JWT::decode($idToken, JWK::parseKeySet($jwks, 'RS256'));
        } catch (\UnexpectedValueException $e) {
            // php-jwt reports an unknown "kid" this way: Google may have rotated its keys since we cached them.
            if (! $final && str_contains($e->getMessage(), '"kid" invalid')) {
                return null;
            }
            throw CustomerAuthException::invalidGoogleToken();
        } catch (Throwable) {
            throw CustomerAuthException::invalidGoogleToken();
        } finally {
            JWT::$leeway = $leeway;
        }

        /** @var array<string, mixed> */
        return json_decode((string) json_encode($payload), true);
    }

    /** @return array{keys: list<array<string, mixed>>} */
    private function keys(bool $refresh): array
    {
        if (! $refresh) {
            $cached = $this->cache->get(self::CACHE_KEY);
            if (is_array($cached) && isset($cached['keys'])) {
                /** @var array{keys: list<array<string, mixed>>} $cached */
                return $cached;
            }
        }

        try {
            $response = $this->http->timeout(5)->retry(2, 200, throw: false)->get($this->certsUrl);
        } catch (Throwable) {
            throw CustomerAuthException::googleUnavailable();
        }
        $jwks = $response->json();
        if (! $response->successful() || ! is_array($jwks) || ! isset($jwks['keys']) || ! is_array($jwks['keys']) || $jwks['keys'] === []) {
            throw CustomerAuthException::googleUnavailable();
        }

        /** @var array{keys: list<array<string, mixed>>} $jwks */
        $this->cache->put(self::CACHE_KEY, $jwks, $this->maxAge((string) $response->header('Cache-Control')));

        return $jwks;
    }

    /** Seconds from Google's Cache-Control max-age (usually ~6 h), kept between 5 min and 24 h. */
    private function maxAge(string $cacheControl): int
    {
        $seconds = preg_match('/max-age=(\d+)/', $cacheControl, $m) === 1 ? (int) $m[1] : 3600;

        return max(300, min(86400, $seconds));
    }
}
