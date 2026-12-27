<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Http\Resources\Customer;

use App\Modules\Catalog\Application\Shop\ShopProduct;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * A product in the list under the search field.
 *
 * @property ShopProduct $resource
 */
final class SuggestedProductResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        $size = $this->resource->onCard();

        return [
            ...ShopProductResource::fields($this->resource),
            /** @var string|null "500 ml" */
            'size_label' => $size?->packSize->label(),
            /** @var int|null */
            'price_paise' => $size?->seller()->pricePaise,
        ];
    }
}
