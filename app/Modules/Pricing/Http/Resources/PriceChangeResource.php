<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Http\Resources;

use App\Modules\Pricing\Application\History\HistoryLine;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * One line of the price history. It can't be changed or deleted.
 *
 * @property HistoryLine $resource
 */
final class PriceChangeResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        $change = $this->resource->change;
        [$store, $vendor, $packSize] = [$this->resource->store, $this->resource->vendor, $this->resource->packSize];

        return [
            'id' => $change->id,
            'changed_at' => $change->changed_at->toIso8601String(),
            'product_id' => $change->product_id,
            'pack_size_id' => $change->pack_size_id,
            /** @var string|null "Toned milk, 500 ml". Null = removed from the catalog. */
            'product' => $packSize?->label(),
            'sku' => $packSize?->sku,
            /** @var array{id: string, code: string, name: string}|null */
            'store' => $store === null ? null : ['id' => $store->id, 'code' => $store->code, 'name' => $store->name],
            /** @var array{id: string, number: string, name: string}|null */
            'vendor' => $vendor === null ? null : ['id' => $vendor->id, 'number' => $vendor->number, 'name' => $vendor->name],
            'listing_id' => $change->listing_id,
            'location_id' => $change->location_id,
            // Null = the first price.
            'old_price_paise' => $change->old_price_paise,
            'new_price_paise' => $change->new_price_paise,
            // On that day.
            'mrp_paise' => $change->mrp_paise,
            // hand | rule | file | mrp: the MRP changed | vendor
            'source' => $change->source,
            // Null = the system.
            'changed_by_name' => $change->actor_name,
            'rule_id' => $change->rule_id,
            // As it was called then.
            'rule_name' => $change->rule_name,
            'price_file_id' => $change->price_file_id,
            'note' => $change->note,
        ];
    }
}
