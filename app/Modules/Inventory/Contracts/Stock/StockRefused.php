<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Contracts\Stock;

use App\Http\Api\ProblemException;

/** Not every line can be had, so nothing was reserved. Let it roll back the order: the customer decides again. */
final class StockRefused extends ProblemException
{
    /** @param  non-empty-list<ShortLine>  $lines */
    public function __construct(public readonly array $lines)
    {
        parent::__construct(409, 'STOCK_NOT_ENOUGH', count($lines) === 1 ? '1 item is sold out or has fewer left.' : count($lines).' items are sold out or have fewer left.', extensions: [
            'lines' => array_map(fn (ShortLine $short): array => [
                'pack_size_id' => $short->line->packSizeId, 'listing_id' => $short->line->listingId, 'wanted' => $short->line->quantity,
                'left' => $short->most, 'reason' => $short->reason(),
            ], $lines),
        ]);
    }
}
