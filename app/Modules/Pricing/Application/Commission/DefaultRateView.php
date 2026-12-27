<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Application\Commission;

use App\Modules\Pricing\Domain\Models\CommissionRate;

final readonly class DefaultRateView
{
    public function __construct(
        public CommissionRate $rate,
        public int $vendors,
        public int $vendorsOnDefault,
    ) {}
}
