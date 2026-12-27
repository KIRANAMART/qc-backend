<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application\Categories;

use App\Modules\Catalog\Domain\Enums\CatalogStatus;
use App\Modules\Catalog\Domain\Models\Category;
use App\Modules\Partners\Contracts\ProductGroup;

/** The checked fields of the shared create / edit form (CAT-W1). */
final readonly class CategoryData
{
    /** @param  bool|null  $food  main categories only; null = keep it, or the usual one of the product group */
    public function __construct(
        public string $name,
        public ?string $parentId,
        public ?ProductGroup $productGroup,
        public string $slug,
        public CatalogStatus $status,
        public ?bool $food = null,
        public ?string $imageId = null,
    ) {}

    /**
     * @param  Category|null  $saved  the category being edited
     * @return array{name: string, parent_id: string|null, product_group: ProductGroup|null, food: bool|null, slug: string, status: CatalogStatus, image_id: string|null}
     */
    public function toArray(?Category $saved = null): array
    {
        return [
            'name' => $this->name,
            'parent_id' => $this->parentId,
            'product_group' => $this->productGroup,
            'food' => $this->isFood($saved),
            'slug' => $this->slug,
            'status' => $this->status,
            'image_id' => $this->imageId,
        ];
    }

    private function isFood(?Category $saved): ?bool
    {
        return match (true) {
            $this->parentId !== null => null,
            $this->productGroup === ProductGroup::BasicMedicines => false,
            default => $this->food ?? $saved->food ?? true,
        };
    }
}
