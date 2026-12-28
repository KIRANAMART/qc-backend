<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Http\Resources;

use App\Modules\Inventory\Application\PurchaseOrders\OrderLineView;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @property OrderLineView $resource */
final class PurchaseOrderLineResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        [$line, $last] = [$this->resource->line, $this->resource->lastPrice];

        return [
            'id' => $line->id,
            'pack_size_id' => $line->pack_size_id,
            /** @var StockPackSizeResource|null As it is now. Null = removed from the catalog. */
            'pack_size' => $this->resource->packSize === null ? null : new StockPackSizeResource([$this->resource->packSize, $this->resource->picture]),
            // As on the day of the order.
            'product_name' => $line->product_name,
            'sku' => $line->sku,
            'hsn_code' => $line->hsn_code,
            'pieces' => $line->pieces,
            'received_pieces' => $line->received_pieces,
            // Of one piece, without GST.
            'price_paise' => $line->price_paise,
            /** @var float Percent. */
            'gst_rate' => $line->gst_bps / 100,
            'goods_paise' => $line->goods_paise,
            'gst_paise' => $line->gst_paise,
            /** @var array{price_paise: int, sent_on: string}|null The order of this supplier before. */
            'last_price' => $last === null ? null : ['price_paise' => $last->paise, 'sent_on' => $last->sentOn],
            /** @var bool More than 10% away from the last price. */
            'price_is_unusual' => $this->resource->isUnusual(),
        ];
    }
}
