<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Contracts\Batches;

/** So many pieces out of this batch. */
final readonly class PickBatch
{
    /** @param  string|null  $expiresOn  Y-m-d, best before; null = nobody knows */
    public function __construct(
        public string $batchId,
        public ?string $batchNumber,
        public ?string $expiresOn,
        public int $pieces,
    ) {}
}
