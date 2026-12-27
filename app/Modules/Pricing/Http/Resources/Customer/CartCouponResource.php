<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Http\Resources\Customer;

use App\Modules\Pricing\Application\Coupons\Shop\CouponAnswer;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * A coupon in the list of the cart.
 *
 * @property CouponAnswer $resource
 */
final class CartCouponResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'coupon' => new ShopCouponResource($this->resource),
            // False: only the cart is too small, see missing_paise.
            'works' => $this->resource->problem === null,
            // What this cart saves with it. 0 when it does not work yet.
            'saving_paise' => $this->resource->savingPaise,
            // How much more the cart needs. 0 when it works.
            'missing_paise' => $this->resource->problem->missingPaise ?? 0,
        ];
    }
}
