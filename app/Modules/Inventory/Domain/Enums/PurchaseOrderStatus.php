<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Domain\Enums;

/** draft -> sent -> partly_received -> closed. Only a sent order can be cancelled, only a draft can be deleted. */
enum PurchaseOrderStatus: string
{
    case Draft = 'draft';
    case Sent = 'sent';
    case PartlyReceived = 'partly_received';
    case Closed = 'closed';
    case Cancelled = 'cancelled';

    /** @return list<self> */
    public function next(): array
    {
        return match ($this) {
            self::Draft => [self::Sent],
            self::Sent => [self::PartlyReceived, self::Closed, self::Cancelled],
            // A second delivery that is not the last one either.
            self::PartlyReceived => [self::PartlyReceived, self::Closed],
            self::Closed, self::Cancelled => [],
        };
    }

    public function canBecome(self $status): bool
    {
        return in_array($status, $this->next(), true);
    }

    /** The supplier still has to bring something. */
    public function isOnTheWay(): bool
    {
        return $this === self::Sent || $this === self::PartlyReceived;
    }
}
