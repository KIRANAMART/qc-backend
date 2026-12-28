<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Application\Adjustments;

use App\Modules\Inventory\Domain\Enums\AdjustmentReason;

/** What staff typed in the panel "Adjust stock". */
final readonly class NewAdjustment
{
    /**
     * @param  int  $quantity  below 0 = take out
     * @param  string|null  $batchId  null = the batch that is sold first
     * @param  int  $seenOnHand  what the screen showed
     */
    public function __construct(
        public string $stockItemId,
        public AdjustmentReason $reason,
        public int $quantity,
        public ?string $note,
        public int $seenOnHand,
        public string $idempotencyKey,
        public ?string $batchId = null,
    ) {}
}
