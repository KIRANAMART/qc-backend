<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Application\LowStock;

use Illuminate\Pagination\LengthAwarePaginator;

final readonly class LowStockPage
{
    /**
     * @param  LengthAwarePaginator<int, LowStockRow>  $rows
     * @param  array{all: int, out: int, low: int, enough_ordered: int}  $statusCounts
     * @param  int  $withoutLevel  products that can only show up here when they are sold out
     */
    public function __construct(
        public LengthAwarePaginator $rows,
        public array $statusCounts,
        public int $withoutLevel,
    ) {}
}
