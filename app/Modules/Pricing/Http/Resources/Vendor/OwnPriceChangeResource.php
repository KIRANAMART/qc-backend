<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Http\Resources\Vendor;

use App\Modules\Pricing\Domain\Enums\PriceSource;
use App\Modules\Pricing\Domain\Models\PriceChange;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @property PriceChange $resource */
final class OwnPriceChangeResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->resource->id,
            'changed_at' => $this->resource->changed_at->toIso8601String(),
            // Null = the first price.
            'old_price_paise' => $this->resource->old_price_paise,
            'new_price_paise' => $this->resource->new_price_paise,
            'mrp_paise' => $this->resource->mrp_paise,
            // vendor: somebody of your shop. mrp: KiranaMart, because the MRP changed.
            'source' => $this->resource->source,
            /** @var string|null Null = KiranaMart. */
            'changed_by_name' => $this->resource->source === PriceSource::Vendor ? $this->resource->actor_name : null,
        ];
    }
}
