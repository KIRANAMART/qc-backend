<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Application\Adjustments;

/** One adjustment, with what helps to decide about it. */
final readonly class AdjustmentDetail
{
    /** @param  array{days: int, adjustments: int, pieces: int, value_paise: int}  $sameReason  saved in this store for the same reason, without this one */
    public function __construct(
        public AdjustmentView $view,
        public array $sameReason,
        public bool $isOwn,
    ) {}
}
