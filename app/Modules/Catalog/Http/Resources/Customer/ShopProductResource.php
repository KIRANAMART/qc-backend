<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Http\Resources\Customer;

use App\Modules\Catalog\Application\Shop\ShopProduct;
use App\Modules\Catalog\Application\Shop\ShopSize;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * A product card with its size sheet; no second call needed.
 *
 * @property ShopProduct $resource
 */
final class ShopProductResource extends JsonResource
{
    /**
     * @param  list<ShopProduct>  $products
     * @return list<self>
     */
    public static function list(array $products): array
    {
        return array_map(fn (ShopProduct $product): self => new self($product), $products);
    }

    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            ...self::fields($this->resource),
            /** @var string|null The size on the card: the smallest in stock, else the smallest. In search results the size in the words, also when it is sold out. */
            'shown_size_id' => $this->resource->onCard()?->packSize->id,
            /** @var list<ShopSizeResource> Sold here, small to large. */
            'sizes' => array_map(fn (ShopSize $size): ShopSizeResource => new ShopSizeResource($size), $this->resource->sizes),
        ];
    }

    /** @return array{id: string, number: string, slug: string, name: string, brand: array{id: string, name: string}|null, sold_as: 'packed'|'loose', food_type: string|null, image: ShopImageResource|null, in_stock: bool} */
    public static function fields(ShopProduct $shown): array
    {
        $product = $shown->product;

        return [
            'id' => $product->id,
            'number' => $product->displayNumber(),
            /** @var string For its address: /product/toned-milk-pr-000482. Only the number at the end counts. */
            'slug' => $shown->slug(),
            'name' => $product->name,
            /** @var array{id: string, name: string}|null */
            'brand' => $product->brand === null ? null : ['id' => $product->brand->id, 'name' => $product->brand->name],
            'sold_as' => $product->sold_as->value,
            /** @var string|null veg or non_veg; null when it is not food. */
            'food_type' => $shown->foodType,
            /** @var ShopImageResource|null */
            'image' => ShopImageResource::orNull($shown->image, $product->name),
            /** @var bool At least one size. */
            'in_stock' => $shown->inStock(),
        ];
    }
}
