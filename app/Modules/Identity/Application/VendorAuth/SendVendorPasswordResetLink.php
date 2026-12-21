<?php

declare(strict_types=1);

namespace App\Modules\Identity\Application\VendorAuth;

use App\Modules\Identity\Domain\Enums\VendorUserStatus;

/**
 * POST /vendor/v1/auth/password/forgot: send a reset link (SMS + email if set, 30 minutes, single use).
 * The caller always gets the same answer, so it cannot learn which accounts exist.
 * Someone who never finished the invite (link expired after 48 h) gets a new invite link instead (KAN-175):
 * the vendor portal's "This link has expired" page sends them here.
 */
final class SendVendorPasswordResetLink
{
    public function __construct(private readonly SendVendorPasswordLink $send) {}

    public function __invoke(string $identifier): void
    {
        $user = VendorIdentifier::findUser($identifier);

        if ($user === null || $user->status === VendorUserStatus::Inactive) {
            return;
        }

        ($this->send)($user, $user->isActive() ? SendVendorPasswordLink::RESET : SendVendorPasswordLink::INVITE);
    }
}
