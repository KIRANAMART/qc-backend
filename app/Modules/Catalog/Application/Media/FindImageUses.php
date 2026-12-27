<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application\Media;

use App\Modules\Catalog\Domain\Enums\ImagePurpose;
use App\Modules\Catalog\Domain\Models\Brand;
use App\Modules\Catalog\Domain\Models\Category;
use App\Modules\Catalog\Domain\Models\Product;
use App\Modules\Catalog\Domain\Models\ProductImage;
use App\Modules\Catalog\Domain\Models\ProductVariant;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

/** Which products, categories and brands show an image. Links of deleted ones do not count. */
final class FindImageUses
{
    /** @return list<ImageUse> products first */
    public function of(string $imageId): array
    {
        $links = ProductImage::query()->where('image_id', $imageId)->get()->keyBy('product_id');
        $sizes = ProductVariant::query()->findMany($links->pluck('variant_id')->filter())->keyBy('id');

        $uses = [];
        foreach (Product::query()->whereKey($links->keys())->orderByRaw('lower(name)')->get() as $product) {
            /** @var ProductImage $link */
            $link = $links->get($product->id);
            $uses[] = new ImageUse('product', $product->id, $product->name, $product->displayNumber(), $link->position, $sizes->get($link->variant_id ?? '')?->label());
        }
        foreach (Category::query()->where('image_id', $imageId)->orderByRaw('lower(name)')->get() as $category) {
            $uses[] = new ImageUse('category', $category->id, $category->name);
        }
        foreach (Brand::query()->where('image_id', $imageId)->orderByRaw('lower(name)')->get() as $brand) {
            $uses[] = new ImageUse('brand', $brand->id, $brand->name);
        }

        return $uses;
    }

    /**
     * @param  list<string>  $imageIds
     * @return array<string, int> image id => places
     */
    public function count(array $imageIds): array
    {
        /** @var array<string, int> $counts */
        $counts = DB::query()
            ->fromSub($this->links(), 'links')
            ->whereIn('image_id', $imageIds)
            ->groupBy('image_id')
            ->selectRaw('image_id, count(*) as places')
            ->pluck('places', 'image_id')->all();

        return $counts;
    }

    /** One row (image_id) per place, for "in use" and "not used". */
    public function links(): Builder
    {
        return ProductImage::query()->join('catalog.products as p', 'p.id', '=', 'product_id')->whereNull('p.deleted_at')->select('catalog.product_images.image_id')->toBase()
            ->unionAll(Category::query()->whereNotNull('image_id')->select('image_id')->toBase())
            ->unionAll(Brand::query()->whereNotNull('image_id')->select('image_id')->toBase());
    }

    public function onProduct(string $imageId): bool
    {
        return ProductImage::query()->where('image_id', $imageId)->exists();
    }

    /** How small the picture may get where it is used now. */
    public function minPixels(string $imageId): int
    {
        return ($this->onProduct($imageId) ? ImagePurpose::Product : ImagePurpose::Category)->minPixels();
    }
}
