<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Application\Adjustments;

use Illuminate\Pagination\LengthAwarePaginator;

final readonly class AdjustmentPage
{
    /**
     * @param  LengthAwarePaginator<int, AdjustmentView>  $rows
     * @param  array{all: int, waiting: int}  $statusCounts
     */
    public function __construct(
        public LengthAwarePaginator $rows,
        public array $statusCounts,
    ) {}
}
