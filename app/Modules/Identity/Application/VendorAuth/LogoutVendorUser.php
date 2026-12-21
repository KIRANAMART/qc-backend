<?php

declare(strict_types=1);

namespace App\Modules\Identity\Application\VendorAuth;

use App\Modules\Identity\Domain\Models\VendorSession;

/** POST /vendor/v1/auth/logout: end this device's session (all its tokens stop working). */
final class LogoutVendorUser
{
    public function __invoke(VendorSession $session): void
    {
        $session->revoke(VendorSession::REVOKED_LOGOUT);
    }
}
