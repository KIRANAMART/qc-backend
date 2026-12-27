<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application\Products;

/** Until the products table exists (KAN-369) nothing is in use. */
final class NoProductsYet implements CountsProducts
{
    public function perCategory(): array
    {
        return [];
    }

    public function forBrands(array $brandIds): array
    {
        return [];
    }

    public function forAttributes(array $attributeIds): array
    {
        return [];
    }

    public function forAttributeValues(array $valueIds): array
    {
        return [];
    }

    public function forTaxClasses(array $taxClassIds): array
    {
        return [];
    }
}
