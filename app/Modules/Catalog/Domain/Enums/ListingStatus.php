<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Domain\Enums;

/** What the vendor sees next to a listing. Worked out in ListingQuery, never saved. */
enum ListingStatus: string
{
    /** Customers can buy it; with stock 0 they see "Out of stock". */
    case Live = 'live';
    case Paused = 'paused';
    /** The first price or stock count is missing. */
    case ToFinish = 'to_finish';
    /** Not allowed on sale, see ListingStop. The vendor can't switch it on. */
    case Stopped = 'stopped';
}
