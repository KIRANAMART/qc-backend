<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application\Exports;

use App\Modules\Catalog\Application\Categories\LoadCategoryTree;
use App\Modules\Catalog\Domain\Models\Category;
use App\Modules\Catalog\Domain\Models\Product;
use App\Modules\Catalog\Domain\Models\ProductVariant;
use Illuminate\Database\Eloquent\Builder;

/** The products an export takes, for the count before and the file itself. */
final class ExportedProducts
{
    public function __construct(private readonly LoadCategoryTree $tree) {}

    /** @return Builder<Product> */
    public function query(ExportFilters $filters): Builder
    {
        $tree = ($this->tree)();
        $category = $tree->find($filters->categoryId);
        $branch = $category === null ? [] : array_map(fn (Category $step): string => $step->id, $tree->branch($category));

        return Product::query()
            ->when($filters->categoryId !== null, fn (Builder $query) => $query->whereIn('category_id', $branch))
            ->when($filters->brandId !== null, fn (Builder $query) => $query->where('brand_id', $filters->brandId))
            ->when($filters->status !== null, fn (Builder $query) => $query->where('status', $filters->status));
    }

    /** @return array{products: int, rows: int} a product without pack sizes takes one line too */
    public function count(ExportFilters $filters): array
    {
        $products = $this->query($filters)->count();
        $sizes = ProductVariant::query()->whereIn('product_id', $this->query($filters)->select('id'));

        return ['products' => $products, 'rows' => (clone $sizes)->count() + $products - $sizes->distinct()->count('product_id')];
    }
}
