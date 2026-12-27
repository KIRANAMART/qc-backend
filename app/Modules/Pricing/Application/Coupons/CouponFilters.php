<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Application\Coupons;

use App\Modules\Pricing\Domain\Enums\CouponTab;

final readonly class CouponFilters
{
    public function __construct(
        public CouponTab $tab,
        /** Code or discount text, like "save" or "20% off". */
        public ?string $words,
        public ?string $cityId,
        public ?string $storeId,
        public int $page,
        public int $perPage,
    ) {}
}
