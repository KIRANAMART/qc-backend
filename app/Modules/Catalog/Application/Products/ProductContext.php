<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application\Products;

use App\Modules\Catalog\Application\Categories\CategoryTree;
use App\Modules\Catalog\Domain\Enums\AttributeOwner;
use App\Modules\Catalog\Domain\Enums\AttributeType;
use App\Modules\Catalog\Domain\Enums\AttributeUse;
use App\Modules\Catalog\Domain\Enums\CatalogStatus;
use App\Modules\Catalog\Domain\Models\Attribute;
use App\Modules\Catalog\Domain\Models\Category;
use App\Modules\Partners\Contracts\ProductGroup;
use Illuminate\Database\Eloquent\Collection;

/** The categories and attributes, loaded once, and what they mean for a product. */
final class ProductContext
{
    /** @var array<string, list<Attribute>> category id => attributes */
    private array $asked = [];

    /** @param  Collection<int, Attribute>  $attributes  with values and categories, in the order of the form */
    public function __construct(
        public readonly CategoryTree $tree,
        public readonly Collection $attributes,
    ) {}

    /**
     * The attributes the form asks in this category. Pack size itself is not one of them: it is the size and unit of
     * each pack.
     *
     * @return list<Attribute>
     */
    public function askedIn(string $categoryId, ?AttributeOwner $owner = null): array
    {
        $this->asked[$categoryId] ??= $this->findAsked($this->tree->find($categoryId));

        return $owner === null
            ? $this->asked[$categoryId]
            : array_values(array_filter($this->asked[$categoryId], fn (Attribute $attribute): bool => $attribute->belongs_to === $owner));
    }

    public function isFood(string $categoryId): bool
    {
        $category = $this->tree->find($categoryId);

        return $category !== null && $this->tree->isFood($category);
    }

    public function isMedicine(string $categoryId): bool
    {
        $category = $this->tree->find($categoryId);

        return $category !== null && $this->tree->groupOf($category) === ProductGroup::BasicMedicines;
    }

    /** @return list<Attribute> */
    private function findAsked(?Category $category): array
    {
        if ($category === null) {
            return [];
        }

        $main = $this->tree->path($category)[0];

        return array_values($this->attributes->filter(fn (Attribute $attribute): bool => $attribute->status === CatalogStatus::Active
            && $attribute->type !== AttributeType::Measure
            && match ($attribute->used_in) {
                AttributeUse::AllCategories => true,
                AttributeUse::FoodOnly => $this->tree->isFood($category),
                AttributeUse::MainCategories => $attribute->categories->contains('id', $main->id),
            })->all());
    }
}
