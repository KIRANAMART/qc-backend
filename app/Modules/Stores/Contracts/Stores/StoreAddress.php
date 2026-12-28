<?php

declare(strict_types=1);

namespace App\Modules\Stores\Contracts\Stores;

/** Where goods for a dark store go, for suppliers (KAN-501). Not for customers. */
final readonly class StoreAddress
{
    /** @param  list<string>  $lines  street, area with city and pincode, landmark */
    public function __construct(
        public array $lines,
        public string $contactName,
        public string $contactPhone,
    ) {}
}
