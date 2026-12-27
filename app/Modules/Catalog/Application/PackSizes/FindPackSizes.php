<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application\PackSizes;

use App\Modules\Catalog\Application\Categories\LoadCategoryTree;
use App\Modules\Catalog\Application\Media\SummarizeImages;
use App\Modules\Catalog\Application\Products\DescribePackSizes;
use App\Modules\Catalog\Application\Shared\SearchWords;
use App\Modules\Catalog\Contracts\PackSizes\FindsPackSizes;
use App\Modules\Catalog\Contracts\PackSizes\PackSize;
use App\Modules\Catalog\Contracts\PackSizes\PackSizeSearch;
use App\Modules\Catalog\Domain\Enums\CatalogStatus;
use App\Modules\Catalog\Domain\Enums\PriceRule;
use App\Modules\Catalog\Domain\Enums\ProductStatus;
use App\Modules\Catalog\Domain\Enums\SoldAs;
use App\Modules\Catalog\Domain\Models\Category;
use App\Modules\Catalog\Domain\Models\ProductVariant;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

final class FindPackSizes implements FindsPackSizes
{
    public function __construct(
        private readonly LoadCategoryTree $tree,
        private readonly DescribePackSizes $details,
        private readonly SummarizeImages $images,
    ) {}

    public function byIds(array $ids): array
    {
        if ($ids === []) {
            return [];
        }
        $variants = ProductVariant::query()->with('product.brand')->whereKey($ids)->get();

        return $this->of(array_values($variants->all()));
    }

    /**
     * @param  list<ProductVariant>  $variants  with product and brand loaded
     * @return array<string, PackSize>
     */
    public function of(array $variants): array
    {
        $tree = ($this->tree)();
        $details = $this->details->details(array_map(fn (ProductVariant $variant): string => $variant->id, $variants));
        $paths = $sizes = [];
        foreach ($variants as $variant) {
            $product = $variant->product;
            $category = $tree->find($product->category_id);
            $paths[$product->category_id] ??= $category === null ? [] : array_reverse(array_map(fn (Category $step): string => $step->id, $tree->path($category)));
            $sizes[$variant->id] = new PackSize(
                id: $variant->id,
                productId: $product->id,
                productNumber: $product->displayNumber(),
                productName: $product->name,
                sizeLabel: $variant->label(),
                detail: $details[$variant->id] ?? null,
                sku: $variant->sku,
                barcode: $variant->barcode,
                brandId: $product->brand_id,
                brandName: $product->brand?->name,
                categoryIds: $paths[$product->category_id],
                mrpPaise: $variant->mrp_paise,
                priceRule: ($product->brand->price_rule ?? PriceRule::UpToMrp)->value,
                maxDiscountPercent: $product->brand?->max_discount_percent,
                loose: $product->sold_as === SoldAs::Loose,
                active: $product->status === ProductStatus::Active && $variant->status === CatalogStatus::Active,
            );
        }

        return $sizes;
    }

    public function search(PackSizeSearch $search): array
    {
        $rows = DB::table('catalog.product_variants as v')
            ->join('catalog.products as p', 'p.id', '=', 'v.product_id')
            ->leftJoin('catalog.brands as b', 'b.id', '=', 'p.brand_id')
            ->whereNull('v.deleted_at')->whereNull('p.deleted_at')
            ->when($search->activeOnly, fn (Builder $query) => $query->where('p.status', ProductStatus::Active->value)->where('v.status', CatalogStatus::Active->value))
            ->when($search->brandId !== null, fn (Builder $query) => $query->where('p.brand_id', $search->brandId))
            ->when($search->categoryId !== null, fn (Builder $query) => $query->whereIn('p.category_id', ($this->tree)()->idsBelow((string) $search->categoryId)))
            ->when($search->words !== null, fn (Builder $query) => $this->words($query, (string) $search->words))
            ->orderByRaw('lower(p.name)')->orderBy('p.id')->orderBy('v.position')->orderBy('v.id');

        return array_values($rows->pluck('v.id')->map(fn (mixed $id): string => (string) $id)->all());
    }

    private function words(Builder $query, string $words): void
    {
        $code = addcslashes(mb_strtolower(str_replace(' ', '', $words)), '%_\\');
        $query->where(fn (Builder $any) => $any
            ->where(fn (Builder $all) => SearchWords::apply($all, "lower(concat_ws(' ', b.name, p.name, trim_scale(v.size), v.unit, trim_scale(v.size) || v.unit))", $words))
            ->orWhereRaw('lower(v.sku) like ?', ["{$code}%"])
            ->orWhere('v.barcode', 'like', "{$code}%"));
    }

    public function idsBySku(array $skus): array
    {
        return ProductVariant::query()->whereHas('product')->whereIn('sku', $skus)->pluck('id', 'sku')->all();
    }

    public function pictures(array $ids): array
    {
        $variants = ProductVariant::query()->with('product.images.image')->whereKey($ids)->get();
        $pictures = [];
        foreach ($variants as $variant) {
            $images = $variant->product->images;
            $image = ($images->firstWhere('variant_id', $variant->id) ?? $images->firstWhere('variant_id', null) ?? $images->first())?->image;
            $sizes = $image === null ? null : $this->images->one($image)->sizes;
            if ($sizes !== null) {
                $pictures[$variant->id] = $sizes;
            }
        }

        return $pictures;
    }
}
