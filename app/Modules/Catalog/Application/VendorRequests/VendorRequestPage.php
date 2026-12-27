<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application\VendorRequests;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;

final readonly class VendorRequestPage
{
    /**
     * @param  LengthAwarePaginator<int, VendorRequestRow>  $rows
     * @param  array{waiting: int, approved: int, rejected: int, withdrawn: int, all: int}  $statusCounts
     */
    public function __construct(
        public LengthAwarePaginator $rows,
        public array $statusCounts,
    ) {}
}
