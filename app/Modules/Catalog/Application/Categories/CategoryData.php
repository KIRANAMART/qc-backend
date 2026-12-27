<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application\Categories;

use App\Modules\Catalog\Domain\Enums\CatalogStatus;
use App\Modules\Partners\Contracts\ProductGroup;

/** The checked fields of the shared create / edit form (CAT-W1). */
final readonly class CategoryData
{
    public function __construct(
        public string $name,
        public ?string $parentId,
        public ?ProductGroup $productGroup,
        public string $slug,
        public CatalogStatus $status,
    ) {}

    /** @return array{name: string, parent_id: string|null, product_group: ProductGroup|null, slug: string, status: CatalogStatus} */
    public function toArray(): array
    {
        return [
            'name' => $this->name,
            'parent_id' => $this->parentId,
            'product_group' => $this->productGroup,
            'slug' => $this->slug,
            'status' => $this->status,
        ];
    }
}
