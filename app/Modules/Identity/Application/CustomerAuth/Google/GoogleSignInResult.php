<?php

declare(strict_types=1);

namespace App\Modules\Identity\Application\CustomerAuth\Google;

use App\Modules\Identity\Application\CustomerAuth\CustomerTokens;
use Illuminate\Support\Carbon;

/** Either signed in (tokens), or a new Google account that must verify a mobile first (link token). */
final readonly class GoogleSignInResult
{
    private function __construct(
        public ?CustomerTokens $tokens,
        public ?string $linkToken,
        public ?Carbon $linkTokenExpiresAt,
        public ?GoogleIdentity $google,
    ) {}

    public static function signedIn(CustomerTokens $tokens): self
    {
        return new self($tokens, null, null, null);
    }

    public static function phoneRequired(string $linkToken, Carbon $expiresAt, GoogleIdentity $google): self
    {
        return new self(null, $linkToken, $expiresAt, $google);
    }
}
