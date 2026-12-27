<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Http\Resources\Customer;

use App\Modules\Catalog\Application\Shop\ProductPage;
use App\Modules\Catalog\Application\Shop\ShopSize;
use App\Modules\Catalog\Domain\Models\Category;
use App\Modules\Catalog\Domain\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * The product page.
 *
 * @property ProductPage $resource
 */
final class ProductPageResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        $shown = $this->resource->shown;
        $view = $this->resource->view;

        return [
            'place' => new ShopPlaceResource($this->resource->place),
            ...ShopProductResource::fields($shown),
            /** @var 'in_stock'|'sold_out'|'not_sold_here' not_sold_here: no sizes and no price, because prices differ per store. */
            'availability' => match (true) {
                $shown->sizes === [] => 'not_sold_here',
                $shown->inStock() => 'in_stock',
                default => 'sold_out',
            },
            /** @var string|null The size to open with when the link names none. */
            'shown_size_id' => $shown->onCard()?->packSize->id,
            /** @var list<ShopSizeWithSellersResource> Sold here, small to large. */
            'sizes' => array_map(fn (ShopSize $size): ShopSizeWithSellersResource => new ShopSizeWithSellersResource($size), $shown->sizes),
            /** @var list<array{name: string, slug: string}> From the main category down. */
            'category_path' => array_map(fn (Category $step): array => ['name' => $step->name, 'slug' => $step->slug], $view->path),
            /** @var bool A medicine without prescription: show the warning, promise no cure. It never has similar products. */
            'medicine' => $view->medicine,
            'description' => $view->product->description,
            /** @var list<array{size_id: string|null, image: ShopImageResource}> size_id: only for this size; null = for all. */
            'images' => $this->images($view->product),
            /** @var list<array{code: string, name: string, display: string}> "Storage", "Chilled". */
            'details' => array_map(fn (array $answer): array => ['code' => $answer['code'], 'name' => $answer['name'], 'display' => $answer['display']], $view->answers()),
            /** @var array{role: 'manufacturer'|'packer'|'importer'|null, maker: string|null, care: string|null, importer: string|null, fssai: string|null, ingredients: string|null, nutrition: string|null}|null As printed on the pack. Null for loose items. */
            'label' => $this->label($view->product),
            /** @var list<ShopProductResource> In stock here, closest price first. Empty or 4 to 12. */
            'similar' => ShopProductResource::list($this->resource->similar),
        ];
    }

    /** @return list<array{size_id: string|null, image: ShopImageResource}> */
    private function images(Product $product): array
    {
        $images = [];
        foreach ($product->images as $link) {
            $image = ShopImageResource::orNull($this->resource->view->images[$link->image_id] ?? null, $product->name);
            if ($image !== null) {
                $images[] = ['size_id' => $link->variant_id, 'image' => $image];
            }
        }

        return $images;
    }

    /** @return array{role: 'manufacturer'|'packer'|'importer'|null, maker: string|null, care: string|null, importer: string|null, fssai: string|null, ingredients: string|null, nutrition: string|null}|null */
    private function label(Product $product): ?array
    {
        return $product->sold_as->value === 'loose' ? null : [
            'role' => $product->label_role?->value,
            'maker' => $product->label_maker,
            'care' => $product->label_care,
            'importer' => $product->label_importer,
            'fssai' => $product->label_fssai,
            'ingredients' => $product->label_ingredients,
            'nutrition' => $product->label_nutrition,
        ];
    }
}
