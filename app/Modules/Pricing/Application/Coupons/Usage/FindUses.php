<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Application\Coupons\Usage;

use App\Modules\Identity\Contracts\CurrentStaffScope;
use App\Modules\Pricing\Application\Settings\SettingPlaces;
use App\Modules\Pricing\Application\Shared\StoresInScope;
use App\Modules\Pricing\Domain\Enums\RuleScope;
use App\Modules\Pricing\Domain\Models\CouponRedemption;
use Illuminate\Database\Eloquent\Builder;

/** Uses in the filters. City heads get only orders of their own cities, also of coupons for all cities. */
final class FindUses
{
    public function __construct(
        private readonly CurrentStaffScope $scope,
        private readonly StoresInScope $stores,
        private readonly SettingPlaces $places,
    ) {}

    /** @return Builder<CouponRedemption> */
    public function in(UsageFilters $filters, ?string $couponId = null): Builder
    {
        $uses = CouponRedemption::query()->where('placed_at', '>=', $filters->from)->where('placed_at', '<', $filters->until)
            ->when($couponId !== null, fn (Builder $query) => $query->where('coupon_id', $couponId));
        if (! $this->scope->coversAllCities()) {
            $this->scope->storeIds() === null
                ? $uses->whereIn('city_id', $this->scope->cityIds() ?? [])
                : $uses->whereIn('store_id', $this->scope->storeIds());
        }
        // A place outside the scope is a 404.
        if ($filters->storeId !== null) {
            $uses->where('store_id', $this->stores->one($filters->storeId)->id);
        } elseif ($filters->cityId !== null) {
            $uses->where('city_id', $this->places->find(RuleScope::City, $filters->cityId)->id);
        }

        return $uses;
    }
}
