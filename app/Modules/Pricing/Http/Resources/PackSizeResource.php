<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Http\Resources;

use App\Modules\Catalog\Contracts\PackSizes\PackSize;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * A pack size of the catalog.
 *
 * @property array{0: PackSize, 1: array{thumb: string, card: string, full: string}|null} $resource
 */
final class PackSizeResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        [$packSize, $picture] = $this->resource;

        return [
            'id' => $packSize->id,
            /** @var array{id: string, number: string, name: string, brand: string|null} */
            'product' => ['id' => $packSize->productId, 'number' => $packSize->productNumber, 'name' => $packSize->productName, 'brand' => $packSize->brandName],
            // "500 ml"
            'label' => $packSize->sizeLabel,
            /** @var string|null What else tells it apart, e.g. "Kesar". */
            'detail' => $packSize->detail,
            'sku' => $packSize->sku,
            /** @var string|null */
            'barcode' => $packSize->barcode,
            /** @var int|null For loose items the highest price allowed. */
            'mrp_paise' => $packSize->mrpPaise,
            /** @var bool */
            'loose' => $packSize->loose,
            /** @var 'up_to_mrp'|'mrp_only'|'max_discount' */
            'price_rule' => $packSize->priceRule,
            /** @var int|null */
            'max_discount_percent' => $packSize->maxDiscountPercent,
            /** @var bool False = hidden in the catalog. */
            'active' => $packSize->active,
            /** @var array{thumb: string, card: string, full: string}|null */
            'image' => $picture,
        ];
    }
}
