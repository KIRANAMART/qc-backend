<?php

declare(strict_types=1);

namespace Tests\Fakes;

use App\Modules\Catalog\Application\Products\CountsProducts;

/** Product numbers a test sets by hand: id => count. */
final class FakeProductCounts implements CountsProducts
{
    /** @param  array<string, int>  $counts */
    public function __construct(private readonly array $counts) {}

    public function perCategory(): array
    {
        return $this->counts;
    }

    public function forBrands(array $brandIds): array
    {
        return $this->only($brandIds);
    }

    public function forAttributes(array $attributeIds): array
    {
        return $this->only($attributeIds);
    }

    public function forAttributeValues(array $valueIds): array
    {
        return $this->only($valueIds);
    }

    public function forTaxClasses(array $taxClassIds): array
    {
        return $this->only($taxClassIds);
    }

    public function withoutAnswer(string $attributeId): int
    {
        return 0;
    }

    /**
     * @param  list<string>  $ids
     * @return array<string, int>
     */
    private function only(array $ids): array
    {
        return array_intersect_key($this->counts, array_flip($ids));
    }
}
