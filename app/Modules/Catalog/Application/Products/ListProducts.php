<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application\Products;

use App\Modules\Catalog\Domain\Enums\AttributeType;
use App\Modules\Catalog\Domain\Enums\ImportProductStatus;
use App\Modules\Catalog\Domain\Models\Attribute;
use App\Modules\Catalog\Domain\Models\AttributeValue;
use App\Modules\Catalog\Domain\Models\Brand;
use App\Modules\Catalog\Domain\Models\Category;
use App\Modules\Catalog\Domain\Models\ImportProduct;
use App\Modules\Catalog\Domain\Models\Product;
use App\Modules\Catalog\Domain\Models\ProductAnswer;
use App\Modules\Catalog\Domain\Models\ProductVariant;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;

/** GET /admin/v1/catalog/products, A to Z by default. An exact SKU or barcode goes to the top (barcode scanner). */
final class ListProducts
{
    public function __construct(
        private readonly DescribeProducts $describe,
        private readonly LoadProductContext $context,
    ) {}

    /** @return LengthAwarePaginator<int, ProductListItem> */
    public function __invoke(ProductFilters $filters): LengthAwarePaginator
    {
        $context = ($this->context)();
        $direction = $filters->descending ? 'desc' : 'asc';
        $exact = $filters->search === null ? null : $this->exactMatch($filters->search);

        $page = Product::query()
            ->when($filters->search !== null, fn (Builder $query) => $this->search($query, (string) $filters->search, $exact))
            ->when($filters->categoryId !== null, fn (Builder $query) => $query->whereIn('category_id', $this->branch($context, (string) $filters->categoryId)))
            ->when($filters->brandId === ProductFilters::NO_BRAND, fn (Builder $query) => $query->where('unbranded', true))
            ->when($filters->brandId !== null && $filters->brandId !== ProductFilters::NO_BRAND, fn (Builder $query) => $query->where('brand_id', $filters->brandId))
            ->when($filters->status !== null, fn (Builder $query) => $query->where('status', $filters->status))
            ->when($filters->taxClassId !== null, fn (Builder $query) => $query->where('tax_class_id', $filters->taxClassId))
            ->when($filters->attributeId !== null, fn (Builder $query) => $this->answered($query, $context, (string) $filters->attributeId))
            ->when($filters->attributeValueId !== null, fn (Builder $query) => $this->hasValue($query, (string) $filters->attributeValueId))
            ->when($filters->importId !== null, fn (Builder $query) => $query->whereIn('id', ImportProduct::query()->select('product_id')
                ->where('file_job_id', $filters->importId)->where('status', ImportProductStatus::Saved)))
            ->when($exact !== null, fn (Builder $query) => $query->orderByRaw('(id = ?) desc', [$exact?->product_id]))
            ->when($filters->sort !== 'name', fn (Builder $query) => $query->orderBy($filters->sort, $direction))
            ->orderByRaw('lower(name) '.($filters->sort === 'name' ? $direction : 'asc'))
            ->orderBy('id')
            ->paginate($filters->perPage)
            ->withQueryString();

        return $page->setCollection(collect($this->describe->many(array_values($page->items()), $context, $exact)));
    }

    private function exactMatch(string $search): ?ProductVariant
    {
        $code = strtoupper(str_replace(' ', '', $search));

        return ProductVariant::query()
            ->where('sku', $code)
            ->when(preg_match('/\A\d{8,14}\z/', $code) === 1, fn (Builder $query) => $query
                ->orWhereRaw("lpad(barcode, 14, '0') = ?", [PackSizeRules::barcodeKey($code)]))
            ->first();
    }

    /**
     * Part of the name or brand, the product number, or the start of a SKU or barcode.
     *
     * @param  Builder<Product>  $query
     */
    private function search(Builder $query, string $search, ?ProductVariant $exact): void
    {
        $term = addcslashes(mb_strtolower($search), '%_\\');
        $number = preg_match('/\Apr-0*(\d{1,9})\z/i', $search, $match) === 1 ? (int) $match[1] : null;

        $query->where(fn (Builder $q) => $q
            ->whereRaw('lower(name) like ?', ["%{$term}%"])
            ->orWhereIn('brand_id', Brand::query()->select('id')->whereRaw('lower(name) like ?', ["%{$term}%"]))
            ->orWhereIn('id', ProductVariant::query()->select('product_id')->where(fn (Builder $codes) => $codes
                ->whereRaw('lower(sku) like ?', ["{$term}%"])
                ->orWhere('barcode', 'like', "{$term}%")))
            ->when($exact !== null, fn (Builder $q) => $q->orWhere('id', $exact?->product_id))
            ->when($number !== null, fn (Builder $q) => $q->orWhere('number', $number)));
    }

    /** @return list<string> the category and everything below it */
    private function branch(ProductContext $context, string $categoryId): array
    {
        $category = $context->tree->find($categoryId);

        return $category === null ? [] : array_map(fn (Category $step): string => $step->id, $context->tree->branch($category));
    }

    /** @param  Builder<Product>  $query */
    private function answered(Builder $query, ProductContext $context, string $attributeId): void
    {
        /** @var Attribute|null $attribute */
        $attribute = $context->attributes->firstWhere('id', $attributeId);

        $attribute?->type === AttributeType::Measure
            ? $query->whereIn('id', ProductVariant::query()->select('product_id'))
            : $query->whereIn('id', ProductAnswer::query()->select('product_id')->where('attribute_id', $attributeId));
    }

    /** @param  Builder<Product>  $query */
    private function hasValue(Builder $query, string $valueId): void
    {
        $units = AttributeValue::query()->select('code')->whereKey($valueId)
            ->whereIn('attribute_id', Attribute::query()->select('id')->where('type', AttributeType::Measure));

        $query->where(fn (Builder $q) => $q
            ->whereIn('id', ProductAnswer::query()->select('product_id')->where('value_id', $valueId))
            ->orWhereIn('id', ProductVariant::query()->select('product_id')->whereIn('unit', $units)));
    }
}
