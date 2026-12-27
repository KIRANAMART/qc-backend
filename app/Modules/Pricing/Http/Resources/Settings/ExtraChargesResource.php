<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Http\Resources\Settings;

use App\Modules\Pricing\Domain\Settings\ExtraCharges;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @property ExtraCharges $resource
 */
final class ExtraChargesResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'small_cart_on' => $this->resource->smallCartOn,
            // Item totals below this pay the fee.
            'small_cart_below_paise' => $this->resource->smallCartBelowPaise,
            'small_cart_fee_paise' => $this->resource->smallCartFeePaise,
            'handling_on' => $this->resource->handlingOn,
            'handling_fee_paise' => $this->resource->handlingFeePaise,
        ];
    }
}
