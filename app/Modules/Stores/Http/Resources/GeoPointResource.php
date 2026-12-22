<?php

declare(strict_types=1);

namespace App\Modules\Stores\Http\Resources;

use App\Modules\Stores\Domain\GeoPoint;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * One corner of a service area.
 *
 * @property GeoPoint $resource
 */
final class GeoPointResource extends JsonResource
{
    /** @return array{latitude: float, longitude: float} */
    public function toArray(Request $request): array
    {
        return ['latitude' => $this->resource->latitude, 'longitude' => $this->resource->longitude];
    }
}
