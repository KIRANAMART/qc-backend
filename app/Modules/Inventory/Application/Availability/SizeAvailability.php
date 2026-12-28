<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Application\Availability;

use App\Modules\Catalog\Contracts\Listings\Offer;

/** One pack size at the place of a customer. */
final readonly class SizeAvailability
{
    /** @param  non-empty-list<Offer>  $offers  the default seller first */
    public function __construct(
        public string $packSizeId,
        public array $offers,
        /** "Notify me" makes sense here. */
        public bool $canAsk,
        /** The message this customer waits for already. */
        public ?string $alertId,
    ) {}
}
