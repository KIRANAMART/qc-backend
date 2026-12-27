<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application\VendorRequests;

use App\Modules\Catalog\Application\Categories\CategoryTree;
use App\Modules\Catalog\Application\Categories\LoadCategoryTree;
use App\Modules\Catalog\Application\Listings\ShopCategories;
use App\Modules\Catalog\Application\ProductRequests\NameLikeness;
use App\Modules\Catalog\Application\Products\PackSizeRules;
use App\Modules\Catalog\Application\VendorCatalog\DescribeCatalogProducts;
use App\Modules\Catalog\Application\VendorCatalog\SearchCatalog;
use App\Modules\Catalog\Domain\Enums\ProductRequestStatus;
use App\Modules\Catalog\Domain\Models\Category;
use App\Modules\Catalog\Domain\Models\Product;
use App\Modules\Catalog\Domain\Models\ProductVariant;
use App\Modules\Catalog\Domain\Models\VendorProductRequest;
use App\Modules\Catalog\Domain\Models\VendorProductRequestSize;
use App\Modules\Partners\Contracts\VendorShop;
use Illuminate\Database\Eloquent\Builder;

/** GET /vendor/v1/catalog/product-check: the question before the request form, so nobody asks for what we have. */
final class CheckForProduct
{
    private const MAX_SIMILAR = 5;

    private const MAX_COMPARED = 500;

    private const LIKE = 0.5;

    private const SAME = 0.8;

    public function __construct(
        private readonly LoadCategoryTree $tree,
        private readonly SearchCatalog $catalog,
        private readonly DescribeCatalogProducts $describe,
    ) {}

    public function __invoke(VendorShop $shop, string $search): CheckedProduct
    {
        $code = str_replace(' ', '', $search);

        return preg_match('/\A\d{8,14}\z/', $code) === 1 ? $this->byBarcode($shop, PackSizeRules::barcodeKey($code)) : $this->byName($shop, $search);
    }

    private function byBarcode(VendorShop $shop, string $key): CheckedProduct
    {
        $tree = ($this->tree)();
        $same = fn (Builder $query) => $query->whereRaw("lpad(barcode, 14, '0') = ?", [$key]);
        $product = $this->catalog->in($this->visible($tree))->whereIn('id', ProductVariant::query()->select('product_id')->where($same))->first();
        $category = $tree->find($product?->category_id);
        $allowed = $category !== null && $shop->maySellNow($tree->groupOf($category));

        return new CheckedProduct(
            product: $product !== null && $allowed ? $this->describe->many($shop, [$product])[0] : null,
            outsideGroup: $category !== null && ! $allowed ? $tree->path($category)[0]->name : null,
            similar: [],
            waiting: $this->waiting($shop)->whereIn('id', VendorProductRequestSize::query()->select('request_id')->where($same))->first(),
        );
    }

    private function byName(VendorShop $shop, string $name): CheckedProduct
    {
        $words = array_slice(array_filter(preg_split('/[^\p{L}\p{N}]+/u', mb_strtolower($name)) ?: [], fn (string $word): bool => mb_strlen($word) > 2), 0, 8);
        $candidates = $words === [] ? [] : $this->catalog->in(ShopCategories::ids(ShopCategories::sellable(($this->tree)(), $shop)))
            ->with('brand')
            ->where(function (Builder $any) use ($words): void {
                foreach ($words as $word) {
                    $like = '%'.addcslashes($word, '%_\\').'%';
                    $any->orWhereRaw("lower(name || ' ' || coalesce((select b.name from catalog.brands b where b.id = products.brand_id), '')) like ?", [$like]);
                }
            })
            ->orderByRaw('lower(name)')->limit(self::MAX_COMPARED)->get()->all();

        $scores = [];
        foreach ($candidates as $index => $product) {
            $score = max(NameLikeness::between($name, $product->name), NameLikeness::between($name, "{$product->brand?->name} {$product->name}"));
            if ($score >= self::LIKE) {
                $scores[$index] = $score;
            }
        }
        arsort($scores);
        /** @var list<Product> $similar */
        $similar = array_map(fn (int $index): Product => $candidates[$index], array_slice(array_keys($scores), 0, self::MAX_SIMILAR));

        return new CheckedProduct(
            product: null,
            outsideGroup: null,
            similar: $this->describe->many($shop, $similar),
            waiting: $this->waiting($shop)->get()->first(fn (VendorProductRequest $request): bool => max(
                NameLikeness::between($name, $request->name), NameLikeness::between($name, "{$request->brand_name} {$request->name}")) >= self::SAME),
        );
    }

    /** @return Builder<VendorProductRequest> */
    private function waiting(VendorShop $shop): Builder
    {
        return VendorProductRequest::query()->with('sizes')->where('vendor_id', $shop->id)->where('status', ProductRequestStatus::Waiting)->orderByDesc('sent_at');
    }

    /** @return list<string> */
    private function visible(CategoryTree $tree): array
    {
        return array_values(array_map(fn (Category $category): string => $category->id, array_filter($tree->inOrder(), $tree->isVisible(...))));
    }
}
