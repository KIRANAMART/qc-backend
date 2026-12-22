<?php

declare(strict_types=1);

namespace App\Modules\Identity\Contracts;

/** A new set-password link for a vendor owner who never signed in (KAN-315). */
interface InvitesVendorOwner
{
    /**
     * Sends one SMS (and email, when known). The link works 48 hours; the one before stops working.
     *
     * Throws a 409 ProblemException when there is no owner who still has to set a password.
     */
    public function inviteAgain(string $vendorId): void;
}
