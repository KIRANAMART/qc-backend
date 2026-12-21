<?php

declare(strict_types=1);

namespace App\Modules\Identity\Application\VendorAuth;

use App\Modules\Identity\Domain\Models\VendorSession;
use Illuminate\Support\Carbon;

/** A fresh access + refresh token pair of a vendor session. The plain tokens exist only in this response. */
final readonly class VendorTokens
{
    public function __construct(
        public VendorSession $session,
        public string $accessToken,
        public Carbon $accessTokenExpiresAt,
        public string $refreshToken,
        public Carbon $refreshTokenExpiresAt,
    ) {}
}
