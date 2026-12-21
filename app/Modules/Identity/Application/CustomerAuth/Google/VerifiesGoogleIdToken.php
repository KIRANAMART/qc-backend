<?php

declare(strict_types=1);

namespace App\Modules\Identity\Application\CustomerAuth\Google;

use App\Modules\Identity\Application\CustomerAuth\CustomerAuthException;

/**
 * Checks a Google ID token (signature, audience = our client ids, expiry) and returns who it belongs to.
 * Driver from config identity.customer.google_driver: "none" now; the real Google verifier comes with
 * integration ticket IAM-I5. Tests bind a fake.
 */
interface VerifiesGoogleIdToken
{
    /** @throws CustomerAuthException GOOGLE_TOKEN_INVALID or GOOGLE_SIGN_IN_UNAVAILABLE */
    public function verify(string $idToken): GoogleIdentity;
}
