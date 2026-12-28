<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Application\Suppliers;

/** What staff typed in the form of a supplier. */
final readonly class SupplierForm
{
    /**
     * @param  array<string, mixed>  $fields  columns of the supplier
     * @param  list<string>  $cityIds  where it delivers
     */
    public function __construct(
        public array $fields,
        public array $cityIds,
    ) {}
}
