<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Application\Suppliers;

use Illuminate\Pagination\LengthAwarePaginator;

final readonly class SupplierPage
{
    /**
     * @param  LengthAwarePaginator<int, SupplierView>  $rows
     * @param  array{all: int, active: int, switched_off: int}  $counts
     */
    public function __construct(
        public LengthAwarePaginator $rows,
        public array $counts,
    ) {}
}
