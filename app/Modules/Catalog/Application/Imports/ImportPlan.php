<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application\Imports;

use App\Modules\Catalog\Application\Products\ProductData;
use App\Modules\Catalog\Domain\Enums\ImportAction;
use App\Modules\Catalog\Domain\Models\Product;

/** What the lines of one product would do. */
final readonly class ImportPlan
{
    /**
     * @param  ProductData|null  $data  null when there are problems
     * @param  Product|null  $product  the saved product; null = a new one
     * @param  list<LineProblem>  $problems
     * @param  list<string>  $changedColumns  empty for a saved product = the file says the same as the catalog
     * @param  list<string>  $missing  why a product that is active in the file comes in as a draft
     * @param  int  $lowerMrps  pack sizes that get a lower MRP
     */
    public function __construct(
        public ImportAction $action,
        public ?ProductData $data,
        public ?Product $product,
        public array $problems,
        public array $changedColumns = [],
        public array $missing = [],
        public int $lowerMrps = 0,
    ) {}
}
