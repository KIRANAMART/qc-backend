<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Application\Batches;

use App\Modules\Inventory\Domain\Enums\BatchTab;

final readonly class BatchFilters
{
    /** @param  int  $days  "ends soon": the last day to sell is within so many days */
    public function __construct(
        public ?string $storeId,
        public BatchTab $tab,
        public int $days,
        public ?string $words,
        public int $perPage,
    ) {}
}
