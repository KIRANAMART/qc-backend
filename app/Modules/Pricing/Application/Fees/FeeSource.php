<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Application\Fees;

use App\Modules\Pricing\Domain\Models\FeeConfig;

final readonly class FeeSource
{
    public function __construct(
        /** The set that counts. */
        public FeeConfig $set,
        /** Is it the own set of the place? The default counts as the own set of "all cities". */
        public bool $own,
        /** What would count without the own set; null when there is none, or for the default. */
        public ?FeeConfig $otherwise,
    ) {}
}
