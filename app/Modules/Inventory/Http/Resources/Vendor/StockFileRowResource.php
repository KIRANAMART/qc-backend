<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Http\Resources\Vendor;

use App\Modules\Inventory\Application\StockFiles\StockFileRowView;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * A row of a stock file.
 *
 * @property StockFileRowView $resource
 */
final class StockFileRowResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        $row = $this->resource->row;

        return [
            'line' => $row->line,
            // SKU or barcode, as written in the file.
            'sku' => $row->cells['sku'] ?? '',
            // Null when you don't sell it at this location.
            'product' => $this->resource->product,
            'status' => $row->status,
            // As written in the file.
            'written' => $row->cells['stock'] ?? '',
            // When the file was checked. Null = never counted.
            'old_on_hand' => $row->old_on_hand,
            // Null = the number stays.
            'new_on_hand' => $row->new_on_hand,
            // true: marked as sold out. false: on sale again. Null = no change.
            'sold_out' => $row->sold_out,
            /** @var array{to: int|null}|null The new low stock level; to is null for no warning. Null = no change. */
            'low_at' => $row->changes_low_at ? ['to' => $row->low_at] : null,
            /** @var 'moved'|'large'|null moved: the number changed since the download. large: more than 500 on top. */
            'look_again' => $row->look_again,
            'problem_column' => $row->problem_column,
            'problem' => $row->problem,
        ];
    }
}
