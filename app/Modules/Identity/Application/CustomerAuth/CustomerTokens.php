<?php

declare(strict_types=1);

namespace App\Modules\Identity\Application\CustomerAuth;

use App\Modules\Identity\Domain\Models\CustomerSession;
use Illuminate\Support\Carbon;

/** A fresh customer access + refresh token pair. The plain tokens exist only in this response. */
final readonly class CustomerTokens
{
    public function __construct(
        public CustomerSession $session,
        public string $accessToken,
        public Carbon $accessTokenExpiresAt,
        public string $refreshToken,
        public Carbon $refreshTokenExpiresAt,
        public bool $isNewCustomer = false,
    ) {}
}
