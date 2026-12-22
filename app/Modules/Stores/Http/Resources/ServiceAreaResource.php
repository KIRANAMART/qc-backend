<?php

declare(strict_types=1);

namespace App\Modules\Stores\Http\Resources;

use App\Modules\Stores\Application\ServiceAreas\ServiceAreaView;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Stores > a store > Service area.
 *
 * @property ServiceAreaView $resource
 */
final class ServiceAreaResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        $store = $this->resource->store;
        $area = $this->resource->area;

        return [
            'store' => [
                'id' => $store->id,
                'code' => $store->code,
                'name' => $store->name,
                'status' => $store->status,
                'latitude' => $store->location->latitude,
                'longitude' => $store->location->longitude,
            ],
            /** Null until the first save. */
            'area' => $area === null ? null : [
                'mode' => $area->mode,
                /** @var float|null Only for mode radius. */
                'radius_km' => $area->radius_km,
                /** The corners in order, also for a circle (64 corners). The last one joins the first. */
                'points' => GeoPointResource::collection($area->boundary),
                /** @var float */
                'area_km2' => $this->resource->areaKm2,
                /** @var bool The store pin moved after this area was saved, so check it. */
                'store_moved' => ! $area->centre->equals($store->location),
                'updated_by' => $area->updated_by_name,
                'updated_at' => $area->updated_at->toIso8601String(),
                /** @var int Send it back when you save the area. */
                'version' => $area->version,
            ],
            /** Areas of all other stores in the city, and of another city when they are within 10 km. */
            'neighbours' => NeighbourAreaResource::collection($this->resource->neighbours),
        ];
    }
}
