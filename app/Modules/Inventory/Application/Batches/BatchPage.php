<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Application\Batches;

use Illuminate\Pagination\LengthAwarePaginator;

final readonly class BatchPage
{
    /**
     * @param  LengthAwarePaginator<int, BatchView>  $rows
     * @param  array<string, array{batches: int, pieces: int, value_paise: int}>  $tabs  tab => sums
     */
    public function __construct(
        public LengthAwarePaginator $rows,
        public array $tabs,
    ) {}
}
