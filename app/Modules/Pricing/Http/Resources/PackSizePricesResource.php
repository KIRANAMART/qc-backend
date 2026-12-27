<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Http\Resources;

use App\Modules\Pricing\Application\Prices\PackSizePrices;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * One pack size in every store you may see.
 *
 * @property PackSizePrices $resource
 */
final class PackSizePricesResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'pack_size' => new PackSizeResource([$this->resource->packSize, $this->resource->picture]),
            'stores' => StorePriceResource::collection($this->resource->stores),
        ];
    }
}
