<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Application\Adjustments;

use App\Modules\Inventory\Application\Shared\Days;
use App\Modules\Inventory\Domain\Enums\AdjustmentReason;
use App\Modules\Inventory\Domain\Enums\AdjustmentStatus;

final readonly class AdjustmentFilters
{
    /** @param  Days  $days  not for waiting ones: an old one must not be forgotten */
    public function __construct(
        public ?string $storeId,
        public ?AdjustmentStatus $status,
        public ?AdjustmentReason $reason,
        public ?string $words,
        public Days $days,
        public int $perPage,
    ) {}
}
