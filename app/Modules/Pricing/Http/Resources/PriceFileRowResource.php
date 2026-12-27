<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Http\Resources;

use App\Modules\Pricing\Application\Files\PriceFileRowView;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * A line of a price file for one store.
 *
 * @property PriceFileRowView $resource
 */
final class PriceFileRowResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        $row = $this->resource->row;

        return [
            'line' => $row->line,
            // A line with a city code gives one row per store.
            'store_code' => $row->cells['store_code'] ?? '',
            'sku' => $row->cells['sku'] ?? '',
            // Null when the SKU is not known.
            'product' => $this->resource->product,
            'status' => $row->status,
            // As written in the file.
            'written' => $row->cells['selling_price'] ?? '',
            'old_price_paise' => $row->old_price_paise,
            'new_price_paise' => $row->new_price_paise,
            'to_rule' => $row->to_rule,
            'cost_paise' => $row->cost_paise,
            /** @var 'below_cost'|'unusual'|null unusual: more than 50% away from the price of today. */
            'look_again' => $row->look_again,
            'problem_column' => $row->problem_column,
            'problem' => $row->problem,
        ];
    }
}
