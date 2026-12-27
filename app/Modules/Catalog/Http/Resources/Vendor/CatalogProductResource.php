<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Http\Resources\Vendor;

use App\Modules\Catalog\Application\VendorCatalog\CatalogPackSize;
use App\Modules\Catalog\Application\VendorCatalog\CatalogProduct;
use App\Modules\Catalog\Http\Resources\ImageSummaryResource;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * A product of our catalog a vendor can add.
 *
 * @property CatalogProduct $resource
 */
final class CatalogProductResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return self::fields($this->resource);
    }

    /** @return array{id: string, number: string, name: string, brand: array{id: string, name: string, price_rule: 'up_to_mrp'|'mrp_only'|'max_discount', max_discount_percent: int|null}|null, category: array{id: string, path: list<string>}, sold_as: 'packed'|'loose', image: ImageSummaryResource|null, added: 'none'|'some'|'all', pack_sizes: list<array{id: string, label: string, detail: string|null, mrp_paise: int|null, barcode: string|null, listings: list<array{listing_id: string, location_id: string|null}>}>} */
    public static function fields(CatalogProduct $row): array
    {
        $product = $row->product;

        return [
            'id' => $product->id,
            'number' => $product->displayNumber(),
            'name' => $product->name,
            /** @var array{id: string, name: string, price_rule: 'up_to_mrp'|'mrp_only'|'max_discount', max_discount_percent: int|null}|null price_rule: what you may charge. */
            'brand' => $product->brand === null ? null : [
                'id' => $product->brand->id,
                'name' => $product->brand->name,
                'price_rule' => $product->brand->price_rule->value,
                'max_discount_percent' => $product->brand->max_discount_percent,
            ],
            /** @var array{id: string, path: list<string>} path: names from the main category down. */
            'category' => ['id' => $product->category_id, 'path' => $row->path],
            'sold_as' => $product->sold_as->value,
            /** @var ImageSummaryResource|null */
            'image' => $row->image === null ? null : new ImageSummaryResource($row->image),
            /** @var 'none'|'some'|'all' Is it in your products? all = every size at every location. */
            'added' => $row->added,
            /** @var list<array{id: string, label: string, detail: string|null, mrp_paise: int|null, barcode: string|null, listings: list<array{listing_id: string, location_id: string|null}>}> listings: where you sell it already. */
            'pack_sizes' => array_map(fn (CatalogPackSize $size): array => [
                'id' => $size->packSize->id,
                'label' => $size->packSize->label(),
                'detail' => $size->detail,
                'mrp_paise' => $size->packSize->mrp_paise,
                'barcode' => $size->packSize->barcode,
                'listings' => $size->listings,
            ], $row->packSizes),
        ];
    }
}
