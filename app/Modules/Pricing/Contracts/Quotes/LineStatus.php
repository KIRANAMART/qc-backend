<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Contracts\Quotes;

/** Can this item be ordered now? */
enum LineStatus: string
{
    case Ok = 'ok';
    /** Fewer pieces are left than the cart has. */
    case NotEnough = 'not_enough_stock';
    /** The shop takes no orders right now. */
    case Closed = 'closed';
    case SoldOut = 'sold_out';
    /** This seller does not sell it at this place, or not any more. */
    case NotSoldHere = 'not_sold_here';

    /** Items that nobody could get are not on the bill. The others are, so the amounts don't jump while the customer corrects the cart. */
    public function isOnBill(): bool
    {
        return $this !== self::SoldOut && $this !== self::NotSoldHere;
    }
}
