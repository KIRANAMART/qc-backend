<?php

declare(strict_types=1);

namespace App\Modules\Stores\Http\Resources;

use App\Modules\Stores\Application\Cities\CityView;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * A city as staff see it in Stores > Cities.
 *
 * @property CityView $resource
 */
final class CityResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        $city = $this->resource->city;

        return [
            'id' => $city->id,
            'name' => $city->name,
            'state' => $city->state,
            'code' => $city->code,
            'status' => $city->status,
            /** @var string|null YYYY-MM-DD */
            'expected_launch_on' => $city->expected_launch_on?->toDateString(),
            'latitude' => $city->latitude,
            'longitude' => $city->longitude,
            'stores' => [
                'open' => $this->resource->stores->open,
                'total' => $this->resource->stores->total,
            ],
            /** @var bool At least one store is open and has a service area and timings. */
            'can_go_live' => $this->resource->stores->ready > 0,
            /** @var bool Stores use the code, so it can't change any more. */
            'code_locked' => $this->resource->stores->total > 0,
            /** @var list<array{id: string, name: string}> Staff users with the role City head for this city. */
            'city_heads' => $this->resource->heads,
            /** @var int Send it back when you update the city. */
            'version' => $city->version,
            'created_at' => $city->created_at->toIso8601String(),
            'updated_at' => $city->updated_at->toIso8601String(),
        ];
    }
}
