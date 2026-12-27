<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application\TaxClasses;

use App\Modules\Catalog\Domain\Models\TaxClass;

final readonly class TaxClassView
{
    public function __construct(
        public TaxClass $taxClass,
        public int $products,
    ) {}
}
