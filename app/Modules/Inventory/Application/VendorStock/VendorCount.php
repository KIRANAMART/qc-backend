<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Application\VendorStock;

/** What a vendor typed for one product. */
final readonly class VendorCount
{
    /** @param  int|null  $seenOnHand  the number on the screen, null = it had none */
    public function __construct(
        public string $listingId,
        public int $onHand,
        public ?int $seenOnHand,
    ) {}
}
