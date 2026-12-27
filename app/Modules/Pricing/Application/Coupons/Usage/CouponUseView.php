<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Application\Coupons\Usage;

use App\Modules\Identity\Contracts\CustomerSummary;
use App\Modules\Pricing\Domain\Models\CouponRedemption;
use App\Modules\Stores\Contracts\Stores\DarkStoreSummary;

final readonly class CouponUseView
{
    public function __construct(
        public CouponRedemption $use,
        /** Null = the account is gone. */
        public ?CustomerSummary $customer,
        /** Null = only vendors delivered there. */
        public ?DarkStoreSummary $store,
        public ?string $cityName,
    ) {}
}
