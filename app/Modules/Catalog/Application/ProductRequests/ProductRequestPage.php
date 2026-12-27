<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application\ProductRequests;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;

/** One page of requests and the numbers on the tabs. */
final readonly class ProductRequestPage
{
    /**
     * @param  LengthAwarePaginator<int, ProductRequestRow>  $rows
     * @param  array{waiting: int, approved: int, rejected: int, withdrawn: int, all: int}  $statusCounts
     */
    public function __construct(
        public LengthAwarePaginator $rows,
        public array $statusCounts,
    ) {}
}
