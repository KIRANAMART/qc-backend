<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Contracts\PackSizes;

/** What buying a pack size needs to know (KAN-501). */
final readonly class SupplyFacts
{
    /**
     * @param  float|null  $gstRate  percent; null only for a draft
     * @param  int|null  $shelfLifeDays  from making it to the best before date; food always has it
     * @param  'food'|'medicines'|'other'  $group  decides which licence a supplier needs
     */
    public function __construct(
        public ?float $gstRate,
        public ?string $hsnCode,
        public ?int $shelfLifeDays,
        public string $group,
    ) {}
}
