<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Http\Resources\Customer;

use App\Modules\Pricing\Contracts\Quotes\FeeTable;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * The fees of a place, by the item total before the coupon.
 *
 * @property FeeTable $resource
 */
final class FeeTableResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        $fees = $this->resource;

        return [
            /** @var list<array{from_paise: int, fee_paise: int}> The last step that is not above the item total counts. */
            'delivery_steps' => $fees->deliverySteps,
            /** @var int|null Null = never free. */
            'free_from_paise' => $fees->freeFromPaise,
            /** @var array{below_paise: int, fee_paise: int}|null Null = no such fee here. */
            'small_cart' => $fees->smallCart,
            // 0 = no such fee here.
            'handling_paise' => $fees->handlingPaise,
        ];
    }
}
