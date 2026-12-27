<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application\Listings;

final readonly class CopiedListings
{
    /**
     * @param  list<array{listing_id: string, copied_from: string}>  $added  the price can be taken over from copied_from (KAN-83)
     * @param  int  $alreadyThere  places where the pack size was sold already
     * @param  array<string, ListingException>  $failed  listing id => why it was not copied
     */
    public function __construct(
        public array $added,
        public int $alreadyThere,
        public array $failed,
    ) {}
}
