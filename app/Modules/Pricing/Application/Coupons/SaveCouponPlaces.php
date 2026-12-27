<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Application\Coupons;

use App\Modules\Pricing\Domain\Enums\RuleScope;
use App\Modules\Pricing\Domain\Models\Coupon;
use Illuminate\Validation\ValidationException;

final class SaveCouponPlaces
{
    public function __construct(private readonly CouponPlaceNames $places) {}

    public function __invoke(Coupon $coupon, CouponData $data): void
    {
        $found = $this->places->of($data->scope, ...$data->placeIds);
        if (count($found) !== count($data->placeIds)) {
            throw ValidationException::withMessages(['place_ids' => $data->scope === RuleScope::City ? 'Pick cities from the list.' : 'Pick stores from the list.']);
        }
        $coupon->places()->delete();
        foreach ($found as $place) {
            $coupon->places()->create(['place_id' => $place['id'], 'city_id' => $place['city_id']]);
        }
        $coupon->unsetRelation('places');
    }
}
