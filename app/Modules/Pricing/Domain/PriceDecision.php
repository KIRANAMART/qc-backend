<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Domain;

use App\Modules\Pricing\Domain\Enums\PriceOrigin;
use App\Modules\Pricing\Domain\Models\PriceRule;

/** The price a store should have for a pack size. */
final readonly class PriceDecision
{
    /** @param  int|null  $oldMrpPaise  set while packs with a lower printed MRP are on the shelf */
    public function __construct(
        public ?int $pricePaise,
        public ?PriceOrigin $origin,
        public ?PriceRule $rule,
        public ?int $oldMrpPaise,
    ) {}
}
