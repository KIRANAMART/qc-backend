<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Application\Coupons\Usage;

use App\Modules\Identity\Contracts\FindsCustomers;
use App\Modules\Pricing\Application\Coupons\CouponAccess;
use App\Modules\Pricing\Domain\Enums\CouponUseStatus;
use App\Modules\Pricing\Domain\Models\CouponRedemption;
use App\Modules\Stores\Contracts\Cities\FindsCities;
use App\Modules\Stores\Contracts\Stores\FindsDarkStores;
use Illuminate\Database\Eloquent\Builder;

/** GET /admin/v1/pricing/coupons/{coupon}/uses: every order that used it, the newest first. */
final class ListCouponUses
{
    public function __construct(
        private readonly CouponAccess $access,
        private readonly FindUses $uses,
        private readonly FindsCustomers $customers,
        private readonly FindsDarkStores $stores,
        private readonly FindsCities $cities,
    ) {}

    public function __invoke(string $couponId, UsageFilters $filters, ?CouponUseStatus $status, int $page, int $perPage): CouponUsePage
    {
        $uses = $this->uses->in($filters, $this->access->find($couponId)->id);
        $counted = $uses->clone()->where('status', CouponUseStatus::Counted);
        $numbers = new UsageNumbers($counted->count(), (int) $counted->sum('discount_paise'), (int) $counted->sum('item_total_paise'), $uses->clone()->where('status', CouponUseStatus::GivenBack)->count());

        $rows = $uses->when($status !== null, fn (Builder $query) => $query->where('status', $status))->orderByDesc('placed_at')->orderByDesc('id')->paginate($perPage, page: $page);
        $found = $rows->getCollection();
        $customers = $this->customers->byIds(array_values($found->pluck('customer_id')->unique()->all()));
        $cities = $this->cities->byIds(array_values($found->pluck('city_id')->unique()->all()));
        $stores = $this->stores->all();

        return new CouponUsePage($rows->through(fn (CouponRedemption $use): CouponUseView => new CouponUseView(
            $use, $customers[$use->customer_id] ?? null, $stores[$use->store_id ?? ''] ?? null, ($cities[$use->city_id] ?? null)?->name,
        )), $numbers);
    }
}
