<?php

declare(strict_types=1);

namespace App\Modules\Identity\Application\CustomerAuth\Email;

use App\Modules\Identity\Domain\Models\Customer;

/**
 * POST /customer/v1/auth/email/verification: send the confirm link again.
 * Same answer whether or not the email exists, so the endpoint does not reveal accounts.
 */
final class ResendCustomerEmailVerification
{
    public function __construct(private readonly SendCustomerEmailVerification $verification) {}

    public function __invoke(string $email): void
    {
        $customer = Customer::query()->where('email', mb_strtolower(trim($email)))->first();

        if ($customer !== null && $customer->isActive()) {
            ($this->verification)($customer);
        }
    }
}
