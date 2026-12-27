<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application\Categories;

use App\Modules\Catalog\Domain\Enums\CatalogStatus;
use App\Modules\Catalog\Domain\Models\Category;
use App\Modules\Partners\Contracts\ProductGroup;

/**
 * All categories in memory (expected: under 500), with every question the rules ask about their place in the tree.
 */
final class CategoryTree
{
    public const MAX_LEVELS = 3;

    /** @var array<string, Category> */
    private array $byId = [];

    /** @var array<string, list<Category>> parent id ('' = main categories) => children in order */
    private array $children = [];

    /** @param  iterable<Category>  $categories  sorted by position */
    public function __construct(iterable $categories)
    {
        foreach ($categories as $category) {
            $this->byId[$category->id] = $category;
            $this->children[$category->parent_id ?? ''][] = $category;
        }
    }

    public function find(?string $id): ?Category
    {
        return $id === null ? null : ($this->byId[$id] ?? null);
    }

    /** @return list<Category> */
    public function childrenOf(?string $parentId): array
    {
        return $this->children[$parentId ?? ''] ?? [];
    }

    /** @return list<Category> the category's branch from top to bottom, itself first */
    public function branch(Category $category): array
    {
        $branch = [$category];
        foreach ($this->childrenOf($category->id) as $child) {
            array_push($branch, ...$this->branch($child));
        }

        return $branch;
    }

    /** @return list<string> ids of the category and everything below it; empty when it does not exist */
    public function idsBelow(string $id): array
    {
        $category = $this->find($id);

        return $category === null ? [] : array_map(fn (Category $step): string => $step->id, $this->branch($category));
    }

    /** @return list<Category> every category, in the order staff see them */
    public function inOrder(): array
    {
        $all = [];
        foreach ($this->childrenOf(null) as $main) {
            array_push($all, ...$this->branch($main));
        }

        return $all;
    }

    /** @return list<Category> from the main category down to this one */
    public function path(Category $category): array
    {
        $parent = $this->find($category->parent_id);

        return $parent === null ? [$category] : [...$this->path($parent), $category];
    }

    /** 1 = main category. */
    public function level(Category $category): int
    {
        return count($this->path($category));
    }

    /** How many levels the branch takes: 1 without sub-categories. */
    public function height(Category $category): int
    {
        $below = array_map($this->height(...), $this->childrenOf($category->id));

        return 1 + ($below === [] ? 0 : max($below));
    }

    /** The product group comes from the main category. */
    public function groupOf(Category $category): ?ProductGroup
    {
        return $this->path($category)[0]->product_group;
    }

    /** From the main category too. Decides which attributes a product is asked. Medicines never are. */
    public function isFood(Category $category): bool
    {
        return $this->path($category)[0]->food === true;
    }

    /** Hiding a category also hides everything below it. */
    public function isVisible(Category $category): bool
    {
        return array_all($this->path($category), fn (Category $step): bool => $step->status === CatalogStatus::Active);
    }

    /** @return list<string> ids of this category and everything below it that customers see, without one: of all */
    public function visibleIds(?Category $from = null): array
    {
        $categories = $from === null ? $this->inOrder() : $this->branch($from);

        return array_values(array_map(fn (Category $category): string => $category->id, array_filter($categories, $this->isVisible(...))));
    }

    public function bySlug(string $slug): ?Category
    {
        return array_find($this->byId, fn (Category $category): bool => $category->slug === $slug);
    }

    /**
     * Fingerprint of the categories under one parent and their order. It changes when one is added, removed or moved,
     * so a reorder that started from an older picture is noticed.
     */
    public function orderVersion(?string $parentId): string
    {
        $ids = array_map(fn (Category $child): string => $child->id, $this->childrenOf($parentId));

        return substr(hash('sha256', implode(',', $ids)), 0, 16);
    }

    /**
     * @param  array<string, int>  $perCategory  products directly in each category
     */
    public function productsIn(Category $category, array $perCategory): int
    {
        return array_sum(array_map(fn (Category $step): int => $perCategory[$step->id] ?? 0, $this->branch($category)));
    }
}
