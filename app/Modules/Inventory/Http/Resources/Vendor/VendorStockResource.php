<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Http\Resources\Vendor;

use App\Modules\Inventory\Application\VendorStock\VendorStockView;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * The stock of one of your products, at one location or together in our dark stores.
 *
 * @property VendorStockView $resource
 */
final class VendorStockResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        [$stock, $packSize] = [$this->resource->stock, $this->resource->packSize];
        $listing = $stock->listing;
        $soldOut = $stock->soldOut();
        $changed = collect($stock->items)->max('stock_changed_at');

        return [
            'listing_id' => $listing->id,
            // Null when your stock is in our dark stores. Names: GET /vendor/v1/partners/locations.
            'location_id' => $listing->locationId,
            'product_id' => $packSize->productId,
            'product' => $packSize->productName,
            'brand' => $packSize->brandName,
            // "500 ml"
            'label' => $packSize->sizeLabel,
            'detail' => $packSize->detail,
            /** @var array{thumb: string, card: string, full: string}|null */
            'image' => $this->resource->picture,
            'sku' => $packSize->sku,
            'barcode' => $packSize->barcode,
            // The first that fits. stopped: we took it off sale, the number can't be changed. not_counted: not on sale before its first number.
            'status' => $stock->status(),
            /** @var 'product'|'pack_size'|'brand'|'category'|'product_group'|'drug_licence'|null */
            'stopped_because' => $listing->stoppedBecause,
            // By you, under Products.
            'paused' => $listing->paused,
            // Without a price it does not go on sale either.
            'has_price' => $listing->priced,
            /** @var int|null All pieces on the shelf. Null = never counted. */
            'on_hand' => $stock->counted() ? $stock->onHand() : null,
            // Of these, promised to orders that are not packed yet.
            'reserved' => $stock->reserved(),
            // Customers can buy so many. 0 while it is marked as sold out.
            'to_sell' => $stock->toSell(),
            /** @var array{at: string, by_name: string|null}|null Your sold out switch. Null = it is on sale. */
            'sold_out' => $soldOut === null ? null : ['at' => $soldOut->sold_out_at?->toIso8601String(), 'by_name' => $soldOut->sold_out_by_name],
            /** @var int|null Low stock level. Null = no warning. */
            'low_at' => $stock->level?->low_at,
            // Only for stock in our dark stores, A to Z.
            'stores' => $this->resource->stores,
            /** @var string|null The last time the number changed. */
            'changed_at' => $changed?->toIso8601String(),
        ];
    }
}
