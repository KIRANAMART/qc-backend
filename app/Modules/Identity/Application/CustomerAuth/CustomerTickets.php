<?php

declare(strict_types=1);

namespace App\Modules\Identity\Application\CustomerAuth;

use App\Modules\Identity\Domain\Enums\CustomerTicketType;
use App\Modules\Identity\Domain\Models\CustomerAuthTicket;
use Illuminate\Support\Str;

/** Creates and redeems single-use tickets (email verify, password reset, Google link). */
final class CustomerTickets
{
    /**
     * @param  array<string, mixed>|null  $payload
     * @return array{0: string, 1: CustomerAuthTicket} plain token (only here) and the stored ticket
     */
    public function issue(CustomerTicketType $type, ?string $customerId, int $minutes, ?array $payload = null): array
    {
        // Only the newest ticket of a kind works for an account.
        if ($customerId !== null) {
            CustomerAuthTicket::query()
                ->where('customer_id', $customerId)
                ->where('type', $type->value)
                ->whereNull('used_at')
                ->delete();
        }

        $plain = Str::random(64);
        $ticket = CustomerAuthTicket::query()->create([
            'type' => $type,
            'customer_id' => $customerId,
            'token_hash' => hash('sha256', $plain),
            'payload' => $payload,
            'expires_at' => now()->addMinutes($minutes),
        ]);

        return [$plain, $ticket];
    }

    /** Marks the ticket used and returns it, or throws LINK_INVALID. Call inside a transaction. */
    public function redeem(CustomerTicketType $type, string $plain): CustomerAuthTicket
    {
        $ticket = CustomerAuthTicket::query()
            ->where('token_hash', hash('sha256', $plain))
            ->where('type', $type->value)
            ->lockForUpdate()
            ->first();

        if ($ticket === null || ! $ticket->isUsable()) {
            throw CustomerAuthException::invalidLink();
        }

        $ticket->forceFill(['used_at' => now()])->save();

        return $ticket;
    }
}
