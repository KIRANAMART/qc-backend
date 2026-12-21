<?php

declare(strict_types=1);

namespace App\Modules\Stores\Application\Stores;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;

/** One page of stores and how many of all matching stores have each status ("6 stores: 3 open, ..."). */
final readonly class StorePage
{
    /**
     * @param  LengthAwarePaginator<int, StoreView>  $stores
     * @param  array{setup: int, open: int, closed: int}  $statusCounts
     */
    public function __construct(
        public LengthAwarePaginator $stores,
        public array $statusCounts,
    ) {}
}
