<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application\Products;

use App\Modules\Catalog\Domain\Enums\AttributeOwner;
use App\Modules\Catalog\Domain\Models\Attribute;
use App\Modules\Catalog\Domain\Models\Category;
use App\Modules\Catalog\Domain\Models\Product;
use App\Modules\Catalog\Domain\Models\ProductAnswer;
use App\Modules\Catalog\Domain\Models\ProductVariant;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

/** Counts products of all statuses; deleted ones don't count (their answers are gone, their pack sizes deleted). */
final class CountProducts implements CountsProducts
{
    public function __construct(private readonly LoadProductContext $context) {}

    public function perCategory(): array
    {
        return $this->grouped('category_id', null);
    }

    public function forBrands(array $brandIds): array
    {
        return $this->grouped('brand_id', $brandIds);
    }

    public function forTaxClasses(array $taxClassIds): array
    {
        return $this->grouped('tax_class_id', $taxClassIds);
    }

    public function forAttributes(array $attributeIds): array
    {
        $counts = $this->answers('attribute_id', $attributeIds);
        $packSize = Attribute::query()->whereKey($attributeIds)->where('code', 'pack_size')->where('built_in', true)->value('id');
        if (is_string($packSize)) {
            $counts[$packSize] = ProductVariant::query()->distinct()->count('product_id');
        }

        return $counts;
    }

    public function forAttributeValues(array $valueIds): array
    {
        /** @var array<string, int> $units */
        $units = ProductVariant::query()->toBase()
            ->join('catalog.attribute_values as v', 'v.code', '=', 'unit')
            ->join('catalog.attributes as a', 'a.id', '=', 'v.attribute_id')
            ->where('a.code', 'pack_size')->where('a.built_in', true)
            ->whereIn('v.id', $valueIds)
            ->groupBy('v.id')
            ->selectRaw('v.id, count(distinct product_id) as products')
            ->pluck('products', 'id')->all();

        return [...$this->answers('value_id', $valueIds), ...$units];
    }

    public function withoutAnswer(string $attributeId): int
    {
        $context = ($this->context)();
        /** @var Attribute|null $attribute */
        $attribute = $context->attributes->firstWhere('id', $attributeId);
        if ($attribute === null) {
            return 0;
        }

        $askedIn = array_filter($context->tree->inOrder(), fn (Category $category): bool => in_array($attribute, $context->askedIn($category->id), true));
        $answers = ProductAnswer::query()->selectRaw('1')->where('attribute_id', $attributeId)->whereColumn('catalog.product_answers.product_id', 'catalog.products.id');

        return Product::query()
            ->whereIn('category_id', array_values(array_map(fn (Category $category): string => $category->id, $askedIn)))
            ->when($attribute->belongs_to === AttributeOwner::Product, fn (Builder $query) => $query->whereNotExists($answers->toBase()))
            // One pack size without an answer is enough.
            ->when($attribute->belongs_to === AttributeOwner::PackSize, fn (Builder $query) => $query->whereHas('variants', fn (Builder $variants) => $variants
                ->whereNotIn('id', ProductAnswer::query()->select('variant_id')->where('attribute_id', $attributeId)->whereNotNull('variant_id'))))
            ->count();
    }

    /**
     * @param  list<string>|null  $ids
     * @return array<string, int>
     */
    private function grouped(string $column, ?array $ids): array
    {
        /** @var array<string, int> $counts */
        $counts = Product::query()->toBase()
            ->whereNotNull($column)
            ->when($ids !== null, fn ($query) => $query->whereIn($column, $ids))
            ->groupBy($column)
            ->select($column, DB::raw('count(*) as products'))
            ->pluck('products', $column)->all();

        return $counts;
    }

    /**
     * @param  list<string>  $ids
     * @return array<string, int>
     */
    private function answers(string $column, array $ids): array
    {
        /** @var array<string, int> $counts */
        $counts = ProductAnswer::query()->toBase()
            ->whereIn($column, $ids)
            ->groupBy($column)
            ->select($column, DB::raw('count(distinct product_id) as products'))
            ->pluck('products', $column)->all();

        return $counts;
    }
}
