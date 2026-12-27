<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application\Categories;

use App\Modules\Catalog\Application\Shared\CatalogException;
use App\Modules\Catalog\Application\Shared\CatalogTransaction;
use App\Modules\Catalog\Domain\Enums\CatalogStatus;
use App\Modules\Catalog\Domain\Models\Category;
use App\Modules\Partners\Contracts\ProductGroup;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Adds the starter tree (KAN-380) through CreateCategory, so the same rules, audit entries and cache clearing apply
 * as in the portal. It only adds what is missing. What staff renamed, moved, hid or deleted stays as they left it:
 * a category is recognised by its web address, which never changes and is never used twice.
 *
 * @phpstan-type Below array<int|string, string|list<string>>
 * @phpstan-type Starter array<string, array{group: ProductGroup, food?: bool, below: Below}>
 */
final class SeedStarterCategories
{
    public function __construct(
        private readonly CatalogTransaction $transaction,
        private readonly CreateCategory $create,
    ) {}

    /** @param  Starter  $starter  Database/Starter/categories.php */
    public function __invoke(array $starter): SeededCategories
    {
        // All or nothing, and nobody changes the tree in between.
        return $this->transaction->run(function () use ($starter): SeededCategories {
            $result = new SeededCategories;

            foreach ($starter as $name => $main) {
                $category = $this->findOrAdd($name, null, $result, $main['group'], $main['food'] ?? null);
                if ($category !== null) {
                    $this->addBelow($category, $main['below'], $result);
                }
            }

            return $result;
        });
    }

    /** @param  Below  $below */
    private function addBelow(Category $parent, array $below, SeededCategories $result): void
    {
        foreach ($below as $key => $value) {
            $category = $this->findOrAdd(is_array($value) ? (string) $key : $value, $parent, $result);
            if ($category !== null && is_array($value)) {
                $this->addBelow($category, $value, $result);
            }
        }
    }

    private function findOrAdd(string $name, ?Category $parent, SeededCategories $result, ?ProductGroup $group = null, ?bool $food = null): ?Category
    {
        $slug = Str::slug($name);
        $saved = Category::withTrashed()->where('slug', $slug)->first();

        if ($saved?->trashed()) {
            $result->leftOut[$name] = 'Staff deleted it.';

            return null;
        }

        // Someone added it by hand with their own web address.
        $saved ??= Category::query()->where('parent_id', $parent?->id)->whereRaw('lower(name) = ?', [mb_strtolower($name)])->first();

        if ($saved !== null) {
            $result->kept++;

            return $saved;
        }

        try {
            $category = ($this->create)(new CategoryData($name, $parent?->id, $group, $slug, CatalogStatus::Active, $food));
        } catch (CatalogException|ValidationException $e) {
            // For example: staff put products into the parent, or moved it to the last level.
            $result->leftOut[$name] = $e->getMessage();

            return null;
        }
        $result->added++;

        return $category;
    }
}
