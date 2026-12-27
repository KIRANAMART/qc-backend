<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Http\Resources\Settings;

use App\Modules\Pricing\Domain\Settings\DeliveryFees;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @property DeliveryFees $resource
 */
final class DeliveryFeesResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            /** @var list<array{from_paise: int, fee_paise: int}> The last step that does not start above the item total counts. */
            'slabs' => $this->resource->slabs,
            // Null: never free.
            'free_from_paise' => $this->resource->freeFromPaise,
        ];
    }
}
