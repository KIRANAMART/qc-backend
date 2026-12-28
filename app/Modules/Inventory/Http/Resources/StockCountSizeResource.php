<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Http\Resources;

use App\Modules\Inventory\Application\Counts\CountSize;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * How large a count would be.
 *
 * @property CountSize $resource
 */
final class StockCountSizeResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        $overlap = $this->resource->overlap;

        return [
            'products' => count($this->resource->plan->packSizeIds),
            /** @var int About, for one person. */
            'minutes' => $this->resource->plan->minutes(),
            /** @var array{id: string, number: string, title: string, started_by_name: string, products: int}|null An open count that has some of these products. This one can't start before it is decided. */
            'overlap' => $overlap === null ? null : [
                'id' => $overlap['count']->id, 'number' => $overlap['count']->displayNumber(), 'title' => $overlap['count']->title,
                'started_by_name' => $overlap['count']->created_by_name, 'products' => $overlap['products'],
            ],
            // Counting or waiting for the review, in this store.
            'open_counts' => $this->resource->openCounts,
            /** @var int */
            'max_open_counts' => (int) config('inventory.counts.max_open'),
        ];
    }
}
