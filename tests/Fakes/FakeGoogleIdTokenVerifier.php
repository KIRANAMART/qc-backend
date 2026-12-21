<?php

declare(strict_types=1);

namespace Tests\Fakes;

use App\Modules\Identity\Application\CustomerAuth\CustomerAuthException;
use App\Modules\Identity\Application\CustomerAuth\Google\GoogleIdentity;
use App\Modules\Identity\Application\CustomerAuth\Google\VerifiesGoogleIdToken;

/** Google verifier for tests: known tokens map to identities, anything else is invalid. */
final class FakeGoogleIdTokenVerifier implements VerifiesGoogleIdToken
{
    /** @var array<string, GoogleIdentity> */
    private array $tokens = [];

    public function accept(string $idToken, GoogleIdentity $identity): self
    {
        $this->tokens[$idToken] = $identity;

        return $this;
    }

    public function verify(string $idToken): GoogleIdentity
    {
        return $this->tokens[$idToken] ?? throw CustomerAuthException::invalidGoogleToken();
    }
}
