<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application\Search;

use App\Modules\Catalog\Domain\Models\Product;

/** After a brand or category got another name: search finds its products by the new one. */
final class IndexProductsOf
{
    public function __construct(private readonly IndexProducts $index) {}

    public function brand(string $id): void
    {
        $this->products('brand_id', $id);
    }

    public function category(string $id): void
    {
        $this->products('category_id', $id);
    }

    private function products(string $column, string $id): void
    {
        ($this->index)(array_values(Product::query()->where($column, $id)->where('status', 'active')->pluck('id')->all()));
    }
}
