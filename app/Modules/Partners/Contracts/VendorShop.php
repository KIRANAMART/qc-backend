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
        public string $cityId,
        public ?string $cityName,
        /** False = suspended: signed out and hidden from customers. */
        public bool $active,
        public array $sells,
        /** False = the vendor keeps its stock in our dark store, so its products have no location. */
        public bool $usesOwnLocations,
        /** False also without a drug licence. */
        public bool $drugLicenceValid,
    ) {}

    public function maySell(?ProductGroup $group): bool
    {
        return $group !== null && in_array($group, $this->sells, true);
    }

    /** Registered for the group, and the licence for medicines has not ended. */
    public function maySellNow(?ProductGroup $group): bool
    {
        return $this->maySell($group) && ($group !== ProductGroup::BasicMedicines || $this->drugLicenceValid);
    }
}
