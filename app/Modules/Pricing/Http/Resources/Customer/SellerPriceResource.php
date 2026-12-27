<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Http\Resources\Customer;

use App\Modules\Pricing\Application\Quotes\ShopPrice;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * The price of one seller, with GST.
 *
 * @property ShopPrice $resource
 */
final class SellerPriceResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        $offer = $this->resource->offer;
        $lowest = $this->resource->lowest();

        return [
            /** @var string|null For the cart. Null = our own store sells it. */
            'listing_id' => $offer->listingId,
            /** @var string|null Null = our own store sells it. */
            'vendor_id' => $offer->vendorId,
            'name' => $offer->sellerName,
            'in_stock' => $offer->inStock(),
            'price_paise' => $offer->pricePaise,
            /** @var int|null Strike it when the price is lower. Null for loose items. Can be the old one while packs with it are on the shelf. */
            'mrp_paise' => $this->resource->mrpPaise,
            /** @var int|null "% off MRP", rounded down. Null = don't show any: sold at MRP, first price here, or it was cheaper in the 30 days before. */
            'off_percent' => $this->resource->offPercent(),
            /** @var array{paise: int, kind: 'last_30_days'|'before_this_price'|'since_first_price', from: string, until: string}|null Lowest price of 30 days, for next to a struck MRP. since_first_price: on sale here for less than 30 days before. Null with a struck MRP = the first price here. */
            'lowest_price' => $lowest === null ? null : [
                'paise' => $lowest->paise,
                'kind' => $lowest->kind->value,
                'from' => $lowest->from->format(DATE_ATOM),
                'until' => $lowest->until->format(DATE_ATOM),
            ],
        ];
    }
}
