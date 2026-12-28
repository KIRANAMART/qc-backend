<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Domain\Enums;

/** Why pieces came in or went out, in the ledger. */
enum MovementType: string
{
    /** Goods from a supplier (KAN-501). */
    case Receive = 'receive';

    /** Packed for an order (KAN-503). */
    case Sale = 'sale';

    /** Came back from a customer and can be sold again. */
    case Return = 'return';
    case Damage = 'damage';
    case Expiry = 'expiry';

    /** Stolen or lost. */
    case Missing = 'missing';
    case Found = 'found';

    /** A typing mistake put right. */
    case Adjust = 'adjust';

    /** The difference of a stock count. */
    case Count = 'count';

    /** Takes an adjustment back. */
    case Reversal = 'reversal';
}
