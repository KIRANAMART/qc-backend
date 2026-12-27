<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application\Categories;

use App\Modules\Catalog\Application\Products\CountsProducts;
use App\Modules\Catalog\Application\Shared\CatalogException;
use App\Modules\Catalog\Domain\Models\Attribute;
use App\Modules\Catalog\Domain\Models\Category;
use Illuminate\Validation\ValidationException;

/** Rules that need the rest of the tree. Call it inside CatalogTransaction, with a tree loaded in there. */
final class CategoryRules
{
    public function __construct(private readonly CountsProducts $products) {}

    /** @param  Category|null  $saved  the category being edited, as it is in the tree */
    public function check(CategoryTree $tree, CategoryData $data, ?Category $saved = null): void
    {
        $this->checkFields($tree, $data, $saved);

        $perCategory = $this->products->perCategory();
        $parent = $tree->find($data->parentId);

        if ($saved === null || $data->parentId !== $saved->parent_id) {
            $this->checkPlace($tree, $parent, $saved, $perCategory);
        }

        if ($saved !== null) {
            $group = $parent === null ? $data->productGroup : $tree->groupOf($parent);
            $inside = $tree->productsIn($saved, $perCategory);

            if ($inside > 0 && $group !== $tree->groupOf($saved)) {
                throw CatalogException::categoryGroupLocked($inside);
            }

            if ($saved->parent_id === null && $data->parentId !== null) {
                $this->checkNotUsedByAttributes($saved);
            }
        }
    }

    /** Attributes are "used in" main categories, so such a category can't be deleted or moved below another one. */
    public function checkNotUsedByAttributes(Category $category): void
    {
        $names = Attribute::query()
            ->whereHas('categories', fn ($query) => $query->whereKey($category->id))
            ->orderBy('name')->pluck('name')->all();

        if ($names !== []) {
            throw CatalogException::categoryUsedByAttributes($category->name, array_values($names));
        }
    }

    private function checkFields(CategoryTree $tree, CategoryData $data, ?Category $saved): void
    {
        $parent = $tree->find($data->parentId);
        $errors = [];

        if ($data->parentId !== null && $parent === null) {
            $errors['parent_id'] = 'This category does not exist any more. Pick another one.';
        } elseif ($saved !== null && $parent !== null && in_array($parent, $tree->branch($saved), true)) {
            $errors['parent_id'] = 'A category can\'t be inside itself.';
        }

        foreach ($tree->childrenOf($data->parentId) as $sibling) {
            if ($sibling->id !== $saved?->id && mb_strtolower($sibling->name) === mb_strtolower($data->name)) {
                $errors['name'] = $parent === null
                    ? "There is already a main category called {$sibling->name}."
                    : "{$parent->name} already has a sub-category called {$sibling->name}.";
            }
        }

        // Web addresses of deleted categories stay taken, so an old link never opens something else.
        if ($saved === null && Category::withTrashed()->where('slug', $data->slug)->exists()) {
            $errors['slug'] = 'This web address is taken.';
        }

        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }
    }

    /** @param  array<string, int>  $perCategory */
    private function checkPlace(CategoryTree $tree, ?Category $parent, ?Category $saved, array $perCategory): void
    {
        if ($parent === null) {
            $own = $saved === null ? 0 : ($perCategory[$saved->id] ?? 0);
            if ($saved !== null && $own > 0) {
                throw CatalogException::categoryHasProducts($saved->name, $own);
            }

            return;
        }

        if ($tree->level($parent) + ($saved === null ? 1 : $tree->height($saved)) > CategoryTree::MAX_LEVELS) {
            throw CatalogException::categoryTooDeep();
        }

        if (($perCategory[$parent->id] ?? 0) > 0) {
            throw CatalogException::categoryHasProducts($parent->name, $perCategory[$parent->id]);
        }
    }
}
