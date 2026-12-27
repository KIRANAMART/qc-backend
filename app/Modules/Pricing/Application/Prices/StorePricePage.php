<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Application\Prices;

use Illuminate\Pagination\LengthAwarePaginator;

final readonly class StorePricePage
{
    /**
     * @param  LengthAwarePaginator<int, StorePriceView>  $rows
     * @param  array{all: int, no_price: int, hand: int, below_cost: int}  $statusCounts
     * @param  array<string, array{thumb: string, card: string, full: string}>  $pictures  by pack size
     */
    public function __construct(
        public LengthAwarePaginator $rows,
        public array $statusCounts,
        public array $pictures,
    ) {}
}
