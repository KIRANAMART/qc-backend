<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Domain\Enums;

/** What a vendor sees next to a product: the first one that fits. */
enum VendorStockStatus: string
{
    /** We took it off sale. The vendor can look, not change. */
    case Stopped = 'stopped';
    case NotCounted = 'not_counted';
    /** By the vendor, under Products. */
    case Paused = 'paused';
    /** Marked by the vendor, whatever the number says. */
    case SoldOut = 'sold_out';
    case Out = 'out';
    case Low = 'low';
    case InStock = 'in_stock';

    /** On the low stock list. */
    public function needsGoods(): bool
    {
        return in_array($this, [self::SoldOut, self::Out, self::Low], true);
    }

    /** Nothing to sell. */
    public function isOut(): bool
    {
        return $this === self::SoldOut || $this === self::Out;
    }
}
