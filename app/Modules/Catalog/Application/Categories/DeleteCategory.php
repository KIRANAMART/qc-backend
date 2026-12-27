<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application\Categories;

use App\Modules\Catalog\Application\Products\CountsProducts;
use App\Modules\Catalog\Application\Shared\CatalogException;
use App\Modules\Catalog\Application\Shared\CatalogTransaction;
use App\Modules\Catalog\Application\Shared\SaveRecord;
use App\Modules\Catalog\Domain\Models\Category;
use Illuminate\Database\Eloquent\ModelNotFoundException;

/** DELETE /admin/v1/catalog/categories/{id}: only an empty category, and only softly. */
final class DeleteCategory
{
    public function __construct(
        private readonly CatalogTransaction $transaction,
        private readonly LoadCategoryTree $load,
        private readonly CategoryRules $rules,
        private readonly CountsProducts $products,
        private readonly SaveRecord $record,
        private readonly CategoryAudit $audit,
        private readonly CustomerCategoryCache $cache,
        private readonly NumberCategories $number,
    ) {}

    public function __invoke(Category $category): void
    {
        $this->transaction->run(function () use ($category): void {
            $tree = ($this->load)();
            $category = $tree->find($category->id) ?? throw (new ModelNotFoundException)->setModel(Category::class, [$category->id]);

            $below = count($tree->branch($category)) - 1;
            $products = $tree->productsIn($category, $this->products->perCategory());
            if ($below > 0 || $products > 0) {
                throw CatalogException::categoryNotEmpty($category->name, $below, $products);
            }
            $this->rules->checkNotUsedByAttributes($category);

            $this->record->delete($category);
            ($this->number)(array_filter($tree->childrenOf($category->parent_id), fn (Category $sibling): bool => $sibling->id !== $category->id));

            $this->audit->record('category.deleted', $category->id, before: CategoryAudit::snapshot($tree, $category));
            $this->cache->clearAfterCommit();
        });
    }
}
