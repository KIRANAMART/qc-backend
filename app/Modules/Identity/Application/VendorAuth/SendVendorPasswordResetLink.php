<?php

declare(strict_types=1);

namespace App\Modules\Identity\Application\VendorAuth;

/**
 * POST /vendor/v1/auth/password/forgot: send a reset link (SMS + email if set, 30 minutes, single use).
 * The caller always gets the same answer, so it cannot learn which accounts exist.
 */
final class SendVendorPasswordResetLink
{
    public function __construct(private readonly SendVendorPasswordLink $send) {}

    public function __invoke(string $identifier): void
    {
        $user = VendorIdentifier::findUser($identifier);

        if ($user === null || ! $user->isActive()) {
            return;
        }

        ($this->send)($user, SendVendorPasswordLink::RESET);
    }
}
