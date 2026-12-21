<?php

declare(strict_types=1);

namespace App\Modules\Identity\Application\CustomerAuth\Email;

use App\Modules\Identity\Application\CustomerAuth\CustomerTickets;
use App\Modules\Identity\Domain\Enums\CustomerTicketType;
use App\Modules\Identity\Domain\Models\Customer;
use App\Modules\Identity\Infrastructure\Notifications\CustomerPasswordResetNotification;

/**
 * POST /customer/v1/auth/password/forgot: email a single-use reset link (30 minutes).
 * Works for any account with an email, also OTP or Google accounts: that is how they add a password.
 * Same answer for unknown emails.
 */
final class SendCustomerPasswordResetLink
{
    public function __construct(private readonly CustomerTickets $tickets) {}

    public function __invoke(string $email): void
    {
        $customer = Customer::query()->where('email', mb_strtolower(trim($email)))->first();

        if ($customer === null || ! $customer->isActive()) {
            return;
        }

        [$plain] = $this->tickets->issue(CustomerTicketType::PasswordReset, $customer->id, (int) config('identity.customer.password_reset_minutes'));

        $customer->notify(new CustomerPasswordResetNotification($plain));
    }
}
