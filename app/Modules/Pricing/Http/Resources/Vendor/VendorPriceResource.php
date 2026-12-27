<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Http\Resources\Vendor;

use App\Modules\Pricing\Application\VendorPrices\ListingPriceView;
use App\Modules\Pricing\Domain\PriceMath;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * The price of one of your products at one location.
 *
 * @property ListingPriceView $resource
 */
final class VendorPriceResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        [$listing, $row] = [$this->resource->listing, $this->resource->row];
        $packSize = $listing->packSize;
        $asked = $this->resource->request;

        return [
            'listing_id' => $listing->id,
            // Null when your stock is in our dark stores.
            'location_id' => $listing->locationId,
            'product_id' => $packSize->productId,
            'product' => $packSize->productName,
            'brand' => $packSize->brandName,
            // "500 ml"
            'label' => $packSize->sizeLabel,
            'detail' => $packSize->detail,
            /** @var array{thumb: string, card: string, full: string}|null */
            'image' => $this->resource->picture,
            // From our catalog. For loose items the highest price allowed.
            'mrp_paise' => $packSize->mrpPaise,
            'loose' => $packSize->loose,
            // With GST. Null = not set, so not on sale.
            'price_paise' => $row?->price_paise,
            /** @var int|null Rounded down. */
            'percent_off' => $row === null || $packSize->mrpPaise === null ? null : PriceMath::percentOff($row->price_paise, $packSize->mrpPaise),
            // The lowest price you may ask, from the brand or our limit.
            'lowest_price_paise' => $this->resource->lowestPaise,
            // Sold at MRP only: the price can't be changed, except up to a new MRP.
            'mrp_only' => $packSize->soldAtMrpOnly(),
            /** @var bool The MRP went up after you set your price. Raise it when the old packs are gone. */
            'mrp_went_up' => $row !== null && $packSize->mrpPaise !== null && $row->mrp_paise < $packSize->mrpPaise,
            /** @var string|null */
            'changed_at' => $row?->updated_at->toIso8601String(),
            'changed_by_name' => $row?->updated_by_name,
            /** @var int 0 = no price yet. */
            'version' => $row === null ? 0 : $row->version,
            /** @var OwnMrpRequestResource|null Your last request for a new MRP of this product. */
            'mrp_request' => $asked === null ? null : new OwnMrpRequestResource($asked),
        ];
    }
}
