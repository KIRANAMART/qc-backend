<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application\Shared;

use App\Modules\Catalog\Contracts\Masters\NamesCatalogMasters;
use App\Modules\Catalog\Domain\Models\Brand;
use App\Modules\Catalog\Domain\Models\Category;

final class NameCatalogMasters implements NamesCatalogMasters
{
    public function categories(array $ids): array
    {
        return Category::query()->whereKey($ids)->pluck('name', 'id')->all();
    }

    public function brands(array $ids): array
    {
        return Brand::query()->whereKey($ids)->pluck('name', 'id')->all();
    }
}
