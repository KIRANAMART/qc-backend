<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Application\PurchaseOrders;

use Illuminate\Pagination\LengthAwarePaginator;

final readonly class OrderPage
{
    /**
     * @param  LengthAwarePaginator<int, OrderView>  $rows
     * @param  array{open: int, to_approve: int, late: int, closed: int, all: int}  $counts
     */
    public function __construct(
        public LengthAwarePaginator $rows,
        public array $counts,
    ) {}
}
