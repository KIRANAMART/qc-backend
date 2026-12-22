<?php

declare(strict_types=1);

namespace App\Modules\Identity\Contracts;

/**
 * Makes the first login of a new vendor (KAN-314). Called by the Partners module when an application is
 * approved, inside its transaction: when that rolls back, the login is gone and no link was sent.
 */
interface CreatesVendorOwner
{
    /**
     * The owner gets one SMS (and email, when given) with a link to set a password.
     *
     * Throws a 409 ProblemException when the vendor has an owner already, or when the mobile or email
     * belongs to another vendor login.
     *
     * @param  string  $phone  +91XXXXXXXXXX, the login id
     * @return string id of the vendor user
     */
    public function create(string $vendorId, string $name, string $phone, ?string $email): string;
}
