<?php

declare(strict_types=1);

namespace App\Modules\Stores\Http\Resources;

use App\Modules\Stores\Domain\Models\StoreClosure;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Whole days on which the store takes no orders.
 *
 * @property StoreClosure $resource
 */
final class StoreClosureResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->resource->id,
            /** Customers see "Closed for <name>". */
            'name' => $this->resource->name,
            /** @var string First day, 2027-01-26. */
            'starts_on' => $this->resource->starts_on->toDateString(),
            /** @var string Last day, included. */
            'ends_on' => $this->resource->ends_on->toDateString(),
            /** @var int Send it back when you change the closure. */
            'version' => $this->resource->version,
        ];
    }
}
