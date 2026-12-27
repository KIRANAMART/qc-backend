<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application\Search;

use App\Modules\Catalog\Application\Shop\RangeItem;

/** A match that is sold at the customer's place. */
final readonly class SearchHit
{
    public function __construct(
        /** Price, stock and seller are of the size the card shows. */
        public RangeItem $item,
        public ProductMatch $match,
        /** The size the customer typed, null = the usual one of the card. */
        public ?string $sizeId = null,
    ) {}
}
