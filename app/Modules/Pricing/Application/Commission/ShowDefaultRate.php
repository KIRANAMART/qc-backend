<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Application\Commission;

use App\Modules\Partners\Contracts\FindsVendorShops;
use App\Modules\Pricing\Domain\Models\CommissionRate;

/** GET /admin/v1/pricing/commission */
final class ShowDefaultRate
{
    public function __construct(private readonly FindsVendorShops $vendors) {}

    public function __invoke(): DefaultRateView
    {
        $all = $this->vendors->allIds();
        $own = CommissionRate::query()->whereNotNull('vendor_id')->pluck('vendor_id')->all();

        return new DefaultRateView(CommissionRate::query()->whereNull('vendor_id')->firstOrFail(), count($all), count(array_diff($all, $own)));
    }
}
