<?php

declare(strict_types=1);

namespace App\Modules\Identity\Application\CustomerAuth;

use App\Modules\Identity\Domain\Models\Customer;

/**
 * PATCH /customer/v1/auth/me: complete or edit the profile (name required, email optional).
 * A new email is unconfirmed until its link is opened; the confirm link is sent right away.
 */
final class UpdateCustomerProfile
{
    public function __construct(private readonly Email\SendCustomerEmailVerification $verification) {}

    public function __invoke(Customer $customer, string $name, ?string $email): Customer
    {
        $email = $email === null || trim($email) === '' ? null : mb_strtolower(trim($email));
        $emailChanged = $customer->email !== $email;

        $customer->name = $name;
        if ($emailChanged) {
            $customer->forceFill(['email' => $email, 'email_verified_at' => null]);
        }
        $customer->profile_completed_at ??= now();
        $customer->save();

        if ($emailChanged) {
            ($this->verification)($customer);
        }

        return $customer;
    }
}
