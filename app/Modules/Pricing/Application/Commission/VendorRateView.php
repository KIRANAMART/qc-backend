<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Application\Commission;

use App\Modules\Partners\Contracts\VendorShop;
use App\Modules\Pricing\Domain\Models\CommissionRate;

final readonly class VendorRateView
{
    public function __construct(
        public VendorShop $vendor,
        /** Null = the vendor pays the default. */
        public ?CommissionRate $own,
        public CommissionRate $default,
    ) {}
}
