<?php

declare(strict_types=1);

namespace App\Modules\Identity\Contracts;

/** The customer behind the current request, for other modules (KAN-262). Also works on routes without auth. */
interface CurrentCustomer
{
    /** Null for guests (KAN-443). */
    public function id(): ?string;

    /** +91XXXXXXXXXX, confirmed by OTP. Null for guests and for accounts without a confirmed mobile. */
    public function verifiedPhone(): ?string;

    /** Null for guests and for accounts without a confirmed email (KAN-503). */
    public function verifiedEmail(): ?string;
}
