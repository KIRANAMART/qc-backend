<?php

declare(strict_types=1);

namespace App\Modules\Identity\Application\CustomerAuth\Email;

use App\Modules\Identity\Application\CustomerAuth\CustomerTickets;
use App\Modules\Identity\Domain\Enums\CustomerTicketType;
use App\Modules\Identity\Domain\Models\Customer;
use App\Modules\Identity\Infrastructure\Notifications\CustomerVerifyEmailNotification;

/** Emails a single-use "confirm your email" link (24 h). Only the newest link works. */
final class SendCustomerEmailVerification
{
    public function __construct(private readonly CustomerTickets $tickets) {}

    public function __invoke(Customer $customer): void
    {
        if ($customer->email === null || $customer->email_verified_at !== null) {
            return;
        }

        $minutes = (int) config('identity.customer.email_verify_hours') * 60;
        [$plain] = $this->tickets->issue(CustomerTicketType::EmailVerify, $customer->id, $minutes);

        $customer->notify(new CustomerVerifyEmailNotification($plain));
    }
}
