<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Application\Batches;

/** What somebody read on the pack. */
final readonly class BatchCorrection
{
    /**
     * @param  int|null  $pieces  null = all pieces of the batch; fewer become a batch of their own
     * @param  string|null  $batchNumber  null = as it is
     * @param  string  $expiresOn  Y-m-d
     */
    public function __construct(
        public ?int $pieces,
        public ?string $batchNumber,
        public string $expiresOn,
        public string $reason,
        public int $version,
    ) {}
}
