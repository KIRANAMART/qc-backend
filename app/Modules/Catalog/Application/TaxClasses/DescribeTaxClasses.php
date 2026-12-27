<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application\TaxClasses;

use App\Modules\Catalog\Application\Products\CountsProducts;
use App\Modules\Catalog\Domain\Models\TaxClass;

/** Adds the number of products, with one lookup for the whole page. */
final class DescribeTaxClasses
{
    public function __construct(private readonly CountsProducts $products) {}

    public function one(TaxClass $taxClass): TaxClassView
    {
        return $this->many([$taxClass])[0];
    }

    /**
     * @param  list<TaxClass>  $taxClasses
     * @return list<TaxClassView>
     */
    public function many(array $taxClasses): array
    {
        $products = $this->products->forTaxClasses(array_map(fn (TaxClass $taxClass): string => $taxClass->id, $taxClasses));

        return array_map(fn (TaxClass $taxClass): TaxClassView => new TaxClassView($taxClass, $products[$taxClass->id] ?? 0), $taxClasses);
    }
}
