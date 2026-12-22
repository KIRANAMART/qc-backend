<?php

declare(strict_types=1);

namespace App\Modules\Partners\Application\Applications;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;

/** One page of applications, their cities, and the numbers on the status tabs. */
final readonly class ApplicationPage
{
    /**
     * @param  LengthAwarePaginator<int, ApplicationRow>  $rows
     * @param  array{submitted: int, changes_requested: int, approved: int, rejected: int, all: int}  $statusCounts
     */
    public function __construct(
        public LengthAwarePaginator $rows,
        public array $statusCounts,
    ) {}
}
