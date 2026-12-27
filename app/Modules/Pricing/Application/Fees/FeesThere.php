<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Application\Fees;

use App\Modules\Pricing\Domain\Settings\DeliveryFees;
use App\Modules\Pricing\Domain\Settings\ExtraCharges;

/** The fees of one order. */
final readonly class FeesThere
{
    public function __construct(
        public DeliveryFees $delivery,
        public ExtraCharges $charges,
        /** GST that is inside every fee. */
        public int $gstPercent,
    ) {}
}
