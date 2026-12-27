<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application\Categories;

use App\Modules\Catalog\Application\Shared\CatalogException;
use App\Modules\Catalog\Application\Shared\CatalogTransaction;
use App\Modules\Catalog\Domain\Models\Category;

/** POST /admin/v1/catalog/categories/reorder: the new order of all categories under one parent. */
final class ReorderCategories
{
    public function __construct(
        private readonly CatalogTransaction $transaction,
        private readonly LoadCategoryTree $load,
        private readonly NumberCategories $number,
        private readonly CategoryAudit $audit,
        private readonly CustomerCategoryCache $cache,
    ) {}

    /**
     * @param  string|null  $parentId  null = the main categories
     * @param  list<string>  $ids  every category of the branch, in the new order
     * @param  string  $version  the version of the branch the editor saw
     */
    public function __invoke(?string $parentId, array $ids, string $version): void
    {
        $this->transaction->run(function () use ($parentId, $ids, $version): void {
            $tree = ($this->load)();
            $current = $tree->childrenOf($parentId);
            $currentIds = array_map(fn (Category $category): string => $category->id, $current);

            if ($tree->orderVersion($parentId) !== $version
                || count($ids) !== count($currentIds) || array_diff($currentIds, $ids) !== []) {
                throw CatalogException::orderChanged();
            }

            if ($ids === $currentIds) {
                return;
            }

            $ordered = array_map(fn (string $id): Category => $tree->find($id) ?? throw CatalogException::orderChanged(), $ids);
            ($this->number)($ordered);

            $names = fn (array $categories): array => array_map(fn (Category $category): string => $category->name, $categories);
            $this->audit->record('category.reordered', $parentId ?? 'main', ['order' => $names($current)], ['order' => $names($ordered)]);
            $this->cache->clearAfterCommit();
        });
    }
}
