<?php

declare(strict_types=1);

namespace Tests\Fakes;

use App\Modules\Identity\Infrastructure\Google\GoogleIdTokenVerifier;
use Firebase\JWT\JWT;
use Illuminate\Support\Facades\Http;
use OpenSSLAsymmetricKey;

/**
 * Plays Google for the real GoogleIdTokenVerifier (KAN-174): an RSA key pair, a JWKS served at Google's
 * certs URL via Http::fake(), and ID tokens signed like Google signs them. Nothing leaves the test.
 */
final class FakeGoogleKeys
{
    public const CLIENT_ID = '1234567890-testclient.apps.googleusercontent.com';

    private OpenSSLAsymmetricKey $key;

    public int $certsRequests = 0;

    /** true = Google's certs URL answers 500. */
    public bool $down = false;

    public function __construct(public string $kid = 'test-key-1')
    {
        $this->key = self::newKey();
    }

    public static function newKey(): OpenSSLAsymmetricKey
    {
        $key = openssl_pkey_new(['private_key_bits' => 2048, 'private_key_type' => OPENSSL_KEYTYPE_RSA]);
        assert($key instanceof OpenSSLAsymmetricKey);

        return $key;
    }

    /** Serves our public key as Google's JWKS. */
    public function serve(): self
    {
        Http::fake([GoogleIdTokenVerifier::CERTS_URL => function () {
            $this->certsRequests++;
            if ($this->down) {
                return Http::response('unavailable', 500);
            }

            return Http::response(['keys' => [$this->jwk()]], 200, ['Cache-Control' => 'public, max-age=21600']);
        }]);

        return $this;
    }

    /** Google rotates its keys: new key pair, new kid. */
    public function rotate(string $kid): void
    {
        $this->kid = $kid;
        $this->key = self::newKey();
    }

    /** @return array<string, string> */
    public function jwk(): array
    {
        $rsa = openssl_pkey_get_details($this->key)['rsa'];

        return ['kty' => 'RSA', 'alg' => 'RS256', 'use' => 'sig', 'kid' => $this->kid, 'n' => self::b64($rsa['n']), 'e' => self::b64($rsa['e'])];
    }

    /** @param  array<string, mixed>  $claims  overrides of a valid Google ID token */
    public function token(array $claims = [], ?OpenSSLAsymmetricKey $signWith = null): string
    {
        $now = time();
        $payload = array_merge([
            'iss' => 'https://accounts.google.com',
            'aud' => self::CLIENT_ID,
            'azp' => self::CLIENT_ID,
            'sub' => '110000000000000000001',
            'email' => 'shopper@gmail.com',
            'email_verified' => true,
            'name' => 'Google Shopper',
            'iat' => $now,
            'exp' => $now + 3600,
        ], $claims);

        openssl_pkey_export($signWith ?? $this->key, $pem);

        return JWT::encode($payload, $pem, 'RS256', $this->kid);
    }

    private static function b64(string $bytes): string
    {
        return rtrim(strtr(base64_encode($bytes), '+/', '-_'), '=');
    }
}
