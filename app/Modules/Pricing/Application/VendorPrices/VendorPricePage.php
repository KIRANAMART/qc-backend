<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Application\VendorPrices;

use Illuminate\Pagination\LengthAwarePaginator;

final readonly class VendorPricePage
{
    /**
     * @param  LengthAwarePaginator<int, ListingPriceView>  $rows
     * @param  array{all: int, no_price: int}  $statusCounts
     */
    public function __construct(
        public LengthAwarePaginator $rows,
        public array $statusCounts,
    ) {}
}
