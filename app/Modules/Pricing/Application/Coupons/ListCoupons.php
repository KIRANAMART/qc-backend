<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Application\Coupons;

use App\Modules\Pricing\Application\Settings\SettingPlaces;
use App\Modules\Pricing\Application\Shared\StoresInScope;
use App\Modules\Pricing\Domain\Enums\CouponTab;
use App\Modules\Pricing\Domain\Enums\RuleScope;
use App\Modules\Pricing\Domain\Models\Coupon;
use App\Modules\Pricing\Domain\Models\CouponPlace;
use Closure;
use Illuminate\Database\Eloquent\Builder;

/** GET /admin/v1/pricing/coupons. The next one to end comes first; finished ones come last, the latest first. */
final class ListCoupons
{
    /** The same as CouponTerms::status(), for the database. The parameter is now, in whole seconds. */
    private const FINISHED = '(switched_off_at is not null or ends_at < ? or (total_limit is not null and used_count >= total_limit))';

    private const TEXT = "code || ' ' || case type when 'flat' then '₹' || amount_paise / 100 || ' off' else percent || '% off, up to ₹' || max_discount_paise / 100 end";

    public function __construct(
        private readonly CouponAccess $access,
        private readonly StoresInScope $stores,
        private readonly SettingPlaces $places,
        private readonly DescribeCoupons $describe,
    ) {}

    public function __invoke(CouponFilters $filters): CouponPage
    {
        $now = now()->startOfSecond();
        $coupons = $this->found($filters);
        $counts = $coupons->clone()->toBase()->selectRaw('count(*) as every, count(*) filter (where '.self::FINISHED.') as finished, count(*) filter (where not '.self::FINISHED.' and starts_at > ?) as later', [$now, $now, $now])->first();
        [$all, $finished, $later] = [(int) $counts?->every, (int) $counts?->finished, (int) $counts?->later];

        $rows = $coupons
            ->when($filters->tab === CouponTab::Finished, fn (Builder $query) => $query->whereRaw(self::FINISHED, [$now]))
            ->when($filters->tab === CouponTab::Live || $filters->tab === CouponTab::StartsLater, fn (Builder $query) => $query->whereRaw('not '.self::FINISHED, [$now])
                ->where('starts_at', $filters->tab === CouponTab::Live ? '<=' : '>', $now))
            ->orderByRaw(self::FINISHED, [$now])
            ->orderByRaw('case when '.self::FINISHED.' then null else ends_at end', [$now])
            ->orderByDesc('ends_at')->orderBy('code')
            ->with('places')
            ->paginate($filters->perPage, page: $filters->page);
        $views = $this->describe->many($rows->items());

        return new CouponPage($rows->through(fn (Coupon $coupon): CouponView => $views[$coupon->id]), ['live' => $all - $finished - $later, 'starts_later' => $later, 'finished' => $finished, 'all' => $all]);
    }

    /** @return Builder<Coupon> what the staff member may see, for the search and the place */
    private function found(CouponFilters $filters): Builder
    {
        $coupons = $this->access->visible();
        if ($filters->words !== null) {
            // Amounts are written with commas on the screen: ₹1,000.
            $coupons->whereRaw('replace('.self::TEXT.", ',', '') ilike ?", ['%'.addcslashes(str_replace(',', '', $filters->words), '%_\\').'%']);
        }
        if ($filters->storeId !== null) {
            $store = $this->stores->one($filters->storeId);
            $this->at($coupons, fn (Builder $place) => $place->whereIn('place_id', [$store->id, $store->cityId]));
        } elseif ($filters->cityId !== null) {
            $city = $this->places->find(RuleScope::City, $filters->cityId);
            $this->at($coupons, fn (Builder $place) => $place->where('city_id', $city->id));
        }

        return $coupons;
    }

    /**
     * Coupons that work at a place: also those for all cities.
     *
     * @param  Builder<Coupon>  $coupons
     * @param  Closure(Builder<CouponPlace>): mixed  $place
     */
    private function at(Builder $coupons, Closure $place): void
    {
        $coupons->where(fn (Builder $any) => $any->where('scope_type', RuleScope::All)->orWhereHas('places', $place));
    }
}
