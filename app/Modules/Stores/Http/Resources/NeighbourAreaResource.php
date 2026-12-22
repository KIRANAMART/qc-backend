<?php

declare(strict_types=1);

namespace App\Modules\Stores\Http\Resources;

use App\Modules\Stores\Domain\Models\ServiceArea;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * The area of another store, drawn in grey on the map. No overlap allowed.
 *
 * @property ServiceArea $resource
 */
final class NeighbourAreaResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        $store = $this->resource->store;

        return [
            'store_id' => $store->id,
            'code' => $store->code,
            'name' => $store->name,
            'status' => $store->status,
            'latitude' => $store->location->latitude,
            'longitude' => $store->location->longitude,
            'points' => GeoPointResource::collection($this->resource->boundary),
        ];
    }
}
