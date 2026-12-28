<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Http\Resources\Vendor;

use App\Modules\Inventory\Domain\Models\StockFile;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * A CSV file with the stock of one of your locations.
 *
 * @property StockFile $resource
 */
final class StockFileResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        $other = $this->resource->waitsFor();

        return [
            'id' => $this->resource->id,
            /** @var string SF-000012 */
            'number' => $this->resource->displayNumber(),
            /** @var array{id: string, name: string} The name as it was then. */
            'location' => ['id' => $this->resource->location_id, 'name' => $this->resource->location_name],
            'file_name' => $this->resource->file_name,
            // checking and saving: ask again after a few seconds. checked: waits for start. failed: when started_at is there, start saves the rest.
            'status' => $this->resource->status,
            /** @var array{number: string, created_by_name: string}|null Another file of your shop that is saved first. */
            'waits_for' => $other === null ? null : ['number' => $other->displayNumber(), 'created_by_name' => $other->created_by_name],
            // In the file, without the first one.
            'rows' => $this->resource->rows,
            /** @var array{change: int, up: int, down: int, first: int, sold_out: int, sell_again: int, levels: int, unchanged: int, left_out: int, look_again: int, out_after: int, saved: int}|null change: rows not saved yet. out_after: changed ones with nothing to sell afterwards. */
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
