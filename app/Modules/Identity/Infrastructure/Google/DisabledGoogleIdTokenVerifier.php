<?php

declare(strict_types=1);

namespace App\Modules\Identity\Infrastructure\Google;

use App\Modules\Identity\Application\CustomerAuth\CustomerAuthException;
use App\Modules\Identity\Application\CustomerAuth\Google\GoogleIdentity;
use App\Modules\Identity\Application\CustomerAuth\Google\VerifiesGoogleIdToken;

/** Google driver "none": Google sign-in is switched off (503) until IAM-I5 adds the real verifier. */
final class DisabledGoogleIdTokenVerifier implements VerifiesGoogleIdToken
{
    public function verify(string $idToken): GoogleIdentity
    {
        throw CustomerAuthException::googleUnavailable();
    }
}
