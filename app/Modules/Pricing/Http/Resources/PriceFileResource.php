<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Http\Resources;

use App\Modules\Pricing\Domain\Models\PriceFile;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * A CSV file that changes many prices.
 *
 * @property PriceFile $resource
 */
final class PriceFileResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->resource->id,
            /** @var string PF-000031 */
            'number' => $this->resource->displayNumber(),
            'file_name' => $this->resource->file_name,
            // checking and running: ask again after a few seconds. checked: waits for start. stopped and failed can go on with start.
            'status' => $this->resource->status,
            // Lines in the file.
            'rows' => $this->resource->rows,
            /** @var array{change: int, up: int, down: int, first: int, unchanged: int, left_out: int, left_out_lines: int, look_again: int, saved: int}|null Prices, one per store. change: not saved yet. */
            'counts' => $this->resource->counts,
            // Why it failed.
            'problem' => $this->resource->problem,
            'has_file' => $this->resource->has_file,
            'has_error_file' => $this->resource->has_error_file,
            'created_by_name' => $this->resource->created_by_name,
            'created_at' => $this->resource->created_at->toIso8601String(),
            /** @var string|null */
            'checked_at' => $this->resource->checked_at?->toIso8601String(),
            /** @var string|null */
            'started_at' => $this->resource->started_at?->toIso8601String(),
            /** @var string|null */
            'finished_at' => $this->resource->finished_at?->toIso8601String(),
        ];
    }
}
