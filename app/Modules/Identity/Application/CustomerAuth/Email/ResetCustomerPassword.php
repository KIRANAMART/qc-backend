<?php

declare(strict_types=1);

namespace App\Modules\Identity\Application\CustomerAuth\Email;

use App\Modules\Identity\Application\CustomerAuth\CustomerTickets;
use App\Modules\Identity\Domain\Enums\CustomerTicketType;
use App\Modules\Identity\Domain\Models\Customer;
use App\Modules\Identity\Domain\Models\CustomerSession;
use Illuminate\Support\Facades\DB;

/**
 * POST /customer/v1/auth/password/reset: set a new password with the link token (single use).
 * The link came to the email, so the email counts as confirmed. A lockout is lifted and every
 * session is signed out.
 */
final class ResetCustomerPassword
{
    public function __construct(private readonly CustomerTickets $tickets) {}

    public function __invoke(string $token, string $password): void
    {
        DB::transaction(function () use ($token, $password): void {
            $ticket = $this->tickets->redeem(CustomerTicketType::PasswordReset, $token);

            /** @var Customer $customer */
            $customer = Customer::query()->lockForUpdate()->findOrFail($ticket->customer_id);
            $customer->password = $password;
            $customer->forceFill([
                'email_verified_at' => $customer->email_verified_at ?? now(),
                'failed_login_attempts' => 0,
                'locked_until' => null,
            ])->save();

            $customer->sessions()->whereNull('revoked_at')->get()
                ->each(fn (CustomerSession $session) => $session->revoke(CustomerSession::REVOKED_PASSWORD_RESET));
        });
    }
}
