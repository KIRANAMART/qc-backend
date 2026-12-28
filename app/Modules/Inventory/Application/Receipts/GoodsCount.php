<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Application\Receipts;

use App\Modules\Inventory\Domain\Enums\RefuseReason;

/** What came of one product. */
final readonly class GoodsCount
{
    /**
     * @param  int|null  $came  null = not counted after all
     * @param  list<array{pieces: int, batch_number: string|null, expires_on: string|null, mrp_paise: int|null}>  $batches  what we keep
     */
    public function __construct(
        public ?int $came,
        public int $refused,
        public ?RefuseReason $refuseReason,
        public array $batches,
    ) {}
}
