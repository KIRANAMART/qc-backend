<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application\Categories;

use App\Modules\Catalog\Domain\Models\Category;

/** GET /customer/v1/catalog/categories: active categories whose parents are active too, from the cache. */
final class ListCustomerCategories
{
    public function __construct(
        private readonly CustomerCategoryCache $cache,
        private readonly LoadCategoryTree $load,
    ) {}

    /** @return list<CategoryNode> */
    public function __invoke(): array
    {
        return $this->cache->remember(function (): array {
            $tree = ($this->load)();

            return $this->nodes($tree, null);
        });
    }

    /** @return list<CategoryNode> */
    private function nodes(CategoryTree $tree, ?string $parentId): array
    {
        $visible = array_filter($tree->childrenOf($parentId), fn (Category $category): bool => $tree->isVisible($category));

        return array_values(array_map(fn (Category $category): CategoryNode => new CategoryNode(
            $category->id, $category->name, $category->slug, $this->nodes($tree, $category->id),
        ), $visible));
    }
}
