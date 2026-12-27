<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Application\Coupons\Usage;

use App\Modules\Pricing\Application\Coupons\DescribeCoupons;
use App\Modules\Pricing\Domain\Models\Coupon;

/** GET /admin/v1/pricing/coupons/report: what each coupon cost in these days. */
final class ReportCouponUsage
{
    public function __construct(
        private readonly FindUses $uses,
        private readonly DescribeCoupons $describe,
    ) {}

    public function __invoke(UsageFilters $filters): UsageReport
    {
        $rows = $this->uses->in($filters)->toBase()->groupBy('coupon_id')
            ->selectRaw("coupon_id, count(*) filter (where status = 'counted') as orders, coalesce(sum(discount_paise) filter (where status = 'counted'), 0) as discount,
                coalesce(sum(item_total_paise) filter (where status = 'counted'), 0) as items, count(*) filter (where status = 'given_back') as given_back")
            ->orderByDesc('discount')->orderBy('coupon_id')->get();
        $views = $this->describe->many(Coupon::query()->with('places')->whereKey($rows->pluck('coupon_id'))->get());
        $total = new UsageNumbers(0, 0, 0, 0);
        $coupons = [];
        foreach ($rows as $row) {
            $numbers = new UsageNumbers((int) $row->orders, (int) $row->discount, (int) $row->items, (int) $row->given_back);
            $total = $total->plus($numbers);
            $coupons[] = new CouponUsage($views[$row->coupon_id], $numbers);
        }

        return new UsageReport($filters, $total, $coupons);
    }
}
