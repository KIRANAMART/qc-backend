<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application\VendorCatalog;

use App\Modules\Catalog\Application\Categories\CategoryTree;
use App\Modules\Catalog\Application\Categories\LoadCategoryTree;
use App\Modules\Catalog\Application\Media\SummarizeImages;
use App\Modules\Catalog\Application\Products\DescribePackSizes;
use App\Modules\Catalog\Application\Products\DescribeProducts;
use App\Modules\Catalog\Domain\Enums\CatalogStatus;
use App\Modules\Catalog\Domain\Models\Category;
use App\Modules\Catalog\Domain\Models\Product;
use App\Modules\Catalog\Domain\Models\ProductVariant;
use App\Modules\Catalog\Domain\Models\VendorListing;
use App\Modules\Partners\Contracts\FindsVendorShops;
use App\Modules\Partners\Contracts\VendorShop;
use Illuminate\Database\Eloquent\Collection;

/** Adds to catalog products what the vendor sells of them already, with one lookup each for the whole page. */
final class DescribeCatalogProducts
{
    public function __construct(
        private readonly LoadCategoryTree $tree,
        private readonly DescribePackSizes $packSizes,
        private readonly DescribeProducts $products,
        private readonly SummarizeImages $images,
        private readonly FindsVendorShops $shops,
    ) {}

    public function details(VendorShop $shop, Product $product): CatalogProductDetails
    {
        return new CatalogProductDetails($this->many($shop, [$product])[0], $this->products->one($product));
    }

    /**
     * @param  list<Product>  $products
     * @return list<CatalogProduct>
     */
    public function many(VendorShop $shop, array $products): array
    {
        if ($products === []) {
            return [];
        }
        (new Collection($products))->load(['brand', 'variants', 'images.image']);
        $tree = ($this->tree)();
        $ids = array_merge(...array_map(fn (Product $product): array => $this->onSale($product), $products));
        $ids = array_map(fn (ProductVariant $packSize): string => $packSize->id, $ids);
        $details = $this->packSizes->details($ids);
        $places = $shop->usesOwnLocations ? count($this->shops->locationIds($shop->id)) : 1;
        $listings = [];
        foreach (VendorListing::query()->where('vendor_id', $shop->id)->whereIn('variant_id', $ids)
            ->whereNull('location_id', not: $shop->usesOwnLocations)->orderBy('id')->get(['id', 'variant_id', 'location_id']) as $listing) {
            $listings[$listing->variant_id][] = ['listing_id' => $listing->id, 'location_id' => $listing->location_id];
        }

        return array_map(function (Product $product) use ($tree, $details, $listings, $places): CatalogProduct {
            $packSizes = array_map(fn (ProductVariant $packSize): CatalogPackSize => new CatalogPackSize(
                $packSize, $details[$packSize->id] ?? null, $listings[$packSize->id] ?? []), $this->onSale($product));
            $added = array_sum(array_map(fn (CatalogPackSize $size): int => count($size->listings), $packSizes));
            $main = $product->images->first()?->image;

            return new CatalogProduct(
                product: $product,
                path: $this->path($tree, $product->category_id),
                image: $main === null ? null : $this->images->one($main),
                packSizes: $packSizes,
                added: match (true) {
                    $added === 0 => 'none',
                    $added >= count($packSizes) * $places => 'all',
                    default => 'some',
                },
            );
        }, $products);
    }

    /** @return list<ProductVariant> */
    private function onSale(Product $product): array
    {
        return array_values($product->variants->filter(fn (ProductVariant $packSize): bool => $packSize->status === CatalogStatus::Active)->all());
    }

    /** @return list<string> */
    private function path(CategoryTree $tree, string $categoryId): array
    {
        $category = $tree->find($categoryId);

        return $category === null ? [] : array_map(fn (Category $step): string => $step->name, $tree->path($category));
    }
}
