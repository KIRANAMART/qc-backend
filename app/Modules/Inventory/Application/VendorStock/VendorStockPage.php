<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Application\VendorStock;

use Illuminate\Pagination\LengthAwarePaginator;

final readonly class VendorStockPage
{
    /**
     * @param  LengthAwarePaginator<int, VendorStockView>  $rows
     * @param  array<string, int>  $counts
     */
    public function __construct(
        public LengthAwarePaginator $rows,
        public array $counts,
        public int $withoutLevel,
    ) {}
}
