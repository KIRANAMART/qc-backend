<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Http\Resources\Customer;

use App\Modules\Pricing\Application\Quotes\ShopPrice;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * The prices of one pack size.
 *
 * @property non-empty-list<ShopPrice> $resource
 */
final class PackSizePricesResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            /** @var string */
            'pack_size_id' => $this->resource[0]->offer->packSizeId,
            /** @var list<SellerPriceResource> The seller you get without choosing comes first. */
            'sellers' => array_map(fn (ShopPrice $price): SellerPriceResource => new SellerPriceResource($price), $this->resource),
        ];
    }
}
