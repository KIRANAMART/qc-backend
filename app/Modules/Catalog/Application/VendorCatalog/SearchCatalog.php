<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application\VendorCatalog;

use App\Modules\Catalog\Application\Products\PackSizeRules;
use App\Modules\Catalog\Application\Shared\SearchWords;
use App\Modules\Catalog\Domain\Enums\CatalogStatus;
use App\Modules\Catalog\Domain\Enums\ProductStatus;
use App\Modules\Catalog\Domain\Models\Brand;
use App\Modules\Catalog\Domain\Models\Product;
use App\Modules\Catalog\Domain\Models\ProductVariant;
use Illuminate\Database\Eloquent\Builder;

/** Products on sale in some categories: active, of a brand that is not hidden, with at least one active pack size. */
final class SearchCatalog
{
    /**
     * @param  list<string>  $categoryIds
     * @return Builder<Product>
     */
    public function in(array $categoryIds, ?string $search = null): Builder
    {
        return Product::query()
            ->where('status', ProductStatus::Active)
            ->whereIn('category_id', $categoryIds)
            ->where(fn (Builder $any) => $any->whereNull('brand_id')
                ->orWhereNotIn('brand_id', Brand::query()->select('id')->where('status', CatalogStatus::Hidden)))
            ->whereIn('id', $this->packSizes()->select('product_id'))
            ->when($search !== null, fn (Builder $query) => $query->where(fn (Builder $any) => $this->matching($any, (string) $search)));
    }

    /**
     * Every word in the brand, name or a size ("amul 500 ml"), or the start of a barcode.
     *
     * @param  Builder<Product>  $query
     */
    private function matching(Builder $query, string $search): void
    {
        $code = str_replace(' ', '', $search);
        $words = "lower(concat_ws(' ', (select b.name from catalog.brands b where b.id = products.brand_id), products.name,
            (select string_agg(trim_scale(v.size) || ' ' || v.unit || ' ' || trim_scale(v.size) || v.unit, ' ') from catalog.product_variants v
             where v.product_id = products.id and v.status = 'active' and v.deleted_at is null)))";

        $query->where(fn (Builder $all) => SearchWords::apply($all, $words, $search))
            ->when(ctype_digit($code), fn (Builder $any) => $any->orWhereIn('id', $this->packSizes()->select('product_id')
                ->where(fn (Builder $codes) => $codes->where('barcode', 'like', "{$code}%")
                    ->orWhereRaw("lpad(barcode, 14, '0') = ?", [PackSizeRules::barcodeKey($code)]))));
    }

    /** @return Builder<ProductVariant> */
    private function packSizes(): Builder
    {
        return ProductVariant::query()->where('status', CatalogStatus::Active);
    }
}
