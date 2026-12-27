<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Http\Resources\Customer;

use App\Modules\Catalog\Application\Shop\ShopSize;
use App\Modules\Catalog\Contracts\Listings\Offer;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * A pack size on the product page, with everybody who has it.
 *
 * @property ShopSize $resource
 */
final class ShopSizeWithSellersResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        $size = $this->resource;

        return [
            ...ShopSizeResource::fields($size),
            /** @var list<OfferResource> Who has it in stock and delivers here, the default seller first. Empty = sold out. */
            'sellers' => array_map(fn (Offer $offer): OfferResource => new OfferResource($offer, $size),
                array_values(array_filter($size->offers, fn (Offer $offer): bool => $offer->inStock()))),
        ];
    }
}
