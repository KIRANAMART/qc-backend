<?php

declare(strict_types=1);

namespace App\Modules\Partners\Contracts;

/** What other modules may know about a vendor. */
final readonly class VendorShop
{
    /** @param  list<ProductGroup>  $sells  what it may sell */
    public function __construct(
        public string $id,
        /** VN-000012 */
        public string $number,
        public string $name,
        public ?string $cityName,
        /** False = suspended: signed out and hidden from customers. */
        public bool $active,
        public array $sells,
        /** False = the vendor keeps its stock in our dark store, so its products have no location. */
        public bool $usesOwnLocations,
    ) {}

    public function maySell(?ProductGroup $group): bool
    {
        return $group !== null && in_array($group, $this->sells, true);
    }
}
