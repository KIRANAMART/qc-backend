<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application\Listings;

use App\Modules\Catalog\Application\Categories\LoadCategoryTree;
use App\Modules\Catalog\Domain\Enums\CatalogStatus;
use App\Modules\Catalog\Domain\Enums\ProductStatus;
use App\Modules\Catalog\Domain\Models\Category;
use App\Modules\Catalog\Domain\Models\Product;
use App\Modules\Partners\Contracts\VendorShop;
use Illuminate\Database\Eloquent\ModelNotFoundException;

/** May this vendor sell this product now? For adding it and for looking at it. */
final class FindProductToSell
{
    public function __construct(private readonly LoadCategoryTree $tree) {}

    /** @throws ListingException|ModelNotFoundException<Product> a draft is unknown to vendors */
    public function __invoke(VendorShop $shop, string $productId): Product
    {
        $product = Product::query()->with(['brand', 'variants'])->where('status', '<>', ProductStatus::Draft)->findOrFail($productId);
        $tree = ($this->tree)();
        $category = $tree->find($product->category_id);

        if ($category !== null) {
            $this->checkGroup($shop, $category);
        }
        if ($category === null || $product->status !== ProductStatus::Active || ! $tree->isVisible($category) || $product->brand?->status === CatalogStatus::Hidden) {
            throw ListingException::productNotOnSale($product->name);
        }

        return $product;
    }

    /** @throws ListingException 403 */
    public function checkGroup(VendorShop $shop, Category $category): void
    {
        $tree = ($this->tree)();
        $group = $tree->groupOf($category);
        if (! $shop->maySell($group)) {
            throw ListingException::groupNotAllowed($tree->path($category)[0]->name);
        }
        if (! $shop->maySellNow($group)) {
            throw ListingException::drugLicence();
        }
    }
}
