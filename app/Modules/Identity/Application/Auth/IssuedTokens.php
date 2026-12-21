<?php

declare(strict_types=1);

namespace App\Modules\Identity\Application\Auth;

use App\Modules\Identity\Domain\Models\StaffSession;
use Illuminate\Support\Carbon;

/** A fresh access + refresh token pair. The plain tokens exist only in this response. */
final readonly class IssuedTokens
{
    public function __construct(
        public StaffSession $session,
        public string $accessToken,
        public Carbon $accessTokenExpiresAt,
        public string $refreshToken,
        public Carbon $refreshTokenExpiresAt,
    ) {}
}
