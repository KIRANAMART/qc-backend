<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application\Listings;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;

/** One page of listings and the numbers on the tabs. */
final readonly class ListingPage
{
    /**
     * @param  LengthAwarePaginator<int, ListingRow>  $rows
     * @param  array{all: int, live: int, paused: int, to_finish: int, stopped: int}  $statusCounts
     */
    public function __construct(
        public LengthAwarePaginator $rows,
        public array $statusCounts,
        public int $waitingRequests,
    ) {}
}
