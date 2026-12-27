<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application\Brands;

use App\Modules\Catalog\Application\Products\CountsProducts;
use App\Modules\Catalog\Domain\Models\Brand;

/** Adds the number of products, with one lookup for the whole page. */
final class DescribeBrands
{
    public function __construct(private readonly CountsProducts $products) {}

    public function one(Brand $brand): BrandView
    {
        return $this->many([$brand])[0];
    }

    /**
     * @param  list<Brand>  $brands
     * @return list<BrandView>
     */
    public function many(array $brands): array
    {
        $products = $this->products->forBrands(array_map(fn (Brand $brand): string => $brand->id, $brands));

        return array_map(fn (Brand $brand): BrandView => new BrandView($brand, $products[$brand->id] ?? 0), $brands);
    }
}
