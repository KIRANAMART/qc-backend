<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application\Products;

use App\Modules\Catalog\Application\Categories\LoadCategoryTree;
use App\Modules\Catalog\Domain\Models\Attribute;

final class LoadProductContext
{
    public function __construct(private readonly LoadCategoryTree $tree) {}

    public function __invoke(): ProductContext
    {
        return new ProductContext(($this->tree)(), Attribute::query()->with(['values', 'categories'])
            ->orderByDesc('built_in')
            ->orderByRaw('case when built_in then id end')
            ->orderByRaw('lower(name)')
            ->get());
    }
}
