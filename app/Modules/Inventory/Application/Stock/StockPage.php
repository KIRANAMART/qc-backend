<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Application\Stock;

use Illuminate\Pagination\LengthAwarePaginator;

final readonly class StockPage
{
    /**
     * @param  LengthAwarePaginator<int, StockItemView>  $rows
     * @param  array{all: int, low: int, out: int, no_level: int}  $statusCounts
     */
    public function __construct(
        public LengthAwarePaginator $rows,
        public array $statusCounts,
    ) {}
}
