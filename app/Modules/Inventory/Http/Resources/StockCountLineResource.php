<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Http\Resources;

use App\Modules\Inventory\Application\Counts\CountLineView;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * One product of a count.
 *
 * @property CountLineView $resource
 */
final class StockCountLineResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        $line = $this->resource->line;
        $shows = $this->resource->showsDifference && $line->counted !== null;

        return [
            'id' => $line->id,
            /** @var StockPackSizeResource|null Null = removed from the catalog. */
            'pack_size' => $this->resource->packSize === null ? null : new StockPackSizeResource([$this->resource->packSize, $this->resource->picture]),
            // Null = not counted. 0 = none there.
            'counted' => $line->counted,
            'counted_by_name' => $line->counted_by_name,
            /** @var string|null */
            'counted_at' => $line->counted_at?->toIso8601String(),
            /** @var int|null On hand when it was counted. Null while the count is running, like the next three. */
            'expected' => $shows ? $line->expected : null,
            /** @var int|null Below 0 = missing. */
            'difference' => $shows ? $line->difference() : null,
            /** @var int|null Below 0 = missing. Null also when nobody knows the value. */
            'difference_paise' => $shows && $line->difference() !== 0 ? $line->differencePaise() : null,
            /** @var bool|null At least half of the pieces or ₹500. */
            'is_large' => $shows ? $line->isLargeDifference() : null,
            /** @var bool More pieces are reserved now than would be left, so the count can't be approved with this line. */
            'is_blocked' => $this->resource->isBlocked(),
            /** @var int|null Reserved now. Only while the count waits for the review. */
            'reserved' => $this->resource->item?->reserved,
            // It was left out of the approval and is counted again.
            'recount' => $line->recount,
        ];
    }
}
