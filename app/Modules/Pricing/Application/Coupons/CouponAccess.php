<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Application\Coupons;

use App\Http\Api\ProblemException;
use App\Modules\Identity\Contracts\CurrentStaffScope;
use App\Modules\Pricing\Application\Shared\PlaceAccess;
use App\Modules\Pricing\Application\Shared\StoresInScope;
use App\Modules\Pricing\Domain\Enums\RuleScope;
use App\Modules\Pricing\Domain\Models\Coupon;
use App\Modules\Stores\Contracts\Stores\DarkStoreSummary;
use Illuminate\Database\Eloquent\Builder;

/**
 * Coupons for all cities are seen by everybody and changed with "All cities". Those of cities and stores are seen by the staff
 * of one of the places, and changed by staff who look after all of them.
 */
final class CouponAccess
{
    public function __construct(
        private readonly CurrentStaffScope $scope,
        private readonly StoresInScope $stores,
        private readonly PlaceAccess $places,
    ) {}

    /** @param  list<string>  $placeIds */
    public function mayChange(RuleScope $type, array $placeIds): bool
    {
        return $type === RuleScope::All ? $this->places->mayChange($type, null) : array_all($placeIds, fn (string $id): bool => $this->places->mayChange($type, $id));
    }

    /** @param  list<string>  $placeIds */
    public function mustChange(RuleScope $type, array $placeIds): void
    {
        if (! $this->mayChange($type, $placeIds)) {
            throw new ProblemException(403, 'FORBIDDEN', $type === RuleScope::All ? 'Only staff with access to all cities can change coupons for all cities.' : 'You can only change coupons that are just for your own cities or stores.');
        }
    }

    /** 404 for a coupon of a city the staff member does not work in. Locked when it is going to change. */
    public function find(string $id, bool $lock = false): Coupon
    {
        return $this->visible()->when($lock, fn (Builder $query) => $query->lockForUpdate())->findOrFail($id);
    }

    /** @return Builder<Coupon> */
    public function visible(): Builder
    {
        $coupons = Coupon::query();
        if ($this->scope->coversAllCities()) {
            return $coupons;
        }
        $stores = $this->stores->all();
        // A coupon of the city also works in the store of a store manager.
        $cities = array_map(fn (DarkStoreSummary $store): string => $store->cityId, $stores);
        $places = [...$this->scope->cityIds() ?? [], ...array_values($cities), ...array_keys($stores)];

        return $coupons->where(fn (Builder $any) => $any->where('scope_type', RuleScope::All)->orWhereHas('places', fn (Builder $place) => $place->whereIn('place_id', $places)));
    }
}
