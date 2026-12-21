<?php

declare(strict_types=1);

namespace App\Modules\Identity\Application\CustomerAuth\Email;

use App\Modules\Identity\Application\CustomerAuth\CustomerTickets;
use App\Modules\Identity\Domain\Enums\CustomerTicketType;
use App\Modules\Identity\Domain\Models\Customer;
use Illuminate\Support\Facades\DB;

/** POST /customer/v1/auth/email/verify: confirm the email with the link token (single use). */
final class VerifyCustomerEmail
{
    public function __construct(private readonly CustomerTickets $tickets) {}

    public function __invoke(string $token): void
    {
        DB::transaction(function () use ($token): void {
            $ticket = $this->tickets->redeem(CustomerTicketType::EmailVerify, $token);

            /** @var Customer $customer */
            $customer = Customer::query()->lockForUpdate()->findOrFail($ticket->customer_id);
            $customer->email_verified_at ??= now();
            $customer->save();
        });
    }
}
