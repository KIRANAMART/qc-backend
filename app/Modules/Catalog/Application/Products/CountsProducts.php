<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application\Products;

/**
 * How many products use the catalog masters, all statuses. The masters ask this before they delete, move or
 * lock something.
 *
 * Every array is id => count; an id without products may be missing.
 */
interface CountsProducts
{
    /** @return array<string, int> products directly in each category, without what is below it */
    public function perCategory(): array;

    /**
     * @param  list<string>  $brandIds
     * @return array<string, int>
     */
    public function forBrands(array $brandIds): array;

    /**
     * @param  list<string>  $attributeIds
     * @return array<string, int>
     */
    public function forAttributes(array $attributeIds): array;

    /**
     * @param  list<string>  $valueIds
     * @return array<string, int>
     */
    public function forAttributeValues(array $valueIds): array;

    /**
     * @param  list<string>  $taxClassIds
     * @return array<string, int>
     */
    public function forTaxClasses(array $taxClassIds): array;

    /** Products that are asked for this attribute and have no answer, for all their pack sizes if it belongs there. */
    public function withoutAnswer(string $attributeId): int;
}
